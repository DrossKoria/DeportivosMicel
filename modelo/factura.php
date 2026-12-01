<?php
// modelo/factura.php
// Genera el PDF de la factura/comprobante de un pedido (RF5: comprobante
// digital automatico). Diseño tipo "factura formal" (banda azul, tabla de
// items con codigo/cantidad/descripcion/precio/importe, total en letras y
// cuadro de datos de pago), usando siempre los datos reales del pedido.

require_once __DIR__ . '/../vendor/fpdf/fpdf.php';
require_once __DIR__ . '/fecha.php';
require_once __DIR__ . '/../config/legal.php'; // telefono y correo de la tienda

function cp1252(string $t): string {
    if (function_exists('iconv')) {
        $out = @iconv('UTF-8', 'CP1252//TRANSLIT', $t);
        if ($out !== false) { return $out; }
    }
    return function_exists('mb_convert_encoding') ? mb_convert_encoding($t, 'ISO-8859-1', 'UTF-8') : $t;
}

// Convierte un entero (pesos colombianos, sin centavos) a su forma en letras,
// para la linea "(SON: ...)" de la factura. Sencillo pero cubre hasta miles
// de millones, que es mas que suficiente para una tienda de implementos deportivos.
function numero_a_letras(int $n): string {
    if ($n === 0) return 'CERO';
    $UNIDADES = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE',
        'DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];
    $DECENAS = ['', '', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    $CENTENAS = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS',
        'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    $grupo = function (int $num) use ($UNIDADES, $DECENAS, $CENTENAS): string {
        if ($num === 100) return 'CIEN';
        $texto = '';
        if ($num >= 100) { $texto .= $CENTENAS[intdiv($num, 100)] . ' '; $num %= 100; }
        if ($num >= 20) {
            $texto .= $DECENAS[intdiv($num, 10)];
            if ($num % 10 > 0) { $texto .= ' Y ' . $UNIDADES[$num % 10]; }
        } elseif ($num > 0) {
            $texto .= $UNIDADES[$num];
        }
        return trim($texto);
    };

    $millones = intdiv($n, 1000000);
    $miles = intdiv($n % 1000000, 1000);
    $resto = $n % 1000;
    $partes = [];

    if ($millones > 0) {
        $partes[] = $millones === 1 ? 'UN MILLON' : $grupo($millones) . ' MILLONES';
    }
    if ($miles > 0) {
        $partes[] = $miles === 1 ? 'MIL' : $grupo($miles) . ' MIL';
    }
    if ($resto > 0) {
        $partes[] = $grupo($resto);
    }
    return trim(implode(' ', $partes));
}

class FacturaPDF extends FPDF {
    public string $numero_doc = '';
    public string $estado_pago = '';

    // Paleta de la marca (mismo azul del logo real), usada en las bandas y
    // en el encabezado de la tabla, siguiendo el formato de factura clasico.
    const AZUL = [21, 46, 92];
    const AZUL_CLARO = [235, 239, 247];
    const GRIS = [90, 90, 90];

    function Header(): void {
        $logo = __DIR__ . '/../img/logo.png';
        if (file_exists($logo)) {
            $this->Image($logo, 12, 10, 24);
        }
        $this->SetXY(12, 36);
        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(...self::GRIS);
        $this->Cell(80, 4.5, cp1252('Bogota, Colombia'), 0, 1, 'L');
        $this->SetX(12);
        $this->Cell(80, 4.5, cp1252(LEGAL_CORREO), 0, 1, 'L');
        $this->SetX(12);
        $this->Cell(80, 4.5, cp1252('WhatsApp ' . LEGAL_TELEFONO), 0, 1, 'L');

        $this->SetXY(130, 12);
        $this->SetFont('Helvetica', 'B', 20);
        $this->SetTextColor(...self::AZUL);
        $this->Cell(68, 8, cp1252('FACTURA'), 0, 1, 'R');

        $this->SetFont('Helvetica', 'B', 8.5);
        $this->SetTextColor(60, 60, 60);
        $this->SetXY(130, 22);
        $this->Cell(68, 4.5, cp1252('NUMERO: ') . $this->numero_doc, 0, 1, 'R');
        $this->SetX(130);
        $this->Cell(68, 4.5, cp1252('FECHA: ') . date('d/m/Y'), 0, 1, 'R');
        $this->SetX(130);
        $this->Cell(68, 4.5, cp1252('ESTADO DEL PAGO: ') . cp1252($this->estado_pago), 0, 1, 'R');

        $this->SetY(52);
    }

    function Footer(): void {
        $this->SetY(-18);
        $this->SetDrawColor(220, 220, 220);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->SetFont('Helvetica', 'I', 7.5);
        $this->SetTextColor(140, 140, 140);
        $this->Ln(2);
        $this->Cell(0, 4, cp1252('Gracias por su compra. Deportivos MICEL es una marca registrada. ¡Equipando a los campeones!'), 0, 1, 'C');
        $this->Cell(0, 4, cp1252('Pagina ' . $this->PageNo() . ' de {nb}'), 0, 0, 'C');
    }

