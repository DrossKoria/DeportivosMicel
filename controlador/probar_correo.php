<?php
// controlador/probar_correo.php
// Boton "Probar conexión con Gmail" de Configuración (solo administrador): inicia sesion en el SMTP sin
// enviar ningun correo y guarda la respuesta de Gmail para mostrarla explicada (Post/Redirect/Get).
require_once __DIR__ . '/../modelo/correo_diagnostico.php'; // correo_probar_conexion(), correo_ultimos_fallos()

if (!empty($_POST['btnprobar_correo'])) {
    validar_csrf();
    if (es_administrador()) {
        [$ok, $detalle] = correo_probar_conexion();
        if (!$ok) {
            correo_registrar_fallo('(prueba desde Configuración)', $detalle);
        }
        $_SESSION['prueba_correo'] = ['ok' => $ok, 'detalle' => $detalle];
    }
    header('Location: configuracion.php#correo');
    exit();
}
