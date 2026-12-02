<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../admin/cajas/servicio.php';
// Todas las escrituras se limitan a tablas temporales de esta conexión.
$db = require __DIR__.'/../config/conexion.php';
$db->exec('CREATE TEMPORARY TABLE areas (id_area INT PRIMARY KEY,nombre VARCHAR(80),estado VARCHAR(20),id_area_padre INT NULL)');
$db->exec("INSERT INTO areas VALUES (1,'Almacén 100%','ACTIVO',NULL),(2,'Inactiva','INACTIVO',NULL),(3,'Taller','ACTIVO',1),(4,'No disponible','ACTIVO',2)");
$ddl=str_replace('CREATE TABLE IF NOT EXISTS cajas', 'CREATE TEMPORARY TABLE cajas', file_get_contents(__DIR__ . '/crear_cajas.sql'));
$ddl=preg_replace('/,\s*CONSTRAINT fk_caja_area[^\n]+/','',$ddl);
$db->exec($ddl);
$db->exec('CREATE TEMPORARY TABLE usuarios (id_usuario INT PRIMARY KEY, nombre VARCHAR(80), apellido VARCHAR(80), rol VARCHAR(30), estado VARCHAR(20))');
$db->exec("INSERT INTO usuarios VALUES (1,'Admin','Prueba','ADMINISTRADOR','ACTIVO')");
$db->exec('CREATE TEMPORARY TABLE auditoria_eventos (id_administrador INT, administrador_nombre TEXT, modulo TEXT, accion TEXT, entidad TEXT, id_registro INT, datos_anteriores TEXT, datos_nuevos TEXT)');
function verificarCaja(bool $ok, string $mensaje): void { if (!$ok) throw new RuntimeException($mensaje); echo "OK: $mensaje\n"; }
$entrada=['descripcion'=>'Caja transmisión','id_area'=>'1','token_creacion'=>bin2hex(random_bytes(32))];
$caja=crearCaja($db,$entrada,1);
verificarCaja((bool)preg_match('/^CJ-\d{3,}$/',$caja['codigo']), 'Código generado');
verificarCaja(crearCaja($db,$entrada,1)['id_caja']===$caja['id_caja'], 'Reenvío sin duplicados');
verificarCaja((int)$db->query('SELECT COUNT(*) FROM auditoria_eventos')->fetchColumn()===1, 'Una auditoría por creación');
$evento=$db->query('SELECT * FROM auditoria_eventos')->fetch();
verificarCaja($evento['modulo']==='CAJAS' && !str_contains($evento['datos_nuevos'],'token_creacion'), 'Auditoría identificable y sin token');
foreach ([['descripcion'=>''],['id_area'=>[]],['id_area'=>'0'],['id_area'=>'999'],['id_area'=>'2'],['id_area'=>'4'],['token_creacion'=>'incorrecto'],['descripcion'=>str_repeat('a',256)]] as $cambio) {
    try { crearCaja($db,array_replace($entrada,['token_creacion'=>bin2hex(random_bytes(32))],$cambio),1); throw new RuntimeException('Entrada inválida aceptada'); } catch (DomainException $e) { echo "OK: Validación rechaza entrada inválida\n"; }
}
$total=(int)$db->query('SELECT COUNT(*) FROM cajas')->fetchColumn();
try { crearCaja($db,array_replace($entrada,['token_creacion'=>bin2hex(random_bytes(32))]),999); throw new RuntimeException('Administrador inválido aceptado'); } catch (DomainException $e) {}
verificarCaja(!$db->inTransaction() && $total===(int)$db->query('SELECT COUNT(*) FROM cajas')->fetchColumn(), 'Administrador inválido no deja registros');
verificarCaja(listarCajas($db,'100%',1)['total']===1 && listarCajas($db,'_',1)['total']===0,'Búsqueda literal de comodines');
verificarCaja(listarCajas($db,'',999)['pagina']===1,'Paginación acotada');
verificarCaja(count(areasDisponiblesCajas($db))===2,'Solo áreas activas con padre activo');
$edicion=['id_caja'=>$caja['id_caja'],'id_area'=>'3','descripcion'=>'Caja editada','revision'=>revisionCaja($caja)];
editarCaja($db,$edicion,1);
verificarCaja(listarCajas($db,'Taller',1)['cajas'][0]['ubicacion']==='Almacén 100% / Taller','Cambio de área y búsqueda por jerarquía');
verificarCaja(listarCajas($db,'Caja editada',1)['total']===1,'Edición guarda la descripción');
verificarCaja($db->query('SELECT codigo FROM cajas')->fetchColumn()===$caja['codigo'],'Edición conserva el código');
try { editarCaja($db,$edicion,1); throw new RuntimeException('Actualización obsoleta aceptada'); } catch (DomainException $e) {}
verificarCaja((int)$db->query('SELECT id_area FROM cajas')->fetchColumn()===3,'Cambio obsoleto no sobrescribe ubicación');
$actual=$db->query('SELECT * FROM cajas')->fetch();
$revision=revisionCaja($actual);
try { editarCaja($db,array_replace($edicion,['descripcion'=>'','revision'=>$revision]),1); throw new RuntimeException('Descripción vacía aceptada'); } catch (DomainException $e) {}
try { editarCaja($db,array_replace($edicion,['id_area'=>'2','revision'=>$revision]),1); throw new RuntimeException('Área inactiva aceptada'); } catch (DomainException $e) {}
verificarCaja(revisionCaja($db->query('SELECT * FROM cajas')->fetch())===$revision,'Edición inválida conserva datos originales');
$db->exec('DELETE FROM auditoria_eventos');
$db->exec('ALTER TABLE auditoria_eventos ADD CONSTRAINT fallo_prueba CHECK (id_administrador=999)');
try { editarCaja($db,array_replace($edicion,['descripcion'=>'No debe guardarse','revision'=>$revision]),1); throw new RuntimeException('Edición sin auditoría aceptada'); } catch (PDOException $e) {}
verificarCaja(revisionCaja($db->query('SELECT * FROM cajas')->fetch())===$revision,'Fallo de auditoría revierte la edición');
try { crearCaja($db,array_replace($entrada,['token_creacion'=>bin2hex(random_bytes(32))]),1); throw new RuntimeException('Auditoría fallida aceptada'); } catch (PDOException $e) {}
verificarCaja($total===(int)$db->query('SELECT COUNT(*) FROM cajas')->fetchColumn(), 'Fallo de auditoría revierte la caja');
