<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
require_once 'cliente/includes/helpers.php'; // producto_imagen_html(), icono_producto()
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
$page_title = "Productos";
$active_page = "productos";

include 'controlador/eliminar_producto.php';
include 'controlador/registrar_producto.php';
$aviso_post = medios_aviso_post_excedido(); // el POST llego vacio porque los archivos pesaban demasiado
if ($aviso_post) { $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => $aviso_post]; }

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$categorias = $conexion->query("SELECT ID, NOMBRE FROM categoria WHERE ACTIVA = 1 ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);
$tamanos = $conexion->query("SELECT ID, ID_CATEGORIA, TAMAÑOS FROM tamaños ORDER BY ID")->fetch_all(MYSQLI_ASSOC);
$colores = $conexion->query("SELECT ID, NOMBRE, CODIGO_HEX FROM colores ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);
$marcas = $conexion->query("SELECT ID, NOMBRE FROM marcas ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);
$nombres_cat = array_column($conexion->query("SELECT ID, NOMBRE FROM categoria")->fetch_all(MYSQLI_ASSOC), 'NOMBRE', 'ID'); // agrupa las tallas (Ropa, Calzado...)

// RF3: filtro por categoria via ?cat=ID
$filtro_cat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;

// RNF 3.2: busqueda por texto (nombre o SKU)
$buscar = trim($_GET['q'] ?? '');

// RNF 3.2: ordenamiento, contra una lista blanca de columnas validas (nunca se
// concatena directamente lo que venga en ?orden= a la consulta SQL)
$ORDENES_VALIDOS = [
    'nombre_asc'  => 'p.NOMBRE ASC',
    'nombre_desc' => 'p.NOMBRE DESC',
    'precio_asc'  => 'g.PRECIO_MIN ASC',
    'precio_desc' => 'g.PRECIO_MIN DESC',
    'stock_asc'   => 'g.STOCK_ACTUAL ASC',
    'stock_desc'  => 'g.STOCK_ACTUAL DESC',
];
$orden = $_GET['orden'] ?? 'nombre_asc';
if (!isset($ORDENES_VALIDOS[$orden])) { $orden = 'nombre_asc'; }

// RNF 3.2: paginacion
$POR_PAGINA = 10;
$pagina = max(1, (int)($_GET['pagina'] ?? 1));

// Una fila por producto: sus tallas/colores (cada una es una fila de "productos" con su propio stock) se agrupan
// por nombre y marca, igual que en la tienda. El stock y el detalle de cada combinacion se ven al editarlo.
// Filtro por categoria (0 = todas) y busqueda en nombre o SKU: los aplican los procedimientos almacenados.
$total_productos = (int)(db_llamar($conexion, 'sp_productos_contar', [$filtro_cat, $buscar])[0]['N'] ?? 0);
$total_paginas = max(1, (int)ceil($total_productos / $POR_PAGINA));
$pagina = min($pagina, $total_paginas);
$offset = ($pagina - 1) * $POR_PAGINA;

$productos = db_llamar($conexion, 'sp_productos_listar', [$filtro_cat, $buscar, $orden, $POR_PAGINA, $offset]);

require 'vista/productos.php';
