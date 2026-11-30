<?php

declare(strict_types=1);
require_once __DIR__ . '/../auditoria/cambios.php';
require_once __DIR__ . '/servicio.php';

// Inicia la sesión y restringe este procesador a administradores autenticados.
require_once __DIR__ . '/../../auth/sesion.php';
require_once __DIR__ . '/../../auth/proteger.php';
require_once __DIR__ . '/../inventario/desactivacion.php';

iniciarSesionSegura();
exigirAdministrador();
require_once __DIR__ . '/../../auth/formularios.php';
unset($_SESSION['mensajeError'], $_SESSION['mensajeExito']);

const RUTA_AREAS = '/sistemaInventario/administracion/areas';

function volverAAreas(): never
{
    $contexto = ($_POST['accion'] ?? '') === 'crear' && !empty($_SESSION['mensajeExito'])
        ? ['crear' => 1] : [];
    header('Location: ' . urlRetornoFormulario('areas', RUTA_AREAS, $contexto));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

$csrfToken = textoEntrada($_POST, 'csrf_token');

if (empty($_SESSION['csrf_areas']) || !hash_equals($_SESSION['csrf_areas'], $csrfToken)) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

// Limita la solicitud a las acciones conocidas por este procesador.
$accion = textoEntrada($_POST, 'accion');


if (!in_array($accion, ['crear', 'actualizar', 'cambiar_estado'], true)) {
    http_response_code(400);
    exit('Acción no válida.');
}

$conexion = require __DIR__ . '/../../config/conexion.php';

/*
    CREACIÓN Y ACTUALIZACIÓN
    Estas acciones comparten la recepción y validación de los datos.
*/
if ($accion === 'crear' || $accion === 'actualizar') {
    try {
        $idArea = $accion === 'actualizar' ? filter_input(INPUT_POST, 'id_area', FILTER_VALIDATE_INT) : null;
        if ($accion === 'actualizar' && (!$idArea || $idArea < 1)) throw new DomainException('Área no válida.');
        $conexion->beginTransaction();
        guardarGrupoAreas($conexion, $idArea, $_POST, (int) $_SESSION['administrador_id']);
        $conexion->commit();
        $_SESSION['mensajeExito'] = 'Área principal y subáreas guardadas correctamente.';
    } catch (Throwable $error) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        if ($error instanceof DomainException) $_SESSION['mensajeError'] = $error->getMessage();
        elseif ($error->getCode() === '23000') $_SESSION['mensajeError'] = 'Los nombres no pueden repetirse dentro de la misma área.';
        else {
            error_log('Error al guardar el grupo de áreas: ' . $error->getMessage());
            $_SESSION['mensajeError'] = 'No fue posible guardar el área y sus subáreas.';
        }
    }
    volverAAreas();
}
$idArea = filter_input(INPUT_POST, 'id_area', FILTER_VALIDATE_INT);
$estado = textoEntrada($_POST, 'estado');
if (!$idArea || !in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
    $_SESSION['mensajeError'] = 'No fue posible cambiar el estado.';
    volverAAreas();
}

try {
    $conexion->beginTransaction();
    $conexion->query('SELECT id_area FROM areas ORDER BY id_area FOR UPDATE')->fetchAll();
    $qPadre = $conexion->prepare('SELECT id_area_padre FROM areas WHERE id_area=?');
    $qPadre->execute([$idArea]);
    validarJerarquiaArea($conexion, $idArea, $qPadre->fetchColumn() ?: null, $estado);
    $antesAuditoria = consultarRegistroAuditoria($conexion, 'areas', $idArea ?: null);

    $buscarArea = $conexion->prepare(
        'SELECT estado
         FROM areas
         WHERE id_area = :id_area
         LIMIT 1
         FOR UPDATE'
    );
    $buscarArea->execute(['id_area' => $idArea]);
    $estadoActual = $buscarArea->fetchColumn();

    if ($estadoActual === false) {
        throw new RuntimeException('El área no existe.');
    }

    if ($estadoActual === $estado) {
        throw new DomainException('El área ya tenía el estado seleccionado.');
    }

    if ($estado === 'INACTIVO') {
        exigirCatalogoSinAsignaciones($conexion, 'area', $idArea);
        $contarUsuarios = $conexion->prepare(
            'SELECT COUNT(*)
             FROM usuarios
             WHERE id_area = :id_area'
        );
        $contarUsuarios->execute(['id_area' => $idArea]);
        $totalUsuariosAsociados = (int) $contarUsuarios->fetchColumn();

        if ($totalUsuariosAsociados > 0) {
            throw new DomainException(
                'No puedes desactivar esta área porque tiene '
                . $totalUsuariosAsociados
                . ($totalUsuariosAsociados === 1
                    ? ' usuario asociado. Reasígnalo primero.'
                    : ' usuarios asociados. Reasígnalos primero.')
            );
        }
    }

    $actualizar = $conexion->prepare(
        'UPDATE areas
         SET estado = :estado
         WHERE id_area = :id_area'
    );
    $actualizar->execute([
        'estado' => $estado,
        'id_area' => $idArea,
    ]);

    registrarCambioAuditoria($conexion, (int) $_SESSION['administrador_id'], 'areas', (int) $idArea, $antesAuditoria);
    $conexion->commit();
    $_SESSION['mensajeExito'] = 'Estado actualizado correctamente.';
} catch (DomainException | RuntimeException $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    $_SESSION['mensajeError'] = $error->getMessage();
} catch (Throwable $error) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    error_log('Error al cambiar el estado del área: ' . $error->getMessage());
    $_SESSION['mensajeError'] = 'No fue posible cambiar el estado.';
}

volverAAreas();
