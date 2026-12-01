<?php
declare(strict_types=1);
require_once __DIR__ . '/../../auth/sesion.php';
require_once __DIR__ . '/../../auth/proteger.php';
require_once __DIR__ . '/servicio.php';
iniciarSesionSegura();
exigirAdministrador();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Método no permitido.'); }
$csrf = $_POST['csrf_token'] ?? null;
if (!is_string($csrf) || empty($_SESSION['csrf_cajas']) || !hash_equals($_SESSION['csrf_cajas'], $csrf)) {
    http_response_code(403); exit('Solicitud no válida.');
}
if (($_POST['accion'] ?? null) !== 'crear') { http_response_code(400); exit('Acción no válida.'); }
unset($_SESSION['caja_error'], $_SESSION['caja_exito']);
// Conserva los datos en caso de validación o fallo de conexión.
$_SESSION['caja_formulario'] = array_intersect_key($_POST, array_flip(['descripcion','ubicacion','token_creacion']));
try {
    $conexion = require __DIR__ . '/../../config/conexion.php';
    $caja = crearCaja($conexion, $_POST, (int)$_SESSION['administrador_id']);
    $_SESSION['caja_exito'] = 'Caja ' . $caja['codigo'] . ' registrada correctamente.';
    unset($_SESSION['caja_formulario']);
} catch (DomainException $e) {
    $_SESSION['caja_error'] = $e->getMessage();
} catch (Throwable $e) {
    error_log('Error al crear caja: ' . $e->getMessage());
    $_SESSION['caja_error'] = 'No fue posible crear la caja. Conservamos tus datos; intenta nuevamente.';
}
header('Location: /sistemaInventario/administracion/cajas' . (isset($_SESSION['caja_error']) ? '?crear=1' : ''));
exit;
