<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once "config/db.php";
require_once "modelo/sesion.php";
require_once "modelo/i18n.php";

// La tienda del cliente es ahora la pagina publica por defecto: quien entra
// a la direccion base del proyecto (o a este index.php directamente) sin
// sesion, o con sesion pero como cliente, se le manda a la tienda en vez de
// al login -- el login ya no es lo primero que ve cualquiera que llegue al
// sitio. Solo el personal interno (con sesion de staff) ve el panel de aqui
// en adelante.
$logueado_previo = sesion_cliente_opcional($conn);
if (!$logueado_previo && micel_slot() !== '') {
    // Se pidio una cuenta concreta (boton "Continuar" de la lista de sesiones) pero su sesion ya vencio:
    // se quita de la lista y se vuelve al login con aviso, en vez de dejarla en la tienda como invitado.
    micel_olvidar_slot(micel_slot());
    session_destroy();
    header('Location: login.php?expirada=1');
    exit();
}
if (!$logueado_previo || es_cliente()) {
    header('Location: cliente/inicio.php');
    exit();
}

// Aqui ya solo llega personal interno con sesion valida (revisada arriba una sola vez).
// Sin cache: tras cerrar sesion, el boton "atras" no debe mostrar el panel.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

// Revisa (como maximo cada 10 minutos) si hay pagos pendientes vencidos que
// cancelar solos -- asi funciona aunque nunca se configure el Programador de
// tareas de Windows para cron/cancelar_pagos_vencidos.php.
require_once __DIR__ . '/cron/cancelar_pagos_vencidos.php';
procesar_pagos_vencidos_con_limite($conn);

// --- Panel principal: todas las tarjetas y tablas se alimentan de datos reales ---
$UMBRAL_STOCK_BAJO = 5;

$ventas_confirmadas = $conn->query(
    "SELECT COALESCE(SUM(MONTO), 0) AS TOTAL FROM pagos WHERE ESTADO_PAGO = 'APROBADO'"
)->fetch_assoc()['TOTAL'];

$pedidos_totales = (int)$conn->query("SELECT COUNT(*) AS N FROM pedidos")->fetch_assoc()['N'];
$pedidos_activos = (int)$conn->query(
    "SELECT COUNT(*) AS N FROM pedidos pe JOIN estados_pedidos ep ON pe.ID_ESTADO = ep.ID
     WHERE ep.NOMBRE NOT IN ('Entregado', 'Cancelado')"
)->fetch_assoc()['N'];

$productos_stock_bajo = $conn->query(
    "SELECT NOMBRE, STOCK_ACTUAL FROM productos
     WHERE PRODUCTO_ACTIVO = 1 AND STOCK_ACTUAL <= $UMBRAL_STOCK_BAJO
     ORDER BY STOCK_ACTUAL ASC"
)->fetch_all(MYSQLI_ASSOC);

$usuarios_registrados = (int)$conn->query("SELECT COUNT(*) AS N FROM usuarios")->fetch_assoc()['N'];

$pedidos_recientes = $conn->query(
    "SELECT pe.ID, pe.TOTAL, ep.NOMBRE AS ESTADO, u.NOMBRE AS CLIENTE
     FROM pedidos pe
     JOIN estados_pedidos ep ON pe.ID_ESTADO = ep.ID
     JOIN usuarios u ON pe.ID_USUARIO = u.ID
     ORDER BY pe.FECHA_DE_CREACION DESC LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

$stock_por_categoria = $conn->query(
    "SELECT c.NOMBRE AS CATEGORIA, COALESCE(SUM(p.STOCK_ACTUAL), 0) AS STOCK
     FROM categoria c LEFT JOIN productos p ON p.ID_CATEGORIA = c.ID AND p.PRODUCTO_ACTIVO = 1
     WHERE c.ACTIVA = 1
     GROUP BY c.ID, c.NOMBRE
     ORDER BY c.NOMBRE"
)->fetch_all(MYSQLI_ASSOC);

// Clases Tailwind para cada estado de pedido (se usan en el render inicial en PHP;
// el JS de refresco en vivo usa su propio mapa equivalente, ver BADGE_CLASSES más abajo)
$badges_estado = [
    'Preparacion' => 'bg-surface-variant text-on-surface-variant',
    'Despacho'    => 'bg-primary-container text-on-primary-container',
    'En Ruta'     => 'bg-secondary-container text-on-secondary-container',
    'Entregado'   => 'bg-tertiary-container text-on-tertiary-container',
    'Cancelado'   => 'bg-error-container text-on-error-container',
];

require 'vista/panel_view.php';
