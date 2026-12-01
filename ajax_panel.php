<?php
// ajax_panel.php
// Endpoint para que el panel principal se actualice sin recargar la pagina:
// estadisticas (ventas confirmadas, pedidos activos), notificaciones reales
// (stock bajo, pagos aprobados recientes, pedidos en preparacion) y el buscador
// global (productos, pedidos, clientes).

require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';

header('Content-Type: application/json; charset=utf-8');

// Misma revision de sesion que el resto del sitio (token activo, cuenta ACTIVA y rol actual),
// pero respondiendo 401 en JSON en vez de redirigir al login. false: el refresco automatico
// cada 20 s no cuenta como actividad (si no, la sesion nunca venceria por inactividad).
if (!sesion_cliente_opcional($conexion, false)) {
    http_response_code(401);
    echo json_encode(['error' => 'sesion_invalida']);
    exit();
}

// Este endpoint expone datos internos (ventas, todos los pedidos, todos los
// clientes); igual que bloquear_clientes() en las paginas del panel, pero en
// JSON: si quien llama es un cliente, se le niega el acceso con 403.
if (es_cliente()) {
    http_response_code(403);
    echo json_encode(['error' => 'no_autorizado']);
    exit();
}

$UMBRAL_STOCK_BAJO = 5;
$accion = $_GET['accion'] ?? 'stats';

function obtener_stats($conexion, $umbral) {
    $ventas = $conexion->query("SELECT COALESCE(SUM(MONTO), 0) AS TOTAL FROM pagos WHERE ESTADO_PAGO = 'APROBADO'")->fetch_assoc()['TOTAL'];
    $totales = (int)$conexion->query("SELECT COUNT(*) AS N FROM pedidos")->fetch_assoc()['N'];
    $activos = (int)$conexion->query(
        "SELECT COUNT(*) AS N FROM pedidos pe JOIN estados_pedidos ep ON pe.ID_ESTADO = ep.ID
         WHERE ep.NOMBRE NOT IN ('Entregado', 'Cancelado')"
    )->fetch_assoc()['N'];
    $stock_bajo = (int)$conexion->query(
        "SELECT COUNT(*) AS N FROM productos WHERE PRODUCTO_ACTIVO = 1 AND STOCK_ACTUAL <= $umbral"
    )->fetch_assoc()['N'];

    return [
        'ventas_confirmadas' => number_format($ventas, 0, ',', '.'),
        'pedidos_activos' => $activos,
        'pedidos_totales' => $totales,
        'stock_bajo' => $stock_bajo,
        'hora' => date('H:i:s'),
    ];
}

