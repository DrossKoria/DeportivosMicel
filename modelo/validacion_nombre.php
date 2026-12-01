<?php
// modelo/validacion_nombre.php
// Validacion del campo "Nombre completo" en el autorregistro de clientes
// (register.php). En modo ESTRICTO (por defecto; es el que usa el autorregistro)
// se aplican todas las comprobaciones. En modo no estricto (alta/edicion de
// usuarios y perfil en el panel, donde personal interno gestiona cuentas
// conocidas) solo se revisan los puntos 1 y 2 y que sean nombre y apellido:
// asi un empleado llamado, por ejemplo, "Admin Micel" no queda bloqueado por la
// lista de palabras de relleno.
//
// Que comprueba:
//   1. Que NO tenga numeros (mensaje especifico para ese caso).
//   2. Que solo tenga letras (con tildes, ñ, ü), espacios, guion y apostrofe.
//   3. Que parezca un nombre real: nombre y apellido, sin teclazos
//      ("asdf", "qwerty"), sin letras o silabas repetidas ("aaa", "jajaja"),
//      sin palabras sin vocales ("Bnm") y sin palabras de relleno
//      ("test", "usuario", "fulano", "admin", etc.).
//
// Limite honesto: ningun codigo puede comprobar que un nombre sea el REAL de
// la persona (eso solo lo dice su documento). Esto filtra lo evidentemente
// inventado, no lo verifica contra un registro civil.

const NOMBRE_MSG_NUMEROS = 'Solo se puede poner el nombre verdadero. No se permiten números en el nombre de usuario.';
const NOMBRE_MSG_CARACTERES = 'Solo se puede poner el nombre verdadero, usando únicamente letras (sin símbolos ni caracteres especiales).';
const NOMBRE_MSG_INVALIDO = 'Solo se puede poner el nombre verdadero. Escribe tu nombre y apellido reales; no se admiten nombres inventados.';
const NOMBRE_MSG_INCOMPLETO = 'Escribe tu nombre completo verdadero (nombre y apellido).';

/**
 * Quita tildes y pasa a minusculas para poder comparar. Conserva la ñ.
 */
function nombre_normalizar_para_comparar(string $texto): string
{
    $mapa = [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'Á' => 'a', 'À' => 'a', 'Ä' => 'a', 'Â' => 'a',
        'É' => 'e', 'È' => 'e', 'Ë' => 'e', 'Ê' => 'e',
        'Í' => 'i', 'Ì' => 'i', 'Ï' => 'i', 'Î' => 'i',
        'Ó' => 'o', 'Ò' => 'o', 'Ö' => 'o', 'Ô' => 'o',
        'Ú' => 'u', 'Ù' => 'u', 'Ü' => 'u', 'Û' => 'u',
        'Ñ' => 'ñ',
    ];
    return strtolower(strtr($texto, $mapa)); // strtolower solo toca ASCII; lo demas ya esta mapeado
}

// ---------------------------------------------------------------------------
// "Texto sin sentido": teclazos y letras al azar ("SADSADASDASDA", "qwerty", "kjhkjh", "jajaja").
// Lo usan todas las reglas de texto (direccion, ciudad, nombres, notas, comentarios...) y js/validacion.js
// repite exactamente lo mismo (funcion palabraSinSentido).
// ---------------------------------------------------------------------------

// Secuencias de teclas vecinas. Las de 3 letras no aparecen en palabras reales del español
// (comprobado contra las 50.000 palabras mas usadas y los 1.104 municipios de Colombia).
const TEXTO_TECLAZOS = [
    'asdf', 'sdfg', 'dfgh', 'fghj', 'ghjk', 'hjkl', 'qwer', 'qwert', 'zxcv', 'xcvb',
    'cvbn', 'vbnm', 'uiop', 'poiu', 'lkjh', 'mnbv', 'fdsa', 'rewq', 'vcxz',
    'asd', 'sdf', 'dfg', 'fgh', 'ghj', 'hjk', 'jkl', 'qwe', 'zxc', 'xcv', 'cvb', 'vbn', 'bnm',
    'lkj', 'kjh', 'jhg', 'hgf', 'gfd', 'fds',
];

