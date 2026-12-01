<?php
/** @var mysqli $conexion */
// controlador/eliminar_categoria.php
// Baja logica (ACTIVA=0): las categorias tienen productos y tamaños
// referenciados por FK, asi que no se pueden borrar en duro.

if (!empty($_POST["desactivar_categoria"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = (int)$_POST["desactivar_categoria"];
    db_llamar($conexion, 'sp_categoria_cambiar_estado', [$id, 0]);
    $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Categoría desactivada.'];
    auditar($conexion, 'ELIMINAR', 'categoria', $id, 'Categoría desactivada');
    header("Location: categorias_marcas.php");
    exit();
}

if (!empty($_POST["activar_categoria"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = (int)$_POST["activar_categoria"];
    db_llamar($conexion, 'sp_categoria_cambiar_estado', [$id, 1]);
    $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Categoría activada.'];
    auditar($conexion, 'REACTIVAR', 'categoria', $id, 'Categoría activada');
    header("Location: categorias_marcas.php");
    exit();
}