function obtener_notificaciones($conexion, $umbral) {
    $notis = [];

    $bajos = $conexion->query(
        "SELECT NOMBRE, STOCK_ACTUAL FROM productos WHERE PRODUCTO_ACTIVO = 1 AND STOCK_ACTUAL <= $umbral
         ORDER BY STOCK_ACTUAL ASC LIMIT 3"
    )->fetch_all(MYSQLI_ASSOC);
    foreach ($bajos as $b) {
        $notis[] = [
            'icono' => 'warning', 'color' => 'warning',
            'titulo' => 'Stock',
            'texto' => '"' . $b['NOMBRE'] . '" con stock bajo (' . $b['STOCK_ACTUAL'] . ' uds.)',
            'link' => 'inventario.php',
        ];
    }

    $pagos = $conexion->query(
        "SELECT pg.ID_PEDIDO, pg.MONTO, pg.FECHA_PAGO FROM pagos pg
         WHERE pg.ESTADO_PAGO = 'APROBADO' ORDER BY pg.FECHA_PAGO DESC LIMIT 3"
    )->fetch_all(MYSQLI_ASSOC);
    foreach ($pagos as $p) {
        $notis[] = [
            'icono' => 'payments', 'color' => 'success',
            'titulo' => date('d/m H:i', strtotime($p['FECHA_PAGO'])),
            'texto' => 'Pago aprobado por $' . number_format($p['MONTO'], 0, ',', '.') . ' (Pedido #' . $p['ID_PEDIDO'] . ')',
            'link' => 'pagos.php',
        ];
    }

    $prep = $conexion->query(
        "SELECT pe.ID FROM pedidos pe JOIN estados_pedidos ep ON pe.ID_ESTADO = ep.ID
         WHERE ep.NOMBRE = 'Preparacion' ORDER BY pe.FECHA_DE_CREACION DESC LIMIT 3"
    )->fetch_all(MYSQLI_ASSOC);
    foreach ($prep as $pd) {
        $notis[] = [
            'icono' => 'local_shipping', 'color' => 'primary',
            'titulo' => 'Pedidos',
            'texto' => 'Pedido #' . $pd['ID'] . ' está en preparación',
            'link' => 'rastreo.php',
        ];
    }

    // Pedidos cancelados automaticamente por pago pendiente vencido (ver
    // cron/cancelar_pagos_vencidos.php) -- se reconocen por la nota que ese
    // script deja, y solo se muestran si se cancelaron en las ultimas 24h,
    // para que la notificacion no se quede pegada para siempre.
    $vencidos = $conexion->query(
        "SELECT ID, TOTAL FROM pedidos
         WHERE ID_ESTADO = 5 AND NOTAS LIKE '%pago pendiente vencido%'
           AND FECHA_DE_ACTUALIZACIÓN > DATE_SUB(NOW(), INTERVAL 1 DAY)
         ORDER BY FECHA_DE_ACTUALIZACIÓN DESC LIMIT 3"
    )->fetch_all(MYSQLI_ASSOC);
    foreach ($vencidos as $v) {
        $notis[] = [
            'icono' => 'cancel', 'color' => 'dark',
            'titulo' => 'Pago vencido',
            'texto' => 'Pedido #' . $v['ID'] . ' cancelado solo: el pago quedó pendiente más de 5 días',
            'link' => 'pagos.php',
        ];
    }

    // PQRS sin atender (tienen plazo legal de respuesta). Si la tabla aun no existe, se omite.
    try {
        $pqrs = $conexion->query(
            "SELECT RADICADO, TIPO, CREADO_EN FROM pqrs WHERE ESTADO = 'Recibida' ORDER BY ID ASC LIMIT 3"
        )->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        $pqrs = [];
    }
    foreach ($pqrs as $q) {
        $notis[] = [
            'icono' => 'assignment', 'color' => 'warning',
            'titulo' => 'PQRS sin responder',
            'texto' => $q['RADICADO'] . ' · ' . $q['TIPO'] . ' (radicada el ' . date('d/m', strtotime($q['CREADO_EN'])) . ')',
            'link' => 'pqrs.php',
        ];
    }

    return ['notificaciones' => $notis, 'total' => count($notis)];
}

function obtener_pedidos_recientes($conexion) {
    $badges = ['Preparacion' => 'secondary', 'Despacho' => 'info', 'En Ruta' => 'warning', 'Entregado' => 'success', 'Cancelado' => 'dark'];
    $pedidos = $conexion->query(
        "SELECT pe.ID, pe.TOTAL, ep.NOMBRE AS ESTADO, u.NOMBRE AS CLIENTE
         FROM pedidos pe
         JOIN estados_pedidos ep ON pe.ID_ESTADO = ep.ID
         JOIN usuarios u ON pe.ID_USUARIO = u.ID
         ORDER BY pe.FECHA_DE_CREACION DESC LIMIT 5"
    )->fetch_all(MYSQLI_ASSOC);
    $filas = array_map(function ($p) use ($badges) {
        return [
            'id' => $p['ID'],
            'cliente' => $p['CLIENTE'],
            'estado' => texto_estado($p['ESTADO']),
            'badge' => $badges[$p['ESTADO']] ?? 'secondary',
            'total' => number_format($p['TOTAL'], 0, ',', '.'),
        ];
    }, $pedidos);
    return ['pedidos' => $filas];
}

function obtener_stock_categoria($conexion) {
    $filas = $conexion->query(
        "SELECT c.NOMBRE AS CATEGORIA, COALESCE(SUM(p.STOCK_ACTUAL), 0) AS STOCK
         FROM categoria c LEFT JOIN productos p ON p.ID_CATEGORIA = c.ID AND p.PRODUCTO_ACTIVO = 1
         WHERE c.ACTIVA = 1
         GROUP BY c.ID, c.NOMBRE
         ORDER BY c.NOMBRE"
    )->fetch_all(MYSQLI_ASSOC);
    return [
        'labels' => array_column($filas, 'CATEGORIA'),
        'data' => array_map('intval', array_column($filas, 'STOCK')),
    ];
}

function obtener_alertas_inventario($conexion, $umbral) {
    $filas = $conexion->query(
        "SELECT NOMBRE, STOCK_ACTUAL FROM productos
         WHERE PRODUCTO_ACTIVO = 1 AND STOCK_ACTUAL <= $umbral
         ORDER BY STOCK_ACTUAL ASC"
    )->fetch_all(MYSQLI_ASSOC);
    return ['productos' => $filas];
}

