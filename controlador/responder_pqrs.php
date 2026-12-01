<?php
/** @var mysqli $conexion */
// controlador/responder_pqrs.php -- el personal cambia el estado de una PQRS y responde (modelo/pqrs.php).

if (!empty($_POST["btnresponder_pqrs"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    exigir_personal_interno('pqrs.php');
    $error = pqrs_responder($conexion, val_id($_POST['id_pqrs'] ?? ''), (string)($_POST['estado'] ?? ''),
        (string)($_POST['respuesta'] ?? ''), (int)$_SESSION['usuario_id']);
    if ($error !== null) {
        flash_validacion($error);
    } else {
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'PQRS actualizada. Se avisó al cliente por correo.'];
        auditar($conexion, 'RESPONDER', 'pqrs', val_id($_POST['id_pqrs'] ?? ''), 'Estado: ' . (string)($_POST['estado'] ?? ''));
    }
    header("Location: pqrs.php");
    exit();
}
