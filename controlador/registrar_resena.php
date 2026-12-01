<?php
/** @var mysqli $conexion */
// controlador/registrar_resena.php
// Alta de una reseña (calificacion 1-5 + comentario) sobre un producto.
require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST["btnregistrar_resena"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    // Ver reseñas es publico, pero escribir una SI exige sesion (si no,
    // $_SESSION['usuario_id'] llegaria vacio al INSERT de abajo).
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['mostrar_aviso_login'] = true;
        header("Location: resenas.php");
        exit();
    }
    $id_producto = val_id($_POST["id_producto"] ?? '');
    $calificacion = null;
    $comentario = val_limpiar_multilinea($_POST["comentario"] ?? '');

    $error = primer_error(
        validar_id_existe($conexion, 'productos', $id_producto, 'el producto'),
        val_entero((string)($_POST["calificacion"] ?? ''), 1, 5, 'La calificación', $calificacion),
        // el formulario ya lo marca como obligatorio; aqui se exige tambien, con texto real
        validar_texto_libre($comentario, 'El comentario', 1000, 5, true, 3)
    );

    if ($error !== null) {
        flash_validacion($error);
    } else {
        $sql = $conexion->prepare(
            "INSERT INTO reseñas (ID_USUARIO, ID_PRODUCTO, CALIFICACION, COMENTARIO) VALUES (?, ?, ?, ?)"
        );
        $sql->bind_param("iiis", $_SESSION['usuario_id'], $id_producto, $calificacion, $comentario);
        $sql->execute();
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => '¡Gracias por tu reseña!'];
    }

    header("Location: resenas.php");
    exit();
}
