<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../admin/cajas/contenido_servicio.php';
require_once __DIR__.'/../admin/inventario/servicio.php';
require_once __DIR__.'/../admin/productos/bajas/baja_servicio.php';
$db=require __DIR__.'/../config/conexion.php';
// Tablas temporales: ningún producto, caja o evento real se modifica.
foreach (['areas','categorias','usuarios','productos','producto_codigos','codigos_inventario','producto_asignaciones','cajas','caja_productos','auditoria_eventos','producto_atributo_valores','categoria_atributos','atributos','atributo_opciones','atributo_unidades'] as $tabla) {
    $ddl=$db->query("SHOW CREATE TABLE $tabla")->fetch(PDO::FETCH_NUM)[1];
    $ddl=str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl);
    $ddl=preg_replace('/^.*CONSTRAINT.*FOREIGN KEY.*\R/m','',$ddl);
    $ddl=preg_replace('/,\s*\)/',"\n)",$ddl);
    $db->exec($ddl);
}
$db->exec('CREATE TEMPORARY TABLE areas_catalogo (id_area INT PRIMARY KEY,nombre VARCHAR(80),estado VARCHAR(20))');
$db->exec("INSERT INTO areas(id_area,nombre,estado) VALUES (1,'Taller 100%','ACTIVO'),(2,'Cerrado','INACTIVO');
    INSERT INTO areas_catalogo VALUES (1,'Taller 100%','ACTIVO'),(2,'Cerrado','INACTIVO');
    INSERT INTO categorias(id_categoria,nombre,descripcion,prefijo_codigo,estado) VALUES (1,'Herramientas','Prueba','TEST','ACTIVO'),(2,'Inactiva','Prueba','INACT','INACTIVO');
    INSERT INTO usuarios(id_usuario,cedula,nombre,apellido,correo,id_area,rol,estado) VALUES (1,'99990001','Admin','Prueba',NULL,1,'ADMINISTRADOR','ACTIVO'),(2,'99990002','Persona','Prueba',NULL,1,'FUNCIONARIO','ACTIVO');
    INSERT INTO cajas(id_caja,codigo,descripcion,id_area,token_creacion) VALUES (1,'CJ-001','Primera',1,REPEAT('a',64)),(2,'CJ-002','Segunda',1,REPEAT('b',64)),(3,'CJ-003','Sin área',NULL,REPEAT('c',64));
    INSERT INTO productos(id_producto,id_categoria,descripcion,estado,disponible,id_area) VALUES
    (1,1,'Llave 100%','ACTIVO',1,1),(2,1,'Copa','ACTIVO',1,1),(3,1,'Asignado','ACTIVO',0,1),(4,1,'Baja','INACTIVO',0,1),(5,2,'Cat inactiva','ACTIVO',1,1),(6,1,'Area inactiva','ACTIVO',1,2),(7,1,'Disponible','ACTIVO',1,1),(8,1,'Sin código','ACTIVO',1,1);
    INSERT INTO producto_asignaciones(id_producto,id_usuario) VALUES (3,2)");
for ($id=1;$id<=7;++$id) {
    $db->prepare('INSERT INTO codigos_inventario(id_codigo,codigo,id_categoria) VALUES (?,?,?)')->execute([$id,'TEST-'.$id,$id===5?2:1]);
    $db->prepare('INSERT INTO producto_codigos(id_producto,id_codigo,id_categoria) VALUES (?,?,?)')->execute([$id,$id,$id===5?2:1]);
}
function comprobarContenido(bool $ok,string $texto): void { if (!$ok) throw new RuntimeException($texto); echo "OK: $texto\n"; }
function entradaContenido(array $ids,int $caja=1): array {
    return ['id_caja'=>$caja,'productos'=>$ids,'estado_fisico'=>array_fill_keys($ids,'BUENO'),'observaciones'=>array_fill_keys($ids,'Observación')];
}
function rechazarContenido(callable $fn,string $texto): void { try { $fn(); } catch (DomainException $e) { comprobarContenido(true,$texto); return; } throw new RuntimeException($texto); }
comprobarContenido(productosDisponiblesCaja($db,'',1)['total']===3,'Selector omite asignados, bajas, productos sin código y catálogos inactivos');
comprobarContenido(productosDisponiblesCaja($db,'100%',1)['total']===1 && productosDisponiblesCaja($db,'_',1)['total']===0,'Búsqueda literal de comodines');
$entrada=entradaContenido([1,2]); $entrada['estado_fisico'][2]='MAL_ESTADO';
comprobarContenido(agregarProductosCaja($db,$entrada,1)===2,'Ingreso múltiple completo');
comprobarContenido(contenidoCaja($db,1)['total']===2 && productosDisponiblesCaja($db,'',1)['total']===1,'Contenido y selector reflejan ingreso');
comprobarContenido((int)$db->query('SELECT SUM(disponible) FROM productos WHERE id_producto IN (1,2)')->fetchColumn()===0,'Productos en caja no disponibles individualmente');
comprobarContenido((int)$db->query('SELECT COUNT(*) FROM auditoria_eventos WHERE modulo="CAJAS" AND accion="ASIGNACION"')->fetchColumn()===2,'Auditoría individual por producto ingresado');
rechazarContenido(fn()=>agregarProductosCaja($db,$entrada,1),'Reenvío no duplica contenido');
rechazarContenido(fn()=>agregarProductosCaja($db,entradaContenido([1],2),1),'Producto no puede pertenecer a dos cajas');
rechazarContenido(fn()=>modificarAsignacionInventario($db,'asignar',1,2,1),'Asignación individual bloqueada para producto en caja');
$version=(int)$db->query('SELECT version FROM productos WHERE id_producto=1')->fetchColumn();
rechazarContenido(fn()=>darDeBajaProducto($db,1,$version,null,'Prueba',1),'Baja bloqueada para producto en caja');
foreach ([3,4,5,6,8] as $id) rechazarContenido(fn()=>agregarProductosCaja($db,entradaContenido([$id]),1),"Producto no apto $id rechazado");
rechazarContenido(fn()=>agregarProductosCaja($db,entradaContenido([7],3),1),'Caja sin área rechazada');
rechazarContenido(fn()=>agregarProductosCaja($db,entradaContenido([7],999),1),'Caja inexistente rechazada');
rechazarContenido(fn()=>agregarProductosCaja($db,entradaContenido([7,3]),1),'Lote con producto ocupado rechazado por completo');
comprobarContenido((int)$db->query('SELECT disponible FROM productos WHERE id_producto=7')->fetchColumn()===1,'Lote inválido no reserva productos');
$relacion=$db->query('SELECT id_caja_producto FROM caja_productos WHERE id_producto=1')->fetchColumn();
rechazarContenido(fn()=>retirarProductoCaja($db,['id_caja'=>2,'id_caja_producto'=>$relacion,'motivo'=>'Prueba'],1),'Retiro desde otra caja bloqueado');
rechazarContenido(fn()=>retirarProductoCaja($db,['id_caja'=>1,'id_caja_producto'=>$relacion,'motivo'=>' '],1),'Motivo de retiro obligatorio');
retirarProductoCaja($db,['id_caja'=>1,'id_caja_producto'=>$relacion,'motivo'=>'Regreso al almacén'],1);
comprobarContenido(contenidoCaja($db,1)['total']===1 && contenidoCaja($db,1,true)['total']===2,'Retiro conserva historial');
comprobarContenido((int)$db->query('SELECT disponible FROM productos WHERE id_producto=1')->fetchColumn()===1,'Retiro libera producto');
rechazarContenido(fn()=>retirarProductoCaja($db,['id_caja'=>1,'id_caja_producto'=>$relacion,'motivo'=>'Otro'],1),'Retiro repetido rechazado');
agregarProductosCaja($db,entradaContenido([1],2),1);
comprobarContenido(contenidoCaja($db,2)['total']===1,'Producto retirado puede agregarse a otra caja');
$db->exec('DELETE FROM auditoria_eventos');
$db->exec('ALTER TABLE auditoria_eventos ADD CONSTRAINT fallo_contenido CHECK (id_administrador=999)');
try { agregarProductosCaja($db,entradaContenido([7]),1); throw new RuntimeException('Ingreso sin auditoría aceptado'); } catch (PDOException $e) {}
comprobarContenido((int)$db->query('SELECT COUNT(*) FROM caja_productos WHERE id_producto=7')->fetchColumn()===0 && (int)$db->query('SELECT disponible FROM productos WHERE id_producto=7')->fetchColumn()===1,'Fallo de auditoría revierte ingreso y disponibilidad');
