<?php
// cliente/pago_simulado.php
// Solo para la pasarela SIMULADA (APP_ENV=local): hace de "servidor de la
// pasarela". Firma un aviso con el secreto de la simulada y lo entrega al mismo
// manejador de webhooks que usa Wompi (webhooks/procesar.php) -- asi el flujo de
// demostracion pasa por la misma validacion de firma, idempotencia y monto que
// uno real. En produccion esta pasarela no existe y este archivo responde 403.

require_once __DIR__ . '/../config/seguridad.php';
require_once __DIR__ . '/../modelo/conexion.php';
require_once __DIR__ . '/../modelo/sesion.php';
require_once __DIR__ . '/../webhooks/procesar.php';

header('Content-Type: application/json; charset=utf-8');

if (!sesion_cliente_opcional($conexion) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(401);
    echo json_encode(['error' => 'sesion_invalida']);
    exit();
}
validar_csrf();

if (!SimuladaPasarela::disponible()) {
    http_response_code(403);
    echo json_encode(['error' => 'pasarela_simulada_bloqueada']);
    exit();
}

$id_pedido = (int)($_POST['id_pedido'] ?? 0);
$resultado = ($_POST['resultado'] ?? '') === 'APROBADA' ? 'APROBADA' : 'RECHAZADA';

// Solo el dueño del pedido, y solo un pago que siga pendiente y se cobre por pasarela.
$stmt = $conexion->prepare(
    "SELECT pg.REFERENCIA_EXTERNA, pe.TOTAL, mp.NOMBRE AS METODO
     FROM pagos pg JOIN pedidos pe ON pg.ID_PEDIDO = pe.ID JOIN metodo_pagos mp ON mp.ID = pe.ID_METODO_PAGO
     WHERE pe.ID = ? AND pe.ID_USUARIO = ? AND pg.ESTADO_PAGO = 'PENDIENTE'"
);
$stmt->bind_param("ii", $id_pedido, $_SESSION['usuario_id']);
$stmt->execute();
$fila = $stmt->get_result()->fetch_assoc();
// Efectivo no pasa por la pasarela: ese pago solo lo aprueba el personal desde el panel.
if (!$fila || !FabricaPasarelas::metodoUsaPasarela($fila['METODO'])) {
    http_response_code(404);
    echo json_encode(['error' => 'pedido_no_encontrado']);
    exit();
}

$cuerpo = json_encode([
    'evento_id'      => 'sim-' . bin2hex(random_bytes(6)),
    'referencia'     => $fila['REFERENCIA_EXTERNA'],
    'estado'         => $resultado,
    'transaccion_id' => 'SIM-' . strtoupper(bin2hex(random_bytes(4))),
    'monto_centavos' => (int)round((float)$fila['TOTAL'] * 100),
]);

[$codigo, $texto] = manejar_webhook('simulada', $cuerpo, ['x-firma' => SimuladaPasarela::firmar($cuerpo)], []);
http_response_code($codigo === 200 ? 200 : 502);
echo json_encode(['ok' => $codigo === 200]);
