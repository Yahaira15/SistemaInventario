<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../admin/codigos/servicio.php';
require_once __DIR__ . '/../admin/productos/guardar_atributos.php';
$options = getopt('', ['ejecutar', 'respaldo:']);
$root = dirname(__DIR__);
$defs = [
    ['Juegos de copas','JCO'], ['Copas y puntas individuales','COP'],
    ['Raches y accesorios de accionamiento','RAC'], ['Llaves de ajuste','LLA'],
    ['Llaves Bristol y juegos de puntas','BRI'], ['Destornilladores','DES'],
    ['Sujeción y trabajo con cables','SUJ'], ['Remachado e inserción','REM'],
    ['Perforación, roscado y marcado','PER'], ['Golpe y latonería','GOL'],
    ['Corte','COR'], ['Herramientas motorizadas y térmicas','MOT'],
    ['Elevación','ELE'], ['Medición eléctrica','MED'], ['Almacenamiento','ALM'],
    ['Medición dimensional y mecánica','MDM'], ['Soldadura y oxicorte','SOL'],
    ['Iluminación de trabajo','ILU'], ['Protección y apoyo de taller','PRO'],
    ['Limpieza, lubricación y aire','LIM'], ['Desbaste y acabado manual','ACA'],
    ['Juegos y estuches multipropósito','KIT'], ['Diagnóstico automotriz','DIA'],
    ['Pintura y aplicación de recubrimientos','PIN'], ['Extensiones y accesorios eléctricos','EAC'],
    ['Extracción y montaje mecánico','EXT'], ['Instrumentos por verificar','VER'],
];
function categoriaExcel(string $d): int {
    $d = mb_strtoupper($d, 'UTF-8');
    $rules = [
        24 => '/AEROGRAFO|AREOGRAFO/u', 25 => '/^EXTENSION|^INSTALACION/u',
        26 => '/EXTRACTOR|DIVISOR UNIVERSAL/u', 27 => '/GLUCOMETRO|^PROBADOR$/u',
        17 => '/SOLDADURA|OXICORTE|AUTOGENA|ANTORCHA/u', 18 => '/LINTERNA/u',
        19 => '/RODILLERA|CAMILLA/u', 20 => '/PETROLIZADORA|MANGUERA|BOMBA EXTRACTORA/u',
        23 => '/CABLE ESCANER|PREZURIZADOR/u',
        16 => '/GALGAS|FLEXOMETRO|DECAMETRO|PIE DE REY|CALIBRADOR|MEDIDOR|ESCUADRA DE GRADOS|^ESCUADRA$|REGLETA|^NIVEL$|^TORQUE|TORCOMETRO|COMPAS|MICROMETRO|ALEXOMETRO|COMPARADOR|NIVELES/u',
        22 => '/^ESTUCHE/u',
        1 => '/^(JUEGO|JUEGON|CAJA COMPLETO).*?(COPAS?|COMPAS|CUADRATE|DADOS)/u',
        2 => '/^COPA|^CIOPA|^COPS|^TORX|^1 15\/16 CUADRANTE|^PUNTAS? (TOR|BRISTOL)/u',
        6 => '/DESTORN|DESTON|DESTRORN|DETORN|ESTORN|TATAMACO/u',
        5 => '/BRISTOL|BRISTROL|BRSITOL|^NAVAJA.*TOR|^JUEGO.*(PUNTAS|TOR)/u',
        4 => '/^LLAVE|^LKLAVE|^LLEVA|^LLVE|^LLAVA|^LAVE|^EXPANSIVA|^JUEGO.*LLAVE/u',
        3 => '/RACHE|RACHET|RECHE|EXTENSOR|EXTENSORES|EXXTENSOR|ESXTENSOR|ESTENSOR|ADAPTADOR|CONVERTIDOR|VOLVEDOR|VOVEDOR|^CUADRANTE|VERVIQUI|BERBIQUI|VILLAMARQUI|VILLAMARQUIN|BARBIQUI|VIRQUI|REDUCTOR|BORRACHO|BORRACHITO|ESCUALIZ|CORREDIZO|CORREDIZA|^L [0-9]|^GANCHO PITSBAL|^L DE|^L CUADRANTE|^PALANCA|^PITBAL|^PITBAR/u',
        7 => '/HOMBRESOLO|HOMBESOLO|ESCUADRA MAGNETICA|HOMBRE SOLO|ALICATE|LALICATE|PINZA|PRENSA|PONCHADORA|CIERRA ANILLOS|^IMAN/u',
        8 => '/REMACHADORA|INSERTADORA/u',
        9 => '/^BROCA|^MACHUELO|CENTRO PUNTA|SACABOCADOS|BROQUERO|JUEGO.*(MACHUELO|MAUCHUELO|MACHOS|MAHOS|HELICOLI)/u',
        10 => '/MARTILLO|MATILLO|MARTLLIO|MACETA|MASETA|^MACHO|LATONERIA|BOTADORES|SINCEL|CINCEL|PUNTERO/u',
        11 => '/BISTURI|CORTA ?FRIOS?|SEGUETA|TIJERAS?|MACHETE|PELAEMPAQUES/u',
        12 => '/TALADRO|PISTOLA|PSITOLA|CAUTIL|PULIDORA|POLICHADORA|LIJADORA|MAQUINA PAARA LIJAR|BRILLADORA|MOTOTUL|MOTORTUL/u',
        13 => '/^GATO|GARRUCHA/u', 14 => '/MILTIMETRO|MULTIMETRO/u',
        15 => '/CAJA (DE )?HERRAMIENTA|CAJON DE HERRAMIENTA|CARRO DE HERRAMIENTA/u',
        21 => '/^LIMA|JUEGO DE LIMAS|ESPATULA|GRATA/u',
    ];
    foreach ($rules as $category => $pattern) { if (preg_match($pattern, $d)) { return $category; } }
    throw new RuntimeException('Herramienta sin clasificar: ' . $d);
}
function atributosExcel(string $d): array {
    $d = mb_strtoupper($d, 'UTF-8');
    $attrs = [];
    foreach ([
        'MEDIDAS EXPLÍCITAS' => '/\d+(?:[.,]\d+)?\s*MM|(?:\d+\s*[- ]\s*)?\d+\s*\/\s*\d+|\d+\s*"|\d+\s*(?:PULGADAS|LIBRAS|TONELADAS|TON|METROS)\b/u',
        'FORMA/TAMAÑO DECLARADO' => '/\b(?:INALAMBRICO|NEUMATICA|HIDRAULICO|PEQUEÑOS?|MEDIANOS?|GRANDE|LARG[AO]S?|CORT[AO]S?|ALTA|BAJITA|MIXTA|CURVA|EXPANSIVA|ESTRIADA|MANUAL|EN T|NAVAJA|IMPACTO|DIGITAL|COMPLETO)\b/u',
        'PUNTA/PERFIL DECLARADO' => '/\b(?:BRISTOL|BRISTROL|BRSITOL|TORX|TOR|ESTRELLA|ESTRELA|PALA|BOLA|DE PUNTA)\b|\bT-?\d+\b/u',
    ] as $name => $pattern) {
        preg_match_all($pattern, $d, $matches);
        if ($matches[0]) { $attrs[$name] = implode(', ', array_unique($matches[0])); }
    }
    if (preg_match('/(?:CUADRANTE|CUDRANTE|CUDARANTE|CUADRATE|CUADRANTRE|CUADRABTE|CUADRNTE)\s*(?:DE\s*|POR\s*)?(1\/2|1\/4|3\/8|3\/4|1\s*"|MEDIA|CUARTO)/u', $d, $m)) { $attrs['CUADRANTE EXPLÍCITO'] = $m[1]; }
    if (preg_match('/(?:REFERENCIA|REFRENCIA|REF)\s*(\d+)/u', $d, $m) || preg_match('/(\d+)\s+REFERENCIA/u', $d, $m)) { $attrs['REFERENCIA'] = $m[1]; }
    if (preg_match('/(\d+)\s*PIEZAS/u', $d, $m)) { $attrs['PIEZAS DECLARADAS'] = $m[1]; }
    if (preg_match('/(?:CON 1 PILA|UNA SOLA PILA)/u', $d)) { $attrs['BATERÍAS DECLARADAS'] = '1'; }
    return $attrs;
}
$rows = [];
$block = '';
$role = '';
$occurrences = [];
$blocks = [];
$unclassified = [];
$initial = [];
$initialFile = $root . '/.local-backups/excel_clasificado_inicial.md';
if (!is_file($initialFile)) { throw new RuntimeException('Falta el informe de la carga inicial para detectar coincidencias.'); }
$initialIndex = 0;
foreach (file($initialFile, FILE_IGNORE_NEW_LINES) as $line) {
    if (!str_starts_with($line, '| ') || str_starts_with($line, '| ---') || str_starts_with($line, '| Descripción') || count(explode('|', $line)) !== 9) { continue; }
    $c = array_map('trim', explode('|', trim($line, '|')));
    $signature = hash('sha256', json_encode([$c[0], $c[1], $c[2] === '—' ? '' : $c[2], $c[3], $c[5] === '—' ? '' : $c[5]], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $initial[$signature][] = hash('sha256', 'excel-clasificado-v1:' . $initialIndex++ . ':0');
}
$initialOwner = false;
foreach (file($root . '/excel.md', FILE_IGNORE_NEW_LINES) as $line) {
    $cells = array_map('trim', explode("\t", $line));
    if (str_starts_with($line, 'HERRAMIENTA')) { $role = implode(' ', array_filter(array_slice($cells, 1))); }
    if (str_starts_with($line, 'A CARGO DE')) {
        // La identidad del formato solo participa en un hash interno para no duplicar cargas.
        $block = hash('sha256', $role . ':' . implode(':', array_slice($cells, 1)));
        $blocks[$block] = true;
        $initialOwner = in_array(end($cells), ['1073169972'], true);
        // Los formatos originales ya importados conservan su token inicial.
        foreach ($cells as $cell) { if ($cell === '1073169972') { $initialOwner = true; } }
    }
    if (!preg_match('/^\d+\t/u', $line)) { continue; }
    if ($block === '' || count($cells) < 5) { throw new RuntimeException('Fila sin formato o incompleta.'); }
    [, $description, $brand, $quantity, $condition] = $cells;
    $observations = implode(' ', array_filter(array_slice($cells, 5), static fn($v) => $v !== ''));
    if ($description === '') { throw new RuntimeException('Descripción vacía.'); }
    $fingerprint = hash('sha256', json_encode([$description,$brand,$quantity,$condition,$observations], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $key = $block . ':' . $fingerprint;
    $occurrence = $occurrences[$key] = ($occurrences[$key] ?? 0) + 1;
    $token = hash('sha256', 'excel-formatos-v2:' . $key . ':' . $occurrence);
    if ($initialOwner && !empty($initial[$fingerprint])) { $token = array_pop($initial[$fingerprint]); }
    $attrs = atributosExcel($description);
    $values = ['MARCA' => $brand, 'ESTADO FÍSICO DECLARADO' => $condition];
    $alerts = [];
    if (preg_match('/^[1-9]\d*$/D', $quantity)) { $values['CANTIDAD DOCUMENTADA'] = $quantity; }
    elseif (preg_match('/^\d+\s*METROS$/iu', $quantity)) {
        $values['LONGITUD DOCUMENTADA'] = $quantity;
        $alerts[] = 'Cantidad expresada en longitud; número de unidades no indicado';
    } elseif ($quantity === '') { $alerts[] = 'Cantidad no indicada'; }
    else { $values['CANTIDAD ORIGINAL SIN VALIDAR'] = $quantity; $alerts[] = 'Cantidad no numérica en el documento; validar'; }
    if ($observations !== '') { $values['OBSERVACIONES DE HERRAMIENTA'] = $observations; }
    if (preg_match('/^(OK|BUENO)$/u', $condition) && preg_match('/MAL ESTADO|FALTA|DESGASTAD|NO LA TIENE|NO LO TIENE|EXTRAVIAD|INCOMPLETO|IMCOMPLETO/iu', $observations . ' ' . $description)) { $alerts[] = 'Revisar estado frente a observaciones o descripción'; }
    if (preg_match('/CUADRANTE DE 172|CUADRANTE.*1\/3|1OMM|1O CUADRANTE|1\/14|1\/4M/u', $description)) { $alerts[] = 'Medida ambigua en el documento; validar'; }
    if (mb_strlen($description) > 255) {
        foreach (mb_str_split($description, 255, 'UTF-8') as $i => $part) { $values['DESCRIPCIÓN ORIGINAL PARTE ' . ($i + 1)] = $part; }
        $alerts[] = 'Descripción completa conservada en atributos por superar 255 caracteres';
    }
    if ($alerts) { $values['ALERTAS DE REVISIÓN'] = implode('; ', $alerts); }
    $values += $attrs;
    foreach ($values as $name => $value) { if (mb_strlen($value) > 255) { throw new RuntimeException('Atributo demasiado largo: ' . $name); } }
    try { $category = categoriaExcel($description); }
    catch (RuntimeException $e) { $unclassified[$description] = true; continue; }
    if ($category === 27) { $values['ALERTAS DE REVISIÓN'] = 'Confirmar tipo y función del instrumento antes de reclasificar'; }
    $rows[] = ['category' => $category, 'description' => $description, 'brand' => $brand, 'quantity' => $quantity, 'condition' => $condition, 'observations' => $observations, 'attrs' => $attrs, 'values' => $values, 'token' => $token];
}
if ($unclassified) { throw new RuntimeException("Herramientas sin clasificar:\n" . implode("\n", array_keys($unclassified))); }
if (!$rows) { throw new RuntimeException('No hay registros.'); }
$db = require $root . '/config/conexion.php';
$existing = $db->query('SELECT token_creacion, id_producto FROM productos WHERE token_creacion IS NOT NULL')->fetchAll(PDO::FETCH_KEY_PAIR);
$pending = array_values(array_filter($rows, static fn($r) => !isset($existing[$r['token']])));
$plan = ['formatos' => count($blocks), 'registros_fuente' => count($rows), 'ya_importados_de_esta_fuente' => count($rows) - count($pending), 'por_insertar' => count($pending)];
if (!isset($options['ejecutar'])) { echo json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n"; exit; }
$backup = $options['respaldo'] ?? '';
if (!is_file($backup) || filesize($backup) < 1000) { throw new RuntimeException('Se requiere respaldo previo.'); }
$db->beginTransaction();
try {
    $q = $db->query('SELECT estado FROM areas WHERE id_area=17 FOR UPDATE');
    if ($q->fetchColumn() !== 'ACTIVO') { throw new RuntimeException('Mantenimiento no está activo.'); }
    $before = (int)$db->query('SELECT COUNT(*) FROM productos')->fetchColumn();
    $categories = [];
    $relations = [];
    $attributes = [];
    $createdCategories = 0;
    foreach ($pending as $row) {
        $index = $row['category'];
        if (!isset($categories[$index])) {
            [$name,$prefix] = $defs[$index - 1];
            $q = $db->prepare('SELECT id_categoria,estado,prefijo_codigo FROM categorias WHERE nombre=? FOR UPDATE');
            $q->execute([$name]);
            $cat = $q->fetch();
            if (!$cat) {
                $q = $db->prepare('INSERT INTO categorias(nombre,descripcion,prefijo_codigo,estado) VALUES (?,?,?,"ACTIVO")');
                $q->execute([$name, 'Herramientas: ' . $name, $prefix]);
                $cat = ['id_categoria' => (int)$db->lastInsertId(), 'estado' => 'ACTIVO', 'prefijo_codigo' => $prefix];
                $createdCategories++;
            }
            if ($cat['estado'] !== 'ACTIVO' || $cat['prefijo_codigo'] !== $prefix) { throw new RuntimeException('Categoría incompatible: ' . $name); }
            $categories[$index] = (int)$cat['id_categoria'];
        }
        foreach ($row['values'] as $name => $value) {
            if (isset($relations[$index][$name])) { continue; }
            $type = $name === 'CANTIDAD DOCUMENTADA' ? 'NUMERO' : 'TEXTO';
            if (!isset($attributes[$name])) {
                $q = $db->prepare('SELECT id_atributo,tipo_dato,estado FROM atributos WHERE nombre=?');
                $q->execute([$name]);
                $matches = $q->fetchAll();
                if (count($matches) > 1) { throw new RuntimeException('Atributo ambiguo: ' . $name); }
                $a = $matches[0] ?? null;
                if ($a && ($a['tipo_dato'] !== $type || $a['estado'] !== 'ACTIVO')) { throw new RuntimeException('Atributo incompatible: ' . $name); }
                if (!$a) {
                    $q = $db->prepare('INSERT INTO atributos(nombre,descripcion,tipo_dato,longitud_maxima,decimales,estado) VALUES (?,?,?,?,?,"ACTIVO")');
                    $q->execute([$name, 'Dato observado en los formatos de excel.md', $type, $type === 'TEXTO' ? 255 : null, $type === 'NUMERO' ? 0 : null]);
                    $a = ['id_atributo' => (int)$db->lastInsertId()];
                }
                $attributes[$name] = (int)$a['id_atributo'];
            }
            $q = $db->prepare('SELECT id_categoria_atributo,estado FROM categoria_atributos WHERE id_categoria=? AND id_atributo=?');
            $q->execute([$categories[$index], $attributes[$name]]);
            $relation = $q->fetch();
            if (!$relation) {
                $q = $db->prepare('SELECT COALESCE(MAX(orden_visual),0)+1 FROM categoria_atributos WHERE id_categoria=?');
                $q->execute([$categories[$index]]);
                $order = (int)$q->fetchColumn();
                $q = $db->prepare('INSERT INTO categoria_atributos(id_categoria,id_atributo,requerido,orden_visual,estado) VALUES (?,?,0,?,"ACTIVO")');
                $q->execute([$categories[$index], $attributes[$name], $order]);
                $relation = ['id_categoria_atributo' => (int)$db->lastInsertId(), 'estado' => 'ACTIVO'];
            }
            if ($relation['estado'] !== 'ACTIVO') { throw new RuntimeException('Relación de atributo inactiva.'); }
            $relations[$index][$name] = (int)$relation['id_categoria_atributo'];
        }
    }
    foreach ($pending as $row) {
        $cat = $categories[$row['category']];
        $code = generarCodigoInventario($db, $cat);
        $q = $db->prepare('INSERT INTO productos(id_categoria,descripcion,id_area,estado,token_creacion) VALUES (?,?,17,"ACTIVO",?)');
        $q->execute([$cat, mb_substr($row['description'], 0, 255), $row['token']]);
        $id = (int)$db->lastInsertId();
        $q = $db->prepare('INSERT INTO producto_codigos(id_producto,id_codigo,id_categoria,origen) VALUES (?,?,?,"MIGRACION")');
        $q->execute([$id, $code['id_codigo'], $cat]);
        $values = [];
        foreach ($row['values'] as $name => $value) { $values[$relations[$row['category']][$name]] = $value; }
        guardarAtributosProducto($db, $id, $cat, $values);
    }
    $after = (int)$db->query('SELECT COUNT(*) FROM productos')->fetchColumn();
    if ($after !== $before + count($pending)) { throw new RuntimeException('Conteo final incorrecto.'); }
    $bad = (int)$db->query('SELECT COUNT(*) FROM productos p LEFT JOIN producto_codigos pc ON pc.producto_vigente=p.id_producto WHERE pc.id_codigo IS NULL')->fetchColumn();
    $bad += (int)$db->query('SELECT COUNT(*) FROM producto_atributo_valores v JOIN productos p USING(id_producto) JOIN categoria_atributos ca USING(id_categoria_atributo) WHERE p.id_categoria<>ca.id_categoria')->fetchColumn();
    if ($bad) { throw new RuntimeException('Falló la integridad de códigos o atributos.'); }
    $db->commit();
    $result = $plan + ['categorias_creadas' => $createdCategories, 'productos_totales' => $after, 'area' => 17, 'sha256_fuente' => hash_file('sha256', $root . '/excel.md')];
    file_put_contents($root . '/.local-backups/resultado_ampliar_excel.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
} catch (Throwable $e) {
    if ($db->inTransaction()) { $db->rollBack(); }
    throw $e;
}
// Reconstruye el consolidado desde la base de datos, incluyendo formatos ya retirados del archivo.
$grouped = [];
$escape = static fn(string $s): string => str_replace('|', '\|', $s === '' ? '—' : $s);
$allValues = [];
$q = $db->query('SELECT v.id_producto,a.nombre,v.valor_texto,v.valor_numero FROM producto_atributo_valores v JOIN categoria_atributos ca USING(id_categoria_atributo) JOIN atributos a USING(id_atributo) ORDER BY v.id_producto,ca.orden_visual');
foreach ($q as $v) { $allValues[$v['id_producto']][$v['nombre']] = (string)($v['valor_texto'] ?? rtrim(rtrim((string)$v['valor_numero'], '0'), '.')); }
$products = $db->query('SELECT p.id_producto,p.descripcion,c.nombre categoria FROM productos p JOIN categorias c USING(id_categoria) ORDER BY p.id_producto')->fetchAll();
$names = array_column($defs, 0);
foreach ($products as $product) {
    $index = array_search($product['categoria'], $names, true);
    if ($index === false) { throw new RuntimeException('Categoría desconocida al generar el informe.'); }
    $values = $allValues[$product['id_producto']] ?? [];
    $description = $product['descripcion'];
    if (isset($values['DESCRIPCIÓN ORIGINAL PARTE 1'])) {
        $description = '';
        for ($i = 1; isset($values['DESCRIPCIÓN ORIGINAL PARTE ' . $i]); $i++) { $description .= $values['DESCRIPCIÓN ORIGINAL PARTE ' . $i]; }
    }
    $specific = [];
    foreach ($values as $name => $value) {
        if (!in_array($name, ['MARCA','CANTIDAD DOCUMENTADA','ESTADO FÍSICO DECLARADO','OBSERVACIONES DE HERRAMIENTA','ALERTAS DE REVISIÓN'], true) && !str_starts_with($name, 'DESCRIPCIÓN ORIGINAL PARTE ')) { $specific[] = $name . ': ' . $value; }
    }
    $cells = [$description,$values['MARCA'] ?? '',$values['CANTIDAD DOCUMENTADA'] ?? $values['LONGITUD DOCUMENTADA'] ?? $values['CANTIDAD ORIGINAL SIN VALIDAR'] ?? '',$values['ESTADO FÍSICO DECLARADO'] ?? '',implode('; ', $specific),$values['OBSERVACIONES DE HERRAMIENTA'] ?? '',$values['ALERTAS DE REVISIÓN'] ?? ''];
    $grouped[$index + 1][] = '| ' . implode(' | ', array_map($escape, $cells)) . ' |';
}
ksort($grouped);
$out = ['# Herramientas clasificadas y atributos observados', '', 'Consolidado de ' . count($products) . ' productos importados, incluidas las cargas anteriores. Un producto por fila, en Mantenimiento, con código propio por categoría. Los juegos permanecen como un producto. No se incluyen responsables ni números originales.', '', 'Se conservan marca, cantidad documentada, estado físico, observaciones y atributos específicos cuando están indicados. Las cantidades en metros se guardan como longitud documentada; no se convierten en número de unidades. Las medidas y cantidades ambiguas se conservan con alertas, sin corregirlas por suposición. Los registros semejantes de distintos formatos se mantienen como herramientas distintas.', '', 'Las descripciones que superan el límite del sistema se conservan completas en atributos por partes. Las herramientas con daños mantienen su estado físico documentado y sus alertas; ACTIVO indica su registro en el inventario, no su condición física.', '', '## Resumen por categoría', '', '| Categoría | Registros |', '| --- | ---: |'];
foreach ($grouped as $index => $items) { $out[] = '| ' . $defs[$index - 1][0] . ' | ' . count($items) . ' |'; }
foreach ($grouped as $index => $items) {
    array_push($out, '', '## ' . sprintf('%02d', $index) . '. ' . $defs[$index - 1][0], '', '| Descripción original | Marca | Cantidad | Estado declarado | Atributos observados | Observaciones originales | Alertas |', '| --- | --- | ---: | --- | --- | --- | --- |', ...$items);
}
file_put_contents($root . '/excel_clasificado.md', implode("\n", $out) . "\n");
