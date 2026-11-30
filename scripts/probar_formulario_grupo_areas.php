<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require_once __DIR__.'/../admin/areas/servicio.php';
require_once __DIR__.'/../auth/formularios.php';
$db=require __DIR__.'/../config/conexion.php';
$admin=(int)$db->query('SELECT id_usuario FROM usuarios WHERE rol="ADMINISTRADOR" AND estado="ACTIVO" LIMIT 1')->fetchColumn();
function comprobarGrupo(bool $ok,string $mensaje): void { if (!$ok) throw new RuntimeException($mensaje); echo 'OK: ',$mensaje,"\n"; }
function falloGrupo(PDO $db,callable $accion,string $mensaje): void {
    $db->exec('SAVEPOINT prueba_grupo');
    try { $accion(); } catch (DomainException|PDOException $e) { $db->exec('ROLLBACK TO SAVEPOINT prueba_grupo'); comprobarGrupo(true,$mensaje); return; }
    throw new RuntimeException('No se rechazó: '.$mensaje);
}
$db->beginTransaction();
try {
    $nombre='Grupo '.bin2hex(random_bytes(6));
    $entrada=['nombre'=>$nombre,'estado'=>'ACTIVO','subareas_completas'=>'1','subareas'=>[
        ['id'=>'','nombre'=>'Soldadura','estado'=>'ACTIVO'],['id'=>'','nombre'=>'Motores','estado'=>'ACTIVO'],['id'=>'','nombre'=>'','estado'=>'ACTIVO']]];
    $id=guardarGrupoAreas($db,null,$entrada,$admin);
    $q=$db->prepare('SELECT id_area AS id,nombre,estado FROM areas WHERE id_area_padre=? ORDER BY id_area'); $q->execute([$id]); $hijas=$q->fetchAll();
    comprobarGrupo(count($hijas)===2,'Crear área con varias subáreas e ignorar campo nuevo vacío');
    $entrada['subareas']=[['id'=>$hijas[0]['id'],'nombre'=>'Soldadura nueva','estado'=>'ACTIVO'],['id'=>'','nombre'=>'Pintura','estado'=>'ACTIVO']];
    guardarGrupoAreas($db,$id,$entrada,$admin); $q->execute([$id]); $nuevas=$q->fetchAll();
    comprobarGrupo(count($nuevas)===2 && $nuevas[0]['id']===$hijas[0]['id'] && $nuevas[0]['nombre']==='Soldadura nueva','Editar, agregar y quitar subáreas conservando identificadores');
    falloGrupo($db,fn()=>guardarGrupoAreas($db,$id,array_replace($entrada,['subareas'=>[['id'=>'','nombre'=>'Repetida','estado'=>'ACTIVO'],['id'=>'','nombre'=>'repetida','estado'=>'ACTIVO']]]),$admin),'Rechazar nombres duplicados según colación de la base');
    $q->execute([$id]); comprobarGrupo($q->fetchAll()===$nuevas,'Revertir toda la edición cuando una subárea falla');
    falloGrupo($db,fn()=>guardarGrupoAreas($db,$id,array_replace($entrada,['subareas'=>[['id'=>'999999','nombre'=>'Ajena','estado'=>'ACTIVO']]]),$admin),'Rechazar identificadores ajenos');
    falloGrupo($db,fn()=>guardarGrupoAreas($db,$id,array_replace($entrada,['subareas_completas'=>'']),$admin),'Rechazar formulario truncado');
    falloGrupo($db,fn()=>guardarGrupoAreas($db,$id,array_replace($entrada,['estado'=>'INACTIVO']),$admin),'Rechazar área inactiva con subáreas activas');
    $cat=$db->prepare('INSERT INTO categorias(nombre,descripcion,estado) VALUES (?,"Prueba","ACTIVO")'); $cat->execute([$nombre]); $categoria=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO productos(id_categoria,descripcion,id_area) VALUES (?,"Prueba",?)')->execute([$categoria,$nuevas[0]['id']]);
    falloGrupo($db,fn()=>guardarGrupoAreas($db,$id,array_replace($entrada,['subareas'=>[]]),$admin),'Impedir quitar subárea con productos asociados');
    $db->prepare('DELETE FROM productos WHERE id_categoria=?')->execute([$categoria]);
    unset($entrada['subareas']); guardarGrupoAreas($db,$id,$entrada,$admin); $q->execute([$id]);
    comprobarGrupo($q->fetchAll()===[],'Permitir quitar todos los campos de subáreas');
    $_SESSION=['mensajeError'=>'Error']; $_POST=['accion'=>'actualizar','id_area'=>(string)$id,'nombre'=>$nombre,'estado'=>'ACTIVO','subareas'=>[['id'=>'12','nombre'=>'Motor','estado'=>'ACTIVO'],['id'=>'','nombre'=>'Pintura','estado'=>'ACTIVO']]];
    $url=urlRetornoFormulario('areas','/sistemaInventario/administracion/areas'); parse_str(parse_url($url,PHP_URL_QUERY),$_GET);
    comprobarGrupo(recuperarFormulario('areas',$id)['subareas']===$_POST['subareas'],'Recuperar todos los campos de subáreas tras error');
} finally { $db->rollBack(); }
echo "Pruebas revertidas; sin cambios persistentes.\n";
