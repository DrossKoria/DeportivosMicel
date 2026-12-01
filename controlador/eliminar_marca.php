<?php
/** @var mysqli $conexion */
// controlador/eliminar_marca.php
// La tabla marcas no tiene columna de estado (ACTIVA), asi que se intenta
// borrar en duro; si tiene productos asociados, la FK lo impide y se avisa.

if (!empty($_POST["eliminar_marca"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = (int)$_POST["eliminar_marca"];
    try {
        db_llamar($conexion, 'sp_marca_eliminar', [$id]);
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Marca eliminada.'];
        auditar($conexion, 'ELIMINAR', 'marcas', $id, 'Marca eliminada');
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1451) {
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'No se puede eliminar: hay productos que usan esta marca.'];
        } else {
            error_log($e->getMessage());
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al eliminar la marca.'];
        }
    }

    header("Location: categorias_marcas.php");
    exit();
}
