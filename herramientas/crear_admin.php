<?php
// herramientas/crear_admin.php  -  Crea el PRIMER administrador de la tienda publicada.
//
// La base de produccion (sql/produccion_limpia.sql) viene SIN usuarios, para que en la
// pagina real no exista ninguna cuenta de demostracion ni ninguna contraseña conocida.
// Este script pide los datos del administrador y escribe la sentencia SQL lista para
// pegar en phpMyAdmin del hosting (pestaña SQL). No se conecta a ninguna base de datos:
// la contraseña nunca sale de tu computador, solo su "hash" (no se puede revertir).
//
// Requisito: haber importado antes sql/produccion_limpia.sql (trae los roles).
// Uso (en XAMPP: boton "Shell" del panel de control):
//     cd C:\xampp\htdocs\DeportivosMicel
//     php herramientas\crear_admin.php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../modelo/validaciones.php';

function preguntar(string $texto, callable $validar): string {
    while (true) {
        echo $texto . ': ';
        $v = trim((string)fgets(STDIN));
        $error = $validar($v);
        if ($error === null) {
            return $v;
        }
        echo "  -> $error\n";
    }
}

echo "\n=== Primer administrador de Deportivos MICEL ===\n\n";
$nombre    = preguntar('Nombre completo', fn($v) => validar_nombre_usuario($v, true));
$tipo_doc  = strtoupper(preguntar('Tipo de documento (CC, CE, TI, PPT, PA)', fn($v) => validar_tipo_doc(strtoupper($v))));
$documento = val_documento_normalizar(preguntar('Número de documento', fn($v) => validar_documento(val_documento_normalizar($v, $tipo_doc), $tipo_doc)), $tipo_doc);
$correo    = strtolower(preguntar('Correo (con el que entrarás al panel)', fn($v) => validar_correo($v)));
$telefono  = preguntar('Celular (10 dígitos, opcional)', fn($v) => validar_telefono($v, false));
$clave     = preguntar('Contraseña nueva (mínimo 8 caracteres, con letras y números)', 'validar_password');
preguntar('Repite la contraseña', fn($v) => hash_equals($clave, $v) ? null : 'No coincide con la anterior.');

$hash = password_hash($clave, PASSWORD_DEFAULT);
$q = fn(string $s) => "'" . addslashes($s) . "'";
$tel = $telefono === '' ? 'NULL' : $q($telefono);

echo "\nCopia TODO lo que sigue y pégalo en phpMyAdmin del hosting -> tu base -> pestaña SQL -> Continuar:\n\n";
echo "INSERT INTO usuarios (ID_ROL, NOMBRE, DOCUMENTO, TIPO_DOC, CORREO, PASSWORD, CIUDAD, TELEFONO, ACTIVO)\n";
echo "SELECT ID, {$q($nombre)}, {$q($documento)}, {$q($tipo_doc)}, {$q($correo)}, {$q($hash)}, 'Bogotá', $tel, 1\n";
echo "FROM roles WHERE NOMBRE_ROL = 'administrador';\n\n";
echo "Luego entra a https://TU-DOMINIO/login.php con ese correo y la contraseña que escribiste.\n";
echo "Las demás cuentas (diseño, soporte, producción) créalas desde el panel: Usuarios -> Nuevo usuario.\n\n";
