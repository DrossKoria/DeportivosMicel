<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
require_once 'modelo/fecha.php';
$page_title = "Inventario";
$active_page = "inventario";

include 'controlador/registrar_entrada_inventario.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$productos = $conexion->query(
    "SELECT p.ID, p.NOMBRE, p.STOCK_ACTUAL, c.NOMBRE AS CATEGORIA, t.TAMAÑOS, co.NOMBRE AS COLOR
     FROM productos p
     JOIN categoria c ON p.ID_CATEGORIA = c.ID
     JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
     JOIN colores co ON p.ID_COLOR = co.ID
     WHERE p.PRODUCTO_ACTIVO = 1
     ORDER BY p.NOMBRE"
)->fetch_all(MYSQLI_ASSOC);

$historial = $conexion->query(
    "SELECT e.ID, e.CANTIDAD, e.MOTIVO, e.FECHA_DE_CREACION, p.NOMBRE AS PRODUCTO, u.NOMBRE AS USUARIO
     FROM entradas_producto e
     JOIN productos p ON e.ID_PRODUCTO = p.ID
     LEFT JOIN usuarios u ON e.ID_USUARIO = u.ID
     ORDER BY e.FECHA_DE_CREACION DESC, e.ID DESC
     LIMIT 30"
)->fetch_all(MYSQLI_ASSOC);

require 'vista/inventario.php';
