<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit;
require_once __DIR__.'/../admin/areas/servicio.php';
require_once __DIR__.'/../admin/inventario/servicio.php';
require_once __DIR__.'/../admin/inventario/bajas/servicio.php';
$db=require __DIR__.'/../config/conexion.php';
function comprobarSubarea(bool $ok,string $mensaje): void {
    if (!$ok) throw new RuntimeException($mensaje);
    echo 'OK: ',$mensaje,"\n";
}
function rechazarSubarea(callable $accion,string $mensaje): void {
    try { $accion(); } catch (DomainException $e) { comprobarSubarea(true,$mensaje); return; }
    throw new RuntimeException('No se rechazó: '.$mensaje);
}
$db->beginTransaction();
try {
    $nombre='Prueba '.bin2hex(random_bytes(6));
    $q=$db->prepare('INSERT INTO areas(nombre,estado,id_area_padre) VALUES (?,?,?)');
    $q->execute([$nombre,'ACTIVO',null]); $padre=(int)$db->lastInsertId();
    $q->execute([$nombre.' otra','ACTIVO',null]); $otro=(int)$db->lastInsertId();
    comprobarSubarea(validarJerarquiaArea($db,null,$padre,'ACTIVO')===$padre,'Crear subárea en área activa');
    $q->execute(['Soldadura','ACTIVO',$padre]); $hija=(int)$db->lastInsertId();
    $q->execute(['Soldadura','ACTIVO',$otro]);
    comprobarSubarea(true,'Mismo nombre de subárea permitido en áreas diferentes');
    rechazarSubarea(fn()=>validarJerarquiaArea($db,$padre,$padre,'ACTIVO'),'Rechazar autorreferencia');
    rechazarSubarea(fn()=>validarJerarquiaArea($db,null,$hija,'ACTIVO'),'Rechazar tercer nivel');
    rechazarSubarea(fn()=>validarJerarquiaArea($db,$padre,$otro,'ACTIVO'),'Rechazar convertir área con hijas en subárea');
    rechazarSubarea(fn()=>validarJerarquiaArea($db,$padre,null,'INACTIVO'),'Rechazar desactivar área con subáreas activas');
    $q->execute([$nombre.' inactiva','INACTIVO',null]); $inactiva=(int)$db->lastInsertId();
    rechazarSubarea(fn()=>validarJerarquiaArea($db,null,$inactiva,'ACTIVO'),'Rechazar subárea activa bajo área inactiva');
    rechazarSubarea(fn()=>validarJerarquiaArea($db,null,['x'],'ACTIVO'),'Rechazar padre malformado');
    $consulta=$db->prepare('SELECT nombre FROM areas_catalogo WHERE id_area=?'); $consulta->execute([$hija]);
    comprobarSubarea($consulta->fetchColumn()===$nombre.' → Soldadura','Mostrar ruta completa con caracteres correctos');
    $cat=$db->prepare('INSERT INTO categorias(nombre,descripcion,estado) VALUES (?, ?, "ACTIVO")'); $cat->execute([$nombre,'Prueba reversible']); $categoria=(int)$db->lastInsertId();
    $db->prepare('INSERT INTO productos(id_categoria,descripcion,id_area) VALUES (?,?,?)')->execute([$categoria,'Prueba subárea',$hija]);
    $f=filtrosInventario(['area'=>$padre,'categoria'=>$categoria]);
    comprobarSubarea(consultarInventario($db,$f)['total']===1,'Filtro de área principal incluye productos de sus subáreas');
    $f['area']=$hija;
    comprobarSubarea(consultarInventario($db,$f)['total']===1,'Filtro de subárea conserva coincidencia exacta');
    $f['area']=$otro;
    comprobarSubarea(consultarInventario($db,$f)['total']===0,'Filtro separa áreas principales');
    $db->prepare('UPDATE productos SET estado="INACTIVO" WHERE id_categoria=?')->execute([$categoria]);
    comprobarSubarea(consultarListadoBajas($db,filtrosBajas(['area'=>$padre,'categoria'=>$categoria]))['total']===1,'Filtro de bajas incluye subáreas');
} finally { $db->rollBack(); }
echo "Pruebas revertidas; sin registros de prueba persistentes.\n";
