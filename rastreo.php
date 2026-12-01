<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
require_once 'modelo/fecha.php';
$page_title = "Rastreo de Pedido";
$active_page = "rastreo";

include 'controlador/registrar_envio.php';
include 'controlador/avanzar_envio.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$es_cliente = ($_SESSION['id_rol'] ?? null) == 1;
$ETAPAS = ['Preparacion', 'Despacho', 'En Ruta', 'Entregado'];

// --- RF2: consulta publica por numero de guia ---
$envio = null;
$historial = [];
$error_busqueda = "";
require_once 'modelo/validaciones.php';
$numero_guia = val_codigo_normalizar($_GET['guia'] ?? '');
if ($numero_guia !== '' && ($error_formato = validar_numero_guia($numero_guia)) !== null) {
    // Formato imposible: se explica en vez de decir "no se encontro" (y no se consulta la BD).
    $error_busqueda = $error_formato;
    $numero_guia_consulta = '';
} else {
    $numero_guia_consulta = $numero_guia;
}

if ($numero_guia_consulta !== '') {
    $stmt = $conexion->prepare(
        "SELECT en.ID, en.ID_PEDIDO, en.NUMERO_GUIA, en.TRANSPORTISTA, en.CIUDAD_DESTINO, en.DIRECCION_DESTINO, en.ESTADO_ACTUAL, en.FECHA_ESTIMADA,
                pe.TOTAL, u.NOMBRE AS CLIENTE, u.TELEFONO
         FROM envios en
         JOIN pedidos pe ON en.ID_PEDIDO = pe.ID
         JOIN usuarios u ON pe.ID_USUARIO = u.ID
         WHERE en.NUMERO_GUIA = ?" . ($es_cliente ? " AND pe.ID_USUARIO = ?" : "")
    );
    // Un cliente solo ve SUS envios: la guia de otra persona responde igual que una que no existe
    // (si no, cualquiera podia ver nombre, direccion y celular de otros clientes probando guias).
    if ($es_cliente) {
        $stmt->bind_param("si", $numero_guia, $_SESSION['usuario_id']);
    } else {
        $stmt->bind_param("s", $numero_guia);
    }
    $stmt->execute();
    $envio = $stmt->get_result()->fetch_assoc();

    if (!$envio) {
        $error_busqueda = "No se encontró ningún envío con la guía \"$numero_guia\".";
    } else {
        $stmt = $conexion->prepare("SELECT ESTADO, DESCRIPCION, REGISTRADO_EN FROM seguimiento_envios WHERE ID_ENVIO = ? ORDER BY REGISTRADO_EN ASC, ID ASC");
        $stmt->bind_param("i", $envio['ID']);
        $stmt->execute();
        $historial = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmtU = $conexion->prepare("SELECT SUM(CANTIDAD) AS UNIDADES FROM detalle_pedido WHERE ID_PEDIDO = ?");
        $stmtU->bind_param("i", $envio['ID_PEDIDO']);
        $stmtU->execute();
        $envio['UNIDADES'] = (int)($stmtU->get_result()->fetch_assoc()['UNIDADES'] ?? 0);
    }
}

// --- Gestion interna (solo staff): pedidos sin envio todavia, y envios activos ---
if (!$es_cliente) {
    $pedidos_sin_envio = $conexion->query(
        "SELECT pe.ID, pe.TOTAL, u.NOMBRE AS CLIENTE
         FROM pedidos pe
         JOIN usuarios u ON pe.ID_USUARIO = u.ID
         LEFT JOIN envios en ON en.ID_PEDIDO = pe.ID
         WHERE en.ID IS NULL
         ORDER BY pe.FECHA_DE_CREACION DESC"
    )->fetch_all(MYSQLI_ASSOC);

    $envios_activos = $conexion->query(
        "SELECT en.ID, en.NUMERO_GUIA, en.ESTADO_ACTUAL, u.NOMBRE AS CLIENTE,
                (SELECT pg.ESTADO_PAGO FROM pagos pg WHERE pg.ID_PEDIDO = pe.ID ORDER BY pg.ID DESC LIMIT 1) AS ESTADO_PAGO
         FROM envios en
         JOIN pedidos pe ON en.ID_PEDIDO = pe.ID
         JOIN usuarios u ON pe.ID_USUARIO = u.ID
         -- solo envios que de verdad pueden avanzar: ni entregados ni cancelados (pedido ID_ESTADO 5)
         WHERE en.ESTADO_ACTUAL NOT IN ('Entregado', 'Cancelado') AND pe.ID_ESTADO <> 5
         ORDER BY en.FECHA_DE_CREACION DESC"
    )->fetch_all(MYSQLI_ASSOC);
}

// El cliente ve el diseño original de la tienda (mismos datos de arriba, solo cambia el HTML).
if ($es_cliente) {
    require __DIR__ . '/cliente/includes/rastreo_vista.php';
    exit();
}

require 'vista/rastreo.php';
