<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$db=require __DIR__.'/../config/conexion.php';
$columnas=$db->query('SHOW COLUMNS FROM cajas')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('id_area',$columnas,true)) {
    $db->exec('ALTER TABLE cajas ADD COLUMN id_area INT NULL, MODIFY COLUMN ubicacion VARCHAR(255) NULL, ADD CONSTRAINT fk_caja_area FOREIGN KEY(id_area) REFERENCES areas(id_area) ON UPDATE CASCADE');
}
// Solo se convierten nombres exactos y no ambiguos. Los demás conservan su texto anterior.
$db->exec('UPDATE cajas c JOIN (SELECT nombre,MIN(id_area) AS id_area FROM areas GROUP BY nombre HAVING COUNT(*)=1) a ON a.nombre=TRIM(c.ubicacion) SET c.id_area=a.id_area WHERE c.id_area IS NULL');
echo 'Migración aplicada. Cajas pendientes de asociar a un área: ', $db->query('SELECT COUNT(*) FROM cajas WHERE id_area IS NULL')->fetchColumn(), PHP_EOL;