// RF Rendimiento: en vez de que el panel principal haga 5 peticiones y 5
// tandas de consultas por separado cada 20s, esta accion junta todo en una
// sola respuesta (misma informacion, 80% menos idas y vueltas al servidor).
if ($accion === 'dashboard_completo') {
    echo json_encode([
        'stats' => obtener_stats($conexion, $UMBRAL_STOCK_BAJO),
        'notificaciones' => obtener_notificaciones($conexion, $UMBRAL_STOCK_BAJO),
        'pedidos_recientes' => obtener_pedidos_recientes($conexion),
        'stock_categoria' => obtener_stock_categoria($conexion),
        'alertas_inventario' => obtener_alertas_inventario($conexion, $UMBRAL_STOCK_BAJO),
    ]);
    exit();
}

if ($accion === 'stats') {
    echo json_encode(obtener_stats($conexion, $UMBRAL_STOCK_BAJO));
    exit();
}

if ($accion === 'notificaciones') {
    echo json_encode(obtener_notificaciones($conexion, $UMBRAL_STOCK_BAJO));
    exit();
}

if ($accion === 'buscar') {
    $q = trim($_GET['q'] ?? '');
    $resultados = [];
    if ($q !== '') {
        $like = '%' . $q . '%';

        $stmt = $conexion->prepare(
            "SELECT ID, NOMBRE, SKU_CODIGO FROM productos WHERE (NOMBRE LIKE ? OR SKU_CODIGO LIKE ?) AND PRODUCTO_ACTIVO = 1 LIMIT 5"
        );
        $stmt->bind_param("ss", $like, $like);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $p) {
            $resultados[] = ['tipo' => 'Producto', 'texto' => $p['NOMBRE'] . ($p['SKU_CODIGO'] ? ' (' . $p['SKU_CODIGO'] . ')' : ''), 'link' => 'productos.php'];
        }

        $stmt = $conexion->prepare("SELECT NOMBRE FROM usuarios WHERE NOMBRE LIKE ? LIMIT 5");
        $stmt->bind_param("s", $like);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $u) {
            $resultados[] = ['tipo' => 'Cliente', 'texto' => $u['NOMBRE'], 'link' => 'pedidos.php'];
        }

        if (ctype_digit($q)) {
            $stmt = $conexion->prepare(
                "SELECT pe.ID, pe.TOTAL, u.NOMBRE FROM pedidos pe JOIN usuarios u ON pe.ID_USUARIO = u.ID WHERE pe.ID = ? LIMIT 1"
            );
            $stmt->bind_param("i", $q);
            $stmt->execute();
            $pedido = $stmt->get_result()->fetch_assoc();
            if ($pedido) {
                $resultados[] = ['tipo' => 'Pedido', 'texto' => '#' . $pedido['ID'] . ' — ' . $pedido['NOMBRE'] . ' ($' . number_format($pedido['TOTAL'], 0, ',', '.') . ')', 'link' => 'pedidos.php'];
            }
        }
    }
    echo json_encode(['resultados' => $resultados]);
    exit();
}

if ($accion === 'pedidos_recientes') {
    echo json_encode(obtener_pedidos_recientes($conexion));
    exit();
}

if ($accion === 'stock_categoria') {
    echo json_encode(obtener_stock_categoria($conexion));
    exit();
}

if ($accion === 'alertas_inventario') {
    echo json_encode(obtener_alertas_inventario($conexion, $UMBRAL_STOCK_BAJO));
    exit();
}

if ($accion === 'mis_sesiones') {
    $sql = $conexion->prepare(
        "SELECT ID, IP_ORIGEN, DISPOSITIVO, FECHA_DE_CREACION, TOKEN
         FROM sesiones WHERE ID_USUARIO = ? AND ACTIVA = 1 AND EXPIRA_EN > NOW()
         ORDER BY FECHA_DE_CREACION DESC"
    );
    $sql->bind_param("i", $_SESSION['usuario_id']);
    $sql->execute();
    $sesiones = $sql->get_result()->fetch_all(MYSQLI_ASSOC);

    $filas = array_map(function ($s) {
        return [
            'id' => $s['ID'],
            'ip' => $s['IP_ORIGEN'] ?: 'IP desconocida',
            'dispositivo' => $s['DISPOSITIVO'] ?: '—',
            'fecha' => date('d/m/Y H:i', strtotime($s['FECHA_DE_CREACION'])),
            'es_actual' => $s['TOKEN'] === ($_SESSION['token'] ?? ''),
        ];
    }, $sesiones);

    echo json_encode(['sesiones' => $filas]);
    exit();
}

http_response_code(400);
echo json_encode(['error' => 'accion_invalida']);
