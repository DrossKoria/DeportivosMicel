<?php
// ajax_estado_pago.php
// Endpoint liviano que cliente/pago_qr.php consulta cada pocos segundos
// (fetch, no recarga la pagina) para saber si la pasarela ya confirmo el
// pago. Solo responde el estado de un pedido que pertenezca al cliente que
// esta preguntando -- nunca el de otra persona.

require_once __DIR__ . '/config/seguridad.php';
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';

header('Content-Type: application/json; charset=utf-8');

if (!sesion_cliente_opcional($conexion, false)) { // consulta automatica cada 3 s: no cuenta como actividad
    http_response_code(401);
    echo json_encode(['error' => 'sesion_invalida']);
    exit();
}

$id_pedido = (int)($_GET['pedido'] ?? 0);
if ($id_pedido <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'falta_pedido']);
    exit();
}

$stmt = $conexion->prepare(
    "SELECT pg.ESTADO_PAGO
     FROM pagos pg
     JOIN pedidos pe ON pg.ID_PEDIDO = pe.ID
     WHERE pe.ID = ? AND pe.ID_USUARIO = ?"
);
$stmt->bind_param("ii", $id_pedido, $_SESSION['usuario_id']);
$stmt->execute();
$fila = $stmt->get_result()->fetch_assoc();

if (!$fila) {
    http_response_code(404);
    echo json_encode(['error' => 'pedido_no_encontrado']);
    exit();
}

echo json_encode(['estado' => $fila['ESTADO_PAGO']]);
