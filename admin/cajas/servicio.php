<?php
declare(strict_types=1);
require_once __DIR__ . '/../auditoria/cambios.php';
require_once __DIR__ . '/../../auth/busqueda.php';

function validarCaja(array $entrada, bool $creacion = true): array
{
    $datos = [];
    foreach (['descripcion' => 'Descripción'] as $campo => $etiqueta) {
        if (!is_string($entrada[$campo] ?? null)) throw new DomainException("$etiqueta: ingresa un texto válido.");
        $valor = trim($entrada[$campo]);
        if ($valor === '' || mb_strlen($valor) > 255) throw new DomainException("$etiqueta: ingresa entre 1 y 255 caracteres.");
        $datos[$campo] = $valor;
    }
    $datos['id_area'] = validarIdAreaCaja($entrada['id_area'] ?? null);
    if (!$creacion) return $datos;
    $token = $entrada['token_creacion'] ?? null;
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) throw new DomainException('Abre un formulario nuevo para crear la caja.');
    return $datos + ['token_creacion' => $token];
}

function validarIdAreaCaja(mixed $valor): int
{
    if ((!is_int($valor) && !is_string($valor)) || !($id = filter_var($valor, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]))) {
        throw new DomainException('Ubicación: selecciona un área válida.');
    }
    return $id;
}

function areasDisponiblesCajas(PDO $db): array
{
    return $db->query('SELECT a.id_area, CASE WHEN padre.id_area IS NULL THEN a.nombre ELSE CONCAT(padre.nombre," / ",a.nombre) END AS nombre
        FROM areas a LEFT JOIN areas padre ON padre.id_area=a.id_area_padre
        WHERE a.estado="ACTIVO" AND (padre.id_area IS NULL OR padre.estado="ACTIVO") ORDER BY nombre,a.id_area')->fetchAll();
}

function exigirAreaCaja(PDO $db, int $id): void
{
    $q=$db->prepare('SELECT a.estado, padre.estado AS estado_padre FROM areas a LEFT JOIN areas padre ON padre.id_area=a.id_area_padre WHERE a.id_area=? FOR UPDATE');
    $q->execute([$id]); $area=$q->fetch();
    if (!$area || $area['estado']!=='ACTIVO' || ($area['estado_padre']!==null && $area['estado_padre']!=='ACTIVO')) {
        throw new DomainException('Ubicación: selecciona un área activa.');
    }
}

function revisionCaja(array $caja): string
{
    return hash('sha256',json_encode([(string)$caja['codigo'],(string)$caja['descripcion'],(int)$caja['id_area'],$caja['ubicacion']],JSON_THROW_ON_ERROR));
}

function editarCaja(PDO $db, array $entrada, int $administrador): void
{
    $id=validarIdAreaCaja($entrada['id_caja']??null);
    $datos=validarCaja($entrada,false);
    $revision=$entrada['revision']??null;
    if (!is_string($revision) || !preg_match('/^[a-f0-9]{64}$/D',$revision)) throw new DomainException('Recarga el listado antes de editar la caja.');
    $db->beginTransaction();
    try {
        $antes=consultarRegistroAuditoria($db,'cajas',$id);
        if (!hash_equals(revisionCaja($antes),$revision)) throw new DomainException('Otro administrador modificó esta caja. Conservamos tus datos; recarga el listado antes de volver a editar.');
        if ((int)$antes['id_area']!==$datos['id_area']) exigirAreaCaja($db,$datos['id_area']);
        $db->prepare('UPDATE cajas SET descripcion=?,id_area=?,ubicacion=NULL WHERE id_caja=?')->execute([$datos['descripcion'],$datos['id_area'],$id]);
        registrarCambioAuditoria($db,$administrador,'cajas',$id,$antes);
        $db->commit();
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}

/** Código e historial se confirman juntos. Reenviar el formulario no crea otra caja. */
function crearCaja(PDO $db, array $entrada, int $administrador): array
{
    $datos = validarCaja($entrada);
    $db->beginTransaction();
    try {
        // Serializa las solicitudes de este administrador, incluidas las repetidas.
        $q = $db->prepare('SELECT id_usuario FROM usuarios WHERE id_usuario=? AND rol="ADMINISTRADOR" AND estado="ACTIVO" FOR UPDATE');
        $q->execute([$administrador]);
        if (!$q->fetchColumn()) throw new DomainException('El administrador no está habilitado.');
        $q = $db->prepare('SELECT * FROM cajas WHERE token_creacion=?');
        $q->execute([$datos['token_creacion']]);
        $existente = $q->fetch();
        if ($existente) { $db->commit(); return $existente; }
        exigirAreaCaja($db,$datos['id_area']);
        $db->prepare('INSERT INTO cajas(descripcion,id_area,token_creacion) VALUES (:descripcion,:id_area,:token_creacion)')->execute($datos);
        $id = (int)$db->lastInsertId();
        $codigo = 'CJ-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
        $db->prepare('UPDATE cajas SET codigo=? WHERE id_caja=?')->execute([$codigo, $id]);
        registrarCambioAuditoria($db, $administrador, 'cajas', $id, null);
        $q = $db->prepare('SELECT * FROM cajas WHERE id_caja=?');
        $q->execute([$id]); $caja = $q->fetch();
        $db->commit();
        return $caja;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        // La restricción única protege también frente a solicitudes de otros administradores.
        if ($e instanceof PDOException && (int)($e->errorInfo[1] ?? 0) === 1062) {
            $q = $db->prepare('SELECT * FROM cajas WHERE token_creacion=?');
            $q->execute([$datos['token_creacion']]);
            if ($caja = $q->fetch()) return $caja;
        }
        throw $e;
    }
}

function listarCajas(PDO $db, string $buscar, int $pagina): array
{
    $buscar = mb_substr(trim($buscar), 0, 100);
    $parametros = $buscar === '' ? [] : array_fill(0, 3, patronBusqueda($buscar));
    $desde=' FROM cajas c LEFT JOIN areas a ON a.id_area=c.id_area LEFT JOIN areas padre ON padre.id_area=a.id_area_padre';
    $ubicacion='COALESCE(CASE WHEN padre.id_area IS NULL THEN a.nombre ELSE CONCAT(padre.nombre," / ",a.nombre) END,c.ubicacion,"Sin área")';
    $where = $buscar === '' ? '' : ' WHERE c.codigo LIKE ? ESCAPE "!" OR c.descripcion LIKE ? ESCAPE "!" OR '.$ubicacion.' LIKE ? ESCAPE "!"';
    $q = $db->prepare('SELECT COUNT(*)' . $desde . $where); $q->execute($parametros);
    $total = (int)$q->fetchColumn(); $paginas = max(1, (int)ceil($total / 15));
    $pagina = max(1, min($paginas, $pagina)); $offset = ($pagina - 1) * 15;
    $q = $db->prepare('SELECT c.id_caja,c.codigo,c.descripcion,c.id_area,'.$ubicacion.' AS ubicacion,c.fecha_creacion'.$desde . $where . ' ORDER BY c.id_caja DESC LIMIT 15 OFFSET ' . $offset);
    $q->execute($parametros);
    return ['cajas'=>$q->fetchAll(), 'total'=>$total, 'pagina'=>$pagina, 'paginas'=>$paginas];
}
