<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once "modelo/sesion.php";

require_once "config/db.php";
require_once "modelo/validaciones.php"; // reglas de validacion compartidas (nombre real, documento, telefono, contraseña...)

// rol por defecto para autorregistro publico: cliente
const ID_ROL_POR_DEFECTO = 1;

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = val_limpiar($_POST['nombre'] ?? ''); // trim + espacios dobles colapsados
    $tipo_doc = trim($_POST['tipo_doc'] ?? '');
    $documento = val_documento_normalizar($_POST['documento'] ?? '', $tipo_doc);
    $correo = val_limpiar($_POST['correo'] ?? '');
    $ciudad = val_limpiar($_POST['ciudad'] ?? '');
    $telefono = val_limpiar($_POST['telefono'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $repeat_password = (string)($_POST['repeat_password'] ?? '');

    $csrf = (string)($_POST['csrf_token'] ?? '');
    if ($csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        $error = "La página estuvo abierta demasiado tiempo. Vuelve a intentarlo."; // igual que en login.php
    } elseif ($nombre === "" || $documento === "" || $tipo_doc === "" || $correo === "" || $password === "") {
        $error = "Nombre, documento, tipo de documento, correo y contraseña son obligatorios.";
    } elseif (($error_campos = primer_error(
            validar_nombre_usuario($nombre, true), // numeros, simbolos o nombre inventado (solo aqui es estricto)
            validar_tipo_doc($tipo_doc),
            validar_documento($documento, $tipo_doc),
            validar_correo($correo) ?? validar_correo_dominio($correo),             // antes solo lo revisaba el navegador
            validar_ciudad($ciudad),
            validar_telefono($telefono),
            validar_password($password)          // antes el registro aceptaba hasta 1 caracter
        )) !== null) {
        $error = $error_campos;
    } elseif ($password !== $repeat_password) {
        $error = "Las contraseñas no coinciden.";
    } elseif (empty($_POST['acepto_datos'])) {
        // Ley 1581 de 2012, art. 9: sin autorizacion previa y expresa no se pueden guardar los datos.
        $error = "Para crear la cuenta debes autorizar el tratamiento de tus datos y aceptar los Términos y Condiciones.";
    } elseif ($tipo_doc === 'TI' && empty($_POST['autoriza_representante'])) {
        $error = "Como te registras con tarjeta de identidad, tu padre, madre o representante legal debe autorizar el registro.";
    } else {
        // verificar que el correo o el documento no existan ya (ambos son UNIQUE en la tabla)
        $stmt = $conn->prepare("SELECT ID FROM usuarios WHERE CORREO = ? OR DOCUMENTO = ?");
        $stmt->bind_param("ss", $correo, $documento);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Ya existe una cuenta con ese correo o documento.";
            $stmt->close();
        } else {
            $stmt->close();

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $id_rol = ID_ROL_POR_DEFECTO;


            // Con un doble clic llegan dos registros casi a la vez: el segundo choca con el indice
            // unico de correo/documento (error 1062) y se responde como "ya existe" en vez de caerse.
            try {
                $nuevo_id = db_llamar_id($conn, 'sp_usuario_insertar',
                    [(int)$id_rol, $nombre, $documento, $tipo_doc, $correo, $hash, $ciudad, $telefono, 1]);
                $creado = $nuevo_id > 0;
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() !== 1062) { throw $e; }
                $creado = false;
            }
            if ($creado) {

                // Prueba de la autorizacion (Decreto 1074 de 2015, art. 2.2.2.25.2.5): cuando y que version.
                // Si la base aun no tiene estas columnas (falta sql/2026-10-legal.sql) no se rompe el registro.
                try {
                    require_once __DIR__ . '/config/legal.php';
                    $version = LEGAL_VERSION . ($tipo_doc === 'TI' ? ' (con autorización del representante legal)' : '');
                    $aut = $conn->prepare("UPDATE usuarios SET AUTORIZO_DATOS_EN = NOW(), POLITICA_VERSION = ? WHERE ID = ?");
                    $aut->bind_param("si", $version, $nuevo_id);
                    $aut->execute();
                    $aut->close();
                } catch (mysqli_sql_exception $e) {
                    error_log('[legal] no se guardo la autorizacion del usuario ' . $nuevo_id . ': ' . $e->getMessage());
                }

                // traer el nombre del rol para la sesion
                $rolstmt = $conn->prepare("SELECT NOMBRE_ROL FROM roles WHERE ID = ?");
                $rolstmt->bind_param("i", $id_rol);
                $rolstmt->execute();
                $rolrow = $rolstmt->get_result()->fetch_assoc();
                $rolstmt->close();

                abrir_sesion_de_area('cliente'); // el autorregistro siempre crea un cliente
                crear_sesion_segura($conn, $nuevo_id); // RF7: mismo token de acceso que usa login.php

                $_SESSION['nombre'] = $nombre;
                $_SESSION['correo'] = $correo;
                $_SESSION['id_rol'] = $id_rol;
                $_SESSION['rol'] = $rolrow['NOMBRE_ROL'];

                $conn->close();

                // El autorregistro publico siempre crea un cliente (ID_ROL_POR_DEFECTO = 1),
                // asi que va directo a la tienda.
                header("Location: " . (es_cliente() ? "cliente/inicio.php" : "index.php"));
                exit();
            } else {
                $error = "Ya existe una cuenta con ese correo o documento.";
                $stmt->close();
            }
        }
    }

    $conn->close();
}

require 'vista/register.php';
