<?php
/** @var mysqli $conexion */
// controlador/actualizar_categoria.php
require_once __DIR__ . '/../modelo/validaciones.php';
if (!empty($_POST["btnactualizar_categoria"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = val_id($_POST["id_categoria_edit"] ?? '');
    $nombre = val_limpiar($_POST["nombre_categoria"] ?? '');
    // Primera letra en mayuscula ("mixta" -> "Mixta"): asi se ve igual en filtros, tablas y graficas.
    $nombre = mb_strtoupper(mb_substr($nombre, 0, 1)) . mb_substr($nombre, 1);
    $descripcion = val_limpiar_multilinea($_POST["descripcion_categoria"] ?? '');

    $error = primer_error(
        validar_id_existe($conexion, 'categoria', $id, 'la categoría'),
        validar_nombre_categoria($nombre),
        validar_texto_libre($descripcion, 'La descripción', 255, 3, false, 2)
    );
    if ($error === null && val_existe_duplicado($conexion, 'categoria', 'NOMBRE', $nombre, $id)) {
        $error = 'Ya existe una categoría con ese nombre.';
    }
    $descripcion = $descripcion !== '' ? $descripcion : null;

    if ($error !== null) {
        flash_validacion($error);
    } else {
        try {
            db_llamar($conexion, 'sp_categoria_actualizar', [$id, $nombre, $descripcion]);
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Categoría actualizada.'];
            auditar($conexion, 'EDITAR', 'categoria', $id, $nombre);
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ya existe una categoría con ese nombre.'];
            } else {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al actualizar la categoría.'];
            }
        }
    }

    header("Location: categorias_marcas.php");
    exit();
}
