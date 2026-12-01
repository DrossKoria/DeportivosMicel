<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
bloquear_no_administradores(); // RNF 1.2: solo el rol administrador gestiona usuarios/reportes/catalogo base
$page_title = "Reportes";
$active_page = "reportes";

include 'controlador/registrar_movimiento_contable.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
require_once 'modelo/fecha.php';

// RNF 4.1: filtro por rango de fechas (desde/hasta). Sin filtro, se muestran
// los ultimos 100 movimientos (comportamiento anterior); con filtro, se
// muestran TODOS los movimientos del periodo (sin limite de 100).
require_once 'modelo/validaciones.php';
$desde = (string)($_GET['desde'] ?? '');
$hasta = (string)($_GET['hasta'] ?? '');
if (($error_fechas = validar_filtro_fechas($desde, $hasta)) !== null) {
    // Fechas invalidas o invertidas: se avisa y se muestra el reporte SIN filtro
    // (antes se ignoraban en silencio y la persona no sabia por que no filtraba).
    $flash = ['clase' => 'bg-secondary-container text-on-secondary-container', 'texto' => $error_fechas];
    $desde = '';
    $hasta = '';
}
$hay_filtro_fecha = ($desde !== '' || $hasta !== '');

$condiciones_fecha = "1=1";
$params_fecha = [];
$tipos_fecha = "";
if ($desde !== '') {
    $condiciones_fecha .= " AND c.FECHA_DE_CREACION >= ?";
    $params_fecha[] = $desde . ' 00:00:00';
    $tipos_fecha .= "s";
}
if ($hasta !== '') {
    $condiciones_fecha .= " AND c.FECHA_DE_CREACION <= ?";
    $params_fecha[] = $hasta . ' 23:59:59';
    $tipos_fecha .= "s";
}

$stmtIng = $conexion->prepare("SELECT COALESCE(SUM(MONTO), 0) AS T FROM contabilidad c WHERE $condiciones_fecha AND TIPO_MOVIMIENTO = 'INGRESO'");
if ($params_fecha) { $stmtIng->bind_param($tipos_fecha, ...$params_fecha); }
$stmtIng->execute();
$total_ingresos = (float)$stmtIng->get_result()->fetch_assoc()['T'];

$stmtSal = $conexion->prepare("SELECT COALESCE(SUM(MONTO), 0) AS T FROM contabilidad c WHERE $condiciones_fecha AND TIPO_MOVIMIENTO = 'SALIDA'");
if ($params_fecha) { $stmtSal->bind_param($tipos_fecha, ...$params_fecha); }
$stmtSal->execute();
$total_salidas = (float)$stmtSal->get_result()->fetch_assoc()['T'];

$balance = $total_ingresos - $total_salidas;

$sqlMov = "SELECT c.ID, c.TIPO_MOVIMIENTO, c.CONCEPTO, c.MONTO, c.ID_PEDIDO, c.ID_PAGO, c.FECHA_DE_CREACION
           FROM contabilidad c
           WHERE $condiciones_fecha
           ORDER BY c.FECHA_DE_CREACION DESC, c.ID DESC" . ($hay_filtro_fecha ? "" : " LIMIT 100");
$stmtMov = $conexion->prepare($sqlMov);
if ($params_fecha) { $stmtMov->bind_param($tipos_fecha, ...$params_fecha); }
$stmtMov->execute();
$movimientos = $stmtMov->get_result()->fetch_all(MYSQLI_ASSOC);

require 'vista/reportes.php';
