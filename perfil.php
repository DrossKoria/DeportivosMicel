<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
$page_title = "Mi Perfil";
$active_page = "perfil";

include 'controlador/actualizar_perfil.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$sql = $conexion->prepare(
    "SELECT NOMBRE, CORREO, CIUDAD, TELEFONO, AVATAR_URL, ENLACE_PUBLICO, DOCUMENTO, TIPO_DOC
     FROM usuarios WHERE ID = ?"
);
$sql->bind_param("i", $_SESSION['usuario_id']);
$sql->execute();
$yo = $sql->get_result()->fetch_assoc();

require 'vista/perfil.php';
