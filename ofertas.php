<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes();
bloquear_no_administradores(); // las ofertas cambian lo que se cobra: solo el administrador
require_once 'modelo/fecha.php';
$page_title = "Ofertas y envío";
$active_page = "ofertas";

include 'controlador/ofertas.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$ahora = ofertas_ahora($conexion);
$reglas_envio = envio_reglas($conexion);
$form_envio = $_SESSION['form_envio'] ?? null; // lo que se escribio si la validacion fallo
unset($_SESSION['form_envio']);
$ofertas = ofertas_listar($conexion);
$productos_oferta = ofertas_productos_elegibles($conexion);
$categorias_oferta = array_values(array_unique(array_column($productos_oferta, 'CATEGORIA')));
// Valores por defecto del formulario: empieza ya y dura 7 dias (hasta las 11:59 p. m.).
$def_inicio = date('Y-m-d\TH:i', strtotime($ahora));
$def_fin = date('Y-m-d', strtotime($ahora) + 7 * 86400) . 'T23:59';
$form = $_SESSION['form_oferta'] ?? null; // lo que se escribio si la validacion fallo
unset($_SESSION['form_oferta']);

require 'vista/ofertas.php';
