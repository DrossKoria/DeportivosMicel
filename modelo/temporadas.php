<?php
// modelo/temporadas.php
// Diseño de temporada de la tienda (Black Friday, Halloween, Navidad...). Cada temporada cambia los colores de
// acento, el banner de inicio y una barra de aviso arriba de todas las paginas de la tienda. El panel no cambia.
// Los colores y adornos estan en css/temporadas.css; aqui van los textos y las fechas.
//
// Modos (los elige el administrador en temporadas.php):
//   auto    -> se activa sola la temporada cuyas fechas incluyen el dia de hoy (por defecto)
//   manual  -> siempre la que eligio el administrador
//   apagado -> diseño normal todo el año

const TEMPORADAS = [
    'black_friday' => [
        'nombre' => 'Black Friday', 'icono' => 'bolt',
        'titulo' => ['Black', 'Friday'], 'subtitulo' => 'Los mejores descuentos del año en ropa y calzado deportivo. Solo por tiempo limitado.',
        'mensaje' => 'Black Friday en Deportivos MICEL: descuentos en todo el catálogo marcado.',
        // Textos para cuando NO hay ninguna oferta vigente: la tienda no debe prometer descuentos que no existen
        // (publicidad enganosa, Ley 1480). Ver cliente/includes/header.php.
        'sin_ofertas' => ['subtitulo' => 'Llegó la semana del Black Friday a Deportivos MICEL. Mira lo nuevo en ropa y calzado deportivo.',
                          'mensaje' => 'Black Friday en Deportivos MICEL: mira lo nuevo del catálogo.'],
        'fechas' => 'Lunes antes del Black Friday hasta el Cyber Monday',
    ],
    'halloween' => [
        'nombre' => 'Halloween', 'icono' => 'nightlight',
        'titulo' => ['Ofertas de', 'miedo'], 'subtitulo' => 'Precios que asustan en equipamiento deportivo, solo hasta el 31 de octubre.',
        'mensaje' => 'Temporada de Halloween: ofertas de miedo hasta el 31 de octubre.',
        'sin_ofertas' => ['titulo' => ['Halloween', 'deportivo'], 'subtitulo' => 'Equípate para la noche más oscura del año: ropa y calzado deportivo para todos.',
                          'mensaje' => 'Temporada de Halloween en Deportivos MICEL.'],
        'fechas' => '15 al 31 de octubre',
    ],
    'navidad' => [
        'nombre' => 'Navidad', 'icono' => 'redeem',
        'titulo' => ['Regala', 'deporte'], 'subtitulo' => 'Encuentra el regalo perfecto para quien vive el deporte. Personalízalo con su estampado favorito.',
        'mensaje' => 'Feliz Navidad: regala deporte y personaliza tu regalo.',
        'fechas' => '1 de diciembre al 6 de enero',
    ],
    'amor_amistad' => [
        'nombre' => 'Amor y Amistad', 'icono' => 'favorite',
        'titulo' => ['Entrena', 'en equipo'], 'subtitulo' => 'Regala algo para entrenar juntos este Amor y Amistad.',
        'mensaje' => 'Amor y Amistad: sorprende a tu compañero de entrenamiento.',
        'fechas' => '1 de septiembre al tercer sábado de septiembre',
    ],
    'dia_madre' => [
        'nombre' => 'Día de la Madre', 'icono' => 'local_florist',
        'titulo' => ['Para la', 'más fuerte'], 'subtitulo' => 'Ropa deportiva para la mamá que nunca se detiene.',
        'mensaje' => 'Día de la Madre: el regalo para la mamá deportista.',
        'fechas' => '1 de mayo al segundo domingo de mayo',
    ],
    'dia_padre' => [
        'nombre' => 'Día del Padre', 'icono' => 'sports_soccer',
        'titulo' => ['Para el', 'capitán'], 'subtitulo' => 'El regalo para el papá que juega, corre y entrena.',
        'mensaje' => 'Día del Padre: el regalo para el papá deportista.',
        'fechas' => '1 de junio al tercer domingo de junio',
    ],
];

function ajustes_crear_tabla(mysqli $c): void {
    static $lista = false;
    if ($lista) return;
    $c->query("CREATE TABLE IF NOT EXISTS ajustes_tienda (
        CLAVE VARCHAR(50) PRIMARY KEY,
        VALOR VARCHAR(255) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $lista = true;
}

// Ojo: ajuste() NO crea la tabla. Un CREATE TABLE dentro de una transaccion (por ejemplo al confirmar un pedido)
// hace que MySQL la confirme a medias; por eso la tabla se crea al conectar (modelo/conexion.php) y aqui, si falta,
// se responde el valor por defecto.
function ajuste(mysqli $c, string $clave, string $defecto = ''): string {
    try {
        $s = $c->prepare("SELECT VALOR FROM ajustes_tienda WHERE CLAVE = ?");
        $s->bind_param("s", $clave);
        $s->execute();
        $fila = $s->get_result()->fetch_row();
        return $fila ? (string)$fila[0] : $defecto;
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1146) return $defecto; // la tabla todavia no existe
        throw $e;
    }
}

