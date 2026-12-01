<?php
// pqrs.php -- Panel: peticiones, quejas, reclamos y sugerencias que radican los clientes (ver modelo/pqrs.php).
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes();
require_once 'modelo/pqrs.php';
require_once 'modelo/fecha.php';
$page_title = "PQRS";
$active_page = "pqrs";

include 'controlador/responder_pqrs.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$filtro = in_array($_GET['estado'] ?? '', PQRS_ESTADOS, true) ? $_GET['estado'] : '';
$pqrs = [];
$sin_tabla = false;
try {
    $pqrs = db_llamar($conexion, 'sp_pqrs_listar', [$filtro]);
} catch (mysqli_sql_exception $e) {
    $sin_tabla = true; // falta importar sql/2026-10-legal.sql
}

require 'vista/pqrs.php';
