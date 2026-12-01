<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
bloquear_no_administradores(); // RNF 1.2: solo el rol administrador gestiona usuarios/reportes/catalogo base
$page_title = "Editar usuario";
$active_page = "usuarios";

$id = (int)($_GET["id"] ?? 0);
include 'controlador/actualizar_usuario.php';

// aviso de validacion/exito dejado por el controlador (patron flash)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$sql = $conexion->prepare("SELECT ID, ID_ROL, NOMBRE, DOCUMENTO, TIPO_DOC, CORREO, CIUDAD, TELEFONO, ACTIVO FROM usuarios WHERE ID = ?");
$sql->bind_param("i", $id);
$sql->execute();
$usuario = $sql->get_result()->fetch_assoc();

if (!$usuario) {
    header("Location: usuarios.php");
    exit();
}

$roles = $conexion->query("SELECT ID, NOMBRE_ROL FROM roles ORDER BY ID")->fetch_all(MYSQLI_ASSOC);

require 'vista/modificar_usuario.php';
