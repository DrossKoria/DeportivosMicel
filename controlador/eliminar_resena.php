<?php
/** @var mysqli $conexion */
// controlador/eliminar_resena.php
// Borra en duro una reseña. Solo puede hacerlo el autor de la reseña o un
// usuario con rol distinto de cliente (staff/moderacion).

if (!empty($_POST["eliminar_resena"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = (int)$_POST["eliminar_resena"];
    // Un invitado (sin sesion) cuenta como cliente: no es dueño de ninguna reseña, asi que no borra nada.
    $es_cliente = !isset($_SESSION['usuario_id']) || es_cliente();

    $sql = $conexion->prepare("SELECT ID_USUARIO FROM reseñas WHERE ID = ?");
    $sql->bind_param("i", $id);
    $sql->execute();
    $resena = $sql->get_result()->fetch_assoc();

    if (!$resena) {
        $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Esa reseña no existe.'];
    } elseif ($es_cliente && (int)$resena['ID_USUARIO'] !== (int)($_SESSION['usuario_id'] ?? 0)) {
        $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Solo puedes eliminar tus propias reseñas.'];
    } else {
        $sql = $conexion->prepare("DELETE FROM reseñas WHERE ID = ?");
        $sql->bind_param("i", $id);
        $sql->execute();
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Reseña eliminada.'];
        auditar($conexion, 'ELIMINAR', 'reseñas', $id, $es_cliente ? 'Borrada por su autor' : 'Borrada por el personal');
    }

    header("Location: resenas.php");
    exit();
}
