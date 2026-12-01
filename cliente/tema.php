<?php
// cliente/tema.php
// Guarda el tema (claro u oscuro) que el cliente eligio en Configuracion -> Apariencia. Es la misma preferencia del
// panel (usuarios.TEMA, que login.php carga en $_SESSION['tema']). Va aparte porque el encabezado de la tienda se
// imprime antes que el formulario: se guarda y se vuelve a Configuracion (Post/Redirect/Get) ya con el tema aplicado.
require_once __DIR__ . '/../config/seguridad.php';
require_once __DIR__ . '/../modelo/conexion.php';
require_once __DIR__ . '/../modelo/sesion.php';

if (!sesion_cliente_opcional($conexion)) {
    header('Location: ../login.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $tema = (string)($_POST['tema'] ?? '');
    if (in_array($tema, ['claro', 'oscuro'], true)) {
        $sql = $conexion->prepare('UPDATE usuarios SET TEMA = ? WHERE ID = ?');
        $sql->bind_param('si', $tema, $_SESSION['usuario_id']);
        $sql->execute();
        $_SESSION['tema'] = $tema;
        $_SESSION['tema_guardado'] = $tema === 'oscuro' ? 'Tema oscuro activado.' : 'Tema claro activado.';
    }
}
header('Location: configuracion.php#apariencia');
exit();
