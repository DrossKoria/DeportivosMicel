<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
require_once 'cliente/includes/helpers.php'; // producto_imagen_html()
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
$page_title = "Editar producto";
$active_page = "productos";

$id = (int)($_GET["id"] ?? 0);
include 'controlador/actualizar_producto.php';
require_once 'modelo/medios.php';
if ($aviso_post = medios_aviso_post_excedido()) { $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => $aviso_post]; }

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$sql = $conexion->prepare(
    "SELECT p.ID, p.ID_CATEGORIA, p.ID_TAMAÑOS, p.ID_COLOR, p.ID_MARCA, p.SKU_CODIGO, p.NOMBRE, p.DESCRIPCION,
            p.IMAGEN_URL, p.PERMITE_PERSONALIZAR, p.STOCK_ACTUAL, p.PRECIO, c.NOMBRE AS CATEGORIA
     FROM productos p JOIN categoria c ON p.ID_CATEGORIA = c.ID
     WHERE p.ID = ?"
);
$sql->bind_param("i", $id);
$sql->execute();
$producto = $sql->get_result()->fetch_assoc();

if (!$producto) {
    header("Location: productos.php");
    exit();
}

$categorias = $conexion->query("SELECT ID, NOMBRE FROM categoria WHERE ACTIVA = 1 ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);
$tamanos = $conexion->query("SELECT ID, ID_CATEGORIA, TAMAÑOS FROM tamaños ORDER BY ID")->fetch_all(MYSQLI_ASSOC);
$colores = $conexion->query("SELECT ID, NOMBRE, CODIGO_HEX FROM colores ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);
$nombres_cat = array_column($conexion->query("SELECT ID, NOMBRE FROM categoria")->fetch_all(MYSQLI_ASSOC), 'NOMBRE', 'ID'); // agrupa las tallas
$marcas = $conexion->query("SELECT ID, NOMBRE FROM marcas ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);

require_once 'modelo/medios.php';
$galeria = medios_producto($conexion, $producto['NOMBRE'], (int)$producto['ID_MARCA']);
// Todas las tallas/colores del producto (mismo nombre y marca): se editan juntas en esta pagina.
$sql = $conexion->prepare(
    "SELECT p.ID, p.ID_TAMAÑOS, p.ID_COLOR, p.SKU_CODIGO, t.TAMAÑOS, co.NOMBRE AS COLOR, p.STOCK_ACTUAL FROM productos p
     JOIN tamaños t ON t.ID = p.ID_TAMAÑOS JOIN colores co ON co.ID = p.ID_COLOR
     WHERE p.NOMBRE = ? AND p.ID_MARCA = ? AND p.PRODUCTO_ACTIVO = 1 ORDER BY co.ID, t.ID");
$sql->bind_param("si", $producto['NOMBRE'], $producto['ID_MARCA']);
$sql->execute();
$variantes = $sql->get_result()->fetch_all(MYSQLI_ASSOC);

require 'vista/modificar_producto.php';
