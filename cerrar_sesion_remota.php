<?php
// cerrar_sesion_remota.php
// Desde el menu de la cuenta: cierra a distancia OTRA sesion de la misma
// persona (por ejemplo la que quedo abierta en el celular o en otro PC).
// Solo toca filas del usuario que la pide y nunca la sesion actual.
require_once __DIR__ . '/config/seguridad.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/modelo/sesion.php';

validar_sesion_segura($conn);

$destino = es_cliente() ? 'cliente/inicio.php' : 'index.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['cerrar_sesion_id'])) {
    validar_csrf();
    $id = (int)$_POST['cerrar_sesion_id'];
    $q = $conn->prepare("UPDATE sesiones SET ACTIVA = 0 WHERE ID = ? AND ID_USUARIO = ? AND TOKEN != ?");
    $q->bind_param("iis", $id, $_SESSION['usuario_id'], $_SESSION['token']);
    $q->execute();
    $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => $q->affected_rows > 0 ? 'Sesión cerrada en el otro dispositivo.' : 'Esa sesión ya no estaba activa.'];
    // Volver a donde se estaba, solo a paginas de este mismo sitio (sin esquema ni "//").
    $volver = (string)($_POST['volver'] ?? '');
    $volver = preg_replace('~^.*?/(?=(cliente/)?[A-Za-z0-9_\-]+\.php)~', '', explode('#', $volver)[0]);
    if (preg_match('~^(cliente/)?[A-Za-z0-9_\-]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$~', $volver)) {
        $destino = $volver;
    }
}
header('Location: ' . $destino);
exit();
