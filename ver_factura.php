<?php
// ver_factura.php — genera (o reutiliza) el PDF de la factura de un pedido y
// lo muestra en el navegador. El cliente solo puede ver SU propia factura;
// el staff (administrador o atencion al cliente) puede ver cualquiera.

require_once __DIR__ . '/config/seguridad.php';
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
require_once 'modelo/factura.php';

const ID_ROL_ATENCION_CLIENTE = 4;

$id_pedido = (int)($_GET['pedido'] ?? 0);
if ($id_pedido <= 0) {
    http_response_code(400);
    die('Falta indicar el pedido.');
}

// Permisos: el cliente solo ve la suya; el resto del personal necesita ser
// administrador o atencion al cliente (quienes atienden dudas de facturacion).
if (es_cliente()) {
    $stmt = $conexion->prepare("SELECT ID FROM pedidos WHERE ID = ? AND ID_USUARIO = ?");
    $stmt->bind_param("ii", $id_pedido, $_SESSION['usuario_id']);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        http_response_code(403);
        die('No tienes permiso para ver esta factura.');
    }
} elseif (!es_administrador() && (int)($_SESSION['id_rol'] ?? 0) !== ID_ROL_ATENCION_CLIENTE) {
    http_response_code(403);
    die('No tienes permiso para ver facturas.');
}

// Las facturas ya generadas se guardan en storage/facturas/ para no repetir
// el PDF en cada clic; si por algun motivo no existe el archivo (ej. se
// perdio en un redeploy), se vuelve a generar al vuelo desde la BD.
// La factura solo existe cuando el pago esta APROBADO (asi tambien lo dicen la tienda y el panel). Antes, cambiando
// el numero en la direccion se generaba y guardaba un PDF "PENDIENTE" que quedaba asi aunque el pago se rechazara.
$stmt = $conexion->prepare("SELECT ESTADO_PAGO FROM pagos WHERE ID_PEDIDO = ? ORDER BY ID DESC LIMIT 1");
$stmt->bind_param("i", $id_pedido);
$stmt->execute();
$estado_pago = $stmt->get_result()->fetch_row()[0] ?? null;
if ($estado_pago !== 'APROBADO') {
    http_response_code($estado_pago === null ? 404 : 409);
    die($estado_pago === null ? 'Ese pedido no existe.' : 'La factura de este pedido todavía no se ha emitido: se genera cuando el pago queda aprobado.');
}

$carpeta = __DIR__ . '/storage/facturas';
if (!is_dir($carpeta)) { mkdir($carpeta, 0755, true); }
$ruta_pdf = $carpeta . '/factura_pedido_' . $id_pedido . '.pdf';

if (!file_exists($ruta_pdf)) {
    $pedido = generar_factura_pdf($conexion, $id_pedido, $ruta_pdf);
    if (!$pedido) {
        http_response_code(404);
        die('Ese pedido no existe.');
    }
}

header('Content-Type: application/pdf');
// inline = se abre en el navegador; el nombre sugerido es el que ve el
// usuario si decide guardarla con "Descargar".
header('Content-Disposition: inline; filename="' . basename($ruta_pdf) . '"');
header('Content-Length: ' . filesize($ruta_pdf));
readfile($ruta_pdf);
exit();
