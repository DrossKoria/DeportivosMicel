<?php
// modelo/validaciones.php
// Libreria CENTRAL de validacion de datos del servidor. Todos los formularios
// (panel de gestion y tienda del cliente) validan con estas funciones, para que
// una misma regla (p. ej. "que es un telefono valido") sea igual en todas partes
// y los mensajes de error sean consistentes.
//
// Convencion: cada validador recibe el valor YA limpio (ver val_limpiar()) y
// devuelve  ?string  ->  null si el dato es valido, o el mensaje para mostrar al
// usuario si no lo es. Los validadores de numeros ademas devuelven el valor ya
// convertido por referencia ($salida).
//
// IMPORTANTE: el JavaScript de js/validacion.js replica estas reglas para avisar
// mientras se escribe, pero NO sustituye al servidor: aqui es donde se decide.

require_once __DIR__ . '/validacion_nombre.php'; // texto_sin_sentido(): teclazos y letras al azar
require_once __DIR__ . '/municipios_co.php';     // municipio_existe(): la ciudad debe ser un municipio de Colombia

// ---------------------------------------------------------------------------
// Limites y listas permitidas (un solo lugar para ajustarlos)
// ---------------------------------------------------------------------------
const VAL_DOC_MIN = 5;          // digitos minimos de un documento
const VAL_DOC_MAX = 12;         // digitos maximos (la BD admite 50, pero ningun documento real llega a eso)
const VAL_TEL_INTL_MIN = 8;     // numeros de otros paises (+codigo): digitos minimos y maximos (E.164)
const VAL_TEL_INTL_MAX = 15;
const VAL_PASS_MIN = 8;
const VAL_PASS_MAX = 72;        // bcrypt ignora en silencio todo lo que pase de 72 bytes
const VAL_CORREO_MAX = 100;     // usuarios.CORREO es varchar(100)

const VAL_TIPOS_DOC = ['CC', 'TI', 'CE', 'PPT', 'PA'];
// Transportadoras con las que se despacha. El campo es una lista: nadie escribe el nombre a mano.
const VAL_TRANSPORTISTAS = ['Servientrega', 'Interrapidísimo', 'Coordinadora', 'Envía', 'TCC', 'Deprisa', '4-72'];
// Valores de relleno que no son un nombre aunque esten bien escritos ("test" como categoria, "nada" como pais).
const VAL_RELLENO = [
    'test', 'testing', 'prueba', 'pruebas', 'probando', 'nada', 'null', 'none', 'ninguno', 'ninguna', 'xxx',
    'abc', 'abcd', 'asd', 'qwe', 'qwerty', 'hola', 'hello', 'fake', 'falso', 'falsa', 'random', 'lorem', 'ipsum',
    'ejemplo', 'example', 'na', 'no aplica', 'sin nombre', 'otro', 'otra', 'cualquiera',
];
// Palabras de direcciones rurales, que pueden no llevar numero ("Vereda El Rosal, finca La Esperanza").
const VAL_DIRECCION_RURAL = '/\\b(vereda|finca|corregimiento|km|kilometro|kilómetro|hacienda|parcela|predio|caserio|caserío|sector|lote)\\b/iu';

/** true si todo el valor es relleno ("Test", "nada", "N/A") o la misma palabra repetida ("hola hola"). */
function val_es_relleno(string $v): bool
{
    $p = texto_palabras($v);
    return in_array(implode(' ', $p), VAL_RELLENO, true) || (count($p) > 1 && count(array_unique($p)) === 1);
}

/** true si el texto tiene al menos una palabra de $min letras o mas ("a-a-a-a" y "...a.a" no la tienen). */
function val_tiene_palabra(string $v, int $min): bool
{
    return (bool)array_filter(texto_palabras($v), fn($p) => mb_strlen($p) >= $min);
}
const VAL_ZONAS_HORARIAS = [
    'America/Bogota' => 'Bogotá (GMT-5)',
    'America/Mexico_City' => 'Ciudad de México (GMT-6)',
    'America/Santiago' => 'Santiago (GMT-4/3)',
    'America/Argentina/Buenos_Aires' => 'Buenos Aires (GMT-3)',
];

// ---------------------------------------------------------------------------
// Limpieza (se aplica ANTES de validar y de guardar)
// ---------------------------------------------------------------------------

/** Quita espacios al inicio/fin, caracteres de control y espacios dobles. Para campos de una sola linea. */
function val_limpiar($valor): string
{
    $s = trim((string)$valor);
    $r = preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $s);
    if ($r === null) {
        return $s; // UTF-8 invalido: lo detecta val_utf8_ok() en cada validador
    }
    $r = preg_replace('/\s+/u', ' ', $r);
    return trim($r ?? '');
}