/** Palabras (solo letras, sin tildes y en minusculas) de un texto. */
function texto_palabras(string $texto): array
{
    return preg_split('/[^\p{L}]+/u', nombre_normalizar_para_comparar(mb_strtolower($texto, 'UTF-8')), -1, PREG_SPLIT_NO_EMPTY);
}

/**
 * true si UNA palabra (ya normalizada con texto_palabras) es un teclazo o letras al azar.
 * $sigla = true para palabras cortas escritas en MAYUSCULAS ("DKNY", "TCC"): no se les exige vocal.
 */
function texto_palabra_sin_sentido(string $p, bool $sigla = false): bool
{
    $n = mb_strlen($p, 'UTF-8');
    if ($n < 2 || $p === 'blvd') {
        return false; // letras sueltas (la "y", la "a") se revisan en cada regla; "Blvd" es bulevar
    }
    if (preg_match('/^m{0,3}(cm|cd|d?c{0,3})(xc|xl|l?x{0,3})(ix|iv|v?i{0,3})$/', $p)) {
        return false; // numero romano ("Etapa III", "Sector XII")
    }
    foreach (TEXTO_TECLAZOS as $t) {
        if (str_contains($p, $t)) {
            return true;
        }
    }
    return (!$sigla && $n >= 4 && !preg_match('/[aeiouy]/u', $p)) // sin vocales ("Cll", "Cra", "Mz" son cortas)
        || (!$sigla && preg_match('/[^aeiouy]{5,}/u', $p))       // 5 o mas consonantes seguidas
        || preg_match('/(.{1,3})\1{2,}/u', $p);                  // letra o silaba repetida 3 veces ("aaa", "jajaja")
}

/**
 * true si el texto no tiene sentido. $mayoria = false: basta UNA palabra sin sentido (nombres, ciudades,
 * direcciones); true: la mitad o mas (textos largos como notas o comentarios, donde una palabra rara se tolera).
 */
function texto_sin_sentido(string $texto, bool $mayoria = false): bool
{
    $total = $malas = 0;
    foreach (preg_split('/[^\p{L}]+/u', $texto, -1, PREG_SPLIT_NO_EMPTY) as $original) {
        $p = texto_palabras($original)[0] ?? '';
        if (mb_strlen($p, 'UTF-8') < 2) {
            continue;
        }
        $total++;
        $sigla = mb_strlen($original, 'UTF-8') <= 5 && $original === mb_strtoupper($original, 'UTF-8');
        if (texto_palabra_sin_sentido($p, $sigla)) {
            $malas++;
        }
    }
    return $mayoria ? $total > 0 && $malas * 2 >= $total : $malas > 0;
}

/**
 * Deja el nombre limpio: sin espacios sobrantes al inicio, al final ni dobles.
 */
function nombre_limpiar(string $nombre): string
{
    return trim(preg_replace('/\s+/u', ' ', $nombre) ?? '');
}

/**
 * Valida el nombre de un cliente nuevo.
 *
 * @return string|null  Mensaje de error para mostrar al usuario, o null si el nombre es valido.
 */
