<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once "modelo/sesion.php";

// Esta pantalla corre en la sesion de "invitado" (ver config/seguridad.php):
// alguien puede tener abierta la tienda como cliente y aun asi entrar aqui a
// iniciar sesion como otro rol (ej. administrador), asi que ya no se le
// redirige por tener sesion en otra area.

require_once "config/db.php";

// politica de bloqueo por intentos fallidos
const MAX_INTENTOS = 5;
const MINUTOS_BLOQUEO = 15;

$error = "";
if (isset($_GET['expirada'])) {
    $error = "Tu sesión expiró o no es válida. Inicia sesión de nuevo.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $correo = trim($_POST['correo'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    require_once "modelo/validaciones.php";

    // Se avisa del formato ANTES de consultar la BD. El mensaje de credenciales
    // incorrectas sigue siendo generico para no revelar que correos existen.
    // Token CSRF: evita que otra pagina inicie sesion en la cuenta de un atacante a nombre de la victima.
    // Se avisa en el formulario (no con validar_csrf(), que corta con una pagina en blanco).
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if ($csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
        $error = "La página estuvo abierta demasiado tiempo. Vuelve a intentarlo.";
    } elseif ($correo === '' || $password === '') {
        $error = "Escribe tu correo y tu contraseña.";
    } elseif (($error_correo = validar_correo($correo)) !== null) {
        $error = $error_correo;
    } elseif (strlen($password) > VAL_PASS_MAX) {
        $error = "Correo o contraseña incorrectos.";
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && $error === "") {
    $stmt = $conn->prepare(
        "SELECT u.ID, u.NOMBRE, u.CORREO, u.PASSWORD, u.ACTIVO,
                u.AVATAR_URL, u.TEMA, u.IDIOMA, u.ZONA_HORARIA,
                r.ID AS ID_ROL, r.NOMBRE_ROL
         FROM usuarios u
         JOIN roles r ON u.ID_ROL = r.ID
         WHERE u.CORREO = ?"
    );
    $stmt->bind_param("s", $correo);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        // Mismo tiempo de respuesta que con una cuenta real (password_verify tarda): asi no se puede saber
        // por el tiempo que correos estan registrados.
        password_verify($password, '$2y$10$J/pN1D73WtqqE35Zuw4H5.nuNWV.AkBMJAOnH9ImHOBzywHr03Nsy');
        $error = "Correo o contraseña incorrectos.";
    } else {
        // Se APARTA el intento en la base ANTES de revisar la contraseña, en una sola operacion: si llegan
        // muchos intentos al mismo tiempo, cada uno suma 1 sobre el anterior (antes todos leian el mismo
        // numero y la cuenta nunca se bloqueaba). Si la cuenta esta bloqueada no se aparta nada y no se revisa
        // la clave. Al vencer el bloqueo, el conteo vuelve a empezar. Las fechas se comparan con NOW() de la base.
        $apartar = $conn->prepare(
            "UPDATE usuarios
             SET INTENTOS_FALLIDOS = IF(BLOQUEADO_HASTA IS NOT NULL AND BLOQUEADO_HASTA <= NOW(), 1, INTENTOS_FALLIDOS + 1),
                 BLOQUEADO_HASTA = IF(BLOQUEADO_HASTA IS NOT NULL AND BLOQUEADO_HASTA <= NOW(), NULL, BLOQUEADO_HASTA)
             WHERE ID = ?
               AND (BLOQUEADO_HASTA IS NULL OR BLOQUEADO_HASTA <= NOW())
               AND (INTENTOS_FALLIDOS < ? OR BLOQUEADO_HASTA IS NOT NULL)"
        );
        $max = MAX_INTENTOS;
        $apartar->bind_param("ii", $user['ID'], $max);
        $apartar->execute();
        $intento_apartado = $apartar->affected_rows === 1;
        $apartar->close();

        if (!$intento_apartado) {
            $q = $conn->prepare("SELECT GREATEST(1, CEIL(TIMESTAMPDIFF(SECOND, NOW(), BLOQUEADO_HASTA) / 60)) FROM usuarios WHERE ID = ?");
            $q->bind_param("i", $user['ID']);
            $q->execute();
            $minutos_restantes = (int)($q->get_result()->fetch_row()[0] ?? MINUTOS_BLOQUEO) ?: MINUTOS_BLOQUEO;
            $q->close();
            $error = "Cuenta bloqueada temporalmente por intentos fallidos. Intenta de nuevo en {$minutos_restantes} minuto(s).";
        } elseif (password_verify($password, $user['PASSWORD'])) {
            $upd = $conn->prepare("UPDATE usuarios SET INTENTOS_FALLIDOS = 0, BLOQUEADO_HASTA = NULL WHERE ID = ?");
            $upd->bind_param("i", $user['ID']);
            $upd->execute();
            $upd->close();

            if ((int)$user['ACTIVO'] === 0) {
                // Solo quien sabe la contraseña se entera de que la cuenta esta desactivada.
                $error = "Esta cuenta está desactivada. Contacta al administrador.";
            } else {
                // Se pasa a la sesion del area del usuario (clientes -> tienda, resto -> panel)
                // ANTES de guardar nada en $_SESSION.
                abrir_sesion_de_area((int)$user['ID_ROL'] === ID_ROL_CLIENTE ? 'cliente' : 'panel');
                crear_sesion_segura($conn, $user['ID']); // RF7: genera y guarda el token de acceso

                $_SESSION['nombre'] = $user['NOMBRE'];
                $_SESSION['correo'] = $user['CORREO'];
                $_SESSION['id_rol'] = $user['ID_ROL'];
                $_SESSION['rol'] = $user['NOMBRE_ROL'];
                $_SESSION['avatar_url'] = $user['AVATAR_URL'];
                $_SESSION['tema'] = $user['TEMA'];
                $_SESSION['idioma'] = $user['IDIOMA'];
                $_SESSION['zona_horaria'] = $user['ZONA_HORARIA'];

                $conn->close();

                // Cada rol ve una vista distinta al entrar: el cliente va a la tienda,
                // el personal interno (administrador, atencion al cliente, etc.) al panel.
                header("Location: " . (es_cliente() ? "cliente/inicio.php" : "index.php"));
                exit();
            }
        } else {
            // Contraseña incorrecta: el intento ya quedo contado. Al llegar al limite se fija el bloqueo.
            $bloq = $conn->prepare(
                "UPDATE usuarios SET BLOQUEADO_HASTA = DATE_ADD(NOW(), INTERVAL ? MINUTE)
                 WHERE ID = ? AND INTENTOS_FALLIDOS >= ? AND BLOQUEADO_HASTA IS NULL"
            );
            $minutos = MINUTOS_BLOQUEO;
            $bloq->bind_param("iii", $minutos, $user['ID'], $max);
            $bloq->execute();
            $bloqueo_nuevo = $bloq->affected_rows === 1;
            $bloq->close();
            $error = $bloqueo_nuevo
                ? "Has superado el número de intentos permitidos. Cuenta bloqueada por " . MINUTOS_BLOQUEO . " minutos."
                : "Correo o contraseña incorrectos.";
        }
    }

    $conn->close();
}

require 'vista/login.php';
