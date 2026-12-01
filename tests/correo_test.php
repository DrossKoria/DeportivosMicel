<?php
// tests/correo_test.php -- php tests/correo_test.php
// Comprueba que cada respuesta real de Gmail se explique bien (y si cambiar la clave sirve o no).
require_once __DIR__ . '/../config/correo.php';
$ok = 0; $fallos = 0;
function caso(string $detalle, string $titulo_esperado, bool $cambiar_esperado) {
    global $ok, $fallos;
    [$titulo, , $cambiar] = correo_explicar_error($detalle);
    if (str_contains($titulo, $titulo_esperado) && $cambiar === $cambiar_esperado) { $ok++; }
    else { $fallos++; echo "FALLO: $detalle\n  -> $titulo / cambiar=" . var_export($cambiar, true) . "\n"; }
}
caso('535-5.7.8 Username and Password not accepted. For more information, go to 535 5.7.8 https://support.google.com/mail/?p=BadCredentials SMTP Error: Could not authenticate.', 'rechazó', true);
caso('SMTP Error: Could not authenticate.', 'rechazó', true);
caso('Invalid address:  (From):', 'SMTP_USER', false);
caso('Falta SMTP_PASS en el archivo .env (la contraseña de aplicación de 16 letras).', 'archivo .env', false);
caso('534-5.7.9 Application-specific password required. Learn more at 534 5.7.9 https://support.google.com/mail/?p=InvalidSecondFactor', 'exige una contraseña de aplicación', true);
caso('550-5.4.5 Daily user sending limit exceeded. For more information on Gmail 550 5.4.5 sending limits go to https://support.google.com/a/answer/166852', 'límite diario', false);
caso('421-4.7.0 Try again later, closing connection. (EHLO)', 'frenó', false);
caso('454-4.7.0 Too many login attempts, please try again later.', 'frenó', false);
caso('SMTP Error: Could not connect to SMTP host. Failed to connect to server SMTP ERROR: Failed to connect to server: Connection timed out (110)', 'No se pudo conectar', false);
caso('SMTP Error: Could not connect to SMTP host. Connection failed. stream_socket_enable_crypto(): SSL operation failed with code 1. OpenSSL Error messages: error:0A000086:SSL routines::certificate verify failed', 'cifrada', false);
caso('algo raro', 'no reconocido', false);

// El registro guarda una linea por fallo y se lee el mas reciente primero.
$tmp = CORREO_LOG . '.bak'; if (is_file(CORREO_LOG)) { rename(CORREO_LOG, $tmp); }
correo_registrar_fallo('a@b.co', "535 5.7.8 malo\tcon tab");
correo_registrar_fallo('c@d.co', '421 4.7.0 luego');
$u = correo_ultimos_fallos(5);
(count($u) === 2 && $u[0]['destino'] === 'c@d.co' && $u[1]['detalle'] === '535 5.7.8 malo con tab') ? $ok++ : ($fallos++ . print_r($u));
unlink(CORREO_LOG); if (is_file($tmp)) { rename($tmp, CORREO_LOG); }

// Con el SMTP del hosting (no Gmail) la clave se usa tal cual y no se exige la de 16 letras de Google.
$hijo = fn(string $host, string $clave) => trim((string)shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
    'function env($k, $d = null) { return ["SMTP_HOST" => ' . var_export($host, true) . ', "SMTP_USER" => "tienda@micel.co", "SMTP_PASS" => ' . var_export($clave, true) . '][$k] ?? $d; }'
    . ' require ' . var_export(__DIR__ . '/../config/correo.php', true) . ';'
    . ' echo json_encode([correo_clave_limpia(), correo_problema_configuracion() === null]);')));
$h = json_decode($hijo('mail.micel.co', 'Mi Clave 2026'), true);
($h === ['Mi Clave 2026', true]) ? $ok++ : ($fallos++ . print_r(['hosting' => $h]));
$g = json_decode($hijo('smtp.gmail.com', 'abcd efgh ijkl mnop'), true);
($g === ['abcdefghijklmnop', true]) ? $ok++ : ($fallos++ . print_r(['gmail' => $g]));
$g = json_decode($hijo('smtp.gmail.com', 'Mi Clave 2026'), true);
($g === ['MiClave2026', false]) ? $ok++ : ($fallos++ . print_r(['gmail mala' => $g]));

// --- Brevo (Render gratis: smtp-relay.brevo.com por el puerto 2525) ---
$brevo = function (array $cfg, string $codigo) {
    $cfg += ['SMTP_HOST' => 'smtp-relay.brevo.com', 'SMTP_PORT' => '2525', 'SMTP_USER' => '9a1b2c001@smtp-brevo.com',
             'SMTP_PASS' => 'xsmtpsib-abc123', 'SMTP_FROM' => 'tienda@micel.co'];
    return json_decode(trim((string)shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
        'function env($k, $d = null) { $c = ' . var_export($cfg, true) . '; return $c[$k] ?? $d; }'
        . ' require ' . var_export(__DIR__ . '/../config/correo.php', true) . '; ' . $codigo))), true);
};
$t = fn(string $n, bool $c) => $c ? $GLOBALS['ok']++ : ($GLOBALS['fallos']++ . print("FALLA: $n\n"));
$t('brevo bien configurado no tiene problema', $brevo([], 'echo json_encode(correo_problema_configuracion());') === null);
$t('brevo sin SMTP_FROM avisa', str_contains((string)$brevo(['SMTP_FROM' => ''], 'echo json_encode(correo_problema_configuracion());'), 'SMTP_FROM'));
$t('brevo con el host en SMTP_USER avisa', str_contains((string)$brevo(['SMTP_USER' => 'smtp-relay.brevo.com'], 'echo json_encode(correo_problema_configuracion());'), 'login SMTP'));
$t('brevo con API key en vez de SMTP key avisa', str_contains((string)$brevo(['SMTP_PASS' => 'xkeysib-123'], 'echo json_encode(correo_problema_configuracion());'), 'API key'));
$t('brevo: 525 = IP no autorizada', $brevo([], 'echo json_encode(correo_explicar_error("525 5.7.1 Unauthorized IP address")[0]);') === 'Brevo bloqueó la IP del servidor');
$t('brevo: 535 = login o SMTP key', $brevo([], 'echo json_encode(correo_explicar_error("535 5.7.8 Authentication failed")[0]);') === 'Brevo rechazó el login o la clave SMTP');
$t('brevo: sin conexion sugiere el puerto 2525', str_contains((string)$brevo(['SMTP_PORT' => '587'], 'echo json_encode(correo_explicar_error("SMTP Error: Could not connect to SMTP host. Failed to connect to server")[1]);'), '2525'));
$t('brevo: el titulo de Configuracion dice Brevo', $brevo([], 'echo json_encode(correo_servicio());') === 'Brevo');

echo "$ok pruebas, $fallos fallos\n";
exit($fallos ? 1 : 0);
