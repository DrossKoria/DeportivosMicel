<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
bloquear_clientes();
bloquear_no_administradores(); // solo el administrador ve quien cambio que
$page_title = "Auditoría";
$active_page = "auditoria";
require_once 'modelo/fecha.php';

auditoria_crear_tabla($conexion);
$TABLAS = ['productos' => 'Productos', 'usuarios' => 'Usuarios', 'pagos' => 'Pagos', 'categoria' => 'Categorías',
    'marcas' => 'Marcas', 'envios' => 'Envíos', 'reseñas' => 'Reseñas', 'pqrs' => 'PQRS', 'contabilidad' => 'Contabilidad',
    'ofertas' => 'Ofertas', 'ajustes_tienda' => 'Diseño de temporada'];
$tabla = isset($TABLAS[$_GET['tabla'] ?? '']) ? $_GET['tabla'] : '';

$sql = $conexion->prepare(
    "SELECT a.FECHA, a.ACCION, a.TABLA, a.ID_REGISTRO, a.DETALLE, a.IP, u.NOMBRE, u.CORREO
     FROM auditoria a LEFT JOIN usuarios u ON u.ID = a.ID_USUARIO
     WHERE (? = '' OR a.TABLA = ?)
     ORDER BY a.ID DESC LIMIT 200");
$sql->bind_param("ss", $tabla, $tabla);
$sql->execute();
$registros = $sql->get_result()->fetch_all(MYSQLI_ASSOC);

require 'vista/auditoria.php';
