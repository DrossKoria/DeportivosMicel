<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
// Ver las reseñas es publico; solo ESCRIBIR una exige sesion (se revisa en
// controlador/registrar_resena.php, igual que "confirmar pedido" en pedidos.php).
$logueado = sesion_cliente_opcional($conexion);
require_once 'modelo/fecha.php';
$page_title = "Reseñas";
$active_page = "resenas";

include 'controlador/registrar_resena.php';
include 'controlador/moderar_resena.php';
include 'controlador/eliminar_resena.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Un invitado ve el mismo diseño que un cliente logueado (solo texto/UI
// cambia levemente); solo el personal interno logueado ve la vista de staff.
$es_cliente = !$logueado || (($_SESSION['id_rol'] ?? null) == 1);

$productos = $conexion->query("SELECT ID, NOMBRE FROM productos WHERE PRODUCTO_ACTIVO = 1 ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);

$filtro_producto = isset($_GET['producto']) ? (int)$_GET['producto'] : 0;
$sql = "SELECT r.ID, r.CALIFICACION, r.COMENTARIO, r.VISIBLE, r.FECHA_DE_CREACION, r.ID_USUARIO,
               u.NOMBRE AS CLIENTE, p.NOMBRE AS PRODUCTO
        FROM reseñas r
        JOIN usuarios u ON r.ID_USUARIO = u.ID
        JOIN productos p ON r.ID_PRODUCTO = p.ID";
$condiciones = [];
if (!$es_cliente) {
    // staff ve todas (visibles y ocultas); clientes solo ven las visibles
} else {
    $condiciones[] = "(r.VISIBLE = 1 OR r.ID_USUARIO = " . (int)($_SESSION['usuario_id'] ?? 0) . ")";
}
if ($filtro_producto > 0) {
    $condiciones[] = "r.ID_PRODUCTO = " . $filtro_producto;
}
if (count($condiciones) > 0) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}
$sql .= " ORDER BY r.FECHA_DE_CREACION DESC";
$resenas = $conexion->query($sql)->fetch_all(MYSQLI_ASSOC);

$promedio = $conexion->query("SELECT ROUND(AVG(CALIFICACION), 1) AS PROMEDIO, COUNT(*) AS TOTAL FROM reseñas WHERE VISIBLE = 1")->fetch_assoc();

// El cliente ve el diseño original de la tienda (mismos datos de arriba, solo cambia el HTML).
if ($es_cliente) {
    require __DIR__ . '/cliente/includes/resenas_vista.php';
    exit();
}

require 'vista/resenas.php';
