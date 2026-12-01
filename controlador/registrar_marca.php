<?php
/** @var mysqli $conexion */
// controlador/registrar_marca.php
require_once __DIR__ . '/../modelo/validaciones.php';
if (!empty($_POST["btnregistrar_marca"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $nombre = val_limpiar($_POST["nombre_marca"] ?? '');
    $pais = val_limpiar($_POST["pais_origen"] ?? '');

    $error = primer_error(validar_nombre_marca($nombre), validar_pais($pais));
    // La BD no tiene indice UNIQUE en el nombre: el duplicado se comprueba aqui.
    if ($error === null && val_existe_duplicado($conexion, 'marcas', 'NOMBRE', $nombre)) {
        $error = 'Ya existe una marca con ese nombre.';
    }
    $pais = $pais !== '' ? $pais : null;

    if ($error !== null) {
        flash_validacion($error);
    } else {
        try {
            $id_nueva = db_llamar_id($conexion, 'sp_marca_insertar', [$nombre, $pais]);
            auditar($conexion, 'CREAR', 'marcas', $id_nueva, $nombre);
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Marca creada.'];
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ya existe una marca con ese nombre.'];
            } else {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al crear la marca.'];
            }
        }
    }

    header("Location: categorias_marcas.php");
    exit();
}
