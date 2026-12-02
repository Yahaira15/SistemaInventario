<?php
declare(strict_types=1);
require_once __DIR__.'/servicio.php';

function idContenidoCaja(mixed $valor): int
{
    if ((!is_int($valor) && !is_string($valor)) || !($id=filter_var($valor,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]))) throw new DomainException('Selecciona una caja y productos válidos.');
    return $id;
}

function consultarCajaContenido(PDO $db, int $id, bool $bloquear=false): array
{
    $q=$db->prepare('SELECT * FROM cajas WHERE id_caja=?'.($bloquear?' FOR UPDATE':'')); $q->execute([$id]);
    if (!$caja=$q->fetch()) throw new DomainException('La caja no existe.');
    return $caja;
}

function productosDisponiblesCaja(PDO $db, string $buscar, int $pagina): array
{
    $desde=' FROM productos p JOIN categorias cat ON cat.id_categoria=p.id_categoria
        JOIN areas_catalogo a ON a.id_area=p.id_area
        JOIN producto_codigos pc ON pc.producto_vigente=p.id_producto
        JOIN codigos_inventario ci ON ci.id_codigo=pc.id_codigo';
    $where=' WHERE p.estado="ACTIVO" AND p.disponible=1 AND cat.estado="ACTIVO" AND a.estado="ACTIVO"
        AND NOT EXISTS (SELECT 1 FROM producto_asignaciones pa WHERE pa.id_producto=p.id_producto AND pa.fecha_devolucion IS NULL)
        AND NOT EXISTS (SELECT 1 FROM caja_productos cp WHERE cp.producto_vigente=p.id_producto)';
    $params=[];
    if ($buscar!=='') { $where.=' AND (p.descripcion LIKE ? ESCAPE "!" OR ci.codigo LIKE ? ESCAPE "!" OR cat.nombre LIKE ? ESCAPE "!")'; $params=array_fill(0,3,patronBusqueda(mb_substr($buscar,0,100))); }
    $q=$db->prepare('SELECT COUNT(*)'.$desde.$where); $q->execute($params); $total=(int)$q->fetchColumn();
    $paginas=max(1,(int)ceil($total/20)); $pagina=max(1,min($pagina,$paginas));
    $q=$db->prepare('SELECT p.id_producto,p.descripcion,ci.codigo,cat.nombre AS categoria'.$desde.$where.' ORDER BY ci.codigo,p.id_producto LIMIT 20 OFFSET '.(($pagina-1)*20));
    $q->execute($params);
    return ['productos'=>$q->fetchAll(),'total'=>$total,'pagina'=>$pagina,'paginas'=>$paginas];
}

function contenidoCaja(PDO $db, int $caja, bool $historial=false, int $pagina=1): array
{
    $desde=' FROM caja_productos cp JOIN productos p ON p.id_producto=cp.id_producto
        LEFT JOIN producto_codigos pc ON pc.producto_vigente=p.id_producto
        LEFT JOIN codigos_inventario ci ON ci.id_codigo=pc.id_codigo';
    $where=' WHERE cp.id_caja=?'.($historial?'':' AND cp.fecha_retiro IS NULL');
    $q=$db->prepare('SELECT COUNT(*)'.$desde.$where); $q->execute([$caja]); $total=(int)$q->fetchColumn();
    $paginas=max(1,(int)ceil($total/20)); $pagina=max(1,min($pagina,$paginas));
    $q=$db->prepare('SELECT cp.*,p.descripcion,ci.codigo'.$desde.$where.' ORDER BY cp.id_caja_producto DESC LIMIT 20 OFFSET '.(($pagina-1)*20)); $q->execute([$caja]);
    return ['productos'=>$q->fetchAll(),'total'=>$total,'pagina'=>$pagina,'paginas'=>$paginas];
}

