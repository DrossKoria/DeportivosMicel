<?php
/** @var mysqli $conexion */
// controlador/registrar_categoria.php
require_once __DIR__ . '/../modelo/validaciones.php';
if (!empty($_POST["btnregistrar_categoria"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $nombre = val_limpiar($_POST["nombre_categoria"] ?? '');
    // Primera letra en mayuscula ("mixta" -> "Mixta"): asi se ve igual en filtros, tablas y graficas.
    $nombre = mb_strtoupper(mb_substr($nombre, 0, 1)) . mb_substr($nombre, 1);
    $descripcion = val_limpiar_multilinea($_POST["descripcion_categoria"] ?? '');

    $error = primer_error(
        validar_nombre_categoria($nombre),
        validar_texto_libre($descripcion, 'La descripción', 255, 3, false, 2) // la BD guarda maximo 255
    );
    // La BD no tiene indice UNIQUE en el nombre: el duplicado se comprueba aqui.
    if ($error === null && val_existe_duplicado($conexion, 'categoria', 'NOMBRE', $nombre)) {
        $error = 'Ya existe una categoría con ese nombre.';
    }
    $descripcion = $descripcion !== '' ? $descripcion : null;

    if ($error !== null) {
        flash_validacion($error);
    } else {
        try {
            $id_nueva = db_llamar_id($conexion, 'sp_categoria_insertar', [$nombre, $descripcion]);
            auditar($conexion, 'CREAR', 'categoria', $id_nueva, $nombre);
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Categoría creada.'];
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ya existe una categoría con ese nombre.'];
            } else {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al crear la categoría.'];
            }
        }
    }

    header("Location: categorias_marcas.php");
    exit();
}
