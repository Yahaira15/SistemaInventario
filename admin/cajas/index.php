<?php
declare(strict_types=1);
require_once __DIR__ . '/../../auth/sesion.php';
require_once __DIR__ . '/../../auth/proteger.php';
require_once __DIR__ . '/servicio.php';
iniciarSesionSegura();
exigirAdministrador();
$conexion = require __DIR__ . '/../../config/conexion.php';
$_SESSION['csrf_cajas'] ??= bin2hex(random_bytes(32));
$error = $_SESSION['caja_error'] ?? ''; $exito = $_SESSION['caja_exito'] ?? '';
$datos = $_SESSION['caja_formulario'] ?? [];
unset($_SESSION['caja_error'], $_SESSION['caja_exito'], $_SESSION['caja_formulario']);
if (!is_string($datos['token_creacion'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $datos['token_creacion'])) $datos['token_creacion'] = bin2hex(random_bytes(32));
$buscar = is_string($_GET['buscar'] ?? null) ? mb_substr(trim($_GET['buscar']), 0, 100) : '';
$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1;
$listado = listarCajas($conexion, $buscar, $pagina);
$seccionActiva = 'cajas';
function escaparCaja(mixed $v): string { return htmlspecialchars(is_scalar($v) ? (string)$v : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cajas de herramientas | Sistema de Inventario</title>
    <link rel="stylesheet" href="/sistemaInventario/admin/styles.css">
    <link rel="stylesheet" href="/sistemaInventario/admin/css/crud.css">
    <link rel="stylesheet" href="/sistemaInventario/admin/cajas/cajas.css">
</head>
<body><div class="estructura-admin">
<?php require __DIR__ . '/../menu_lateral.php'; ?>
<div class="area-principal">
    <section class="encabezado-modulo"><h1>Cajas de herramientas</h1><?php require __DIR__ . '/../usuario_encabezado.php'; ?></section>
    <main class="contenido-crud">
        <?php if ($error): ?><div class="alerta error" role="alert"><?= escaparCaja($error) ?></div><?php endif; ?>
        <?php if ($exito): ?><div class="alerta exito" role="status"><?= escaparCaja($exito) ?></div><?php endif; ?>
        <details class="tarjeta crear-caja" <?= $error || isset($_GET['crear']) ? 'open' : '' ?>>
            <summary>Crear caja</summary>
            <p>Registra una caja vacía. El código se genera automáticamente y la caja queda sin asignar.</p>
            <form class="formulario-crud" action="/sistemaInventario/administracion/cajas/procesar" method="post">
                <input type="hidden" name="csrf_token" value="<?= escaparCaja($_SESSION['csrf_cajas']) ?>">
                <input type="hidden" name="accion" value="crear">
                <input type="hidden" name="token_creacion" value="<?= escaparCaja($datos['token_creacion']) ?>">
                <div class="campos-caja">
                    <div class="campo-formulario"><label for="descripcion">Descripción</label><input type="text" name="descripcion" id="descripcion" maxlength="255" value="<?= escaparCaja($datos['descripcion'] ?? '') ?>" placeholder="Ej.: Caja de mecánica de transmisiones" required></div>
                    <div class="campo-formulario"><label for="ubicacion">Ubicación</label><input type="text" name="ubicacion" id="ubicacion" maxlength="255" value="<?= escaparCaja($datos['ubicacion'] ?? '') ?>" placeholder="Ej.: Almacén de mantenimiento" required></div>
                </div>
                <button class="boton" type="submit">Guardar caja</button>
            </form>
        </details>
        <section class="tarjeta listado-cajas" aria-labelledby="titulo-cajas">
            <div class="titulo-tarjeta"><h2 id="titulo-cajas">Cajas registradas</h2><p><?= $listado['total'] ?> <?= $listado['total'] === 1 ? 'caja' : 'cajas' ?></p></div>
            <form class="busqueda-cajas" method="get" action="/sistemaInventario/administracion/cajas">
                <label for="buscar-caja">Buscar caja</label><input type="search" name="buscar" id="buscar-caja" value="<?= escaparCaja($buscar) ?>" maxlength="100" placeholder="Código, descripción o ubicación"><button class="boton" type="submit">Buscar</button>
                <?php if ($buscar !== ''): ?><a href="/sistemaInventario/administracion/cajas">Limpiar búsqueda</a><?php endif; ?>
            </form>
            <div class="tabla-cajas"><table><thead><tr><th scope="col">Código</th><th scope="col">Descripción</th><th scope="col">Ubicación</th><th scope="col">Registro</th></tr></thead><tbody>
            <?php foreach ($listado['cajas'] as $caja): ?><tr><td><strong><?= escaparCaja($caja['codigo']) ?></strong></td><td><?= escaparCaja($caja['descripcion']) ?></td><td><?= escaparCaja($caja['ubicacion']) ?></td><td><?= escaparCaja($caja['fecha_creacion']) ?></td></tr><?php endforeach; ?>
            <?php if (!$listado['cajas']): ?><tr><td colspan="4"><?= $buscar !== '' ? 'No se encontraron cajas con esa búsqueda.' : 'Aún no hay cajas. Crea la primera para comenzar.' ?></td></tr><?php endif; ?>
            </tbody></table></div>
            <?php if ($listado['paginas'] > 1): ?><nav class="paginas-cajas" aria-label="Paginación de cajas">
                <?php if ($listado['pagina'] > 1): ?><a href="?<?= escaparCaja(http_build_query(['buscar'=>$buscar,'pagina'=>$listado['pagina']-1])) ?>">Anterior</a><?php endif; ?>
                <span>Página <?= $listado['pagina'] ?> de <?= $listado['paginas'] ?></span>
                <?php if ($listado['pagina'] < $listado['paginas']): ?><a href="?<?= escaparCaja(http_build_query(['buscar'=>$buscar,'pagina'=>$listado['pagina']+1])) ?>">Siguiente</a><?php endif; ?>
            </nav><?php endif; ?>
        </section>
    </main>
</div></div></body></html>