/** Igual que val_limpiar() pero conserva los saltos de linea (descripciones, comentarios, notas). */
function val_limpiar_multilinea($valor): string
{
    $s = str_replace(["\r\n", "\r"], "\n", trim((string)$valor));
    $r = preg_replace('/[^\P{Cc}\n]+|\p{Cf}+/u', ' ', $s);
    if ($r === null) {
        return $s;
    }
    $r = preg_replace('/[^\S\n]+/u', ' ', $r) ?? $r;
    $r = preg_replace('/ ?\n ?/u', "\n", $r) ?? $r;
    $r = preg_replace('/\n{3,}/u', "\n\n", $r) ?? $r;
    return trim($r);
}

/** SKU / numero de guia: mayusculas y sin espacios en los bordes. */
function val_codigo_normalizar($valor): string
{
    return strtoupper(val_limpiar($valor));
}

/** Convierte un id llegado por POST en entero; 0 si no es un entero positivo valido. */
function val_id($valor): int
{
    $v = trim((string)$valor);
    return preg_match('/^\d{1,10}$/', $v) ? (int)$v : 0;
}

// ---------------------------------------------------------------------------
// Utilidades internas
// ---------------------------------------------------------------------------

function val_utf8_ok(string $s): bool
{
    return mb_check_encoding($s, 'UTF-8');
}

/** Elige la terminacion segun el genero de la etiqueta ("La ciudad" -> femenino). */
function val_gen(string $etiqueta, string $masc, string $fem): string
{
    return (stripos($etiqueta, 'la ') === 0 || stripos($etiqueta, 'las ') === 0) ? $fem : $masc;
}

function val_obligatorio(string $etiqueta): string
{
    return $etiqueta . ' es ' . val_gen($etiqueta, 'obligatorio', 'obligatoria') . '.';
}

function val_contar_letras(string $s): int
{
    return (int)preg_match_all('/\p{L}/u', $s);
}

/** Devuelve el primer mensaje de error de la lista (o null si todos los campos son validos). */
function primer_error(?string ...$errores): ?string
{
    foreach ($errores as $e) {
        if ($e !== null && $e !== '') {
            return $e;
        }
    }
    return null;
}

/** Deja un aviso de VALIDACION (amarillo) para mostrarlo tras la redireccion. */
function flash_validacion(string $texto): void
{
    $_SESSION['flash'] = ['clase' => 'bg-secondary-container text-on-secondary-container', 'texto' => $texto];
}

// ---------------------------------------------------------------------------
// Texto tipo "nombre" (ciudad, pais, categoria, marca, producto, transportista)
// ---------------------------------------------------------------------------

/**
 * Validador generico para campos de texto corto que deben ser un nombre.
 * Opciones: obligatorio, min, max, min_letras, digitos (permitir numeros),
 *           simbolos (contenido de una clase regex), desc_simbolos (texto del aviso).
 */
function val_texto_nombre(string $v, string $etiqueta, array $o = []): ?string
{
    $o += [
        'obligatorio' => true, 'min' => 2, 'max' => 100, 'min_letras' => 2, 'digitos' => false,
        'simbolos' => "\\.,\\-'’", 'desc_simbolos' => 'puntos, comas, guiones y apóstrofes',
    ];
    if ($v === '') {
        return $o['obligatorio'] ? val_obligatorio($etiqueta) : null;
    }
    if (!val_utf8_ok($v)) {
        return $etiqueta . ' contiene caracteres no válidos.';
    }
    $largo = mb_strlen($v);
    if ($largo > $o['max']) {
        return $etiqueta . ' no puede superar ' . $o['max'] . ' caracteres.';
    }
    if (!$o['digitos'] && preg_match('/\p{N}/u', $v)) {
        return $etiqueta . ' no puede contener números.';
    }
    $clase = '\p{L}\p{M}' . ($o['digitos'] ? '\p{N}' : '') . '\s' . $o['simbolos'];
    if (!preg_match('~^[' . $clase . ']+$~u', $v)) { // delimitador ~ porque la clase puede incluir "/"
        return $etiqueta . ' solo puede contener letras' . ($o['digitos'] ? ', números' : '') . ', espacios, ' . $o['desc_simbolos'] . '.';
    }
    $letras = val_contar_letras($v);
    if ($largo < $o['min'] || $letras < $o['min_letras']) {
        return $etiqueta . ' es demasiado ' . val_gen($etiqueta, 'corto', 'corta') . ': escribe al menos ' . $o['min_letras'] . ' letras.';
    }
    if (preg_match('/(\p{L})\1{3,}/iu', $v)) {
        return $etiqueta . ' no parece ' . val_gen($etiqueta, 'válido', 'válida') . ': hay una letra repetida demasiadas veces.';
    }
    // Una palabra de 2 letras como minimo, salvo marcas con numeros ("3M").
    if (val_es_relleno($v) || texto_sin_sentido($v) || (!val_tiene_palabra($v, 2) && !preg_match('/\p{N}/u', $v))) {
        return $etiqueta . ' no parece ' . val_gen($etiqueta, 'válido', 'válida') . ': escribe un nombre real, no letras al azar.';
    }
    return null;
}

