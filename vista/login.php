<?php
/**
 * Variables que llegan desde login.php antes del require de esta vista.
 * @var string|null $error
 */
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Deportivos MICEL — Panel de gestión e-commerce">
    <meta name="author" content="Deportivos MICEL">

    <title>Deportivos MICEL - Iniciar sesión</title>

    <link href="css/fuentes.css?v=6" rel="stylesheet">
    <link href="css/auth-modern.css?v=11" rel="stylesheet">
    <link rel="icon" href="img/favicon-32.png" sizes="32x32" type="image/png">
    <link rel="icon" href="img/favicon-192.png" sizes="192x192" type="image/png">
    <link rel="apple-touch-icon" href="img/apple-touch-icon.png">
</head>

<body class="auth-modern">

    <main class="auth-card">

        <div class="auth-waves">
            <svg class="wave-layer layer-1" viewBox="0 0 1440 320" preserveAspectRatio="none">
                <path d="M0,192L48,197.3C96,203,192,213,288,202.7C384,192,480,160,576,149.3C672,139,768,149,864,165.3C960,181,1056,203,1152,197.3C1248,192,1344,160,1392,144L1440,128L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z" fill="#FF6B00"></path>
            </svg>
            <svg class="wave-layer layer-2" viewBox="0 0 1440 320" preserveAspectRatio="none">
                <path d="M0,96L60,112C120,128,240,160,360,160C480,160,600,128,720,138.7C840,149,960,203,1080,208C1200,213,1320,171,1380,149.3L1440,128L1440,320L1380,320C1320,320,1200,320,1080,320C960,320,840,320,720,320C600,320,480,320,360,320C240,320,120,320,60,320L0,320Z" fill="#00D1FF"></path>
            </svg>
            <svg class="wave-layer layer-3" viewBox="0 0 1440 320" preserveAspectRatio="none">
                <path d="M0,224L80,213.3C160,203,320,181,480,181.3C640,181,800,203,960,208C1120,213,1280,203,1360,197.3L1440,192L1440,320L1360,320C1280,320,1120,320,960,320C800,320,640,320,480,320C320,320,160,320,80,320L0,320Z" fill="#1A2B56"></path>
            </svg>
        </div>

        <!-- La tienda (como invitado) es ahora la pagina principal del sitio;
             este enlace deja volver ahi sin necesidad de iniciar sesion,
             para cualquiera que haya llegado al login por error o se haya
             arrepentido -- aplica igual para cliente, administrador, o
             cualquier otro rol que use esta misma pantalla de login. -->
        <a href="cliente/inicio.php" class="auth-volver-tienda">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            Volver a la tienda sin iniciar sesión
        </a>

        <img src="img/logo 2.png" alt="Deportivos MICEL" class="auth-logo">

        <h1>Deportivos MICEL</h1>
        <p class="auth-subtitle">Ingresa a tu cuenta</p>

        <?php if ($error): ?>
            <div class="auth-alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php"><?php echo csrf_campo(); ?>
            <div class="auth-textbox">
                <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></i>
                <input required type="email" name="correo" placeholder=" " autocomplete="off" maxlength="100"
                    data-regla="correo" data-aviso="avisoCorreo"
                    value="<?php echo isset($_POST['correo']) ? htmlspecialchars($_POST['correo']) : ''; ?>">
                <label>Correo electrónico</label>
            </div>
            <small class="auth-field-error-fila" id="avisoCorreo" role="alert" hidden></small>
            <div class="auth-textbox tiene-toggle">
                <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></i>
                <input required type="password" name="password" data-etiqueta="La contraseña" placeholder=" " id="campoPassword" maxlength="72" autocomplete="current-password">
                <label>Contraseña</label>
                <button type="button" class="toggle-password" data-objetivo="campoPassword" aria-label="Mostrar contraseña">
                    <svg class="icono-ojo-abierto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="icono-ojo-cerrado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a20.3 20.3 0 0 1 5.06-6.06M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a20.3 20.3 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
            </div>
            <button type="submit">
                <span>Iniciar sesión</span>
                <i class="arrow"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></i>
            </button>
        </form>

        <a href="forgot-password.php">¿Olvidaste tu contraseña?</a>

        <p class="auth-footer">
            ¿No tienes cuenta? <a href="register.php">Crea una aquí</a>
        </p>
        <p class="auth-legal"><a href="cliente/terminos.php">Términos y condiciones</a> · <a href="cliente/privacidad.php">Tratamiento de datos</a></p>

    </main>

    <script src="js/validacion.js?v=8"></script>
    <script>
    // Mostrar/ocultar contraseña: cada boton alterna el type del input que
    // apunta en data-objetivo, y cambia cual de los dos ojitos SVG se ve.
    document.querySelectorAll('.toggle-password').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var campo = document.getElementById(boton.dataset.objetivo);
            if (!campo) return;
            var mostrando = campo.type === 'text';
            campo.type = mostrando ? 'password' : 'text';
            boton.classList.toggle('mostrando', !mostrando);
            boton.setAttribute('aria-label', mostrando ? 'Mostrar contraseña' : 'Ocultar contraseña');
        });

        // El boton solo aparece si el campo ya tiene algun caracter escrito.
        var campoAsociado = document.getElementById(boton.dataset.objetivo);
        if (campoAsociado) {
            campoAsociado.addEventListener('input', function () {
                boton.classList.toggle('con-texto', campoAsociado.value.length > 0);
            });
        }
    });
    </script>

</body>
</html>
