<?php
// modelo/imagenes.php
// Sube la foto de un producto desde el formulario del panel (registrar/editar
// producto) y devuelve la ruta relativa para guardar en productos.IMAGEN_URL.

// Tipos de archivo permitidos: extension => tipo MIME real esperado.
const IMAGEN_TIPOS_PERMITIDOS = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
];
const IMAGEN_TAMANO_MAXIMO = 3 * 1024 * 1024; // 3 MB
// Version liviana que se muestra en la tienda y el panel (el original queda intacto en img/productos/).
const IMAGEN_WEB_CARPETA = 'img/productos/web/';
const IMAGEN_WEB_LADO_MAXIMO = 1000; // px del lado mas largo: nitida en pantallas 2x a los tamaños de la tienda

const VIDEO_TIPOS_PERMITIDOS = ['mp4' => ['video/mp4', 'video/x-m4v'], 'webm' => ['video/webm']];
const VIDEO_TAMANO_MAXIMO = 20 * 1024 * 1024; // 20 MB

/**
 * Procesa el archivo subido en $_FILES[$campo] (si llego alguno) y lo guarda
 * en img/productos/. Devuelve:
 *   - la ruta relativa nueva (string) si se subio una imagen valida
 *   - $imagen_actual sin tocar si no llego ningun archivo nuevo
 *   - null si el campo "quitar imagen" vino marcado
 * Lanza Exception con un mensaje para el usuario si el archivo no es valido.
 */
function procesar_imagen_subida(string $campo, ?string $imagen_actual): ?string {
    if (!empty($_POST['quitar_imagen'])) {
        return null;
    }

    if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return $imagen_actual; // no se toco el campo: se conserva la imagen que ya tenia
    }

    [, $ruta] = guardar_archivo_producto(validar_archivo_producto($_FILES[$campo], false));

    // Si el producto ya tenia una foto propia (no una URL externa), se borra
    // la anterior para no ir acumulando archivos huerfanos.
    if ($imagen_actual) { borrar_archivo_producto($imagen_actual); } // no toca URL externas
    return $ruta;
}

/**
 * Revisa un archivo subido (una entrada de $_FILES) sin guardarlo todavia: error de subida, peso, extension y
 * tipo real (no solo el nombre, para que nadie suba otra cosa renombrada a .jpg).
 * Devuelve ['tipo' => 'imagen'|'video', 'ext', 'tmp', 'nombre']; lanza Exception con el mensaje para el usuario.
 */
function validar_archivo_producto(array $f, bool $permitir_video): array {
    $error = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new Exception('"' . $f['name'] . '" pesa más de lo que permite el servidor (upload_max_filesize en php.ini).');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new Exception('No se pudo subir la imagen (código de error ' . $error . ').');
    }
    $extension = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $es_video = $permitir_video && isset(VIDEO_TIPOS_PERMITIDOS[$extension]);
    if (!$es_video && !isset(IMAGEN_TIPOS_PERMITIDOS[$extension])) {
        throw new Exception($permitir_video ? 'Formato no permitido en "' . $f['name'] . '". Usa JPG, PNG, WEBP, MP4 o WEBM.' : 'Formato no permitido. Usa JPG, PNG o WEBP.');
    }
    if ($f['size'] > ($es_video ? VIDEO_TAMANO_MAXIMO : IMAGEN_TAMANO_MAXIMO)) {
        throw new Exception($es_video ? 'El video "' . $f['name'] . '" pesa demasiado (máximo 20 MB).' : 'La imagen pesa demasiado (máximo 3 MB).');
    }
    $tipo_real = mime_content_type($f['tmp_name']);
    if ($es_video ? !in_array($tipo_real, VIDEO_TIPOS_PERMITIDOS[$extension], true) : $tipo_real !== IMAGEN_TIPOS_PERMITIDOS[$extension]) {
        throw new Exception($es_video ? 'El archivo "' . $f['name'] . '" no parece ser un video válido.' : 'El archivo no parece ser una imagen válida.');
    }
    return ['tipo' => $es_video ? 'video' : 'imagen', 'ext' => $extension, 'tmp' => $f['tmp_name'], 'nombre' => $f['name']];
}