function agregarProductosCaja(PDO $db, array $entrada, int $administrador): int
{
    $caja=idContenidoCaja($entrada['id_caja']??null);
    $seleccion=$entrada['productos']??null;
    if (!is_array($seleccion) || !$seleccion || count($seleccion)>50) throw new DomainException('Selecciona entre 1 y 50 productos.');
    $filas=[];
    foreach ($seleccion as $valor) {
        $id=idContenidoCaja($valor);
        $estados=$entrada['estado_fisico']??[]; $observaciones=$entrada['observaciones']??[];
        if (!is_array($estados) || !is_array($observaciones)) throw new DomainException('Los datos del contenido no son válidos.');
        $estado=$estados[$id]??''; $obs=$observaciones[$id]??'';
        if (!in_array($estado,['BUENO','MAL_ESTADO'],true) || !is_string($obs) || mb_strlen(trim($obs))>500) throw new DomainException('Revisa el estado físico y las observaciones de los productos seleccionados.');
        $filas[$id]=[$estado,trim($obs)];
    }
    ksort($filas,SORT_NUMERIC);
    $db->beginTransaction();
    try {
        // El bloqueo del producto se comparte con asignaciones, bajas y otras cajas.
        foreach ($filas as $id=>$valores) {
            $q=$db->prepare('SELECT estado,disponible,id_area,id_categoria FROM productos WHERE id_producto=? FOR UPDATE'); $q->execute([$id]); $p=$q->fetch();
            if (!$p || $p['estado']!=='ACTIVO' || !(int)$p['disponible']) throw new DomainException("El producto $id ya no está disponible. Actualiza la búsqueda.");
            $q=$db->prepare('SELECT 1 FROM producto_asignaciones WHERE id_producto=? AND fecha_devolucion IS NULL'); $q->execute([$id]);
            if ($q->fetchColumn()) throw new DomainException("El producto $id está asignado a una persona.");
            $q=$db->prepare('SELECT 1 FROM caja_productos WHERE producto_vigente=?'); $q->execute([$id]);
            if ($q->fetchColumn()) throw new DomainException("El producto $id ya pertenece a una caja.");
            exigirAreaCaja($db,(int)$p['id_area']);
            $q=$db->prepare('SELECT estado FROM categorias WHERE id_categoria=? FOR UPDATE'); $q->execute([$p['id_categoria']]);
            if ($q->fetchColumn()!=='ACTIVO') throw new DomainException('La categoría del producto está inactiva.');
            $q=$db->prepare('SELECT 1 FROM producto_codigos WHERE producto_vigente=?'); $q->execute([$id]);
            if (!$q->fetchColumn()) throw new DomainException('El producto no tiene un código vigente.');
        }
        $datosCaja=consultarCajaContenido($db,$caja,true);
        if (!$datosCaja['id_area']) throw new DomainException('Edita la caja y selecciona su área antes de agregar productos.');
        exigirAreaCaja($db,(int)$datosCaja['id_area']);
        foreach ($filas as $id=>[$estado,$obs]) {
            $db->prepare('INSERT INTO caja_productos(id_caja,id_producto,estado_fisico,observaciones) VALUES (?,?,?,?)')->execute([$caja,$id,$estado,$obs]);
            $relacion=(int)$db->lastInsertId();
            $db->prepare('UPDATE productos SET disponible=0,version=version+1 WHERE id_producto=?')->execute([$id]);
            registrarMovimientoContenidoCaja($db,$relacion,$administrador,'ASIGNACION',null);
        }
        $db->commit(); return count($filas);
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}

function registrarMovimientoContenidoCaja(PDO $db, int $id, int $admin, string $accion, ?array $antes): void
{
    $q=$db->prepare('SELECT cp.id_caja,cp.id_producto,cp.estado_fisico,cp.observaciones,cp.fecha_ingreso,cp.fecha_retiro,cp.motivo_retiro,c.codigo AS caja,p.descripcion AS equipo,ci.codigo
        FROM caja_productos cp JOIN cajas c ON c.id_caja=cp.id_caja JOIN productos p ON p.id_producto=cp.id_producto
        LEFT JOIN producto_codigos pc ON pc.producto_vigente=p.id_producto LEFT JOIN codigos_inventario ci ON ci.id_codigo=pc.id_codigo WHERE cp.id_caja_producto=?');
    $q->execute([$id]);
    registrarEventoAuditoria($db,$admin,'CAJAS',$accion,'caja_productos',$id,$antes,$q->fetch());
}

function retirarProductoCaja(PDO $db, array $entrada, int $administrador): void
{
    $caja=idContenidoCaja($entrada['id_caja']??null); $id=idContenidoCaja($entrada['id_caja_producto']??null);
    $motivo=$entrada['motivo']??null;
    if (!is_string($motivo) || trim($motivo)==='' || mb_strlen(trim($motivo))>500) throw new DomainException('Indica el motivo del retiro (máximo 500 caracteres).');
    $db->beginTransaction();
    try {
        $q=$db->prepare('SELECT id_producto FROM caja_productos WHERE id_caja_producto=? AND id_caja=?'); $q->execute([$id,$caja]); $producto=$q->fetchColumn();
        if (!$producto) throw new DomainException('El producto no pertenece a esta caja.');
        $q=$db->prepare('SELECT estado FROM productos WHERE id_producto=? FOR UPDATE'); $q->execute([$producto]); $estado=$q->fetchColumn();
        consultarCajaContenido($db,$caja,true);
        $q=$db->prepare('SELECT * FROM caja_productos WHERE id_caja_producto=? FOR UPDATE'); $q->execute([$id]); $antes=$q->fetch();
        if ($antes['fecha_retiro']!==null) throw new DomainException('Este producto ya fue retirado de la caja.');
        $db->prepare('UPDATE caja_productos SET fecha_retiro=CURRENT_TIMESTAMP,motivo_retiro=? WHERE id_caja_producto=?')->execute([trim($motivo),$id]);
        $q=$db->prepare('SELECT COUNT(*) FROM producto_asignaciones WHERE id_producto=? AND fecha_devolucion IS NULL'); $q->execute([$producto]);
        $disponible=$estado==='ACTIVO' && !(int)$q->fetchColumn();
        $db->prepare('UPDATE productos SET disponible=?,version=version+1 WHERE id_producto=?')->execute([(int)$disponible,$producto]);
        registrarMovimientoContenidoCaja($db,$id,$administrador,'DEVOLUCION',$antes);
        $db->commit();
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}