function validar_ciudad(string $v, bool $obligatorio = false, string $etiqueta = 'La ciudad'): ?string
{
    return val_texto_nombre($v, $etiqueta, ['obligatorio' => $obligatorio, 'max' => 100])
        ?? ($v === '' || municipio_existe($v) ? null
            : $etiqueta . ' debe ser un municipio de Colombia (ej. Bogotá, Medellín, Cali): elígela de la lista que aparece al escribir.');
}

function validar_pais(string $v, bool $obligatorio = false): ?string
{
    // 'EE.UU' existe en los datos reales, por eso se admite el punto. La BD guarda maximo 50.
    return val_texto_nombre($v, 'El país de origen', ['obligatorio' => $obligatorio, 'max' => 50]);
}

function validar_nombre_categoria(string $v): ?string
{
    return val_texto_nombre($v, 'El nombre de la categoría', [
        'max' => 100, 'simbolos' => "\\.,\\-'’/&", 'desc_simbolos' => 'puntos, comas, guiones, "/" y "&"',
    ]);
}

function validar_nombre_marca(string $v): ?string
{
    // Las marcas pueden llevar numeros ("3M", "361°"), pero deben tener letras.
    return val_texto_nombre($v, 'El nombre de la marca', [
        'max' => 100, 'min_letras' => 1, 'digitos' => true, 'simbolos' => "\\.,\\-'’&°",
        'desc_simbolos' => 'puntos, comas, guiones, "&" y apóstrofes',
    ]);
}

function validar_nombre_producto(string $v): ?string
{
    $e = 'El nombre del producto';
    if ($v === '') {
        return val_obligatorio($e);
    }
    if (!val_utf8_ok($v)) {
        return $e . ' contiene caracteres no válidos.';
    }
    if (mb_strlen($v) > 150) {
        return $e . ' no puede superar 150 caracteres.';
    }
    // Un producto puede llevar numeros ("Balón Nº5", "Camiseta 2026") y signos, pero NO ser solo eso.
    if (!preg_match("/^[\\p{L}\\p{M}\\p{N}\\s.,\\-'’\\/&+()#ºª°%]+$/u", $v)) {
        return $e . ' solo puede contener letras, números y los signos . , - / \' & + ( ) # º';
    }
    $letras = val_contar_letras($v);
    $digitos = (int)preg_match_all('/\p{N}/u', $v);
    if ($letras < 3) {
        return $e . ' debe ser un nombre (con al menos 3 letras); no puede ser solo números o símbolos.';
    }
    if ($digitos > $letras) {
        return $e . ' debe ser un nombre: los números solo pueden acompañarlo (ej. "Balón Nº5"), no reemplazarlo.';
    }
    if (preg_match('/(\p{L})\1{3,}/iu', $v)) {
        return $e . ' no parece válido: hay una letra repetida demasiadas veces.';
    }
    if (val_es_relleno($v) || texto_sin_sentido($v) || !val_tiene_palabra($v, 3)) {
        return $e . ' no parece válido: escribe el nombre real del producto, no letras al azar.';
    }
    return null;
}

/**
 * Nombre de una persona: sin numeros ni simbolos, nombre y apellido.
 * $estricto = true (solo el autorregistro publico) ademas rechaza nombres inventados ("Test User", "Asdf Qwerty").
 */
function validar_nombre_usuario(string $v, bool $estricto = false): ?string
{
    if ($v === '') {
        return 'El nombre es obligatorio.';
    }
    if (!val_utf8_ok($v)) {
        return 'El nombre contiene caracteres no válidos.';
    }
    if (mb_strlen($v) > 100) {
        return 'El nombre no puede superar 100 caracteres.';
    }
    return validar_nombre_real($v, $estricto);
}

// ---------------------------------------------------------------------------
// Identificacion y contacto
// ---------------------------------------------------------------------------

function validar_tipo_doc(string $v): ?string
{
    if ($v === '') {
        return 'Selecciona el tipo de documento.';
    }
    return in_array($v, VAL_TIPOS_DOC, true) ? null : 'El tipo de documento no es válido (usa CC, TI, CE, PPT o PA).';
}

/** Normaliza el documento segun su tipo: el pasaporte (PA) admite letras y se guarda en mayusculas. */
function val_documento_normalizar($valor, string $tipo_doc = ''): string
{
    $v = val_limpiar($valor);
    return $tipo_doc === 'PA' ? strtoupper($v) : $v;
}

