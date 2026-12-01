<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
bloquear_no_administradores(); // RNF 1.2: solo el rol administrador gestiona usuarios/reportes/catalogo base
$page_title = "Usuarios y Roles";
$active_page = "usuarios";

include 'controlador/eliminar_usuario.php';
include 'controlador/registrar_usuario.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$roles = $conexion->query("SELECT ID, NOMBRE_ROL, DESCRIPCION FROM roles ORDER BY ID")->fetch_all(MYSQLI_ASSOC);

$filtro_rol = isset($_GET['rol']) ? (int)$_GET['rol'] : 0;

// RNF 3.2: busqueda por texto (nombre o correo)
$buscar = trim($_GET['q'] ?? '');

// RNF 3.2: ordenamiento, contra una lista blanca de columnas validas
$ORDENES_VALIDOS = [
    'nombre_asc'  => 'u.NOMBRE ASC',
    'nombre_desc' => 'u.NOMBRE DESC',
    'correo_asc'  => 'u.CORREO ASC',
    'correo_desc' => 'u.CORREO DESC',
    'activo_desc' => 'u.ACTIVO DESC, u.NOMBRE ASC',
];
$orden = $_GET['orden'] ?? 'activo_desc';
if (!isset($ORDENES_VALIDOS[$orden])) { $orden = 'activo_desc'; }

// RNF 3.2: paginacion
$POR_PAGINA = 10;
$pagina = max(1, (int)($_GET['pagina'] ?? 1));

// Filtro por rol (0 = todos) y busqueda en nombre o correo: los aplican los procedimientos almacenados.
$total_usuarios = (int)(db_llamar($conexion, 'sp_usuarios_contar', [(int)$filtro_rol, $buscar])[0]['N'] ?? 0);
$total_paginas = max(1, (int)ceil($total_usuarios / $POR_PAGINA));
$pagina = min($pagina, $total_paginas);
$offset = ($pagina - 1) * $POR_PAGINA;

$usuarios = db_llamar($conexion, 'sp_usuarios_listar', [(int)$filtro_rol, $buscar, $orden, $POR_PAGINA, $offset]);

require 'vista/usuarios.php';
