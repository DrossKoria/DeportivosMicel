<?php
/**
 * Variables que llegan desde register.php antes del require de esta vista.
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

    <title>Deportivos MICEL - Crear cuenta</title>

    <link href="css/fuentes.css?v=6" rel="stylesheet">

    <link href="css/auth-modern.css?v=11" rel="stylesheet">
    <link rel="icon" href="img/favicon-32.png" sizes="32x32" type="image/png">
    <link rel="icon" href="img/favicon-192.png" sizes="192x192" type="image/png">
    <link rel="apple-touch-icon" href="img/apple-touch-icon.png">

</head>

<body class="auth-modern">

    <main class="auth-card auth-card--wide">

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

        <h1>¡Crea una cuenta!</h1>
        <p class="auth-subtitle">Únete a Deportivos MICEL</p>

        <?php if ($error): ?>
            <div class="auth-alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php"><?php echo csrf_campo(); ?>
            <div class="auth-textbox">
                <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><line x1="14" y1="10" x2="19" y2="10"/><line x1="14" y1="14" x2="19" y2="14"/></svg></i>
                <input required type="text" name="nombre" id="campoNombre" placeholder=" " autocomplete="off" maxlength="100" data-regla="nombre-persona" data-aviso="avisoNombre"
                    value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>">
                <label>Nombre completo</label>
            </div>
            <small class="auth-field-error-fila" id="avisoNombre" role="alert" hidden></small>

            <div class="auth-row">
                <div class="auth-textbox">
                    <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><line x1="14" y1="10" x2="19" y2="10"/><line x1="14" y1="14" x2="19" y2="14"/></svg></i>
                    <select required name="tipo_doc" data-etiqueta="El tipo de documento" id="campoTipoDoc" data-aviso="avisoTipoDoc">
                        <option value="" disabled <?php echo !isset($_POST['tipo_doc']) ? 'selected' : ''; ?>></option>
                        <option value="CC" <?php echo (($_POST['tipo_doc'] ?? '') === 'CC') ? 'selected' : ''; ?>>CC</option>
                        <option value="CE" <?php echo (($_POST['tipo_doc'] ?? '') === 'CE') ? 'selected' : ''; ?>>CE</option>
                        <option value="TI" <?php echo (($_POST['tipo_doc'] ?? '') === 'TI') ? 'selected' : ''; ?>>TI</option>
                        <option value="PPT" <?php echo (($_POST['tipo_doc'] ?? '') === 'PPT') ? 'selected' : ''; ?>>PPT</option>
                    </select>
                    <label>Tipo doc.</label>
                </div>
                <div class="auth-textbox">
                    <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="9" x2="20" y2="9"/><line x1="4" y1="15" x2="20" y2="15"/><line x1="10" y1="3" x2="8" y2="21"/><line x1="16" y1="3" x2="14" y2="21"/></svg></i>
                    <input required type="text" name="documento" id="campoDocumento" placeholder=" " autocomplete="off"
                        inputmode="numeric" maxlength="12"
                        data-regla="documento" data-tipo="campoTipoDoc" data-aviso="avisoDocumento"
                        value="<?php echo isset($_POST['documento']) ? htmlspecialchars($_POST['documento']) : ''; ?>">
                    <label>Documento</label>
                </div>
            </div>
            <small class="auth-field-error-fila" id="avisoTipoDoc" role="alert" hidden></small>
            <small class="auth-field-error-fila" id="avisoDocumento" role="alert" hidden></small>

            <div class="auth-textbox">
                <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="2 6 12 13 22 6"/></svg></i>
                <input required type="email" name="correo" placeholder=" " autocomplete="off" maxlength="100"
                    data-regla="correo" data-aviso="avisoCorreo"
                    value="<?php echo isset($_POST['correo']) ? htmlspecialchars($_POST['correo']) : ''; ?>">
                <label>Correo electrónico</label>
            </div>
            <small class="auth-field-error-fila" id="avisoCorreo" role="alert" hidden></small>

            <div class="auth-row">
                <div class="auth-textbox">
                    <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 6-9 12-9 12s-9-6-9-12a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></i>
                    <input type="text" name="ciudad" placeholder=" " autocomplete="off" maxlength="100"
                        data-regla="ciudad" data-aviso="avisoCiudad"
                        value="<?php echo isset($_POST['ciudad']) ? htmlspecialchars($_POST['ciudad']) : ''; ?>">
                    <label>Ciudad</label>
                </div>
                <div class="auth-textbox">
                    <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg></i>
                    <input type="text" name="telefono" id="campoTelefono" placeholder=" " autocomplete="off"
                        inputmode="tel" maxlength="20"
                        data-regla="telefono" data-aviso="avisoTelefono"
                        value="<?php echo isset($_POST['telefono']) ? htmlspecialchars($_POST['telefono']) : ''; ?>">
                    <label>Teléfono</label>
                </div>
            </div>

            <small class="auth-field-error-fila" id="avisoCiudad" role="alert" hidden></small>
            <small class="auth-field-error-fila" id="avisoTelefono" role="alert" hidden></small>

            <div class="auth-row">
                <div class="auth-textbox tiene-toggle">
                    <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></i>
                    <input required type="password" name="password" placeholder=" " id="campoPassword" minlength="8" maxlength="72" autocomplete="new-password" data-regla="password" data-aviso="avisoPassword">
                    <label>Contraseña</label>
                    <button type="button" class="toggle-password" data-objetivo="campoPassword" aria-label="Mostrar contraseña">
                        <svg class="icono-ojo-abierto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icono-ojo-cerrado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a20.3 20.3 0 0 1 5.06-6.06M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a20.3 20.3 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
                <div class="auth-textbox tiene-toggle">
                    <i><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></i>
                    <input required type="password" name="repeat_password" placeholder=" " id="campoPasswordRepetir" maxlength="72" autocomplete="new-password" data-regla="password-confirmar" data-igual="campoPassword" data-aviso="avisoPassword2">
                    <label>Repetir contraseña</label>
                    <button type="button" class="toggle-password" data-objetivo="campoPasswordRepetir" aria-label="Mostrar contraseña">
                        <svg class="icono-ojo-abierto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icono-ojo-cerrado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a20.3 20.3 0 0 1 5.06-6.06M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a20.3 20.3 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
            </div>

            <small class="auth-field-error-fila" id="avisoPassword" role="alert" hidden></small>
            <small class="auth-field-error-fila" id="avisoPassword2" role="alert" hidden></small>

            <!-- Autorizacion previa, expresa e informada (Ley 1581 de 2012, art. 9) -->
            <label class="auth-check">
                <input type="checkbox" name="acepto_datos" value="1" required data-etiqueta="La autorización del tratamiento de datos" data-aviso="avisoAcepto"
                    <?php echo !empty($_POST['acepto_datos']) ? 'checked' : ''; ?>>
                <span>Autorizo el tratamiento de mis datos personales según la <a href="cliente/privacidad.php" target="_blank">Política de Tratamiento de Datos</a> y acepto los <a href="cliente/terminos.php" target="_blank">Términos y Condiciones</a>.</span>
            </label>
            <small class="auth-field-error-fila" id="avisoAcepto" role="alert" hidden></small>
            <!-- Menores (tarjeta de identidad): autorizacion del representante legal (Decreto 1074 de 2015, art. 2.2.2.25.2.9) -->
            <label class="auth-check" id="bloqueMenor" hidden>
                <input type="checkbox" name="autoriza_representante" value="1" id="campoRepresentante" data-etiqueta="La autorización de tu padre, madre o representante legal" data-aviso="avisoRepresentante"
                    <?php echo !empty($_POST['autoriza_representante']) ? 'checked' : ''; ?>>
                <span>Soy menor de edad y mi padre, madre o representante legal conoce y autoriza este registro y el tratamiento de mis datos.</span>
            </label>
            <small class="auth-field-error-fila" id="avisoRepresentante" role="alert" hidden></small>

            <button type="submit">
                <span>Crear cuenta</span>
                <i class="arrow"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></i>
            </button>
        </form>

        <a href="forgot-password.php">¿Olvidaste tu contraseña?</a>

        <p class="auth-footer">
            ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
        </p>
        <p class="auth-legal"><a href="cliente/terminos.php">Términos y condiciones</a> · <a href="cliente/privacidad.php">Tratamiento de datos</a></p>

    </main>

    <script src="js/validacion.js?v=8"></script>
    <script>
    // Con tarjeta de identidad (menor de edad) se pide ademas la autorizacion del representante legal.
    (function () {
        var tipo = document.getElementById('campoTipoDoc');
        var bloque = document.getElementById('bloqueMenor');
        var casilla = document.getElementById('campoRepresentante');
        function actualizar() {
            var menor = tipo.value === 'TI';
            bloque.hidden = !menor;
            casilla.required = menor;
            if (!menor) { casilla.checked = false; }
        }
        tipo.addEventListener('change', actualizar);
        actualizar();
    })();
    // La validacion en vivo (nombre, documento, telefono, correo, ciudad, contraseñas) vive en js/validacion.js
    // y repite las mismas reglas que valida el servidor en register.php.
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