function validar_documento(string $v, string $tipo_doc = ''): ?string
{
    if ($v === '') {
        return 'El documento es obligatorio.';
    }
    if ($tipo_doc === 'PA') {
        if (!preg_match('/^[A-Z0-9]+$/', $v)) {
            return 'El número de pasaporte solo puede tener letras (sin tildes) y números, sin espacios ni signos.';
        }
        if (strlen($v) < VAL_DOC_MIN || strlen($v) > VAL_DOC_MAX) {
            return 'El pasaporte debe tener entre ' . VAL_DOC_MIN . ' y ' . VAL_DOC_MAX . ' caracteres.';
        }
        if (!preg_match('/\d/', $v)) {
            return 'El número de pasaporte debe incluir al menos un número.';
        }
        return null;
    }
    if (!preg_match('/^[0-9]+$/', $v)) {
        return 'El documento solo puede contener números (sin letras, espacios, puntos ni signos).';
    }
    if (strlen($v) < VAL_DOC_MIN || strlen($v) > VAL_DOC_MAX) {
        return 'El documento debe tener entre ' . VAL_DOC_MIN . ' y ' . VAL_DOC_MAX . ' dígitos.';
    }
    if (preg_match('/^(\d)\1+$/', $v)) {
        return 'El documento no parece válido (todos los dígitos son iguales).';
    }
    if (val_es_secuencia($v)) {
        return 'El documento no parece válido (es una secuencia de números seguidos, como 12345678).';
    }
    if (in_array($tipo_doc, ['CC', 'TI'], true) && $v[0] === '0') {
        return 'El número de ' . ($tipo_doc === 'CC' ? 'cédula' : 'tarjeta de identidad') . ' no puede empezar por 0.';
    }
    return null;
}

/** true si son digitos seguidos hacia arriba o hacia abajo ("12345678", "0987654321"). */
function val_es_secuencia(string $digitos): bool
{
    return strlen($digitos) >= 5
        && (str_contains('01234567890', $digitos) || str_contains('09876543210', $digitos));
}

function validar_telefono(string $v, bool $obligatorio = false): ?string
{
    if ($v === '') {
        return $obligatorio ? 'El teléfono es obligatorio.' : null;
    }
    // Numero de otro pais: "+" y el codigo del pais ("+57" se revisa como numero colombiano).
    if (str_starts_with($v, '+') && !str_starts_with($v, '+57')) {
        if (!preg_match('/^\+[1-9]\d{' . (VAL_TEL_INTL_MIN - 1) . ',' . (VAL_TEL_INTL_MAX - 1) . '}$/', $v)) {
            return 'Un teléfono de otro país debe tener "+", el código del país y el número, solo con dígitos (ej. +12025550123).';
        }
        return preg_match('/^\+\d(\d)\1+$/', $v) ? 'El teléfono no parece válido (todos los dígitos son iguales).' : null;
    }
    $n = str_starts_with($v, '+57') ? substr($v, 3) : $v;
    if (!preg_match('/^[0-9]+$/', $n)) {
        return 'El teléfono solo puede contener números (sin letras, espacios, guiones ni signos).';
    }
    // Colombia: celular de 10 digitos que empieza por 3, o fijo de 10 digitos que empieza por 60 (601 Bogota...).
    if (!preg_match('/^(3\d{9}|60[1-8]\d{7})$/', $n)) {
        return 'Escribe un celular de 10 dígitos que empiece por 3 (ej. 3104567890) o un fijo con indicativo, que empiece por 60 (ej. 6017423350).';
    }
    $resto = $n[0] === '3' ? substr($n, 1) : substr($n, 3); // lo que va despues del 3 o del indicativo 60X
    if (preg_match('/^(\d)\1+$/', $resto) || val_es_secuencia($resto)) {
        return 'El teléfono no parece válido (números repetidos o seguidos, como 3000000000 o 3123456789).';
    }
    return null;
}

function validar_correo(string $v, string $etiqueta = 'El correo electrónico'): ?string
{
    if ($v === '') {
        return val_obligatorio($etiqueta);
    }
    if (!val_utf8_ok($v)) {
        return $etiqueta . ' contiene caracteres no válidos.';
    }
    if (mb_strlen($v) > VAL_CORREO_MAX) {
        return $etiqueta . ' no puede superar ' . VAL_CORREO_MAX . ' caracteres.';
    }
    if (preg_match('/\s/u', $v)) {
        return $etiqueta . ' no puede contener espacios.';
    }
    // UNICODE: en los datos reales hay correos con "ñ" (Diseñador@micel.co).
    if (!filter_var($v, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE) || !preg_match('/@[^@]+\.\p{L}{2,}$/u', $v)) {
        return 'Escribe un correo electrónico válido (ejemplo: nombre@correo.com).';
    }
    return null;
}

/**
 * Revisa que el dominio del correo exista y reciba correo (registro MX o A). Si el servidor no tiene internet
 * (p. ej. XAMPP sin conexion) no bloquea: solo se rechaza cuando un dominio conocido si se puede consultar.
 * $dns permite probarlo sin red: function (string $dominio, string $tipo): bool.
 */
function validar_correo_dominio(string $correo, ?callable $dns = null): ?string
{
    $dns ??= fn($d, $t) => function_exists('checkdnsrr') && @checkdnsrr($d, $t);
    $dominio = substr((string)strrchr($correo, '@'), 1);
    if ($dominio === '' || $dns($dominio, 'MX') || $dns($dominio, 'A') || !$dns('gmail.com', 'MX')) {
        return null;
    }
    return 'El dominio "@' . $dominio . '" no existe o no recibe correos. Revisa que esté bien escrito (ej. gmail.com, hotmail.com).';
}

