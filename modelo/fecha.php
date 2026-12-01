<?php
// modelo/fecha.php
// La BD guarda las fechas en hora de Bogota (zona base del negocio). Esta
// funcion las convierte a la zona horaria que el usuario eligio en
// Preferencias, para que "Zona horaria" sea una preferencia real y no solo
// un dato guardado sin efecto.

function formatear_fecha($valor_bd, $formato = 'd/m/Y H:i') {
    if (empty($valor_bd)) {
        return '—';
    }
    try {
        $zona_usuario = $_SESSION['zona_horaria'] ?? 'America/Bogota';
        $fecha = new DateTime($valor_bd, new DateTimeZone('America/Bogota'));
        $fecha->setTimezone(new DateTimeZone($zona_usuario));
        return $fecha->format($formato);
    } catch (Exception $e) {
        // si la zona horaria guardada no es valida, no se rompe la pagina
        return date($formato, strtotime($valor_bd));
    }
}
