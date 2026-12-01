<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
// Esta pagina ahora es parcialmente publica: un invitado puede ver el
// selector de productos y agregar al carrito sin iniciar sesion; solo
// "Confirmar pedido" (pagar) exige sesion -- eso se revisa mas abajo, dentro
// de controlador/crear_pedido.php, no aqui. A diferencia de las paginas
// exclusivas del staff, aqui NO se llama bloquear_clientes(): esta misma
// pagina sirve tanto al cliente (selector visual) como al staff (tabla),
// segun $es_cliente mas abajo.
$logueado = sesion_cliente_opcional($conexion);
require_once 'modelo/fecha.php';
$page_title = "Pedidos";
$active_page = "pedidos";

include 'controlador/crear_pedido.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$estampados = $conexion->query("SELECT ID, NOMBRE FROM estampado WHERE ACTIVO = 1 AND LOWER(TRIM(NOMBRE)) <> 'sin estampado' ORDER BY ID")->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/modelo/pasarelas/FabricaPasarelas.php';
// Sin pasarela configurada solo se ofrece Efectivo (ver FabricaPasarelas::metodosOfrecidos).
$metodos_pago = FabricaPasarelas::metodosOfrecidos($conexion->query("SELECT ID, NOMBRE FROM metodo_pagos WHERE ACTIVO = 1 ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC));

$carrito = $_SESSION['carrito_pedido'];
$carrito_total = 0;
foreach ($carrito as $item) { $carrito_total += $item['precio'] * $item['cantidad']; }

// Un invitado (sin sesion) ve la misma experiencia visual que un cliente
// logueado -- solo el personal interno (logueado, con otro rol) ve la tabla
// de staff en su lugar.
$es_cliente = !$logueado || (($_SESSION['id_rol'] ?? null) == 1);

// La vista del cliente (cliente/includes/pedidos_vista.php) es un selector visual
// (imagen + swatches de color + tallas por categoria), asi que necesita el catalogo
// completo con mas detalle que el que usa la tabla de staff.
if ($es_cliente) {
    $productos_disponibles = $conexion->query(
        "SELECT p.ID, p.NOMBRE, p.DESCRIPCION, " . oferta_sql_columnas() . ", p.STOCK_ACTUAL, p.PERMITE_PERSONALIZAR, p.IMAGEN_URL,
                p.ID_MARCA, p.ID_COLOR, p.ID_TAMAÑOS, p.ID_CATEGORIA,
                t.TAMAÑOS, co.NOMBRE AS COLOR, co.CODIGO_HEX, c.NOMBRE AS CATEGORIA, m.NOMBRE AS MARCA
         FROM productos p
         JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
         JOIN colores co ON p.ID_COLOR = co.ID
         JOIN categoria c ON p.ID_CATEGORIA = c.ID
         JOIN marcas m ON p.ID_MARCA = m.ID
         " . oferta_sql_join() . "
         WHERE p.PRODUCTO_ACTIVO = 1
         ORDER BY p.NOMBRE"
    )->fetch_all(MYSQLI_ASSOC);

    // Los productos "personalizados" dejan elegir cualquier color de la tabla "colores" (bajo pedido).
    $todos_los_colores = $conexion->query("SELECT ID, NOMBRE, CODIGO_HEX FROM colores ORDER BY ID")->fetch_all(MYSQLI_ASSOC);
} else {
    $productos_disponibles = $conexion->query(
        "SELECT p.ID, p.NOMBRE, " . oferta_sql_columnas() . ", p.STOCK_ACTUAL, p.PERMITE_PERSONALIZAR, t.TAMAÑOS, co.NOMBRE AS COLOR
         FROM productos p
         JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
         JOIN colores co ON p.ID_COLOR = co.ID
         " . oferta_sql_join() . "
         WHERE p.PRODUCTO_ACTIVO = 1 AND p.STOCK_ACTUAL > 0
         ORDER BY p.NOMBRE"
    )->fetch_all(MYSQLI_ASSOC);
}

// El historial del cliente ahora esta en cliente/mis-pedidos.php (menu de la cuenta); aqui solo lo usa el personal.
if (!$es_cliente) {
    // El personal arma el pedido A NOMBRE de un cliente (lo ve en Mis compras y le llegan el correo y la factura).
    $clientes = $conexion->query(
        "SELECT ID, NOMBRE, CORREO FROM usuarios WHERE ID_ROL = " . ID_ROL_CLIENTE . " AND ACTIVO = 1 ORDER BY NOMBRE"
    )->fetch_all(MYSQLI_ASSOC);
    $pedidos = db_llamar($conexion, 'sp_pedidos_listar', [20]);
}

$badges_estado = [
    'Preparacion' => 'bg-surface-variant text-on-surface-variant',
    'Despacho'    => 'bg-primary-container text-on-primary-container',
    'En Ruta'     => 'bg-secondary-container text-on-secondary-container',
    'Entregado'   => 'bg-tertiary-container text-on-tertiary-container',
    'Cancelado'   => 'bg-error-container text-on-error-container',
];
$badges_pago = [
    'APROBADO'  => 'bg-tertiary-container text-on-tertiary-container',
    'PENDIENTE' => 'bg-secondary-container text-on-secondary-container',
    'RECHAZADO' => 'bg-error-container text-on-error-container',
];

// El cliente ve el diseño original de la tienda (mismos datos, mismos <form>,
// solo cambia el HTML respecto a la vista de staff).
if ($es_cliente) {
    require __DIR__ . '/cliente/includes/pedidos_vista.php';
    exit();
}

require 'vista/pedidos.php';