function ajuste_guardar(mysqli $c, string $clave, string $valor): void {
    ajustes_crear_tabla($c);
    $s = $c->prepare("INSERT INTO ajustes_tienda (CLAVE, VALOR) VALUES (?, ?) ON DUPLICATE KEY UPDATE VALOR = VALUES(VALOR)");
    $s->bind_param("ss", $clave, $valor);
    $s->execute();
}

/** El n-esimo dia de la semana ($dow: 0 domingo ... 6 sabado) de un mes: p. ej. segundo domingo de mayo. */
function temporada_nesimo_dia(int $anio, int $mes, int $dow, int $n): DateTimeImmutable {
    $d = new DateTimeImmutable(sprintf('%04d-%02d-01', $anio, $mes));
    $d = $d->modify('+' . ((7 + $dow - (int)$d->format('w')) % 7) . ' days');
    return $d->modify('+' . (7 * ($n - 1)) . ' days');
}

/** Rango [inicio, fin] (fechas, ambos incluidos) de una temporada en el año de $hoy. */
function temporada_rango(string $clave, DateTimeImmutable $hoy): array {
    $a = (int)$hoy->format('Y');
    switch ($clave) {
        case 'black_friday':
            $viernes = temporada_nesimo_dia($a, 11, 4, 4)->modify('+1 day'); // dia despues del 4.o jueves de noviembre
            return [$viernes->modify('-4 days'), $viernes->modify('+3 days')]; // lunes a Cyber Monday
        case 'halloween':
            return [new DateTimeImmutable("$a-10-15"), new DateTimeImmutable("$a-10-31")];
        case 'navidad': // cruza el cambio de año: en enero cuenta la del diciembre anterior
            return (int)$hoy->format('n') === 1
                ? [new DateTimeImmutable(($a - 1) . "-12-01"), new DateTimeImmutable("$a-01-06")]
                : [new DateTimeImmutable("$a-12-01"), new DateTimeImmutable(($a + 1) . "-01-06")];
        case 'amor_amistad':
            return [new DateTimeImmutable("$a-09-01"), temporada_nesimo_dia($a, 9, 6, 3)];
        case 'dia_madre':
            return [new DateTimeImmutable("$a-05-01"), temporada_nesimo_dia($a, 5, 0, 2)];
        case 'dia_padre':
            return [new DateTimeImmutable("$a-06-01"), temporada_nesimo_dia($a, 6, 0, 3)];
    }
    return [$hoy->modify('+1 day'), $hoy]; // rango vacio
}

/** Clave de la temporada que toca por fecha, o null. */
function temporada_por_fecha(DateTimeImmutable $hoy): ?string {
    $dia = $hoy->format('Y-m-d');
    foreach (array_keys(TEMPORADAS) as $clave) {
        [$ini, $fin] = temporada_rango($clave, $hoy);
        if ($dia >= $ini->format('Y-m-d') && $dia <= $fin->format('Y-m-d')) return $clave;
    }
    return null;
}

/**
 * Temporada que ve la tienda ahora: ['clave', 'nombre', 'titulo', 'subtitulo', 'mensaje', ...] o null.
 * $vista_previa (?temporada= en la URL) muestra cualquier temporada sin guardarla; 'ninguna' muestra el diseño normal.
 */
function temporada_actual(mysqli $c, ?string $vista_previa = null): ?array {
    try {
        if ($vista_previa !== null && ($vista_previa === 'ninguna' || isset(TEMPORADAS[$vista_previa]))) {
            $clave = $vista_previa === 'ninguna' ? null : $vista_previa;
        } else {
            $modo = ajuste($c, 'temporada_modo', 'auto');
            if ($modo === 'apagado') return null;
            $clave = $modo === 'manual'
                ? ajuste($c, 'temporada_tema')
                : temporada_por_fecha(new DateTimeImmutable(substr(ofertas_ahora($c), 0, 10)));
        }
        if ($clave === null || !isset(TEMPORADAS[$clave])) return null;
        $t = TEMPORADAS[$clave] + ['clave' => $clave, 'foto' => temporada_foto($c, $clave)];
        $mensaje = ajuste($c, 'temporada_mensaje_' . $clave);
        if ($mensaje !== '') { $t['mensaje'] = $mensaje; $t['mensaje_propio'] = true; }
        return $t;
    } catch (Throwable $e) { // el diseño de temporada nunca debe tumbar la tienda
        error_log('[temporadas] ' . $e->getMessage());
        return null;
    }
}

