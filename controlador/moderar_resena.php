<?php
/** @var mysqli $conexion */
// controlador/moderar_resena.php
// Alterna la visibilidad de una reseña (moderacion). Uso pensado para staff,
// oculta comentarios inapropiados sin borrar el registro.

if (!empty($_POST["ocultar_resena"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    exigir_personal_interno('resenas.php'); // solo el personal interno (un cliente no puede armar esta peticion a mano)
    $id = (int)$_POST["ocultar_resena"];
    $sql = $conexion->prepare("UPDATE reseñas SET VISIBLE = 0 WHERE ID = ?");
    $sql->bind_param("i", $id);
    $sql->execute();
    $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Reseña ocultada.'];
    auditar($conexion, 'OCULTAR', 'reseñas', $id, 'Reseña ocultada');
    header("Location: resenas.php");
    exit();
}

if (!empty($_POST["mostrar_resena"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    exigir_personal_interno('resenas.php'); // solo el personal interno (un cliente no puede armar esta peticion a mano)
    $id = (int)$_POST["mostrar_resena"];
    $sql = $conexion->prepare("UPDATE reseñas SET VISIBLE = 1 WHERE ID = ?");
    $sql->bind_param("i", $id);
    $sql->execute();
    $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Reseña visible de nuevo.'];
    auditar($conexion, 'MOSTRAR', 'reseñas', $id, 'Reseña visible de nuevo');
    header("Location: resenas.php");
    exit();
}
