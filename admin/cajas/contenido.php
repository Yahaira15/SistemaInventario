<?php
declare(strict_types=1);
require_once __DIR__.'/../../auth/sesion.php';
require_once __DIR__.'/../../auth/proteger.php';
require_once __DIR__.'/contenido_servicio.php';
iniciarSesionSegura(); exigirAdministrador();
$conexion=require __DIR__.'/../../config/conexion.php';
try { $id=idContenidoCaja($_GET['caja']??null); $caja=consultarCajaContenido($conexion,$id); }
catch (DomainException $e) { http_response_code(404); exit('Caja no encontrada.'); }
$_SESSION['csrf_cajas']??=bin2hex(random_bytes(32));
$error=$_SESSION['contenido_error']??''; $exito=$_SESSION['contenido_exito']??'';
$recuperado=$_SESSION['contenido_formulario']??[];
$datos=(int)($recuperado['id_caja']??0)===$id ? ($recuperado['datos']??[]) : [];
unset($_SESSION['contenido_error'],$_SESSION['contenido_exito'],$_SESSION['contenido_formulario']);
$buscar=is_string($_GET['buscar']??null)?mb_substr(trim($_GET['buscar']),0,100):'';
function paginaContenido(string $campo): int { $v=$_GET[$campo]??1; return is_scalar($v)?max(1,(int)$v):1; }
$disponibles=productosDisponiblesCaja($conexion,$buscar,paginaContenido('pagina'));
$actual=contenidoCaja($conexion,$id,false,paginaContenido('contenido_pagina'));
$historial=contenidoCaja($conexion,$id,true,paginaContenido('historial_pagina'));
$contexto=['caja'=>$id,'buscar'=>$buscar,'pagina'=>$disponibles['pagina'],'contenido_pagina'=>$actual['pagina'],'historial_pagina'=>$historial['pagina']];
$seccionActiva='cajas';
function escaparContenido(mixed $v): string { return htmlspecialchars(is_scalar($v)?(string)$v:'',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function camposContenido(array $contexto): void {
    echo '<input type="hidden" name="csrf_token" value="'.escaparContenido($_SESSION['csrf_cajas']).'">';
    echo '<input type="hidden" name="id_caja" value="'.(int)$contexto['caja'].'">';
    foreach ($contexto as $campo=>$valor) if ($campo!=='caja') echo '<input type="hidden" name="'.$campo.'" value="'.escaparContenido($valor).'">';
}
function paginasContenido(array $lista, string $campo, array $contexto): void {
    if ($lista['paginas']<=1) return;
    echo '<nav class="paginacion" aria-label="Paginación '.escaparContenido($campo).'">';
    foreach ([-1=>'Anterior',1=>'Siguiente'] as $salto=>$texto) {
        $pagina=$lista['pagina']+$salto;
        if ($pagina<1 || $pagina>$lista['paginas']) continue;
        echo '<a class="pagina-enlace" href="?'.escaparContenido(http_build_query(array_replace($contexto,[$campo=>$pagina]))).'">'.$texto.'</a>';
    }
    echo '<span>Página '.$lista['pagina'].' de '.$lista['paginas'].'</span></nav>';
}
$q=$conexion->prepare('SELECT nombre FROM areas_catalogo WHERE id_area=?'); $q->execute([$caja['id_area']]);
$ubicacion=$q->fetchColumn()?:($caja['ubicacion']??'Pendiente de área');
$seleccion=is_array($datos['productos']??null)?array_filter($datos['productos'],'is_scalar'):[];
$seleccion=array_map('strval',$seleccion);
?>
<!DOCTYPE html><html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Productos de <?= escaparContenido($caja['codigo']) ?> | Sistema de Inventario</title>
<link rel="stylesheet" href="/sistemaInventario/admin/styles.css"><link rel="stylesheet" href="/sistemaInventario/admin/css/crud.css">
</head><body><div class="estructura-admin">
<?php require __DIR__.'/../menu_lateral.php'; ?>
<div class="area-principal"><section class="encabezado-modulo"><h1>Productos de <?= escaparContenido($caja['codigo']) ?></h1><?php require __DIR__.'/../usuario_encabezado.php'; ?></section>
<main class="contenido-crud">
<div class="contenedor-volver"><a class="boton secundario" href="/sistemaInventario/administracion/cajas">Volver a cajas</a></div>
<?php if ($error): ?><div class="alerta error" role="alert"><?= escaparContenido($error) ?></div><?php endif; ?>
<?php if ($exito): ?><div class="alerta exito" role="status"><?= escaparContenido($exito) ?></div><?php endif; ?>
<div class="column">
<section class="tarjeta"><div class="titulo-tarjeta"><h2><?= escaparContenido($caja['descripcion']) ?></h2><p>Ubicación: <?= escaparContenido($ubicacion) ?> · <?= $actual['total'] ?> productos en la caja</p></div>
<div class="tabla-contenedor tabla-crud"><table><thead><tr><th scope="col">Código</th><th scope="col">Producto</th><th scope="col">Estado físico</th><th scope="col">Observaciones</th><th scope="col">Ingreso</th><th scope="col">Acciones</th></tr></thead><tbody>
<?php foreach ($actual['productos'] as $p): $retirando=(string)($datos['id_caja_producto']??'')===(string)$p['id_caja_producto']; ?>
<tr><td><?= escaparContenido($p['codigo']??'Sin código vigente') ?></td><td><?= escaparContenido($p['descripcion']) ?></td><td><?= $p['estado_fisico']==='BUENO'?'OK':'Mal estado' ?></td><td><?= escaparContenido($p['observaciones']) ?></td><td><?= escaparContenido($p['fecha_ingreso']) ?></td><td>
<details <?= $error && $retirando?'open':'' ?>><summary>Retirar</summary><form class="formulario-crud" action="/sistemaInventario/administracion/cajas/contenido/procesar" method="post">
<?php camposContenido($contexto); ?><input type="hidden" name="accion" value="retirar"><input type="hidden" name="id_caja_producto" value="<?= (int)$p['id_caja_producto'] ?>">
<label for="motivo-<?= (int)$p['id_caja_producto'] ?>">Motivo del retiro</label><textarea id="motivo-<?= (int)$p['id_caja_producto'] ?>" name="motivo" maxlength="500" required><?= escaparContenido($retirando?($datos['motivo']??''):'') ?></textarea><button class="boton secundario" type="submit">Confirmar retiro</button></form></details>
</td></tr><?php endforeach; ?>
<?php if (!$actual['productos']): ?><tr><td colspan="6" class="estado-vacio">Esta caja aún no contiene productos.</td></tr><?php endif; ?>
</tbody></table></div><?php paginasContenido($actual,'contenido_pagina',$contexto); ?></section>
<section class="tarjeta"><div class="titulo-tarjeta"><h2>Agregar productos</h2><p>Busca por código, descripción o categoría. Cada código representa un producto individual; selecciona los que deseas agregar en esta página.</p></div>
<?php if (!$caja['id_area']): ?><div class="alerta error">Primero <a href="/sistemaInventario/administracion/cajas?editar=<?= $id ?>">selecciona el área de la caja</a>.</div><?php endif; ?>
<div class="buscador-crud"><form class="buscador" method="get" action="/sistemaInventario/administracion/cajas/contenido"><input type="hidden" name="caja" value="<?= $id ?>"><label class="visualmente-oculto" for="buscar">Buscar producto</label><input type="search" id="buscar" name="buscar" value="<?= escaparContenido($buscar) ?>" maxlength="100" placeholder="Código, descripción o categoría"><button type="submit" class="boton primario">Buscar</button><?php if ($buscar!==''): ?><a class="boton secundario" href="?caja=<?= $id ?>">Limpiar</a><?php endif; ?></form></div>
<form class="formulario-crud" method="post" action="/sistemaInventario/administracion/cajas/contenido/procesar">
<?php camposContenido($contexto); ?><input type="hidden" name="accion" value="agregar">
<div class="tabla-contenedor tabla-crud"><table><thead><tr><th scope="col">Seleccionar</th><th scope="col">Código</th><th scope="col">Producto</th><th scope="col">Categoría</th><th scope="col">Estado físico</th><th scope="col">Observaciones</th></tr></thead><tbody>
<?php foreach ($disponibles['productos'] as $p): $pid=(int)$p['id_producto']; ?>
<tr><td><input type="checkbox" name="productos[]" value="<?= $pid ?>" aria-label="Agregar <?= escaparContenido($p['codigo']) ?>" <?= in_array((string)$pid,$seleccion,true)?'checked':'' ?>></td><td><?= escaparContenido($p['codigo']) ?></td><td><?= escaparContenido($p['descripcion']) ?></td><td><?= escaparContenido($p['categoria']) ?></td><td>
<label class="visualmente-oculto" for="estado-<?= $pid ?>">Estado de <?= escaparContenido($p['codigo']) ?></label><select name="estado_fisico[<?= $pid ?>]" id="estado-<?= $pid ?>"><option value="BUENO">OK</option><option value="MAL_ESTADO" <?= ($datos['estado_fisico'][$pid]??null)==='MAL_ESTADO'?'selected':'' ?>>Mal estado</option></select></td><td><label class="visualmente-oculto" for="obs-<?= $pid ?>">Observaciones de <?= escaparContenido($p['codigo']) ?></label><input type="text" name="observaciones[<?= $pid ?>]" id="obs-<?= $pid ?>" maxlength="500" value="<?= escaparContenido($datos['observaciones'][$pid]??'') ?>"></td></tr>
<?php endforeach; ?>
<?php if (!$disponibles['productos']): ?><tr><td colspan="6" class="estado-vacio">No hay productos disponibles con esta búsqueda.</td></tr><?php endif; ?>
</tbody></table></div><div class="acciones-tabla"><button type="submit" class="boton primario" <?= !$disponibles['productos'] || !$caja['id_area']?'disabled':'' ?>>Agregar seleccionados</button></div></form>
<?php paginasContenido($disponibles,'pagina',$contexto); ?></section>
<section class="tarjeta"><div class="titulo-tarjeta"><h2>Historial del contenido</h2><p>Ingresos y retiros conservados para esta caja.</p></div>
<div class="tabla-contenedor tabla-crud"><table><thead><tr><th scope="col">Producto</th><th scope="col">Estado al ingresar</th><th scope="col">Ingreso</th><th scope="col">Retiro</th><th scope="col">Motivo del retiro</th></tr></thead><tbody>
<?php foreach ($historial['productos'] as $p): ?><tr><td><?= escaparContenido(($p['codigo']??'').' · '.$p['descripcion']) ?></td><td><?= $p['estado_fisico']==='BUENO'?'OK':'Mal estado' ?></td><td><?= escaparContenido($p['fecha_ingreso']) ?></td><td><?= escaparContenido($p['fecha_retiro']??'En la caja') ?></td><td><?= escaparContenido($p['motivo_retiro']??'') ?></td></tr><?php endforeach; ?>
<?php if (!$historial['productos']): ?><tr><td colspan="5" class="estado-vacio">Aún no hay movimientos.</td></tr><?php endif; ?>
</tbody></table></div><?php paginasContenido($historial,'historial_pagina',$contexto); ?></section>
</div></main></div></div></body></html>
