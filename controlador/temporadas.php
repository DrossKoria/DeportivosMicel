<?php
/** @var mysqli $conexion */
// controlador/temporadas.php -- guarda el modo del diseño de temporada y los mensajes de la barra (solo administrador).
require_once __DIR__ . '/../modelo/validaciones.php';
require_once __DIR__ . '/../modelo/medios.php'; // medios_aviso_post_excedido()

// Si el formulario pesa mas que post_max_size, PHP lo descarta entero: se avisa en vez de no hacer nada.
if (($aviso_post = medios_aviso_post_excedido()) !== null) {
    $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => $aviso_post];
}

if (!empty($_POST['btnguardar_temporada'])) {
    validar_csrf();
    $modo = (string)($_POST['modo'] ?? '');
    $tema = (string)($_POST['tema'] ?? '');
    $mensajes = [];
    $error = in_array($modo, ['auto', 'manual', 'apagado'], true) ? null : 'Elige cómo se activa el diseño.';
    if ($error === null && $modo === 'manual' && !isset(TEMPORADAS[$tema])) {
        $error = 'Elige qué temporada se muestra.';
    }
    foreach (array_keys(TEMPORADAS) as $clave) {
        $texto = val_limpiar((string)($_POST['mensaje'][$clave] ?? ''));
        $mensajes[$clave] = $texto;
        if ($error === null && $texto !== '') {
            $error = validar_texto_libre($texto, 'El mensaje de ' . TEMPORADAS[$clave]['nombre'], 120, 10, false, 2);
        }
    }

    // Fotos del banner: se procesan solo si el resto del formulario esta bien.
    $fotos_cambiadas = [];
    if ($error === null) {
        foreach (array_keys(TEMPORADAS) as $clave) {
            if (!empty($_POST['quitar_foto'][$clave])) {
                temporada_quitar_foto($conexion, $clave);
                $fotos_cambiadas[] = 'sin foto en ' . TEMPORADAS[$clave]['nombre'];
            }
            $f = $_FILES['foto'] ?? null;
            if ($f && isset($f['error'][$clave]) && $f['error'][$clave] !== UPLOAD_ERR_NO_FILE) {
                $error = temporada_guardar_foto($conexion, $clave, [
                    'error' => $f['error'][$clave], 'size' => $f['size'][$clave], 'tmp_name' => $f['tmp_name'][$clave],
                ]);
                if ($error !== null) break;
                $fotos_cambiadas[] = 'foto nueva en ' . TEMPORADAS[$clave]['nombre'];
            }
        }
    }

    if ($error !== null) {
        flash_validacion($error);
    } else {
        ajuste_guardar($conexion, 'temporada_modo', $modo);
        if (isset(TEMPORADAS[$tema])) ajuste_guardar($conexion, 'temporada_tema', $tema);
        foreach ($mensajes as $clave => $texto) ajuste_guardar($conexion, 'temporada_mensaje_' . $clave, $texto);
        $detalle = $modo === 'manual' ? 'Manual: ' . TEMPORADAS[$tema]['nombre'] : ($modo === 'auto' ? 'Automático por fecha' : 'Apagado');
        auditar($conexion, 'EDITAR', 'ajustes_tienda', null, 'Diseño de temporada: ' . $detalle . ($fotos_cambiadas ? ' (' . implode(', ', $fotos_cambiadas) . ')' : ''));
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Diseño de temporada guardado.'];
    }
    header('Location: temporadas.php');
    exit();
}
