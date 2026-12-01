<?php
declare(strict_types=1);
require_once __DIR__ . '/../auditoria/cambios.php';
require_once __DIR__ . '/../../auth/busqueda.php';

function validarCaja(array $entrada): array
{
    $datos = [];
    foreach (['descripcion' => 'Descripción', 'ubicacion' => 'Ubicación'] as $campo => $etiqueta) {
        if (!is_string($entrada[$campo] ?? null)) throw new DomainException("$etiqueta: ingresa un texto válido.");
        $valor = trim($entrada[$campo]);
        if ($valor === '' || mb_strlen($valor) > 255) throw new DomainException("$etiqueta: ingresa entre 1 y 255 caracteres.");
        $datos[$campo] = $valor;
    }
    $token = $entrada['token_creacion'] ?? null;
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) throw new DomainException('Abre un formulario nuevo para crear la caja.');
    return $datos + ['token_creacion' => $token];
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
        $db->prepare('INSERT INTO cajas(descripcion,ubicacion,token_creacion) VALUES (:descripcion,:ubicacion,:token_creacion)')->execute($datos);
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
    $where = $buscar === '' ? '' : ' WHERE codigo LIKE ? ESCAPE "!" OR descripcion LIKE ? ESCAPE "!" OR ubicacion LIKE ? ESCAPE "!"';
    $q = $db->prepare('SELECT COUNT(*) FROM cajas' . $where); $q->execute($parametros);
    $total = (int)$q->fetchColumn(); $paginas = max(1, (int)ceil($total / 15));
    $pagina = max(1, min($paginas, $pagina)); $offset = ($pagina - 1) * 15;
    $q = $db->prepare('SELECT id_caja,codigo,descripcion,ubicacion,fecha_creacion FROM cajas' . $where . ' ORDER BY id_caja DESC LIMIT 15 OFFSET ' . $offset);
    $q->execute($parametros);
    return ['cajas'=>$q->fetchAll(), 'total'=>$total, 'pagina'=>$pagina, 'paginas'=>$paginas];
}
