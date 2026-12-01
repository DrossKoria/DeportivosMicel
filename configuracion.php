<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes(); // estas paginas son solo para personal interno; el cliente tiene su propia vista
$page_title = "Configuración";
$active_page = "configuracion";

include 'controlador/cambiar_password.php';
include 'controlador/revocar_sesion.php';
include 'controlador/actualizar_preferencias.php';
include 'controlador/probar_correo.php';
require_once 'modelo/fecha.php';

// mensaje de exito/error dejado por alguno de los controladores anteriores
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$sql = $conexion->prepare("SELECT IDIOMA, ZONA_HORARIA, TEMA FROM usuarios WHERE ID = ?");
$sql->bind_param("i", $_SESSION['usuario_id']);
$sql->execute();
$prefs = $sql->get_result()->fetch_assoc();

$sql = $conexion->prepare(
    "SELECT ID, IP_ORIGEN, DISPOSITIVO, FECHA_DE_CREACION, EXPIRA_EN, TOKEN
     FROM sesiones WHERE ID_USUARIO = ? AND ACTIVA = 1 AND EXPIRA_EN > NOW()
     ORDER BY FECHA_DE_CREACION DESC"
);
$sql->bind_param("i", $_SESSION['usuario_id']);
$sql->execute();
$sesiones_activas = $sql->get_result()->fetch_all(MYSQLI_ASSOC);

$sql = $conexion->prepare(
    "SELECT pg.ID_PEDIDO, pg.MONTO, pg.ESTADO_PAGO, pg.FECHA_PAGO, mp.NOMBRE AS METODO, c.NUMERO_DOC
     FROM pagos pg
     JOIN pedidos pe ON pg.ID_PEDIDO = pe.ID
     JOIN metodo_pagos mp ON pg.ID_METODO_PAGO = mp.ID
     LEFT JOIN comprobantes c ON c.ID_PAGO = pg.ID
     WHERE pe.ID_USUARIO = ?
     ORDER BY pg.FECHA_PAGO DESC LIMIT 30"
);
$sql->bind_param("i", $_SESSION['usuario_id']);
$sql->execute();
$mis_pagos = $sql->get_result()->fetch_all(MYSQLI_ASSOC);

$badges_pago = [
    'APROBADO'  => 'bg-tertiary-container text-on-tertiary-container',
    'PENDIENTE' => 'bg-secondary-container text-on-secondary-container',
    'RECHAZADO' => 'bg-error-container text-on-error-container',
];

// Estado del correo (solo administrador): ultima prueba y ultimos fallos guardados, con su explicacion.
$prueba_correo = $_SESSION['prueba_correo'] ?? null;
unset($_SESSION['prueba_correo']);
$fallos_correo = es_administrador() ? correo_ultimos_fallos(5) : [];

require 'vista/configuracion.php';
