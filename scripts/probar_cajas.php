<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../admin/cajas/servicio.php';
// DSN explícito: solo admite la base aislada, nunca la base operativa.
$db = new PDO('mysql:host=127.0.0.1;port=3317;dbname=prueba_cajas;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$db->exec(str_replace('CREATE TABLE IF NOT EXISTS cajas', 'CREATE TEMPORARY TABLE cajas', file_get_contents(__DIR__ . '/crear_cajas.sql')));
$db->exec('CREATE TEMPORARY TABLE usuarios (id_usuario INT PRIMARY KEY, nombre VARCHAR(80), apellido VARCHAR(80), rol VARCHAR(30), estado VARCHAR(20))');
$db->exec("INSERT INTO usuarios VALUES (1,'Admin','Prueba','ADMINISTRADOR','ACTIVO')");
$db->exec('CREATE TEMPORARY TABLE auditoria_eventos (id_administrador INT, administrador_nombre TEXT, modulo TEXT, accion TEXT, entidad TEXT, id_registro INT, datos_anteriores TEXT, datos_nuevos TEXT)');
function verificarCaja(bool $ok, string $mensaje): void { if (!$ok) throw new RuntimeException($mensaje); echo "OK: $mensaje\n"; }
$entrada=['descripcion'=>'Caja transmisión','ubicacion'=>'Almacén 100%','token_creacion'=>bin2hex(random_bytes(32))];
$caja=crearCaja($db,$entrada,1);
verificarCaja((bool)preg_match('/^CJ-\d{3,}$/',$caja['codigo']), 'Código generado');
verificarCaja(crearCaja($db,$entrada,1)['id_caja']===$caja['id_caja'], 'Reenvío sin duplicados');
verificarCaja((int)$db->query('SELECT COUNT(*) FROM auditoria_eventos')->fetchColumn()===1, 'Una auditoría por creación');
$evento=$db->query('SELECT * FROM auditoria_eventos')->fetch();
verificarCaja($evento['modulo']==='CAJAS' && !str_contains($evento['datos_nuevos'],'token_creacion'), 'Auditoría identificable y sin token');
foreach ([['descripcion'=>''],['ubicacion'=>[]],['token_creacion'=>'incorrecto'],['descripcion'=>str_repeat('a',256)]] as $cambio) {
    try { crearCaja($db,array_replace($entrada,$cambio),1); throw new RuntimeException('Entrada inválida aceptada'); } catch (DomainException $e) { echo "OK: Validación rechaza entrada inválida\n"; }
}
$total=(int)$db->query('SELECT COUNT(*) FROM cajas')->fetchColumn();
try { crearCaja($db,array_replace($entrada,['token_creacion'=>bin2hex(random_bytes(32))]),999); throw new RuntimeException('Administrador inválido aceptado'); } catch (DomainException $e) {}
verificarCaja(!$db->inTransaction() && $total===(int)$db->query('SELECT COUNT(*) FROM cajas')->fetchColumn(), 'Administrador inválido no deja registros');
verificarCaja(listarCajas($db,'100%',1)['total']===1 && listarCajas($db,'_',1)['total']===0,'Búsqueda literal de comodines');
verificarCaja(listarCajas($db,'',999)['pagina']===1,'Paginación acotada');
$db->exec('DELETE FROM auditoria_eventos');
$db->exec('ALTER TABLE auditoria_eventos ADD CONSTRAINT fallo_prueba CHECK (id_administrador=999)');
try { crearCaja($db,array_replace($entrada,['token_creacion'=>bin2hex(random_bytes(32))]),1); throw new RuntimeException('Auditoría fallida aceptada'); } catch (PDOException $e) {}
verificarCaja($total===(int)$db->query('SELECT COUNT(*) FROM cajas')->fetchColumn(), 'Fallo de auditoría revierte la caja');
