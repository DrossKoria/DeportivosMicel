<?php
/** @var mysqli $conexion */
// controlador/actualizar_preferencias.php
// Usa Post/Redirect/Get (ver la nota en cambiar_password.php) para que el
// navegador nunca guarde este POST en el historial.
require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST["btnactualizar_preferencias"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $idioma = (string)($_POST["idioma"] ?? '');
    $zona_horaria = trim((string)($_POST["zona_horaria"] ?? ''));
    $tema = (string)($_POST["tema"] ?? '');

    // Antes cualquier valor invalido se reemplazaba en silencio (y la zona horaria aceptaba texto libre).
    $error = primer_error(
        in_array($idioma, ['es', 'en'], true) ? null : 'El idioma seleccionado no es válido.',
        isset(VAL_ZONAS_HORARIAS[$zona_horaria]) ? null : 'La zona horaria seleccionada no es válida.',
        in_array($tema, ['claro', 'oscuro'], true) ? null : 'Selecciona un tema (claro u oscuro).'
    );
    if ($error !== null) {
        flash_validacion($error);
        header("Location: configuracion.php");
        exit();
    }

    $sql = $conexion->prepare("UPDATE usuarios SET IDIOMA = ?, ZONA_HORARIA = ?, TEMA = ? WHERE ID = ?");
    $sql->bind_param("sssi", $idioma, $zona_horaria, $tema, $_SESSION['usuario_id']);
    $sql->execute();

    $_SESSION['idioma'] = $idioma;
    $_SESSION['zona_horaria'] = $zona_horaria;
    $_SESSION['tema'] = $tema;
    $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Preferencias guardadas.'];

    header("Location: configuracion.php");
    exit();
}
