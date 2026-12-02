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
$recuperados = $_SESSION['caja_formulario'] ?? [];
$datos=[];
unset($_SESSION['caja_error'], $_SESSION['caja_exito'], $_SESSION['caja_formulario']);
$idEditar=filter_input(INPUT_GET,'editar',FILTER_VALIDATE_INT);
$estaEditando=$idEditar!==null;
if ($estaEditando) {
    if (!$idEditar || $idEditar<1) { http_response_code(400); exit('Caja no válida.'); }
    $q=$conexion->prepare('SELECT * FROM cajas WHERE id_caja=?'); $q->execute([$idEditar]); $datos=$q->fetch();
    if (!$datos) { http_response_code(404); exit('Caja no encontrada.'); }
    $datos['revision']=revisionCaja($datos);
}
if ($error && (!$estaEditando && empty($recuperados['id_caja']) || $estaEditando && (int)($recuperados['id_caja']??0)===$idEditar)) $datos=array_replace($datos,$recuperados);
if (!$estaEditando && (!is_string($datos['token_creacion']??null) || !preg_match('/^[a-f0-9]{64}$/D',$datos['token_creacion']))) $datos['token_creacion']=bin2hex(random_bytes(32));
$buscar = is_string($_GET['buscar'] ?? null) ? mb_substr(trim($_GET['buscar']), 0, 100) : '';
$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1;
$listado = listarCajas($conexion, $buscar, $pagina);
$areas=areasDisponiblesCajas($conexion);
// Conserva visible un área previamente asignada aunque ahora esté inactiva.
if ($estaEditando && $datos['id_area'] && !in_array((int)$datos['id_area'],array_map('intval',array_column($areas,'id_area')),true)) {
    $q=$conexion->prepare('SELECT a.id_area,CONCAT(COALESCE(CONCAT(p.nombre," / "),""),a.nombre," (no disponible para nuevas asignaciones)") AS nombre FROM areas a LEFT JOIN areas p ON p.id_area=a.id_area_padre WHERE a.id_area=?');
    $q->execute([(int)$datos['id_area']]); if ($areaActual=$q->fetch()) $areas[]=$areaActual;
}
$seccionActiva = 'cajas';
$formularioVisible = $estaEditando || isset($_GET['crear']) || ($error && !empty($datos['descripcion']));
$urlListado = '/sistemaInventario/administracion/cajas' . ($buscar !== '' ? '?' . http_build_query(['buscar'=>$buscar]) : '');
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
</head>
<body><div class="estructura-admin">
<?php require __DIR__ . '/../menu_lateral.php'; ?>
<div class="area-principal">
    <section class="encabezado-modulo"><h1>Cajas de herramientas</h1><?php require __DIR__ . '/../usuario_encabezado.php'; ?></section>
    <main class="contenido-crud">
        <?php if ($error): ?><div class="alerta error" role="alert"><?= escaparCaja($error) ?></div><?php endif; ?>
        <?php if ($exito): ?><div class="alerta exito" role="status"><?= escaparCaja($exito) ?></div><?php endif; ?>
        <div class="contenedor-volver">
            <a class="boton boton-agregar-area" id="abrir-desplegable" href="<?= escaparCaja($urlListado . ($formularioVisible ? '' : ($buscar !== '' ? '&' : '?') . 'crear=1')) ?>"
                aria-controls="formulario-desplegable" aria-expanded="<?= $formularioVisible ? 'true' : 'false' ?>"
                data-editando="<?= $estaEditando ? 'true' : 'false' ?>" data-etiqueta="Crear caja" data-listado="<?= escaparCaja($urlListado) ?>"><span aria-hidden="true"><?= $formularioVisible ? '×' : '+' ?></span> <?= $formularioVisible ? 'Cerrar' : 'Crear caja' ?></a>
        </div>
        <section class="tarjeta formulario-area-desplegable" id="formulario-desplegable" aria-labelledby="titulo-crear-caja" <?= $formularioVisible ? '' : 'hidden' ?>>
            <div class="titulo-tarjeta">
            <h2 id="titulo-crear-caja"><?= $estaEditando ? 'Editar caja '.escaparCaja($datos['codigo']) : 'Crear caja' ?></h2>
            <p><?= $estaEditando ? 'Actualiza la descripción y el área de ubicación de la caja.' : 'Registra una caja vacía. El código se genera automáticamente y la caja queda sin asignar.' ?></p>
            </div>
            <form class="formulario-crud" action="/sistemaInventario/administracion/cajas/procesar" method="post">
                <input type="hidden" name="csrf_token" value="<?= escaparCaja($_SESSION['csrf_cajas']) ?>">
                <input type="hidden" name="accion" value="<?= $estaEditando ? 'actualizar' : 'crear' ?>">
                <?php if ($estaEditando): ?><input type="hidden" name="id_caja" value="<?= (int)$idEditar ?>"><input type="hidden" name="revision" value="<?= escaparCaja($datos['revision']) ?>">
                <?php else: ?><input type="hidden" name="token_creacion" value="<?= escaparCaja($datos['token_creacion']) ?>"><?php endif; ?>
                <div class="container"><div class="columna-formulario">
                    <div class="campo-formulario"><label for="descripcion">Descripción</label><input type="text" name="descripcion" id="descripcion" maxlength="255" value="<?= escaparCaja($datos['descripcion'] ?? '') ?>" placeholder="Ej.: Caja de mecánica de transmisiones" required></div>
                    <div class="campo-formulario"><label for="id-area">Ubicación (área)</label><select name="id_area" id="id-area" required><option value="">Selecciona un área</option><?php foreach ($areas as $area): ?><option value="<?= (int)$area['id_area'] ?>" <?= is_scalar($datos['id_area']??null) && (string)$datos['id_area']===(string)$area['id_area'] ? 'selected' : '' ?>><?= escaparCaja($area['nombre']) ?></option><?php endforeach; ?></select><?php if (!$areas): ?><small>No hay áreas activas disponibles.</small><?php endif; ?></div>
                </div></div>
                <div class="acciones-tabla">
                <button class="boton primario" type="submit"><?= $estaEditando ? 'Guardar cambios' : 'Guardar caja' ?></button>
                <a class="boton secundario" href="<?= escaparCaja($urlListado) ?>" id="cancelar-desplegable">Cancelar</a>
                </div>
            </form>
        </section>
        <section class="tarjeta tabla-areas" aria-labelledby="titulo-cajas">
            <div class="titulo-tarjeta"><h2 id="titulo-cajas">Cajas registradas</h2><p><?= $listado['total'] ?> <?= $listado['total'] === 1 ? 'caja' : 'cajas' ?></p></div>
            <div class="buscador-crud"><form class="buscador" method="get" action="/sistemaInventario/administracion/cajas">
                <label class="visualmente-oculto" for="buscar-caja">Buscar caja</label><input type="search" name="buscar" id="buscar-caja" value="<?= escaparCaja($buscar) ?>" maxlength="100" placeholder="Código, descripción o ubicación"><button class="boton primario" type="submit">Buscar</button>
                <?php if ($buscar !== ''): ?><a class="boton secundario" href="/sistemaInventario/administracion/cajas">Limpiar búsqueda</a><?php endif; ?>
            </form>
            </div><div class="tabla-contenedor tabla-crud"><table><thead><tr><th scope="col">Código</th><th scope="col">Descripción</th><th scope="col">Ubicación</th><th scope="col">Registro</th><th scope="col">Acciones</th></tr></thead><tbody>
            <?php foreach ($listado['cajas'] as $caja): ?><tr><td><strong><?= escaparCaja($caja['codigo']) ?></strong></td><td><?= escaparCaja($caja['descripcion']) ?></td><td><?= escaparCaja($caja['ubicacion']) ?><?php if ($caja['id_area']===null): ?><small> — Pendiente de asociar a un área</small><?php endif; ?>
            </td><td><?= escaparCaja($caja['fecha_creacion']) ?></td><td><div class="acciones-tabla"><a class="boton-tabla" href="/sistemaInventario/administracion/cajas/contenido?caja=<?= (int)$caja['id_caja'] ?>">Productos</a><a class="boton-tabla editar" href="<?= escaparCaja($urlListado.($buscar!==''?'&':'?').'editar='.(int)$caja['id_caja']) ?>" aria-label="Editar <?= escaparCaja($caja['codigo']) ?>">Editar</a></div></td></tr><?php endforeach; ?>
            <?php if (!$listado['cajas']): ?><tr><td colspan="5"><?= $buscar !== '' ? 'No se encontraron cajas con esa búsqueda.' : 'Aún no hay cajas. Crea la primera para comenzar.' ?></td></tr><?php endif; ?>
            </tbody></table></div>
            <?php if ($listado['paginas'] > 1): ?><nav class="paginacion" aria-label="Paginación de cajas">
                <?php if ($listado['pagina'] > 1): ?><a class="pagina-enlace" href="?<?= escaparCaja(http_build_query(['buscar'=>$buscar,'pagina'=>$listado['pagina']-1])) ?>">Anterior</a><?php endif; ?>
                <span>Página <?= $listado['pagina'] ?> de <?= $listado['paginas'] ?></span>
                <?php if ($listado['pagina'] < $listado['paginas']): ?><a class="pagina-enlace" href="?<?= escaparCaja(http_build_query(['buscar'=>$buscar,'pagina'=>$listado['pagina']+1])) ?>">Siguiente</a><?php endif; ?>
            </nav><?php endif; ?>
        </section>
    </main>
</div></div><script src="/sistemaInventario/admin/js/formulario-desplegable.js" defer></script></body></html>
