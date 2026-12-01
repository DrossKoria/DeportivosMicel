<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
bloquear_no_administradores(); // RNF 1.2: solo el rol administrador gestiona usuarios/reportes/catalogo base
$page_title = "Categorías y Marcas";
$active_page = "categorias";

include 'controlador/eliminar_categoria.php';
include 'controlador/registrar_categoria.php';
include 'controlador/actualizar_categoria.php';
include 'controlador/eliminar_marca.php';
include 'controlador/registrar_marca.php';
include 'controlador/actualizar_marca.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$categorias = db_llamar($conexion, 'sp_categorias_listar');

$marcas = db_llamar($conexion, 'sp_marcas_listar');

require 'vista/categorias_marcas.php';
