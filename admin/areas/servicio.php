<?php
declare(strict_types=1);
require_once __DIR__.'/../auditoria/cambios.php';
require_once __DIR__.'/../inventario/desactivacion.php';

function nombreAreaFormulario(mixed $valor): string
{
    if (!is_string($valor)) throw new DomainException('Indica un nombre válido para cada área y subárea.');
    $nombre=preg_replace('/\s+/u',' ',trim($valor));
    if (!$nombre || mb_strlen($nombre)<2 || mb_strlen($nombre)>80 || !preg_match("/^[\p{L}\p{N} .,'&()\/-]+$/u",$nombre)) throw new DomainException('Cada nombre debe tener entre 2 y 80 caracteres válidos.');
    return $nombre;
}

/** Guarda el conjunto completo dentro de la transacción del llamador. */
function guardarGrupoAreas(PDO $db, ?int $id, array $entrada, int $admin): int
{
    if (!$db->inTransaction()) throw new LogicException('Se requiere una transacción.');
    $nombre=nombreAreaFormulario($entrada['nombre']??null);
    $estado=$id ? ($entrada['estado']??'') : 'ACTIVO';
    if (!in_array($estado,['ACTIVO','INACTIVO'],true)) throw new DomainException('Estado no válido.');
    if (!is_array($entrada['subareas']??[]) || ($entrada['subareas_completas']??null)!=='1') throw new DomainException('El formulario está incompleto. Recarga e inténtalo de nuevo.');
    $db->query('SELECT id_area FROM areas ORDER BY id_area FOR UPDATE')->fetchAll();
    $antes=consultarRegistroAuditoria($db,'areas',$id);
    if ($antes && $antes['id_area_padre']!==null) throw new DomainException('Edita las subáreas desde su área principal.');
    $q=$db->prepare('SELECT id_area,nombre,estado FROM areas WHERE id_area_padre=? ORDER BY id_area'); $q->execute([$id??0]);
    $existentes=$q->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
    $filas=[]; $ids=[];
    foreach (($entrada['subareas']??[]) as $fila) {
        if (!is_array($fila) || !is_string($fila['nombre']??null) || !is_scalar($fila['id']??'')) throw new DomainException('Subárea no válida.');
        $idHija=filter_var($fila['id']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (($fila['id']??'')!=='' && !$idHija) throw new DomainException('Identificador de subárea no válido.');
        if ($idHija && (!isset($existentes[$idHija]) || isset($ids[$idHija]))) throw new DomainException('La subárea no pertenece a esta área o está repetida.');
        if (!$idHija && trim($fila['nombre'])==='') continue;
        $n=nombreAreaFormulario($fila['nombre']);
        $e=$fila['estado']??'ACTIVO';
        if (!in_array($e,['ACTIVO','INACTIVO'],true)) throw new DomainException('Estado de subárea no válido.');
        if ($estado==='INACTIVO' && $e==='ACTIVO') throw new DomainException('Desactiva las subáreas antes de desactivar el área principal.');
        if ($idHija) $ids[$idHija]=true;
        $filas[]=['id'=>$idHija?:null,'nombre'=>$n,'estado'=>$e];
    }
    if ($estado==='INACTIVO' && $id && $antes['estado']!=='INACTIVO') exigirDesactivacionAreaGrupo($db,$id);
    // Los campos retirados solo pueden eliminarse si no tienen registros asociados.
    foreach ($existentes as $idHija=>$hija) if (!isset($ids[$idHija])) {
        $q=$db->prepare('SELECT (SELECT COUNT(*) FROM usuarios WHERE id_area=?)+(SELECT COUNT(*) FROM productos WHERE id_area=?)'); $q->execute([$idHija,$idHija]);
        if ((int)$q->fetchColumn()>0) throw new DomainException('No puedes quitar la subárea «'.$hija['nombre'].'» porque tiene usuarios o productos asociados.');
        $previo=consultarRegistroAuditoria($db,'areas',(int)$idHija);
        $db->prepare('DELETE FROM areas WHERE id_area=?')->execute([$idHija]);
        registrarEventoAuditoria($db,$admin,'AREAS','ELIMINACION','areas',(int)$idHija,$previo,null);
    }
    if ($id) $db->prepare('UPDATE areas SET nombre=?,estado=? WHERE id_area=?')->execute([$nombre,$estado,$id]);
    else { $db->prepare('INSERT INTO areas(nombre,estado) VALUES (?,?)')->execute([$nombre,$estado]); $id=(int)$db->lastInsertId(); }
    registrarCambioAuditoria($db,$admin,'areas',$id,$antes);
    foreach ($filas as $fila) {
        $idHija=$fila['id']; $previo=consultarRegistroAuditoria($db,'areas',$idHija);
        if ($idHija && $fila['estado']==='INACTIVO' && $previo['estado']!=='INACTIVO') exigirDesactivacionAreaGrupo($db,$idHija);
        if ($idHija) $db->prepare('UPDATE areas SET nombre=?,estado=? WHERE id_area=?')->execute([$fila['nombre'],$fila['estado'],$idHija]);
        else { $db->prepare('INSERT INTO areas(nombre,estado,id_area_padre) VALUES (?,?,?)')->execute([$fila['nombre'],$fila['estado'],$id]); $idHija=(int)$db->lastInsertId(); }
        registrarCambioAuditoria($db,$admin,'areas',$idHija,$previo);
    }
    return $id;
}

function exigirDesactivacionAreaGrupo(PDO $db,int $id): void
{
    exigirCatalogoSinAsignaciones($db,'area',$id);
    $q=$db->prepare('SELECT COUNT(*) FROM usuarios WHERE id_area=?'); $q->execute([$id]);
    if ((int)$q->fetchColumn()>0) throw new DomainException('No puedes desactivar un área o subárea con usuarios asociados.');
}

/** Valida y bloquea la jerarquía completa; evita cambios concurrentes incompatibles. */
function validarJerarquiaArea(PDO $db, ?int $id, mixed $padreEntrada, string $estado): ?int
{
    if (!$db->inTransaction()) throw new LogicException('Se requiere una transacción.');
    $padre = null;
    if ($padreEntrada !== null && $padreEntrada !== '') {
        $padre = filter_var($padreEntrada, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($padre === false) throw new DomainException('Selecciona un área principal válida.');
    }
    $areas=$db->query('SELECT id_area,id_area_padre,estado FROM areas ORDER BY id_area FOR UPDATE')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
    if ($id && !isset($areas[$id])) throw new DomainException('El área no existe.');
    $hijas=array_filter($areas,fn($a)=>(int)($a['id_area_padre']??0)===$id && $id!==null);
    if ($padre !== null) {
        if ($padre===$id) throw new DomainException('Un área no puede depender de sí misma.');
        if (!isset($areas[$padre]) || $areas[$padre]['id_area_padre']!==null) throw new DomainException('Selecciona un área principal; solo se permiten dos niveles.');
        if ($hijas) throw new DomainException('Esta área tiene subáreas. Reubícalas antes de convertirla en subárea.');
        if ($estado==='ACTIVO' && $areas[$padre]['estado']!=='ACTIVO') throw new DomainException('Una subárea activa debe pertenecer a un área principal activa.');
    }
    if ($estado==='INACTIVO' && array_filter($hijas,fn($a)=>$a['estado']==='ACTIVO')) throw new DomainException('Desactiva primero las subáreas activas de esta área.');
    return $padre;
}
