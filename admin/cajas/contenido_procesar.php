<?php
declare(strict_types=1);
require_once __DIR__.'/../../auth/sesion.php';
require_once __DIR__.'/../../auth/proteger.php';
require_once __DIR__.'/contenido_servicio.php';
iniciarSesionSegura(); exigirAdministrador();
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); header('Allow: POST'); exit('Método no permitido.'); }
$csrf=$_POST['csrf_token']??null;
if (!is_string($csrf) || empty($_SESSION['csrf_cajas']) || !hash_equals($_SESSION['csrf_cajas'],$csrf)) { http_response_code(403); exit('Solicitud no válida.'); }
$accion=$_POST['accion']??null;
if (!in_array($accion,['agregar','retirar'],true)) { http_response_code(400); exit('Acción no válida.'); }
try { $id=idContenidoCaja($_POST['id_caja']??null); } catch (DomainException $e) { http_response_code(400); exit($e->getMessage()); }
unset($_SESSION['contenido_error'],$_SESSION['contenido_exito']);
$_SESSION['contenido_formulario']=['id_caja'=>$id,'accion'=>$accion,'datos'=>array_intersect_key($_POST,array_flip(['productos','estado_fisico','observaciones','id_caja_producto','motivo']))];
try {
    $db=require __DIR__.'/../../config/conexion.php';
    if ($accion==='agregar') {
        $cantidad=agregarProductosCaja($db,$_POST,(int)$_SESSION['administrador_id']);
        $_SESSION['contenido_exito']=$cantidad.' producto(s) agregado(s) a la caja.';
    } else {
        retirarProductoCaja($db,$_POST,(int)$_SESSION['administrador_id']);
        $_SESSION['contenido_exito']='Producto retirado. Se conservó su historial.';
    }
    unset($_SESSION['contenido_formulario']);
} catch (DomainException $e) { $_SESSION['contenido_error']=$e->getMessage(); }
catch (Throwable $e) { error_log('Contenido de caja: '.$e->getMessage()); $_SESSION['contenido_error']='No fue posible guardar el cambio. Actualiza el contenido e intenta nuevamente.'; }
$contexto=['caja'=>$id];
foreach (['buscar','pagina','contenido_pagina','historial_pagina'] as $campo) if (is_string($_POST[$campo]??null)) $contexto[$campo]=mb_substr($_POST[$campo],0,100);
header('Location: /sistemaInventario/administracion/cajas/contenido?'.http_build_query($contexto)); exit;