// ---------------------------------------------------------------------------
// Contrasenas
// ---------------------------------------------------------------------------

/** Politica UNICA de contrasena nueva para todo el sitio (registro, panel, tienda, restablecer). */
function validar_password(string $v): ?string
{
    if ($v === '') {
        return 'La contraseña es obligatoria.';
    }
    if (strlen($v) < VAL_PASS_MIN) {
        return 'La contraseña debe tener al menos ' . VAL_PASS_MIN . ' caracteres.';
    }
    if (strlen($v) > VAL_PASS_MAX) {
        return 'La contraseña no puede superar ' . VAL_PASS_MAX . ' caracteres.';
    }
    if (trim($v) === '') {
        return 'La contraseña no puede estar formada solo por espacios.';
    }
    if (!preg_match('/\p{L}/u', $v) || !preg_match('/\p{N}/u', $v)) {
        return 'La contraseña debe incluir al menos una letra y un número.';
    }
    return null;
}

// ---------------------------------------------------------------------------
// Codigos: SKU, numero de guia, referencia de pago
// ---------------------------------------------------------------------------

/** SKU (opcional): identificador de la prenda. Mayusculas, numeros y guiones; ej. CONJ-VEST-XXL-AZUL. */
function validar_sku(string $v): ?string
{
    if ($v === '') {
        return null; // el SKU es opcional
    }
    if (strlen($v) < 3 || strlen($v) > 50) {
        return 'El SKU debe tener entre 3 y 50 caracteres.';
    }
    if (!preg_match('/^[A-Z0-9]+([-_][A-Z0-9]+)*$/', $v)) {
        return 'El SKU solo puede tener letras (A-Z, sin tildes ni ñ), números y guiones, sin espacios ni otros símbolos. Ejemplo: CONJ-VEST-XXL-AZUL.';
    }
    return null;
}

function validar_numero_guia(string $v): ?string
{
    if ($v === '') {
        return 'El número de guía es obligatorio.';
    }
    if (strlen($v) < 4 || strlen($v) > 50) {
        return 'El número de guía debe tener entre 4 y 50 caracteres.';
    }
    if (!preg_match('/^[A-Z0-9]+(-[A-Z0-9]+)*$/', $v)) {
        return 'El número de guía solo puede tener letras (sin tildes), números y guiones, sin espacios. Ejemplo: GU-2026-0010.';
    }
    return null;
}

function validar_referencia_pago(string $v): ?string
{
    if ($v === '') {
        return null; // opcional: si falta, se genera sola
    }
    if (strlen($v) < 4 || strlen($v) > 50) {
        return 'La referencia de pago debe tener entre 4 y 50 caracteres.';
    }
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $v)) {
        return 'La referencia de pago solo puede tener letras, números, puntos, guiones y guion bajo, sin espacios.';
    }
    if (!preg_match('/\d/', $v) || preg_match('/^(.)\1+$/i', str_replace(['.', '-', '_'], '', $v))) {
        return 'La referencia de pago no parece válida: debe incluir el número del comprobante (ej. NEQ-20260101-4521).';
    }
    return null;
}

// ---------------------------------------------------------------------------
// Envio
// ---------------------------------------------------------------------------

function validar_transportista(string $v): ?string
{
    if ($v === '') {
        return val_obligatorio('El transportista');
    }
    // Se compara sin tildes ni mayusculas: "Envia" o "interrapidisimo" (datos viejos) siguen sirviendo.
    foreach (VAL_TRANSPORTISTAS as $t) {
        if (texto_palabras($t) === texto_palabras($v) && preg_replace('/\D/', '', $t) === preg_replace('/\D/', '', $v)) {
            return null;
        }
    }
    return 'Elige el transportista de la lista (' . implode(', ', VAL_TRANSPORTISTAS) . ').';
}

function validar_direccion(string $v): ?string
{
    $e = 'La dirección';
    if ($v === '') {
        return val_obligatorio($e);
    }
    if (!val_utf8_ok($v)) {
        return $e . ' contiene caracteres no válidos.';
    }
    if (mb_strlen($v) < 5) {
        return $e . ' es demasiado corta: escribe la dirección completa (ej. Calle 45 # 12-34).';
    }
    if (mb_strlen($v) > 255) {
        return $e . ' no puede superar 255 caracteres.';
    }
    if (!preg_match("/^[\\p{L}\\p{M}\\p{N}\\s.,#\\-°ºª\\/:()'’]+$/u", $v)) {
        return $e . ' solo puede contener letras, números, espacios y los signos . , # - / ° º : ( )';
    }
    if (val_contar_letras($v) < 2) {
        return $e . ' debe incluir texto (ej. Calle, Carrera, barrio), no solo números.';
    }
    if (count(preg_split('/[\s.,#\-\/:()]+/u', $v, -1, PREG_SPLIT_NO_EMPTY)) < 2) {
        return $e . ' está incompleta: escribe la vía y el número (ej. Calle 45 # 12-34).';
    }
    if (!preg_match('/\p{N}/u', $v) && !preg_match(VAL_DIRECCION_RURAL, $v)) {
        return $e . ' debe llevar el número (ej. Calle 45 # 12-34). Si es rural, escribe la vereda o finca (ej. Vereda El Rosal, finca La Esperanza).';
    }
    if (texto_sin_sentido($v)) {
        return $e . ' no parece válida: hay palabras que no forman una dirección (letras al azar).';
    }
    return null;
}

