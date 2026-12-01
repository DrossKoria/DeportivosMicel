<?php
/** @var mysqli $conexion */
// controlador/actualizar_marca.php
require_once __DIR__ . '/../modelo/validaciones.php';
if (!empty($_POST["btnactualizar_marca"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = val_id($_POST["id_marca_edit"] ?? '');
    $nombre = val_limpiar($_POST["nombre_marca"] ?? '');
    $pais = val_limpiar($_POST["pais_origen"] ?? '');

    $error = primer_error(
        validar_id_existe($conexion, 'marcas', $id, 'la marca'),
        validar_nombre_marca($nombre),
        validar_pais($pais)
    );
    if ($error === null && val_existe_duplicado($conexion, 'marcas', 'NOMBRE', $nombre, $id)) {
        $error = 'Ya existe una marca con ese nombre.';
    }
    $pais = $pais !== '' ? $pais : null;

    if ($error !== null) {
        flash_validacion($error);
    } else {
        try {
            db_llamar($conexion, 'sp_marca_actualizar', [$id, $nombre, $pais]);
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Marca actualizada.'];
            auditar($conexion, 'EDITAR', 'marcas', $id, $nombre);
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ya existe una marca con ese nombre.'];
            } else {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al actualizar la marca.'];
            }
        }
    }

    header("Location: categorias_marcas.php");
    exit();
}