// ---------- Foto del banner de cada temporada (la sube el administrador en temporadas.php) ----------
const TEMPORADA_FOTO_MAX = 5 * 1024 * 1024;   // 5 MB
const TEMPORADA_FOTO_ANCHO = 1920;            // se reduce a este ancho (pantallas grandes) y se guarda como JPG

/** Ruta (img/temporadas/x.jpg?v=...) de la foto del banner de la temporada, o null si no tiene. */
function temporada_foto(mysqli $c, string $clave): ?string {
    $ruta = ajuste($c, 'temporada_foto_' . $clave);
    return $ruta !== '' && is_file(__DIR__ . '/../' . strtok($ruta, '?')) ? $ruta : null;
}

/**
 * Valida y guarda la foto subida para una temporada. Devuelve null si todo salio bien o el mensaje de error.
 * Solo acepta JPG, PNG o WebP de verdad (se revisa el contenido, no el nombre) y la vuelve a dibujar con GD,
 * asi lo que se guarda es siempre una imagen limpia.
 */
function temporada_guardar_foto(mysqli $c, string $clave, array $archivo): ?string {
    if (!isset(TEMPORADAS[$clave])) return 'Temporada no válida.';
    $nombre = TEMPORADAS[$clave]['nombre'];
    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE || $archivo['size'] > TEMPORADA_FOTO_MAX) {
        return "La foto de $nombre pesa demasiado (máximo 5 MB).";
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        return "No se pudo subir la foto de $nombre. Intenta de nuevo.";
    }
    $info = @getimagesize($archivo['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($tipos[$info[2]]) || !function_exists($tipos[$info[2]])) {
        return "La foto de $nombre debe ser JPG, PNG o WebP.";
    }
    [$ancho, $alto] = $info;
    if ($ancho < 800 || $alto < 400) {
        return "La foto de $nombre es muy pequeña: usa una de al menos 800 × 400 píxeles (horizontal).";
    }
    $origen = @$tipos[$info[2]]($archivo['tmp_name']);
    if (!$origen) return "No se pudo leer la foto de $nombre.";
    $nuevo_ancho = min($ancho, TEMPORADA_FOTO_ANCHO);
    $nuevo_alto = (int)round($alto * $nuevo_ancho / $ancho);
    $lienzo = imagecreatetruecolor($nuevo_ancho, $nuevo_alto);
    imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 11, 17, 32)); // fondo oscuro si el PNG tiene transparencia
    imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevo_ancho, $nuevo_alto, $ancho, $alto);
    $carpeta = __DIR__ . '/../img/temporadas';
    if (!is_dir($carpeta)) mkdir($carpeta, 0755, true);
    $ok = imagejpeg($lienzo, "$carpeta/$clave.jpg", 82);
    imagedestroy($lienzo);
    imagedestroy($origen);
    if (!$ok) return "No se pudo guardar la foto de $nombre.";
    ajuste_guardar($c, 'temporada_foto_' . $clave, "img/temporadas/$clave.jpg?v=" . time());
    return null;
}

function temporada_quitar_foto(mysqli $c, string $clave): void {
    if (!isset(TEMPORADAS[$clave])) return;
    @unlink(__DIR__ . "/../img/temporadas/$clave.jpg");
    ajuste_guardar($c, 'temporada_foto_' . $clave, '');
}

/**
 * Si la temporada promete descuentos (Black Friday, Halloween) pero hoy no hay ninguna oferta vigente, cambia sus
 * textos por los de 'sin_ofertas' y la marca con 'sin_ofertas_activas' (el banner oculta su letrero de OFERTAS).
 * El mensaje que escribio el administrador se respeta: el panel le avisa (vista/temporadas.php).
 */
function temporada_sin_ofertas(?array $t, bool $hay_ofertas): ?array {
    if ($t === null || $hay_ofertas || !isset($t['sin_ofertas'])) {
        return $t;
    }
    $alt = $t['sin_ofertas'];
    if (isset($alt['titulo'])) { $t['titulo'] = $alt['titulo']; }
    $t['subtitulo'] = $alt['subtitulo'];
    if (empty($t['mensaje_propio'])) { $t['mensaje'] = $alt['mensaje']; }
    $t['sin_ofertas_activas'] = true;
    return $t;
}
