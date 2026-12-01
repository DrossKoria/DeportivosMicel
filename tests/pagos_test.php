<?php
// tests/pagos_test.php  -  Uso: php tests/pagos_test.php
// Prueba la parte del dinero (modelo/pagos_resultado.php) contra una base de datos APARTE
// ("<DB_NAME>_test", creada desde sql/deportivos_micel.sql): nunca toca la base real.
// Casos: aviso con monto distinto, aviso repetido, pago aprobado (factura + ingreso), aviso
// despues de un estado final, pago rechazado (stock devuelto) y cancelar dos veces el mismo pedido.

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../config/entorno.php';
$base_real = (string)env('DB_NAME', 'deportivos_micel');
$_ENV['DB_NAME'] = $base_real . '_test';
$_ENV['SMTP_HOST'] = '127.0.0.1'; // sin correo real: la conexion se rechaza al instante
$_ENV['SMTP_PORT'] = '1';

// 1) Base de prueba nueva a partir del volcado.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$srv = db_conectar('');
$srv->query("DROP DATABASE IF EXISTS `{$_ENV['DB_NAME']}`");
$srv->query("CREATE DATABASE `{$_ENV['DB_NAME']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
$srv->select_db($_ENV['DB_NAME']);
$srv->set_charset('utf8mb4');
require_once __DIR__ . '/_sql.php';
sql_ejecutar_archivo($srv, __DIR__ . '/../sql/deportivos_micel.sql'); // tablas, datos y procedimientos almacenados
$srv->close();

require_once __DIR__ . '/../config/db.php';          // $conn ya apunta a la base de prueba
require_once __DIR__ . '/../modelo/pagos_resultado.php';
require_once __DIR__ . '/../modelo/pasarelas/FabricaPasarelas.php';

$total = 0; $fallos = 0;
function t(string $nombre, bool $ok, string $detalle = ''): void {
    global $total, $fallos;
    $total++;
    if (!$ok) { $fallos++; echo "  FALLO $nombre $detalle\n"; }
}
function uno(string $sql) { global $conn; return $conn->query($sql)->fetch_row()[0] ?? null; }

// Pedido de prueba: 2 unidades del producto 1, pago PENDIENTE por $100.000. IDs altos para no
// chocar con los PDF de facturas reales de storage/facturas.
function crear_pedido_prueba(int $id, string $ref): void {
    global $conn;
    $conn->query("INSERT INTO pedidos (ID, ID_USUARIO, ID_ESTADO, ID_METODO_PAGO, TOTAL) VALUES ($id, 1, 1, 1, 100000)");
    $conn->query("INSERT INTO detalle_pedido (ID_PEDIDO, ID_PRODUCTOS, CANTIDAD, PRECIO, SUBTOTAL) VALUES ($id, 1, 2, 50000, 100000)");
    $conn->query("UPDATE productos SET STOCK_ACTUAL = STOCK_ACTUAL - 2 WHERE ID = 1");
    $conn->query("INSERT INTO pagos (ID_PEDIDO, ID_METODO_PAGO, MONTO, REFERENCIA_EXTERNA, ESTADO_PAGO, FECHA_PAGO) VALUES ($id, 1, 100000, '$ref', 'PENDIENTE', NOW())");
}
function aviso(string $evento, string $ref, string $estado, int $centavos): string {
    global $conn;
    return procesar_resultado_pasarela($conn, [
        'pasarela' => 'simulada', 'evento_id' => $evento, 'referencia' => $ref, 'estado' => $estado,
        'transaccion_id' => 'TX-' . $evento, 'monto_centavos' => $centavos, 'payload' => '{}',
    ])['resultado'];
}

$stock_inicial = (int)uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = 1");

// --- Pedido A: aprobacion ---
crear_pedido_prueba(900001, 'TEST-A');
t('monto distinto no aprueba', aviso('ev1', 'TEST-A', 'APROBADA', 5000000) === 'monto_invalido');
t('sigue pendiente', uno("SELECT ESTADO_PAGO FROM pagos WHERE REFERENCIA_EXTERNA='TEST-A'") === 'PENDIENTE');
t('aviso repetido se ignora', aviso('ev1', 'TEST-A', 'APROBADA', 10000000) === 'duplicado');
t('aprobado', aviso('ev2', 'TEST-A', 'APROBADA', 10000000) === 'aplicado');
t('estado APROBADO', uno("SELECT ESTADO_PAGO FROM pagos WHERE REFERENCIA_EXTERNA='TEST-A'") === 'APROBADO');
t('factura creada', (int)uno("SELECT COUNT(*) FROM comprobantes WHERE ID_PEDIDO = 900001 AND TIPO='FACTURA'") === 1);
t('ingreso contable', (float)uno("SELECT SUM(MONTO) FROM contabilidad WHERE ID_PEDIDO = 900001 AND TIPO_MOVIMIENTO='INGRESO'") === 100000.0);
t('estado final no cambia', aviso('ev3', 'TEST-A', 'RECHAZADA', 10000000) === 'ya_procesado');
t('referencia desconocida', aviso('ev4', 'NO-EXISTE', 'APROBADA', 100) === 'referencia_desconocida');

// --- Pedido B: rechazo devuelve el stock y cancela ---
crear_pedido_prueba(900002, 'TEST-B');
t('rechazado', aviso('ev5', 'TEST-B', 'RECHAZADA', 10000000) === 'aplicado');
t('pedido cancelado', (int)uno("SELECT ID_ESTADO FROM pedidos WHERE ID = 900002") === 5);
t('stock devuelto', (int)uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = 1") === $stock_inicial - 2, '(solo quedan reservadas las 2 del pedido A)');

// --- Cancelar dos veces no devuelve el stock dos veces ---
$conn->begin_transaction();
pagos_cancelar_pedido($conn, 900002, 'otra vez');
$conn->commit();
t('no devuelve dos veces', (int)uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = 1") === $stock_inicial - 2);

// --- Validar contra la factura antes de aprobar a mano ---
crear_pedido_prueba(900004, 'TEST-D');
$id_d = (int)uno("SELECT ID FROM pagos WHERE REFERENCIA_EXTERNA='TEST-D'");
t('validar: monto exacto cuadra', pagos_validar_contra_factura($conn, $id_d, 100000) === null);
t('validar: .00 tambien cuadra', pagos_validar_contra_factura($conn, $id_d, 100000.00) === null);
$msg = (string)pagos_validar_contra_factura($conn, $id_d, 90000);
t('validar: faltan $10.000', str_contains($msg, 'faltan $10.000'), $msg);
$msg = (string)pagos_validar_contra_factura($conn, $id_d, 100500);
t('validar: sobran $500', str_contains($msg, 'sobran $500'), $msg);
$conn->query("UPDATE detalle_pedido SET SUBTOTAL = 90000 WHERE ID_PEDIDO = 900004");
t('validar: factura que no cuadra', str_contains((string)pagos_validar_contra_factura($conn, $id_d, 100000), 'no cuadra'));
$conn->query("UPDATE detalle_pedido SET SUBTOTAL = 100000 WHERE ID_PEDIDO = 900004");
$conn->query("UPDATE pagos SET MONTO = 80000 WHERE ID = $id_d");
t('validar: pago registrado distinto', str_contains((string)pagos_validar_contra_factura($conn, $id_d, 100000), 'pago registrado'));
t('validar: pago inexistente', pagos_validar_contra_factura($conn, 999999, 100) === 'El pago no existe.');

// --- Vencimiento automatico (cron) usa la misma logica ---
crear_pedido_prueba(900003, 'TEST-C');
$conn->query("UPDATE pagos SET FECHA_PAGO = DATE_SUB(NOW(), INTERVAL 6 DAY) WHERE REFERENCIA_EXTERNA = 'TEST-C'");
require_once __DIR__ . '/../cron/cancelar_pagos_vencidos.php';
t('cron cancela vencidos', procesar_pagos_vencidos($conn) >= 1);
t('cron: pago rechazado', uno("SELECT ESTADO_PAGO FROM pagos WHERE REFERENCIA_EXTERNA='TEST-C'") === 'RECHAZADO');
t('cron: nota para el panel', str_contains((string)uno("SELECT NOTAS FROM pedidos WHERE ID = 900003"), 'pago pendiente vencido'));
t('cron: stock devuelto', (int)uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = 1") === $stock_inicial - 4); // A y D siguen reservados

// --- Efectivo (contra entrega): un pedido que ya salio no vence; uno que nunca salio, si ---
$id_efectivo = (int)uno("SELECT ID FROM metodo_pagos WHERE NOMBRE = 'Efectivo'");
foreach ([[900005, 'TEST-E1', 'En Ruta'], [900006, 'TEST-E2', 'Preparacion']] as [$id, $ref, $etapa]) {
    crear_pedido_prueba($id, $ref);
    $conn->query("UPDATE pedidos SET ID_METODO_PAGO = $id_efectivo WHERE ID = $id");
    $conn->query("UPDATE pagos SET ID_METODO_PAGO = $id_efectivo, FECHA_PAGO = DATE_SUB(NOW(), INTERVAL 8 DAY) WHERE ID_PEDIDO = $id");
    $conn->query("INSERT INTO envios (ID_PEDIDO, NUMERO_GUIA, TRANSPORTISTA, DIRECCION_DESTINO, CIUDAD_DESTINO, ESTADO_ACTUAL) VALUES ($id, 'GU-$ref', 'Servientrega', 'Calle 1 # 2-3', 'Bogotá', '$etapa')");
}
procesar_pagos_vencidos($conn);
t('cron: efectivo en camino NO se cancela', uno("SELECT ESTADO_PAGO FROM pagos WHERE ID_PEDIDO = 900005") === 'PENDIENTE');
t('cron: efectivo que nunca salio SI se cancela', uno("SELECT ESTADO_PAGO FROM pagos WHERE ID_PEDIDO = 900006") === 'RECHAZADO');

// --- Render/Docker: sin archivo .env las claves llegan como variables de entorno ---
putenv('MICEL_PRUEBA_ENV=desde-el-servidor');
t('env() lee variables de entorno del servidor', env('MICEL_PRUEBA_ENV') === 'desde-el-servidor' && env('MICEL_NO_EXISTE', 'def') === 'def');
putenv('MICEL_PRUEBA_ENV');

// --- Sin llaves reales de Wompi solo se ofrece Efectivo ---
$_ENV['APP_ENV'] = 'production'; $_ENV['PASARELA_ACTIVA'] = 'wompi';
$_ENV['WOMPI_PUBLIC_KEY'] = 'pub_test_xxxxxxxxxxxx'; $_ENV['WOMPI_INTEGRITY_SECRET'] = 'x'; $_ENV['WOMPI_EVENTS_SECRET'] = 'y';
$metodos = [['NOMBRE' => 'Nequi'], ['NOMBRE' => 'Efectivo'], ['NOMBRE' => 'PSE']];
t('sin llaves de Wompi: solo Efectivo', array_column(FabricaPasarelas::metodosOfrecidos($metodos), 'NOMBRE') === ['Efectivo']);
$_ENV['WOMPI_PUBLIC_KEY'] = 'pub_prod_AbC123'; $_ENV['WOMPI_INTEGRITY_SECRET'] = 'prod_integrity_Z9'; $_ENV['WOMPI_EVENTS_SECRET'] = 'prod_events_Q1';
t('con llaves de Wompi: todos los metodos', count(FabricaPasarelas::metodosOfrecidos($metodos)) === 3);
t('efectivo es contra entrega', FabricaPasarelas::esContraEntrega('Efectivo') && !FabricaPasarelas::esContraEntrega('Nequi'));

// Limpieza: base de prueba y PDF generados.
foreach ([900001, 900002, 900003, 900004, 900005, 900006] as $id) { @unlink(__DIR__ . "/../storage/facturas/factura_pedido_$id.pdf"); }
$conn->query("DROP DATABASE `{$_ENV['DB_NAME']}`");

echo "\n$total pruebas, $fallos fallos\n";
exit($fallos ? 1 : 0);
