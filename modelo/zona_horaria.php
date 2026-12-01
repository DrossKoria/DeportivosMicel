<?php
// modelo/zona_horaria.php
// Hora de Colombia para TODO PHP (date(), time(), strtotime()...). Sin esto PHP usa la zona del php.ini, y el de
// XAMPP trae Europe/Berlin (6 horas mas que la base de datos): el bloqueo por intentos fallidos se daba por vencido
// apenas se creaba, "hoy" cambiaba a las 6 p. m. y las horas del panel salian corridas.
// Esta en modelo/ (y no en config/) para que llegue al copiar el proyecto sin tocar la carpeta config/.
// Lo incluyen modelo/sesion.php, modelo/conexion.php y modelo/pagos_resultado.php: todas las paginas, el cron y los webhooks.
const ZONA_HORARIA_TIENDA = 'America/Bogota';
date_default_timezone_set(ZONA_HORARIA_TIENDA);

/** Pone la conexion de MySQL en la misma hora (Colombia no tiene horario de verano: -05:00 todo el año). */
function zona_horaria_bd(mysqli $c): void {
    try { $c->query("SET time_zone = '-05:00'"); } catch (Throwable $e) { /* sin permiso: se usa la del servidor */ }
}