// ---------------------------------------------------------------------------
// Textos libres (descripcion, notas, comentario, motivo, concepto)
// ---------------------------------------------------------------------------

/**
 * @param string $v    texto ya limpio (val_limpiar / val_limpiar_multilinea)
 * @param string $etiqueta con articulo, p. ej. "La descripción"
 */
function validar_texto_libre(string $v, string $etiqueta, int $max, int $min = 0, bool $obligatorio = false, int $min_letras = 0): ?string
{
    if ($v === '') {
        return $obligatorio ? val_obligatorio($etiqueta) : null;
    }
    if (!val_utf8_ok($v)) {
        return $etiqueta . ' contiene caracteres no válidos.';
    }
    $largo = mb_strlen($v);
    if ($largo > $max) {
        return $etiqueta . ' no puede superar ' . $max . ' caracteres (tiene ' . $largo . ').';
    }
    if ($largo < $min) {
        return $etiqueta . ' es demasiado ' . val_gen($etiqueta, 'corto', 'corta') . ': escribe al menos ' . $min . ' caracteres.';
    }
    // "<" y ">" no tienen uso en una descripcion, nota o comentario y son la base de etiquetas HTML.
    if (preg_match('/[<>]/', $v)) {
        return $etiqueta . ' no puede contener los signos < >.';
    }
    if ($min_letras > 0 && val_contar_letras($v) < $min_letras) {
        return $etiqueta . ' debe contener texto (al menos ' . $min_letras . ' letras), no solo números o símbolos.';
    }
    if (texto_sin_sentido($v, true) || ($min_letras > 0 && !val_tiene_palabra($v, 2))
        || ($obligatorio && val_es_relleno($v))) { // un campo obligatorio no se llena con "test", "nada" u "hola hola"
        return $etiqueta . (preg_match('/^(los|las) /i', $etiqueta) ? ' no parecen' : ' no parece') . ' un texto real: escribe palabras completas, no letras al azar ni texto de relleno.';
    }
    return null;
}

// ---------------------------------------------------------------------------
// Numeros
// ---------------------------------------------------------------------------

/** Entero estricto: solo digitos. "12abc", "3.7", "-5" o "1e3" se RECHAZAN (antes (int) los volvia 12, 3, -5 y 1). */
function val_entero(string $raw, int $min, int $max, string $etiqueta, ?int &$salida): ?string
{
    $salida = null;
    $v = trim($raw);
    if ($v === '') {
        return val_obligatorio($etiqueta);
    }
    if ($min >= 0 && preg_match('/^-\d+$/', $v)) {
        return $etiqueta . ' no puede ser ' . val_gen($etiqueta, 'negativo', 'negativa') . '.';
    }
    if (!preg_match('/^\d{1,9}$/', $v)) {
        return $etiqueta . ' debe ser un número entero (sin letras, decimales, espacios ni signos).';
    }
    $n = (int)$v;
    if ($n < $min) {
        return $etiqueta . ' debe ser como mínimo ' . $min . '.';
    }
    if ($n > $max) {
        return $etiqueta . ' no puede ser mayor a ' . number_format($max, 0, ',', '.') . '.';
    }
    $salida = $n;
    return null;
}

/** Valor en dinero: digitos con hasta 2 decimales. Rechaza "abc", "$100", "1.500" (ambiguo) y negativos. */
function val_dinero(string $raw, float $min, float $max, string $etiqueta, ?float &$salida): ?string
{
    $salida = null;
    $v = trim($raw);
    if ($v === '') {
        return val_obligatorio($etiqueta);
    }
    if (preg_match('/^-/', $v)) {
        return $etiqueta . ' no puede ser ' . val_gen($etiqueta, 'negativo', 'negativa') . '.';
    }
    // "1.500", "150.000" o "1.500,50" son separadores de miles: se rechazan en vez de leerlos mal como 1.5.
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $v) || preg_match('/^\d+[.,]\d{3,}$/', $v)) {
        return $etiqueta . ' debe escribirse sin puntos ni comas de miles (ejemplo: 150000 o 150000.50).';
    }
    $n = str_replace(',', '.', $v);
    if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $n)) {
        return $etiqueta . ' debe ser un valor numérico: solo dígitos y hasta 2 decimales (sin símbolo $, letras ni espacios).';
    }
    $f = (float)$n;
    if ($f < $min) {
        return $etiqueta . ' debe ser como mínimo $' . number_format($min, $min < 1 ? 2 : 0, ',', '.') . '.';
    }
    if ($f > $max) {
        return $etiqueta . ' no puede superar $' . number_format($max, 0, ',', '.') . '.';
    }
    $salida = $f;
    return null;
}

