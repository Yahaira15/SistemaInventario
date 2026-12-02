<?php
declare(strict_types=1);

// Importación CLI transaccional. Sin --ejecutar solo valida y muestra el plan.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../admin/codigos/servicio.php';
require_once __DIR__ . '/../admin/productos/guardar_atributos.php';
$opciones = getopt('', ['ejecutar', 'area:', 'cantidades:', 'respaldo:']);
$modo = $opciones['cantidades'] ?? 'filas';
if (!in_array($modo, ['filas', 'unidades'], true)) { throw new RuntimeException('Cantidades: filas o unidades.'); }
$archivo = __DIR__ . '/../excel_clasificado.md';
$categorias = [];
$registros = [];
$actual = null;
$prefijos = ['JCO', 'COP', 'RAC', 'LLA', 'BRI', 'DES', 'SUJ', 'REM', 'PER', 'GOL', 'COR', 'MOT', 'ELE', 'MED', 'ALM'];
foreach (file($archivo, FILE_IGNORE_NEW_LINES) as $linea) {
    if (preg_match('/^## (\d{2})\. (.+)$/u', $linea, $m)) {
        $actual = (int)$m[1];
        $categorias[$actual] = ['nombre' => $m[2], 'prefijo' => $prefijos[$actual - 1], 'atributos' => []];
        continue;
    }
    if ($actual === null || !str_starts_with($linea, '| ') || str_starts_with($linea, '| ---') || str_starts_with($linea, '| Descripción')) { continue; }
    $campos = array_map('trim', explode('|', trim($linea, '|')));
    if (count($campos) !== 7) { throw new RuntimeException('Fila Markdown inválida.'); }
    [$descripcion, $marca, $cantidad, $estado, $especificos, $observaciones, $alertas] = $campos;
    $valores = ['MARCA' => $marca, 'ESTADO FÍSICO DECLARADO' => $estado];
    if ($modo === 'filas' && $cantidad !== '—') { $valores['CANTIDAD DOCUMENTADA'] = $cantidad; }
    if ($observaciones !== '—') { $valores['OBSERVACIONES DE HERRAMIENTA'] = $observaciones; }
    if ($alertas !== '—') { $valores['ALERTAS DE REVISIÓN'] = $alertas; }
    if ($especificos !== '—') {
        foreach (explode('; ', $especificos) as $dato) {
            [$nombre, $valor] = explode(': ', $dato, 2);
            $valores[mb_strtoupper($nombre, 'UTF-8')] = $valor;
        }
    }
    if ($cantidad !== '—' && !preg_match('/^[1-9]\d*$/D', $cantidad)) { throw new RuntimeException('Cantidad inválida.'); }
    if ($modo === 'unidades' && $cantidad === '—') { throw new RuntimeException('Hay cantidades desconocidas: definirlas antes de expandir unidades.'); }
    foreach ($valores as $nombre => $valor) {
        if (mb_strlen($valor) > 255) { throw new RuntimeException("Valor demasiado largo: $nombre"); }
        $categorias[$actual]['atributos'][$nombre] = $nombre === 'CANTIDAD DOCUMENTADA' ? 'NUMERO' : 'TEXTO';
    }
    if (mb_strlen($descripcion) > 255) { throw new RuntimeException('Descripción demasiado larga.'); }
    $registros[] = ['categoria' => $actual, 'descripcion' => $descripcion, 'valores' => $valores, 'copias' => $modo === 'unidades' ? (int)$cantidad : 1];
}
if (count($categorias) !== 15 || count($registros) !== 280) { throw new RuntimeException('Fuente incompleta: se esperan 15 categorías y 280 filas.'); }
$plan = ['categorias' => count($categorias), 'filas' => count($registros), 'productos' => array_sum(array_column($registros, 'copias')), 'cantidades' => $modo];
if (!isset($opciones['ejecutar'])) { echo json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n"; exit; }
$area = filter_var($opciones['area'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$area) { throw new RuntimeException('Se requiere --area con el ID del área de carga.'); }
$respaldo = $opciones['respaldo'] ?? '';
if (!is_file($respaldo) || filesize($respaldo) < 1000) { throw new RuntimeException('Se requiere un respaldo previo válido.'); }
$db = require __DIR__ . '/../config/conexion.php';
$db->beginTransaction();
try {
    $q = $db->prepare('SELECT estado FROM areas WHERE id_area=? FOR UPDATE');
    $q->execute([$area]);
    if ($q->fetchColumn() !== 'ACTIVO') { throw new RuntimeException('Área inexistente o inactiva.'); }
    // Evita duplicar o mezclar una segunda importación en el catálogo inicial.
    if ((int)$db->query('SELECT COUNT(*) FROM categorias')->fetchColumn() !== 0 || (int)$db->query('SELECT COUNT(*) FROM productos')->fetchColumn() !== 0) {
        throw new RuntimeException('La carga inicial requiere categorías y productos vacíos. No se modificó el catálogo existente.');
    }
    $atributos = [];
    $relaciones = [];
    foreach ($categorias as $indice => &$categoria) {
        $q = $db->prepare('INSERT INTO categorias(nombre,descripcion,prefijo_codigo,estado) VALUES (?,?,?,"ACTIVO")');
        $q->execute([$categoria['nombre'], 'Herramientas: ' . $categoria['nombre'], $categoria['prefijo']]);
        $categoria['id'] = (int)$db->lastInsertId();
        $orden = 0;
        foreach ($categoria['atributos'] as $nombre => $tipo) {
            if (!isset($atributos[$nombre])) {
                $q = $db->prepare('SELECT id_atributo,tipo_dato,estado,longitud_maxima FROM atributos WHERE nombre=?');
                $q->execute([$nombre]);
                $encontrados = $q->fetchAll();
                if (count($encontrados) > 1) { throw new RuntimeException("Atributo ambiguo: $nombre"); }
                $existente = $encontrados[0] ?? null;
                if ($existente && ($existente['tipo_dato'] !== $tipo || $existente['estado'] !== 'ACTIVO')) { throw new RuntimeException("Atributo incompatible: $nombre"); }
                if ($existente) {
                    $atributos[$nombre] = (int)$existente['id_atributo'];
                } else {
                    $q = $db->prepare('INSERT INTO atributos(nombre,descripcion,tipo_dato,longitud_maxima,decimales,estado) VALUES (?,?,?,?,?,"ACTIVO")');
                    $q->execute([$nombre, 'Dato observado en excel_clasificado.md', $tipo, $tipo === 'TEXTO' ? 255 : null, $tipo === 'NUMERO' ? 0 : null]);
                    $atributos[$nombre] = (int)$db->lastInsertId();
                }
            }
            $q = $db->prepare('INSERT INTO categoria_atributos(id_categoria,id_atributo,requerido,orden_visual,estado) VALUES (?,?,0,?,"ACTIVO")');
            $q->execute([$categoria['id'], $atributos[$nombre], ++$orden]);
            $relaciones[$indice][$nombre] = (int)$db->lastInsertId();
        }
    }
    unset($categoria);
    $insertados = 0;
    foreach ($registros as $indice => $registro) {
        $idCategoria = $categorias[$registro['categoria']]['id'];
        for ($copia = 0; $copia < $registro['copias']; $copia++) {
            $codigo = generarCodigoInventario($db, $idCategoria);
            $q = $db->prepare('INSERT INTO productos(id_categoria,descripcion,id_area,estado,token_creacion) VALUES (?,?,?,"ACTIVO",?)');
            $q->execute([$idCategoria, $registro['descripcion'], $area, hash('sha256', 'excel-clasificado-v1:' . $indice . ':' . $copia)]);
            $id = (int)$db->lastInsertId();
            $q = $db->prepare('INSERT INTO producto_codigos(id_producto,id_codigo,id_categoria,origen) VALUES (?,?,?,"MIGRACION")');
            $q->execute([$id, $codigo['id_codigo'], $idCategoria]);
            $valores = [];
            foreach ($registro['valores'] as $nombre => $valor) { $valores[$relaciones[$registro['categoria']][$nombre]] = $valor; }
            guardarAtributosProducto($db, $id, $idCategoria, $valores);
            $insertados++;
        }
    }
    $codigos = (int)$db->query('SELECT COUNT(*) FROM producto_codigos WHERE fecha_fin IS NULL')->fetchColumn();
    if ($codigos !== $insertados || $insertados !== $plan['productos']) { throw new RuntimeException('No coincide el total de productos y códigos.'); }
    $invalidos = (int)$db->query('SELECT COUNT(*) FROM producto_atributo_valores v JOIN productos p USING(id_producto) JOIN categoria_atributos ca USING(id_categoria_atributo) WHERE p.id_categoria<>ca.id_categoria')->fetchColumn();
    if ($invalidos) { throw new RuntimeException('Atributos fuera de su categoría.'); }
    $db->commit();
    echo json_encode($plan + ['insertados' => $insertados, 'area' => $area, 'codigos_vigentes' => $codigos, 'sha256_fuente' => hash_file('sha256', $archivo)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
} catch (Throwable $e) {
    if ($db->inTransaction()) { $db->rollBack(); }
    throw $e;
}
