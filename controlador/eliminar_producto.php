<?php
/** @var mysqli $conexion */
// controlador/eliminar_producto.php
// RF3: baja de un producto. Se usa baja logica (PRODUCTO_ACTIVO=0) y no DELETE,
// porque detalle_pedido tiene FK hacia productos y un pedido ya facturado no
// puede perder su referencia al producto.

if (!empty($_POST["eliminar_producto"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = (int)$_POST["eliminar_producto"];

    try {
        // El panel muestra una fila por producto: se dan de baja todas sus tallas y colores (mismo nombre y marca).
        if (db_llamar_afectadas($conexion, 'sp_producto_dar_baja', [$id]) > 0) {
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Producto dado de baja.'];
            auditar($conexion, 'ELIMINAR', 'productos', $id, 'Baja de todas sus tallas y colores');
        } else {
            $_SESSION['flash'] = ['clase' => 'bg-secondary-container text-on-secondary-container', 'texto' => 'Ese producto ya estaba inactivo o no existe.'];
        }

    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al dar de baja el producto.'];
    }

    header("Location: productos.php");
    exit();
}