// ---------------------------------------------------------------------------
// URL y fechas
// ---------------------------------------------------------------------------

/** Enlace http(s). Rechaza "javascript:", "data:", rutas sin dominio, espacios, etc. */
function validar_url(string $v, string $etiqueta, bool $obligatorio = false): ?string
{
    if ($v === '') {
        return $obligatorio ? val_obligatorio($etiqueta) : null;
    }
    if (strlen($v) > 255) {
        return $etiqueta . ' no puede superar 255 caracteres.';
    }
    $partes = filter_var($v, FILTER_VALIDATE_URL) ? parse_url($v) : false;
    $ok = $partes
        && isset($partes['scheme'], $partes['host'])
        && in_array(strtolower($partes['scheme']), ['http', 'https'], true)
        && (preg_match('/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i', $partes['host']) || $partes['host'] === 'localhost');
    return $ok ? null : $etiqueta . ' debe ser un enlace válido que empiece por http:// o https:// (ejemplo: https://www.ejemplo.com).';
}

/** Fecha real AAAA-MM-DD (rechaza 2026-02-30, 2026-13-01, etc.). */
function validar_fecha(string $v, string $etiqueta, bool $obligatorio = false, ?string $minimo = null, ?string $maximo = null): ?string
{
    if ($v === '') {
        return $obligatorio ? val_obligatorio($etiqueta) : null;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    $err = DateTime::getLastErrors();
    if (!$d || ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0)) || $d->format('Y-m-d') !== $v) {
        return $etiqueta . ' no es una fecha válida (usa el formato AAAA-MM-DD).';
    }
    if ($minimo !== null && $v < $minimo) {
        return $etiqueta . ' no puede ser anterior al ' . date('d/m/Y', strtotime($minimo)) . '.';
    }
    if ($maximo !== null && $v > $maximo) {
        return $etiqueta . ' no puede ser posterior al ' . date('d/m/Y', strtotime($maximo)) . '.';
    }
    return null;
}

/** Que "desde" no sea posterior a "hasta" (ambos ya validados; vacio = sin limite). */
function validar_rango_fechas(string $desde, string $hasta): ?string
{
    if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
        return 'La fecha "Desde" no puede ser posterior a la fecha "Hasta".';
    }
    return null;
}

// ---------------------------------------------------------------------------
// Existencia de registros referenciados (listas desplegables manipulables)
// ---------------------------------------------------------------------------

/**
 * Comprueba que un id recibido por POST exista de verdad en su tabla. Sin esto, un id
 * inventado solo falla en la BD con un "Error al registrar" generico.
 */
