<?php
// reportes_exportar_pdf.php
// RNF 4.2: exportacion a PDF maquetado (encabezado, tabla de datos, numeros de
// pagina) del mismo listado de movimientos contables que se ve en reportes.php,
// respetando el filtro de fechas (?desde=&hasta=) si viene en la URL.

require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
bloquear_no_administradores(); // RNF 1.2: solo el rol administrador gestiona usuarios/reportes/catalogo base
require_once 'modelo/fecha.php';
require_once __DIR__ . '/config/legal.php'; // telefono y correo de la tienda
require_once __DIR__ . '/vendor/fpdf/fpdf.php';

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

$total_ingresos = 0.0;
$total_salidas = 0.0;
foreach ($movimientos as $m) {
    if ($m['TIPO_MOVIMIENTO'] === 'INGRESO') { $total_ingresos += (float)$m['MONTO']; }
    else { $total_salidas += (float)$m['MONTO']; }
}
$balance = $total_ingresos - $total_salidas;

// FPDF trabaja en Windows-1252 (cp1252) de forma nativa, no en UTF-8, asi que
// hay que convertir cada texto antes de escribirlo o las tildes/ñ salen mal.
function cp(string $t): string {
    if (function_exists('iconv')) {
        $out = @iconv('UTF-8', 'CP1252//TRANSLIT', $t);
        if ($out !== false) { return $out; }
    }
    if (function_exists('mb_convert_encoding')) {
        return mb_convert_encoding($t, 'ISO-8859-1', 'UTF-8');
    }
    return $t;
}
function money(float $n): string {
    return '$' . number_format($n, 0, ',', '.');
}

class ReportePDF extends FPDF {
    public string $subtitulo_periodo = '';

    function Header(): void {
        $logo = __DIR__ . '/img/logo.png';
        if (file_exists($logo)) {
            $this->Image($logo, 12, 10, 24);
        }
        $this->SetXY(12, 36);
        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(140, 140, 140);
        $this->Cell(80, 4.5, cp('Bogota, Colombia'), 0, 1, 'L');
        $this->SetX(12);
        $this->Cell(80, 4.5, cp(LEGAL_CORREO), 0, 1, 'L');
        $this->SetX(12);
        $this->Cell(80, 4.5, cp('WhatsApp ' . LEGAL_TELEFONO), 0, 1, 'L');

        $this->SetXY(110, 12);
        $this->SetFont('Helvetica', 'B', 18);
        $this->SetTextColor(0, 106, 106); // color primario de la marca MICEL
        $this->Cell(88, 8, cp('REPORTE DE CONTABILIDAD'), 0, 1, 'R');

        $this->SetFont('Helvetica', 'B', 8.5);
        $this->SetTextColor(60, 60, 60);
        $this->SetXY(110, 22);
        $this->Cell(88, 4.5, cp('PERIODO: ') . cp($this->subtitulo_periodo), 0, 1, 'R');
        $this->SetX(110);
        $this->Cell(88, 4.5, cp('GENERADO: ') . date('d/m/Y H:i'), 0, 1, 'R');

        $this->SetDrawColor(200, 200, 200);
        $this->Line(10, 50, 200, 50);
        $this->SetY(54);
    }

    function Footer(): void {
        $this->SetY(-15);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(130, 130, 130);
        $this->Cell(0, 10, cp('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'C');
    }

    function encabezadoTabla(): void {
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetFillColor(235, 238, 240);
        $this->SetTextColor(30, 30, 30);
        $this->Cell(28, 8, cp('Fecha'), 1, 0, 'L', true);
        $this->Cell(22, 8, cp('Tipo'), 1, 0, 'L', true);
        $this->Cell(90, 8, cp('Concepto'), 1, 0, 'L', true);
        $this->Cell(25, 8, cp('Pedido'), 1, 0, 'C', true);
        $this->Cell(25, 8, cp('Monto'), 1, 1, 'R', true);
    }
}

$pdf = new ReportePDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->subtitulo_periodo = ($desde || $hasta)
    ? (($desde ?: 'inicio') . ' a ' . ($hasta ?: 'hoy'))
    : 'Todos los movimientos';
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

// --- resumen ---
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->SetFillColor(230, 250, 245);
$pdf->Cell(63, 10, cp('Ingresos: ' . money($total_ingresos)), 1, 0, 'C', true);
$pdf->SetFillColor(253, 235, 235);
$pdf->Cell(63, 10, cp('Salidas: ' . money($total_salidas)), 1, 0, 'C', true);
$pdf->SetFillColor(230, 240, 250);
$pdf->Cell(64, 10, cp('Balance: ' . money($balance)), 1, 1, 'C', true);
$pdf->Ln(4);

// --- tabla de movimientos ---
$pdf->encabezadoTabla();
$pdf->SetFont('Helvetica', '', 9);
$fila_par = false;
foreach ($movimientos as $m) {
    $tipo = $m['TIPO_MOVIMIENTO'] === 'INGRESO' ? 'Entrada' : 'Salida';
    $concepto = $m['CONCEPTO'] ?: ($m['ID_PEDIDO'] ? 'Venta - Pedido #' . $m['ID_PEDIDO'] : 'Sin concepto');
    if (mb_strlen($concepto) > 55) { $concepto = mb_substr($concepto, 0, 52) . '...'; }
    $pedido = $m['ID_PEDIDO'] ? ('#' . $m['ID_PEDIDO']) : '-';
    $monto = ($m['TIPO_MOVIMIENTO'] === 'INGRESO' ? '+' : '-') . money((float)$m['MONTO']);

    $pdf->SetFillColor($fila_par ? 247 : 255, $fila_par ? 249 : 255, $fila_par ? 250 : 255);
    $pdf->SetTextColor($m['TIPO_MOVIMIENTO'] === 'INGRESO' ? 0 : 150, $m['TIPO_MOVIMIENTO'] === 'INGRESO' ? 110 : 30, 0);
    $pdf->Cell(28, 7, cp(formatear_fecha($m['FECHA_DE_CREACION'])), 1, 0, 'L', true);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(22, 7, cp($tipo), 1, 0, 'L', true);
    $pdf->Cell(90, 7, cp($concepto), 1, 0, 'L', true);
    $pdf->Cell(25, 7, cp($pedido), 1, 0, 'C', true);
    $pdf->SetTextColor($m['TIPO_MOVIMIENTO'] === 'INGRESO' ? 0 : 150, $m['TIPO_MOVIMIENTO'] === 'INGRESO' ? 110 : 30, 0);
    $pdf->Cell(25, 7, cp($monto), 1, 1, 'R', true);
    $pdf->SetTextColor(30, 30, 30);
    $fila_par = !$fila_par;
}
if (count($movimientos) === 0) {
    $pdf->SetFont('Helvetica', 'I', 10);
    $pdf->Cell(190, 10, cp('Sin movimientos en el periodo seleccionado.'), 1, 1, 'C');
}

$pdf->Output('D', 'reporte_contabilidad_micel_' . date('Ymd_His') . '.pdf');
exit();