    // Banda azul solida con un titulo en blanco, ej. "DATOS DEL CLIENTE".
    function banda(string $texto): void {
        $this->SetFillColor(...self::AZUL);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 9.5);
        $this->Cell(188, 7, '  ' . cp1252($texto), 0, 1, 'L', true);
        $this->SetTextColor(30, 30, 30);
    }
}

/**
 * Genera el PDF de la factura de un pedido y lo guarda en $ruta_salida.
 * Devuelve el array con los datos del pedido usados (por si el que llama
 * los necesita, ej. para el correo), o null si el pedido no existe.
 */
require_once __DIR__ . '/envio_costo.php'; // envio_costo_pedido()

function generar_factura_pdf($conexion, int $id_pedido, string $ruta_salida): ?array {
    $stmt = $conexion->prepare(
        "SELECT pe.ID, pe.TOTAL, pe.NOTAS, pe.FECHA_DE_CREACION,
                u.NOMBRE AS CLIENTE, u.CORREO, u.DOCUMENTO, u.TIPO_DOC, u.TELEFONO, u.CIUDAD,
                c.NUMERO_DOC, c.ID AS ID_COMPROBANTE,
                pa.MONTO, pa.REFERENCIA_EXTERNA, pa.ESTADO_PAGO, mp.NOMBRE AS METODO_PAGO,
                en.NUMERO_GUIA, en.DIRECCION_DESTINO, en.CIUDAD_DESTINO
         FROM pedidos pe
         JOIN usuarios u ON pe.ID_USUARIO = u.ID
         LEFT JOIN comprobantes c ON c.ID_PEDIDO = pe.ID
         LEFT JOIN pagos pa ON pa.ID_PEDIDO = pe.ID
         LEFT JOIN metodo_pagos mp ON pa.ID_METODO_PAGO = mp.ID
         LEFT JOIN envios en ON en.ID_PEDIDO = pe.ID
         WHERE pe.ID = ?"
    );
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $pedido = $stmt->get_result()->fetch_assoc();
    if (!$pedido) { return null; }

    $stmtDet = $conexion->prepare(
        "SELECT p.ID, p.NOMBRE, p.SKU_CODIGO, co.NOMBRE AS COLOR, t.TAMAÑOS, es.NOMBRE AS ESTAMPADO,
                d.CANTIDAD, d.PRECIO, d.SUBTOTAL
         FROM detalle_pedido d
         JOIN productos p ON d.ID_PRODUCTOS = p.ID
         LEFT JOIN colores co ON p.ID_COLOR = co.ID
         LEFT JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
         LEFT JOIN estampado es ON d.ID_ESTAMPADO = es.ID
         WHERE d.ID_PEDIDO = ?"
    );
    $stmtDet->bind_param("i", $id_pedido);
    $stmtDet->execute();
    $items = $stmtDet->get_result()->fetch_all(MYSQLI_ASSOC);

    function money(float $n): string { return '$' . number_format($n, 0, ',', '.'); }

    $pdf = new FacturaPDF('P', 'mm', 'A4');
    $pdf->numero_doc = $pedido['NUMERO_DOC'] ?: ('PEDIDO-' . str_pad((string)$pedido['ID'], 4, '0', STR_PAD_LEFT));
    $pdf->estado_pago = $pedido['ESTADO_PAGO'] ?: 'PENDIENTE';
    $pdf->AliasNbPages();
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->AddPage();

    // --- Banda "DATOS DEL CLIENTE" ---
    $pdf->banda('DATOS DEL CLIENTE');
    $pdf->SetDrawColor(...FacturaPDF::AZUL);
    $y0 = $pdf->GetY();
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->SetFillColor(...FacturaPDF::AZUL_CLARO);
    $pdf->Rect(10, $y0, 188, 24, 'D');
    $pdf->SetXY(12, $y0 + 2);
    $pdf->Cell(25, 5, cp1252('NOMBRE:'), 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->Cell(0, 5, cp1252($pedido['CLIENTE']), 0, 1, 'L');
    $pdf->SetX(12); $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->Cell(25, 5, cp1252('DOCUMENTO:'), 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->Cell(70, 5, cp1252(($pedido['TIPO_DOC'] ?: '') . ' ' . ($pedido['DOCUMENTO'] ?: '-')), 0, 0, 'L');
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->Cell(25, 5, cp1252('TELEFONO:'), 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->Cell(0, 5, cp1252($pedido['TELEFONO'] ?: '-'), 0, 1, 'L');
    $pdf->SetX(12); $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->Cell(25, 5, cp1252('CORREO:'), 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->Cell(70, 5, cp1252($pedido['CORREO']), 0, 0, 'L');
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->Cell(25, 5, cp1252('METODO PAGO:'), 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->Cell(0, 5, cp1252($pedido['METODO_PAGO'] ?: '-'), 0, 1, 'L');
    if ($pedido['NUMERO_GUIA']) {
        $pdf->SetX(12); $pdf->SetFont('Helvetica', 'B', 8.5);
        $pdf->Cell(25, 5, cp1252('ENVIO A:'), 0, 0, 'L');
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->Cell(0, 5, cp1252($pedido['DIRECCION_DESTINO'] . ', ' . $pedido['CIUDAD_DESTINO'] . '  (Guia ' . $pedido['NUMERO_GUIA'] . ')'), 0, 1, 'L');
    }
    $pdf->Ln(4);

    // --- Tabla de items ---
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->SetFillColor(...FacturaPDF::AZUL);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(25, 8, cp1252('CODIGO'), 1, 0, 'C', true);
    $pdf->Cell(16, 8, cp1252('CANT.'), 1, 0, 'C', true);
    $pdf->Cell(79, 8, cp1252('DESCRIPCION'), 1, 0, 'L', true);
    $pdf->Cell(32, 8, cp1252('PRECIO UNIT.'), 1, 0, 'R', true);
    $pdf->Cell(36, 8, cp1252('IMPORTE'), 1, 1, 'R', true);

    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->SetTextColor(40, 40, 40);
    $fila_par = false;
    foreach ($items as $it) {
        $variante = trim(($it['TAMAÑOS'] ?? '') . ' / ' . ($it['COLOR'] ?? ''), ' /');
        $descripcion = $it['NOMBRE'] . ($variante ? ' - ' . $variante : '');
        if (!empty($it['ESTAMPADO'])) { $descripcion .= ' · Estampado: ' . $it['ESTAMPADO']; }
        $codigo = $it['SKU_CODIGO'] ?: ('PRD-' . str_pad((string)$it['ID'], 3, '0', STR_PAD_LEFT));

        $pdf->SetFillColor($fila_par ? 247 : 255, $fila_par ? 249 : 255, $fila_par ? 252 : 255);
        $pdf->Cell(25, 7, cp1252($codigo), 1, 0, 'C', true);
        $pdf->Cell(16, 7, (string)(int)$it['CANTIDAD'], 1, 0, 'C', true);
        $pdf->Cell(79, 7, cp1252($descripcion), 1, 0, 'L', true);
        $pdf->Cell(32, 7, money((float)$it['PRECIO']), 1, 0, 'R', true);
        $pdf->Cell(36, 7, money((float)$it['SUBTOTAL']), 1, 1, 'R', true);
        $fila_par = !$fila_par;
    }

    // --- Totales ---
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->SetFillColor(...FacturaPDF::AZUL_CLARO);
    $pdf->SetTextColor(30, 30, 30);
    // El total del pedido ya incluye el envio (modelo/envio_costo.php); aqui se separa para que las cuentas cuadren.
    $envio_cobrado = envio_costo_pedido($conexion, (int)$pedido['ID']);
    $pdf->Cell(152, 8, cp1252('SUBTOTAL PRODUCTOS'), 1, 0, 'R', true);
    $pdf->Cell(36, 8, money((float)$pedido['TOTAL'] - $envio_cobrado), 1, 1, 'R', true);
    $pdf->Cell(152, 8, cp1252('ENVIO'), 1, 0, 'R', true);
    $pdf->Cell(36, 8, $envio_cobrado > 0 ? money($envio_cobrado) : cp1252('GRATIS'), 1, 1, 'R', true);

    $pdf->SetFillColor(...FacturaPDF::AZUL);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Helvetica', 'B', 10.5);
    $pdf->Cell(152, 9, cp1252('TOTAL A PAGAR'), 1, 0, 'R', true);
    $pdf->Cell(36, 9, money((float)$pedido['TOTAL']) . ' COP', 1, 1, 'R', true);

    $pdf->SetTextColor(70, 70, 70);
    $pdf->SetFont('Helvetica', 'I', 8);
    $pdf->Cell(188, 6, cp1252('(SON: ' . numero_a_letras((int)round((float)$pedido['TOTAL'])) . ' PESOS COLOMBIANOS M/CTE)'), 0, 1, 'L');
    $pdf->Ln(4);

    // --- Cuadro de datos de pago (reemplaza el clasico "datos bancarios":
    //     aqui el pago ya se proceso dentro del propio sistema) ---
    $pdf->SetDrawColor(210, 210, 210);
    $y0 = $pdf->GetY();
    $pdf->Rect(10, $y0, 188, 20, 'D');
    $pdf->SetXY(12, $y0 + 2);
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(35, 5, cp1252('Metodo de pago:'), 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->Cell(0, 5, cp1252($pedido['METODO_PAGO'] ?: '-'), 0, 1, 'L');
    $pdf->SetX(12); $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->Cell(35, 5, cp1252('Referencia:'), 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->Cell(0, 5, cp1252($pedido['REFERENCIA_EXTERNA'] ?: '-'), 0, 1, 'L');
    $pdf->SetX(12); $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->Cell(35, 5, cp1252('Comprobante No.:'), 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->Cell(0, 5, cp1252($pedido['NUMERO_DOC'] ?: '-'), 0, 1, 'L');

    $pdf->Output('F', $ruta_salida); // 'F' = guardar en disco (no imprimir al navegador)
    return $pedido;
}
