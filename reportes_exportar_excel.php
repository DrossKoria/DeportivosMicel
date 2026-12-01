<?php
// reportes_exportar_excel.php
// RF Reportes: descarga de un .xlsx real de la contabilidad (entradas y salidas).
// Se construye a mano con ZipArchive (extension incluida en PHP) para no
// depender de librerias externas como PhpSpreadsheet.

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

function xml_escapar($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

// Fila de texto simple (todas las celdas en columna A, sin combinar celdas
// para no complicar el XML) usada en las filas de encabezado de marca.
function fila_texto_simple(int $fila_num, string $texto, int $estilo = 0): string {
    $celda = 'A' . $fila_num;
    $attr_estilo = $estilo > 0 ? ' s="' . $estilo . '"' : '';
    return '<row r="' . $fila_num . '"><c r="' . $celda . '" t="inlineStr"' . $attr_estilo . '><is><t>' . xml_escapar($texto) . '</t></is></c></row>';
}

$periodo = ($desde || $hasta) ? (($desde ?: 'inicio') . ' a ' . ($hasta ?: 'hoy')) : 'Todos los movimientos';

// --- Respaldo: si el servidor no tiene la extension "zip" de PHP habilitada,
// no se puede construir un .xlsx real, asi que se entrega un .csv (Excel lo
// abre igual de bien) en vez de fallar con un error a medio generar.
if (!class_exists('ZipArchive')) {
    $nombre_descarga = 'contabilidad_micel_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombre_descarga . '"');
    echo "\xEF\xBB\xBF"; // BOM UTF-8, para que Excel muestre tildes/ñ correctamente
    $salida = fopen('php://output', 'w');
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
}

// --- construye las filas de la hoja (encabezado de marca + fila de titulos + datos) ---
$filas_xml = '';
$filas_xml .= fila_texto_simple(1, 'Deportivos MICEL', 2);
$filas_xml .= fila_texto_simple(2, 'Reporte de contabilidad', 1);
$filas_xml .= fila_texto_simple(3, 'Bogota, Colombia · ' . LEGAL_CORREO . ' · WhatsApp ' . LEGAL_TELEFONO);
$filas_xml .= fila_texto_simple(4, 'Periodo: ' . $periodo);
$filas_xml .= fila_texto_simple(5, 'Generado: ' . date('d/m/Y H:i'));

$encabezados = ['Fecha', 'Tipo', 'Concepto', 'Pedido', 'Monto'];
$fila_num = 7; // fila 6 queda en blanco como separador visual
$fila_xml = '<row r="' . $fila_num . '">';
foreach ($encabezados as $col_idx => $texto) {
    $celda = chr(65 + $col_idx) . $fila_num; // A7, B7, C7...
    $fila_xml .= '<c r="' . $celda . '" t="inlineStr" s="1"><is><t>' . xml_escapar($texto) . '</t></is></c>';
}
$fila_xml .= '</row>';
$filas_xml .= $fila_xml;

foreach ($movimientos as $m) {
    $fila_num++;
    $fecha = formatear_fecha($m['FECHA_DE_CREACION']);
    $tipo = $m['TIPO_MOVIMIENTO'] === 'INGRESO' ? 'Entrada' : 'Salida';
    $concepto = $m['CONCEPTO'] ?: ($m['ID_PEDIDO'] ? 'Venta - Pedido #' . $m['ID_PEDIDO'] : 'Sin concepto');
    $pedido = $m['ID_PEDIDO'] ? ('#' . $m['ID_PEDIDO']) : '—';
    $monto = ($m['TIPO_MOVIMIENTO'] === 'INGRESO' ? '' : '-') . number_format((float)$m['MONTO'], 2, '.', '');

    $valores = [$fecha, $tipo, $concepto, $pedido];
    $fila_xml = '<row r="' . $fila_num . '">';
    foreach ($valores as $col_idx => $texto) {
        $celda = chr(65 + $col_idx) . $fila_num;
        $fila_xml .= '<c r="' . $celda . '" t="inlineStr"><is><t>' . xml_escapar($texto) . '</t></is></c>';
    }
    // el monto va como celda numerica real (columna E), no como texto, para que Excel sume/formatee bien
    $fila_xml .= '<c r="E' . $fila_num . '"><v>' . xml_escapar($monto) . '</v></c>';
    $fila_xml .= '</row>';
    $filas_xml .= $fila_xml;
}

$sheet_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
    '<sheetData>' . $filas_xml . '</sheetData></worksheet>';

$content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
    '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
    '<Default Extension="xml" ContentType="application/xml"/>' .
    '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
    '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
    '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
    '</Types>';

$rels_raiz = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
    '</Relationships>';

$workbook_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
    '<sheets><sheet name="Contabilidad" sheetId="1" r:id="rId1"/></sheets></workbook>';

$workbook_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
    '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
    '</Relationships>';

// Estilos minimos: 0=normal, 1=negrita (encabezados de tabla y subtitulo),
// 2=negrita grande en el color de marca (titulo "Deportivos MICEL").
$styles_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
    '<fonts count="3">' .
    '<font><sz val="11"/><name val="Calibri"/></font>' .
    '<font><b/><sz val="11"/><name val="Calibri"/></font>' .
    '<font><b/><sz val="14"/><color rgb="FF006A6A"/><name val="Calibri"/></font>' .
    '</fonts>' .
    '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>' .
    '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>' .
    '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
    '<cellXfs count="3">' .
    '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' .
    '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>' .
    '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>' .
    '</cellXfs>' .
    '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>' .
    '</styleSheet>';

$archivo_temporal = tempnam(sys_get_temp_dir(), 'micel_xlsx_');
$zip = new ZipArchive();
$zip->open($archivo_temporal, ZipArchive::OVERWRITE);
$zip->addFromString('[Content_Types].xml', $content_types);
$zip->addFromString('_rels/.rels', $rels_raiz);
$zip->addFromString('xl/workbook.xml', $workbook_xml);
$zip->addFromString('xl/_rels/workbook.xml.rels', $workbook_rels);
$zip->addFromString('xl/styles.xml', $styles_xml);
$zip->addFromString('xl/worksheets/sheet1.xml', $sheet_xml);
$zip->close();

$nombre_descarga = 'contabilidad_micel_' . date('Ymd_His') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $nombre_descarga . '"');
header('Content-Length: ' . filesize($archivo_temporal));
readfile($archivo_temporal);
unlink($archivo_temporal);
exit();
