<?php
// reportes_exportar_csv.php
// RNF 4.3: exportacion a CSV del listado de movimientos contables, delimitado
// por ";" con BOM UTF-8 (para que Excel muestre tildes/ñ correctamente),
// respetando el filtro de fechas (?desde=&hasta=) si viene en la URL.

require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
bloquear_no_administradores(); // RNF 1.2: solo el rol administrador gestiona usuarios/reportes/catalogo base
require_once 'modelo/fecha.php';
require_once __DIR__ . '/config/legal.php'; // telefono y correo de la tienda

require_once 'modelo/validaciones.php';

// Fechas del filtro: deben ser reales y "desde" no puede ser posterior a "hasta".
// Antes un valor invalido se ignoraba en silencio y se exportaba TODO el periodo.
$desde = (string)($_GET['desde'] ?? '');
$hasta = (string)($_GET['hasta'] ?? '');
if (($error_fechas = validar_filtro_fechas($desde, $hasta)) !== null) {
    flash_validacion($error_fechas);
    header('Location: reportes.php');
    exit();
}

$condiciones = "1=1";
$params = [];
$tipos = "";
if ($desde !== '') { $condiciones .= " AND c.FECHA_DE_CREACION >= ?"; $params[] = $desde . ' 00:00:00'; $tipos .= "s"; }
if ($hasta !== '') { $condiciones .= " AND c.FECHA_DE_CREACION <= ?"; $params[] = $hasta . ' 23:59:59'; $tipos .= "s"; }

$sql = "SELECT c.TIPO_MOVIMIENTO, c.CONCEPTO, c.MONTO, c.ID_PEDIDO, c.FECHA_DE_CREACION
        FROM contabilidad c WHERE $condiciones ORDER BY c.FECHA_DE_CREACION DESC, c.ID DESC";
$stmt = $conexion->prepare($sql);
if ($params) { $stmt->bind_param($tipos, ...$params); }
$stmt->execute();
$movimientos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$nombre_descarga = 'contabilidad_micel_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nombre_descarga . '"');
echo "\xEF\xBB\xBF"; // BOM UTF-8, para que Excel muestre tildes/ñ correctamente
$salida = fopen('php://output', 'w');

// Encabezado de marca (mismo criterio que el PDF: nombre, contacto y periodo).
$periodo = ($desde || $hasta) ? (($desde ?: 'inicio') . ' a ' . ($hasta ?: 'hoy')) : 'Todos los movimientos';
fputcsv($salida, ['Deportivos MICEL'], ';');
fputcsv($salida, ['Reporte de contabilidad'], ';');
fputcsv($salida, ['Bogota, Colombia · ' . LEGAL_CORREO . ' · WhatsApp ' . LEGAL_TELEFONO], ';');
fputcsv($salida, ['Periodo: ' . $periodo], ';');
fputcsv($salida, ['Generado: ' . date('d/m/Y H:i')], ';');
fputcsv($salida, [], ';');

fputcsv($salida, ['Fecha', 'Tipo', 'Concepto', 'Pedido', 'Monto'], ';');
foreach ($movimientos as $m) {
    $fecha = formatear_fecha($m['FECHA_DE_CREACION']);
    $tipo = $m['TIPO_MOVIMIENTO'] === 'INGRESO' ? 'Entrada' : 'Salida';
    $concepto = $m['CONCEPTO'] ?: ($m['ID_PEDIDO'] ? 'Venta - Pedido #' . $m['ID_PEDIDO'] : 'Sin concepto');
    $pedido = $m['ID_PEDIDO'] ? ('#' . $m['ID_PEDIDO']) : '—';
    $monto = ($m['TIPO_MOVIMIENTO'] === 'INGRESO' ? '' : '-') . number_format((float)$m['MONTO'], 2, ',', '.');
    fputcsv($salida, [$fecha, $tipo, $concepto, $pedido, $monto], ';');
}
fclose($salida);
exit();