/** Guarda un archivo ya validado en img/productos/ (videos en img/productos/videos/). Devuelve [tipo, ruta relativa]. */
function guardar_archivo_producto(array $a): array {
    $sub = $a['tipo'] === 'video' ? 'img/productos/videos' : 'img/productos';
    $carpeta = __DIR__ . '/../' . $sub;
    if (!is_dir($carpeta)) { mkdir($carpeta, 0755, true); }
    $ruta = $sub . '/' . bin2hex(random_bytes(12)) . '.' . $a['ext'];
    if (!move_uploaded_file($a['tmp'], __DIR__ . '/../' . $ruta)) {
        throw new Exception($a['tipo'] === 'video' ? 'No se pudo guardar el video en el servidor.' : 'No se pudo guardar la imagen en el servidor.');
    }
    if ($a['tipo'] === 'imagen') { imagen_version_web($ruta); } // se prepara de una vez la version liviana
    return [$a['tipo'], $ruta];
}

/** Borra una foto o video subido (y su version .webp). Las URL externas no se tocan. */
function borrar_archivo_producto(string $ruta): void {
    if (preg_match('#^https?://#i', $ruta) || !str_starts_with(ltrim($ruta, '/'), 'img/productos/')) {
        return;
    }
    $completa = __DIR__ . '/../' . ltrim($ruta, '/');
    if (is_file($completa)) { @unlink($completa); }
    @unlink(__DIR__ . '/../' . IMAGEN_WEB_CARPETA . pathinfo($completa, PATHINFO_FILENAME) . '.webp');
}

/**
 * Ruta (relativa a la raiz del proyecto) de la version liviana .webp de una foto subida, creandola la primera
 * vez si hace falta. Si no se puede (PHP sin GD/WebP, URL externa, archivo raro) devuelve la ruta original:
 * la foto se sigue viendo, solo que mas pesada.
 */
function imagen_version_web(string $imagen_url): string {
    if (preg_match('#^https?://#i', $imagen_url) || !str_starts_with(ltrim($imagen_url, '/'), 'img/productos/')) {
        return $imagen_url;
    }
    $raiz = __DIR__ . '/../';
    $original = $raiz . ltrim($imagen_url, '/');
    $web = IMAGEN_WEB_CARPETA . pathinfo($original, PATHINFO_FILENAME) . '.webp';
    if (is_file($raiz . $web) && filemtime($raiz . $web) >= filemtime($original)) {
        return $web;
    }
    if (!is_file($original) || !function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
        return $imagen_url;
    }
    // Una foto de 4000x6000 necesita ~100 MB de memoria para descomprimirse; si no alcanza, se usa el original.
    [$ancho, $alto] = @getimagesize($original) ?: [0, 0];
    if ($ancho < 1 || $alto < 1 || $ancho * $alto * 5 > 512 * 1024 * 1024) {
        return $imagen_url;
    }
    @ini_set('memory_limit', '512M');
    $img = @imagecreatefromstring((string)file_get_contents($original));
    if (!$img) {
        return $imagen_url;
    }
    $escala = min(1, IMAGEN_WEB_LADO_MAXIMO / max($ancho, $alto));
    $nw = max(1, (int)round($ancho * $escala));
    $nh = max(1, (int)round($alto * $escala));
    $dest = imagecreatetruecolor($nw, $nh);
    imagealphablending($dest, false);
    imagesavealpha($dest, true); // conserva la transparencia de los PNG
    imagecopyresampled($dest, $img, 0, 0, 0, 0, $nw, $nh, $ancho, $alto);
    if (!is_dir($raiz . IMAGEN_WEB_CARPETA)) {
        @mkdir($raiz . IMAGEN_WEB_CARPETA, 0755, true);
    }
    $ok = @imagewebp($dest, $raiz . $web, 78);
    imagedestroy($img);
    imagedestroy($dest);
    return $ok ? $web : $imagen_url;
}