function validar_id_existe(mysqli $db, string $tabla, int $id, string $etiqueta): ?string
{
    static $permitidas = ['categoria', 'marcas', 'colores', 'tamaños', 'roles', 'productos', 'pedidos', 'estampado', 'metodo_pagos'];
    if (!in_array($tabla, $permitidas, true)) {
        throw new InvalidArgumentException('Tabla no permitida para validar: ' . $tabla);
    }
    if ($id <= 0) {
        return 'Selecciona ' . $etiqueta . '.';
    }
    $stmt = $db->prepare("SELECT 1 FROM `$tabla` WHERE ID = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $existe = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $existe ? null : ucfirst($etiqueta) . ' ' . val_gen($etiqueta, 'seleccionado', 'seleccionada') . ' no existe. Recarga la página e inténtalo de nuevo.';
}

/**
 * Duplicados: la BD NO tiene indices UNIQUE para estos campos (SKU, nombre de
 * categoria/marca, numero de guia), asi que el error 1062 que los controladores
 * esperaban nunca ocurria. Se comprueba aqui, sin distinguir mayusculas.
 * $columna y $tabla vienen de codigo propio, nunca del usuario.
 */
function val_existe_duplicado(mysqli $db, string $tabla, string $columna, string $valor, int $excluir_id = 0): bool
{
    static $permitidos = [
        'productos' => ['SKU_CODIGO'], 'categoria' => ['NOMBRE'], 'marcas' => ['NOMBRE'], 'envios' => ['NUMERO_GUIA'],
    ];
    if (!isset($permitidos[$tabla]) || !in_array($columna, $permitidos[$tabla], true)) {
        throw new InvalidArgumentException('Combinacion tabla/columna no permitida.');
    }
    $stmt = $db->prepare("SELECT 1 FROM `$tabla` WHERE `$columna` = ? AND ID <> ? LIMIT 1");
    $stmt->bind_param('si', $valor, $excluir_id);
    $stmt->execute();
    $hay = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $hay;
}

/**
 * Correo (y opcionalmente documento) ya usados por OTRA cuenta. En la BD si hay indices
 * UNIQUE para estos dos, pero asi el mensaje dice exactamente cual de los dos choca.
 */
function validar_usuario_unico(mysqli $db, string $correo, ?string $documento = null, int $excluir_id = 0): ?string
{
    $stmt = $db->prepare('SELECT 1 FROM usuarios WHERE CORREO = ? AND ID <> ? LIMIT 1');
    $stmt->bind_param('si', $correo, $excluir_id);
    $stmt->execute();
    $hay = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    if ($hay) {
        return 'Ya existe una cuenta con ese correo electrónico.';
    }
    if ($documento !== null) {
        $stmt = $db->prepare('SELECT 1 FROM usuarios WHERE DOCUMENTO = ? AND ID <> ? LIMIT 1');
        $stmt->bind_param('si', $documento, $excluir_id);
        $stmt->execute();
        $hay = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        if ($hay) {
            return 'Ya existe una cuenta con ese número de documento.';
        }
    }
    return null;
}

/**
 * Filtro ?desde=&hasta= de los reportes. Deja en $desde/$hasta los valores limpios y devuelve
 * un mensaje si alguno no es una fecha real o si estan invertidos (antes se ignoraban en silencio).
 */
function validar_filtro_fechas(string &$desde, string &$hasta): ?string
{
    $desde = val_limpiar($desde);
    $hasta = val_limpiar($hasta);
    return primer_error(
        validar_fecha($desde, 'La fecha "Desde"'),
        validar_fecha($hasta, 'La fecha "Hasta"'),
        validar_rango_fechas($desde, $hasta)
    );
}

/**
 * Valida el formulario de producto (alta y edicion usan los mismos campos).
 * Con $variantes = true (alta) la talla y el color llegan como listas (tallas[] y colores[]): se crea una
 * variante por cada combinacion; $datos trae 'tallas' y 'colores' y, como id_tamano/id_color, la primera de cada una.
 * @return array [?string $error, array $datos]
 */
function validar_producto_post(mysqli $db, int $excluir_id = 0, bool $variantes = false): array
{
    $tallas = $colores = [];
    if ($variantes) {
        // Cada id se valida; los repetidos se cuentan una vez. Un id invalido (0) hace fallar la validacion de abajo.
        $tallas = array_values(array_unique(array_map('val_id', (array)($_POST['tallas'] ?? []))));
        $colores = array_values(array_unique(array_map('val_id', (array)($_POST['colores'] ?? []))));
        $_POST['id_tamano'] = $tallas[0] ?? '';
        $_POST['id_color'] = $colores[0] ?? '';
    }
    $nombre = val_limpiar($_POST['nombre'] ?? '');
    $sku = val_codigo_normalizar($_POST['sku'] ?? '');
    $descripcion = val_limpiar_multilinea($_POST['descripcion'] ?? '');
    $id_categoria = val_id($_POST['id_categoria'] ?? '');
    $id_marca = val_id($_POST['id_marca'] ?? '');
    $id_tamano = val_id($_POST['id_tamano'] ?? '');
    $id_color = val_id($_POST['id_color'] ?? '');
    $stock = null;
    $precio = null;

    $error = primer_error(
        validar_nombre_producto($nombre),
        validar_id_existe($db, 'categoria', $id_categoria, 'la categoría'),
        validar_id_existe($db, 'tamaños', $id_tamano, 'la talla'),
        validar_id_existe($db, 'colores', $id_color, 'el color'),
        validar_id_existe($db, 'marcas', $id_marca, 'la marca'),
        validar_sku($sku),
        validar_texto_libre($descripcion, 'La descripción', 1000, 3, false, 2),
        val_entero((string)($_POST['stock'] ?? ''), 0, 1000000, 'El stock', $stock),
        val_dinero((string)($_POST['precio'] ?? ''), 1, 99999999, 'El precio', $precio)
    );
    if ($error === null && $variantes) {
        if (!$tallas) { $error = 'Marca al menos una talla.'; }
        elseif (!$colores) { $error = 'Marca al menos un color.'; }
        elseif (count($tallas) * count($colores) > 100) { $error = 'Son demasiadas combinaciones de talla y color a la vez (máximo 100).'; }
        foreach ($tallas as $t) { $error = $error ?? validar_id_existe($db, 'tamaños', $t, 'una talla válida'); }
        foreach ($colores as $c) { $error = $error ?? validar_id_existe($db, 'colores', $c, 'un color válido'); }
    }
    if ($error === null && $sku !== '' && val_existe_duplicado($db, 'productos', 'SKU_CODIGO', $sku, $excluir_id)) {
        $error = 'Ese SKU ya está registrado en otro producto. Cada producto debe tener un SKU distinto.';
    }

    return [$error, [
        'nombre' => $nombre, 'sku' => $sku !== '' ? $sku : null, 'descripcion' => $descripcion,
        'id_categoria' => $id_categoria, 'id_marca' => $id_marca, 'id_tamano' => $id_tamano, 'id_color' => $id_color,
        'stock' => $stock, 'precio' => $precio, 'tallas' => $tallas, 'colores' => $colores,
    ]];
}
