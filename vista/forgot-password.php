<?php
/**
 * Variables que llegan desde forgot-password.php.
 * @var string $mensaje
 * @var bool $mostrar_form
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

    <title>Deportivos MICEL - Recuperar contraseña</title>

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

        <img src="img/logo 2.png" alt="Deportivos MICEL" class="auth-logo">

        <h1>¿Olvidaste tu contraseña?</h1>
        <p class="auth-subtitle">Ingresa tu correo y te ayudaremos a recuperarla</p>

        <?php if ($mensaje): ?>
            <div class="auth-alert" style="<?php echo $mostrar_form ? '' : 'background:rgba(0,220,221,.12);color:#006a6a;border-color:rgba(0,220,221,.4);'; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <?php if ($mostrar_form): ?>
        <form method="POST" action="forgot-password.php"><?php echo csrf_campo(); ?>
            <div class="auth-textbox">
                <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="2 6 12 13 22 6"/></svg></i>
                <input required type="email" name="correo" placeholder=" " autocomplete="off" maxlength="100"
                    data-regla="correo" data-aviso="avisoCorreo"
                    value="<?php echo isset($_POST['correo']) ? htmlspecialchars($_POST['correo']) : ''; ?>">
                <label>Correo electrónico</label>
            </div>
            <small class="auth-field-error-fila" id="avisoCorreo" role="alert" hidden></small>
            <button type="submit">
                <span>Enviar enlace</span>
                <i class="arrow"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></i>
            </button>
        </form>
        <?php endif; ?>

        <a href="login.php">Volver a iniciar sesión</a>

        <p class="auth-footer">
            ¿No tienes cuenta? <a href="register.php">Crea una aquí</a>
        </p>

    </main>

    <script src="js/validacion.js?v=8"></script>
</body>

</html>
