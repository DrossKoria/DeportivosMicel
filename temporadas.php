<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes();
bloquear_no_administradores(); // el diseño de la tienda lo cambia solo el administrador
$page_title = "Diseño de temporada";
$active_page = "temporadas";

include 'controlador/temporadas.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$modo = ajuste($conexion, 'temporada_modo', 'auto');
$tema_manual = ajuste($conexion, 'temporada_tema', 'black_friday');
$hoy = new DateTimeImmutable(substr(ofertas_ahora($conexion), 0, 10));
$actual = temporada_actual($conexion);
// ¿La temporada de hoy promete descuentos pero no hay ninguna oferta vigente? (se le avisa al administrador)
$hay_ofertas_hoy = (bool)$conexion->query("SELECT 1 FROM ofertas o JOIN productos p ON p.NOMBRE = o.NOMBRE AND p.ID_MARCA = o.ID_MARCA
                                           WHERE p.PRODUCTO_ACTIVO = 1 AND o.INICIO <= NOW() AND o.FIN > NOW() LIMIT 1")->num_rows;
$temporada_sin_ofertas = $actual && isset($actual['sin_ofertas']) && !$hay_ofertas_hoy;
$mensajes = [];
$fotos = [];
$rangos = [];
foreach (TEMPORADAS as $clave => $t) {
    $mensajes[$clave] = ajuste($conexion, 'temporada_mensaje_' . $clave);
    $fotos[$clave] = temporada_foto($conexion, $clave);
    [$ini, $fin] = temporada_rango($clave, $hoy);
    if ($fin->format('Y-m-d') < $hoy->format('Y-m-d')) { // ya paso este año: se muestra la del año siguiente
        [$ini, $fin] = temporada_rango($clave, $hoy->modify('+1 year'));
    }
    $rangos[$clave] = [$ini, $fin];
}

require 'vista/temporadas.php';