function validar_nombre_real(string $nombre, bool $estricto = true): ?string
{
    $nombre = nombre_limpiar($nombre);

    // 1) Numeros: aviso especifico (cualquier digito Unicode, no solo 0-9).
    if (preg_match('/\p{N}/u', $nombre)) {
        return NOMBRE_MSG_NUMEROS;
    }

    // 2) Solo letras, espacios, guion y apostrofe; debe empezar y terminar en letra.
    if (!preg_match("/^\p{L}[\p{L}\p{M}\s'’\-]*\p{L}$/u", $nombre)
        || preg_match("/['’\-]{2,}/u", $nombre)) {
        return NOMBRE_MSG_CARACTERES;
    }

    // Largo razonable (contando letras, no espacios).
    $solo_letras = preg_replace('/[^\p{L}]/u', '', $nombre);
    $total_letras = preg_match_all('/\p{L}/u', $solo_letras);
    if ($total_letras < 4 || $total_letras > 60) {
        return NOMBRE_MSG_INVALIDO;
    }

    // Nombre y apellido: al menos dos palabras.
    $palabras = explode(' ', $nombre);
    if (count($palabras) < 2) {
        return NOMBRE_MSG_INCOMPLETO;
    }

    if (!$estricto) {
        // Panel de gestion: sin la lista de palabras de relleno ("Admin Micel" es valido), pero sin teclazos.
        $cmp = explode(' ', nombre_normalizar_para_comparar($nombre));
        return texto_sin_sentido($nombre) || count(array_unique($cmp)) === 1 ? NOMBRE_MSG_INVALIDO : null; // "Hola Hola"
    }

    $comparable = nombre_normalizar_para_comparar($nombre);
    $palabras_cmp = explode(' ', $comparable);

    // 3) Palabras de relleno / inventadas muy comunes.
    $relleno = [
        'test', 'testing', 'tester', 'prueba', 'pruebas', 'probando', 'admin', 'administrador',
        'usuario', 'user', 'cliente', 'client', 'nombre', 'apellido', 'name', 'lastname',
        'fulano', 'fulana', 'mengano', 'mengana', 'zutano', 'zutana', 'sutano', 'sutana',
        'perengano', 'perengana', 'ejemplo', 'example', 'nadie', 'anonimo', 'anonima',
        'anonymous', 'null', 'none', 'nada', 'ninguno', 'ninguna', 'xxx', 'abc', 'abcd',
        'asd', 'qwe', 'hola', 'hello', 'fake', 'falso', 'falsa', 'inventado', 'inventada',
        'random', 'cualquiera', 'gamer', 'killer', 'noob', 'hacker', 'jajaja', 'jejeje',
        'sinnombre', 'desconocido', 'desconocida', 'lorem', 'ipsum',
    ];
    foreach ($palabras_cmp as $palabra) {
        if (in_array($palabra, $relleno, true)) {
            return NOMBRE_MSG_INVALIDO;
        }
    }

    // Nombre y apellido iguales ("Juan Juan").
    if (count($palabras_cmp) === 2 && $palabras_cmp[0] === $palabras_cmp[1]) {
        return NOMBRE_MSG_INVALIDO;
    }

    // 4) Teclazos tipicos de teclado (en cualquier parte del nombre).
    $sin_separadores = preg_replace("/[\s'’\-]/u", '', $comparable);
    foreach (TEXTO_TECLAZOS as $t) {
        if (str_contains($sin_separadores, $t)) {
            return NOMBRE_MSG_INVALIDO;
        }
    }

    // 5) Revision palabra por palabra.
    foreach ($palabras_cmp as $palabra) {
        // Cada palabra necesita al menos 2 letras (la unica excepcion es la conjuncion "y"/"e").
        $letras_palabra = preg_match_all('/\p{L}/u', $palabra);
        if ($letras_palabra < 2 && !in_array($palabra, ['y', 'e'], true)) {
            return NOMBRE_MSG_INVALIDO;
        }

        // Apodos tipo "xXgamerXx": ningun nombre real empieza ni termina en "xx".
        if (preg_match('/^xx|xx$/u', $palabra)) {
            return NOMBRE_MSG_INVALIDO;
        }

        // Las partes unidas por guion o apostrofe (Maria-Jose, O'Connor) se revisan por separado.
        $partes = preg_split("/['’\-]+/u", $palabra, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($partes as $parte) {
            // Debe tener al menos una vocal (la "y" cuenta: Wynn, Lynn).
            if (!preg_match('/[aeiouy]/u', $parte)) {
                return NOMBRE_MSG_INVALIDO;
            }
            // Mas de 4 consonantes seguidas no ocurre en un nombre real.
            if (preg_match('/[^aeiouy]{5,}/u', $parte)) {
                return NOMBRE_MSG_INVALIDO;
            }
            // Letra repetida 3 veces o mas ("aaa", "Jooohn") o silaba repetida 3 veces ("lalala", "jajaja").
            if (preg_match('/(.{1,3})\1{2,}/u', $parte)) {
                return NOMBRE_MSG_INVALIDO;
            }
        }
    }

    return null;
}
