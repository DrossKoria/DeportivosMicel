<?php
// tests/validaciones_test.php
// Pruebas de las reglas de modelo/validaciones.php. No necesita base de datos.
//   Uso:  php tests/validaciones_test.php
require_once __DIR__ . '/../modelo/validaciones.php';

$total = 0; $fallos = 0;
function t(string $nombre, $obtenido, $esperado_valido, string $contiene = ''): void {
    global $total, $fallos; $total++;
    $es_valido = ($obtenido === null);
    $ok = ($es_valido === $esperado_valido) && ($esperado_valido || $contiene === '' || mb_stripos((string)$obtenido, $contiene) !== false);
    if (!$ok) { $fallos++; echo "  FALLO  $nombre  -> " . var_export($obtenido, true) . "\n"; }
}

// ---- Nombre de persona (incluye los nombres reales de la BD actual) ----
foreach (['Juanes Esteban Benavides','Amy Mariana Reina','Juanita Millan Celis','Carlos Mauricio Fuentes','Maria Jose Millan Celis',
          'cristhian camilo romero','juan benavides','Sebastian cifuentes','cristhian romero rodriguez','delis maria rodriguez',
          'ARANDIA CRISTHIAN','benavides castro',"María-José O'Connor",'Ñandú Peña'] as $n)
    t("nombre válido: $n", validar_nombre_usuario(val_limpiar($n)), true);
t('nombre con números',   validar_nombre_usuario('Juan123 Perez'), false, 'números');
t('nombre solo números',  validar_nombre_usuario('12345 67890'), false, 'números');
t('nombre con símbolos',  validar_nombre_usuario('Juan @Perez'), false, 'letras');
t('nombre una palabra',   validar_nombre_usuario('Juan'), false);
t('registro (estricto): relleno',  validar_nombre_usuario('Usuario Prueba', true), false);
t('registro (estricto): teclazo',  validar_nombre_usuario('Asdfgh Qwerty', true), false);
t('panel (no estricto): Admin Micel permitido', validar_nombre_usuario('Admin Micel'), true);
t('panel sigue rechazando numeros', validar_nombre_usuario('Admin2 Micel'), false, 'números');
t('panel sigue pidiendo apellido', validar_nombre_usuario('Admin'), false);
t('nombre vacío',         validar_nombre_usuario(''), false, 'obligatorio');
t('nombre muy largo',     validar_nombre_usuario(str_repeat('Ab ', 40)), false, '100');

// ---- Nombre de producto: admite números como acompañante, no como reemplazo ----
foreach (['Balón de Fútbol Nº5','Balón de Baloncesto Nº7','Canilleras / Espinilleras','balon shiny','Guantes de Portero','Camiseta Deportiva 2026','Conjunto de Fútbol'] as $n)
    t("producto válido: $n", validar_nombre_producto($n), true);
t('producto solo números',   validar_nombre_producto('12345'), false, 'letras');
t('producto números+pocas',  validar_nombre_producto('123456 ab'), false);
t('producto símbolos',       validar_nombre_producto('@@@###'), false);
t('producto script',         validar_nombre_producto('<script>alert(1)</script>'), false);
t('producto repetido',       validar_nombre_producto('Balonnnnn'), false, 'repetida');
t('producto vacío',          validar_nombre_producto(''), false, 'obligatorio');
t('producto >150',           validar_nombre_producto(str_repeat('a b ', 50)), false, '150');

// ---- SKU ----
foreach (['', 'CONJ-VEST-XXL-AZUL-WILSON', 'BAL5', 'ABC-123', 'A1B2C3', 'SKU_001'] as $s)
    t("sku válido: '$s'", validar_sku(val_codigo_normalizar($s)), true);
t('sku minúsculas se normalizan', validar_sku(val_codigo_normalizar('conj-vest-xxl')), true);
t('sku con espacios',    validar_sku('CONJ VEST'), false, 'espacios');
t('sku con ñ/tilde',     validar_sku('CAMISETA-ÑU'), false);
t('sku con símbolos',    validar_sku('ABC#123'), false);
t('sku guion al borde',  validar_sku('-ABC'), false);
t('sku doble guion',     validar_sku('ABC--123'), false);
t('sku muy corto',       validar_sku('AB'), false, '3 y 50');
t('sku muy largo',       validar_sku(str_repeat('A', 51)), false, '3 y 50');
t('sku inyección SQL',   validar_sku("A'; DROP TABLE x;--"), false);

// ---- Documento ----
t('doc CC válido',        validar_documento('1248458145', 'CC'), true);
t('doc con letras',       validar_documento('12A4567', 'CC'), false, 'números');
t('doc con puntos',       validar_documento('1.248.458', 'CC'), false, 'números');
t('doc muy corto',        validar_documento('1234', 'CC'), false, 'entre');
t('doc muy largo',        validar_documento('1234567890123', 'CC'), false, 'entre');
t('doc todos iguales',    validar_documento('11111111', 'CC'), false, 'iguales');
t('doc ceros',            validar_documento('0000000', 'CC'), false, 'iguales');
t('pasaporte válido',     validar_documento('AB123456', 'PA'), true);
t('pasaporte sin dígito', validar_documento('ABCDEFGH', 'PA'), false, 'número');
t('pasaporte con signo',  validar_documento('AB-12345', 'PA'), false);
t('doc vacío',            validar_documento('', 'CC'), false, 'obligatorio');
t('tipo doc válido PPT',  validar_tipo_doc('PPT'), true);
t('tipo doc inválido',    validar_tipo_doc('XX'), false);
t('tipo doc vacío',       validar_tipo_doc(''), false);

// ---- Teléfono ----
foreach (['', '3001234567', '3104567890', '6017423350', '+573001234567', '+12025550123'] as $v) t("tel válido '$v'", validar_telefono($v), true);
t('tel con letras',   validar_telefono('300abc4567'), false, 'números');
t('tel con espacios', validar_telefono('300 123 4567'), false, 'números');
t('tel fijo viejo de 7', validar_telefono('3111313'), false, 'celular de 10');
t('tel no empieza por 3', validar_telefono('1234567890'), false, 'celular de 10');
t('tel largo',        validar_telefono('312321312312'), false, 'celular de 10');
t('tel iguales',      validar_telefono('3333333333'), false, 'repetidos');
t('tel ceros',        validar_telefono('3000000000'), false, 'repetidos');
t('tel seguidos',     validar_telefono('3123456789'), false, 'seguidos');
t('tel extranjero corto', validar_telefono('+1202'), false, 'otro país');
t('tel obligatorio',  validar_telefono('', true), false, 'obligatorio');

// ---- Correo ----
foreach (['juan.bena@mail.co', 'Diseñador@micel.co', 'a+b@correo.com'] as $c) t("correo válido $c", validar_correo($c), true);
foreach (['', 'sinarroba', 'a@b', 'a@b.c', 'a b@correo.com', '@correo.com', 'a@@correo.com', 'a@correo..com'] as $c) t("correo inválido '$c'", validar_correo($c), false);
t('correo muy largo', validar_correo(str_repeat('a', 95) . '@x.com'), false, '100');

// ---- Contraseña ----
t('pass válida',          validar_password('Clave2026'), true);
t('pass corta',           validar_password('abc12'), false, '8');
t('pass sin número',      validar_password('solotexto'), false, 'letra y un número');
t('pass sin letra',       validar_password('12345678'), false, 'letra y un número');
t('pass solo espacios',   validar_password('        '), false);
t('pass >72',             validar_password(str_repeat('a1', 37)), false, '72');
t('pass vacía',           validar_password(''), false, 'obligatoria');

// ---- Ciudad / país ----
foreach (['Bogotá', 'bogota d.c', 'Bogotá, D.C.', 'Medellín', "Cúcuta", 'San Andrés'] as $c) t("ciudad válida $c", validar_ciudad($c, true), true);
t('ciudad con número', validar_ciudad('Bogota123', true), false, 'números');
t('ciudad símbolos',   validar_ciudad('Bog@ta', true), false, 'letras');
t('ciudad 1 letra',    validar_ciudad('B', true), false);
t('ciudad vacía opc.', validar_ciudad(''), true);
t('ciudad vacía obl.', validar_ciudad('', true), false, 'obligatoria');
t('ciudad repetida',   validar_ciudad('Bogotaaaaa', true), false, 'repetida');
foreach (['Colombia', 'EE.UU', 'Japón', 'Reino Unido'] as $c) t("país válido $c", validar_pais($c), true);
t('país con número',   validar_pais('Colombia1'), false, 'números');

// ---- Categoría / marca ----
foreach (['Ropa','Calzado','Equipamiento','mixta','Accesorios & Más'] as $c) t("categoría válida $c", validar_nombre_categoria($c), true);
t('categoría con número', validar_nombre_categoria('Ropa 2'), false, 'números');
t('categoría símbolos',   validar_nombre_categoria('Ropa@@'), false);
t('categoría vacía',      validar_nombre_categoria(''), false, 'obligatorio');
foreach (['Nike','Adidas','Under Armour','3M','New Balance','Micel'] as $c) t("marca válida $c", validar_nombre_marca($c), true);
t('marca solo números',   validar_nombre_marca('12345'), false);
t('marca símbolos',       validar_nombre_marca('###'), false);

// ---- Envío ----
foreach (['GU-2026-0010','GU-2026-8AF3C1','1234567890','ABC123'] as $g) t("guía válida $g", validar_numero_guia($g), true);
t('guía con espacios',  validar_numero_guia('GU 2026'), false, 'espacios');
t('guía con símbolos',  validar_numero_guia('GU#2026'), false);
t('guía corta',         validar_numero_guia('AB'), false);
t('guía vacía',         validar_numero_guia(''), false, 'obligatorio');
foreach (['Servientrega','servientrega','Interrapidisimo','4-72','Coordinadora','Envia','TCC'] as $x) t("transportista válido $x", validar_transportista($x), true);
foreach (['DHL','rapido','asdasd',''] as $x) t("transportista fuera de la lista '$x'", validar_transportista($x), false);
t('transportista números', validar_transportista('12345'), false);
t('transportista símbolos',validar_transportista('Serv@@'), false);
foreach (['Calle 45 # 12-34 Apto 502','Cra 7 No. 32-16','Carrera 15 #93-60, Bogotá','Vereda El Rosal finca La Esperanza'] as $d) t("dirección válida $d", validar_direccion($d), true);
t('dirección solo números', validar_direccion('12345678'), false, 'texto');
t('dirección corta',        validar_direccion('abc'), false, 'corta');
t('dirección símbolos',     validar_direccion('Calle <script>'), false);
t('referencia pago ok',     validar_referencia_pago('NEQ-20260101-AB12'), true);
t('referencia vacía ok',    validar_referencia_pago(''), true);
t('referencia con espacio', validar_referencia_pago('M 123456'), false);
t('referencia corta',       validar_referencia_pago('ab'), false);

// ---- Números ----
$n = null;
t('entero 15',        val_entero('15', 0, 1000, 'El stock', $n), true);  t('entero salida', $n === 15 ? null : 'mal', true);
t('entero 0 stock',   val_entero('0', 0, 1000, 'El stock', $n), true);
t('entero vacío',     val_entero('', 0, 1000, 'El stock', $n), false, 'obligatorio');
t('entero negativo',  val_entero('-5', 0, 1000, 'El stock', $n), false, 'negativo');
t('entero decimal',   val_entero('3.7', 0, 1000, 'El stock', $n), false, 'entero');
t('entero letras',    val_entero('12abc', 0, 1000, 'El stock', $n), false, 'entero');
t('entero notación e',val_entero('1e3', 0, 1000, 'El stock', $n), false, 'entero');
t('entero > max',     val_entero('1001', 0, 1000, 'El stock', $n), false, 'mayor');
t('cantidad 0 (min1)',val_entero('0', 1, 100, 'La cantidad', $n), false, 'mínimo');
t('cantidad negativa f', val_entero('-1', 1, 100, 'La cantidad', $n), false, 'negativa');
$f = null;
t('precio 150000',    val_dinero('150000', 1, 99999999, 'El precio', $f), true); t('precio salida', $f === 150000.0 ? null : 'mal', true);
t('precio 150000.50', val_dinero('150000.50', 1, 99999999, 'El precio', $f), true);
t('precio coma dec',  val_dinero('1500,5', 1, 99999999, 'El precio', $f), true); t('precio coma salida', $f === 1500.5 ? null : 'mal', true);
t('precio letras',    val_dinero('abc', 1, 99999999, 'El precio', $f), false, 'numérico');
t('precio con $',     val_dinero('$100', 1, 99999999, 'El precio', $f), false, 'numérico');
t('precio negativo',  val_dinero('-100', 1, 99999999, 'El precio', $f), false, 'negativo');
t('precio miles .',   val_dinero('150.000', 1, 99999999, 'El precio', $f), false, 'miles');
t('precio miles ,.',  val_dinero('1.500,50', 1, 99999999, 'El precio', $f), false, 'miles');
t('precio 3 decimales',val_dinero('10.123', 1, 99999999, 'El precio', $f), false, 'miles');
t('precio cero',      val_dinero('0', 1, 99999999, 'El precio', $f), false, 'mínimo');
t('precio enorme',    val_dinero('999999999', 1, 99999999, 'El precio', $f), false, 'superar');
t('precio notación e',val_dinero('1e5', 1, 99999999, 'El precio', $f), false, 'numérico');
t('monto 0.01',       val_dinero('0.01', 0.01, 999999999, 'El monto', $f), true);

// ---- URL ----
t('url https',          validar_url('https://www.instagram.com/micel', 'El enlace'), true);
t('url http',           validar_url('http://micel.co', 'El enlace'), true);
t('url vacía opc.',     validar_url('', 'El enlace'), true);
t('url javascript',     validar_url('javascript:alert(1)', 'El enlace'), false, 'http');
t('url data',           validar_url('data:text/html,<script>alert(1)</script>', 'El enlace'), false);
t('url sin esquema',    validar_url('www.micel.co', 'El enlace'), false);
t('url con espacio',    validar_url('https://micel .co', 'El enlace'), false);
t('url sin dominio',    validar_url('https://localhostx', 'El enlace'), false);
t('url ftp',            validar_url('ftp://micel.co/a', 'El enlace'), false);

// ---- Fechas ----
t('fecha válida',       validar_fecha('2026-10-31', 'La fecha'), true);
t('fecha 30 feb',       validar_fecha('2026-02-30', 'La fecha'), false, 'válida');
t('fecha mes 13',       validar_fecha('2026-13-01', 'La fecha'), false, 'válida');
t('fecha texto',        validar_fecha('mañana', 'La fecha'), false, 'válida');
t('fecha anterior',     validar_fecha('2020-01-01', 'La fecha', false, '2026-01-01'), false, 'anterior');
t('fecha posterior',    validar_fecha('2030-01-01', 'La fecha', false, null, '2027-01-01'), false, 'posterior');
t('rango ok',           validar_rango_fechas('2026-01-01', '2026-02-01'), true);
t('rango invertido',    validar_rango_fechas('2026-03-01', '2026-02-01'), false, 'posterior');
t('rango abierto',      validar_rango_fechas('', '2026-02-01'), true);

// ---- Texto libre ----
t('comentario ok',     validar_texto_libre('Muy buen producto, lo recomiendo', 'El comentario', 1000, 5, true, 3), true);
t('comentario vacío',  validar_texto_libre('', 'El comentario', 1000, 5, true, 3), false, 'obligatorio');
t('comentario corto',  validar_texto_libre('ok', 'El comentario', 1000, 5, true, 3), false, 'corto');
t('comentario símbolos', validar_texto_libre('!!!!!!!!!', 'El comentario', 1000, 5, true, 3), false, 'texto');
t('comentario html',   validar_texto_libre('Muy bueno <b>sí</b>', 'El comentario', 1000, 5, true, 3), false, '< >');
t('comentario largo',  validar_texto_libre(str_repeat('a', 1001), 'El comentario', 1000, 5, true, 3), false, '1000');
t('concepto ok',       validar_texto_libre('Compra de tela', 'El concepto', 150, 3, true, 3), true);
t('desc. opcional vacía', validar_texto_libre('', 'La descripción', 1000), true);

// ---- Texto sin sentido (audit 2026-10-29: "SADSADASDASDA" paso como direccion en una compra real) ----
$basura = ['SADSADASDASDA', 'asdasd asdasd', 'qwerty', 'kjhkjh', 'xxxxx', 'aaa bbb', 'jajajaja', 'ghfjdks', 'zzzz',
           'nada', 'test', 'hola hola', '...a.a', 'a-a-a-a', 'ñññ', 'bbbbb ccc'];
foreach ($basura as $v) {
    t("dirección basura '$v'", validar_direccion($v), false);
    t("ciudad basura '$v'", validar_ciudad($v, true), false);
    t("categoría basura '$v'", validar_nombre_categoria($v), false);
    t("marca basura '$v'", validar_nombre_marca($v), false);
    t("producto basura '$v'", validar_nombre_producto($v), false);
    t("país basura '$v'", validar_pais($v, true), false);
    t("usuario panel basura '$v'", validar_nombre_usuario($v), false);
    t("comentario basura '$v'", validar_texto_libre($v, 'El comentario', 1000, 5, true, 3), false);
    t("concepto basura '$v'", validar_texto_libre($v, 'El concepto', 150, 3, true, 3), false);
}
foreach (['Calle 45 # 12-34', 'Cra 7 No 12-30 Apto 501', 'Av. Boyacá 12-30', 'Manzana 4 Casa 12', 'Transversal 3 Bis # 45-12 sur',
          'Vereda El Rosal, finca La Esperanza', 'Km 5 vía La Calera', 'Diagonal 22B # 13-40', 'Urbanización Los Pinos etapa III casa 4',
          'Blvd Niza 104-20'] as $v) {
    t("dirección real '$v'", validar_direccion($v), true);
}
t('dirección sin número', validar_direccion('Barrio Kennedy central'), false, 'número');
t('dirección una palabra', validar_direccion('Calle45'), false, 'incompleta');
foreach (['Bogotá', 'bogota d.c', 'Bogotá, D.C.', 'Medellín', 'Itagüí', 'Cartagena', 'Chía, Cundinamarca', 'San Andrés'] as $v) {
    t("municipio '$v'", validar_ciudad($v, true), true);
}
t('ciudad de otro país', validar_ciudad('Nueva York', true), false, 'municipio de Colombia');
foreach (['Nike', '3M', 'DKNY', 'Under Armour', "O'Neill"] as $v) t("marca real '$v'", validar_nombre_marca($v), true);
foreach (['Balón de Fútbol Nº5', 'Camiseta Deportiva 2026', 'balon shiny'] as $v) t("producto real '$v'", validar_nombre_producto($v), true);
t('nota con una risa', validar_texto_libre('Me encantó jajaja', 'Las notas', 500), true);
t('nota "nada" (opcional)', validar_texto_libre('nada', 'Las notas', 500), true);
t('usuario panel "Admin Micel"', validar_nombre_usuario('Admin Micel'), true);
foreach (['12345678', '87654321', '1234567890'] as $v) t("documento secuencia $v", validar_documento($v, 'CC'), false, 'secuencia');
t('cédula con cero inicial', validar_documento('01234599', 'CC'), false, 'empezar por 0');
t('CE con cero inicial', validar_documento('0123459', 'CE'), true);
t('cédula real de Santander (1098...)', validar_documento('1098765432', 'CC'), true);
foreach (['aaaa', '1111', 'asdasd', 'A.A.A.A'] as $v) t("referencia basura '$v'", validar_referencia_pago($v), false, 'comprobante');
t('referencia real', validar_referencia_pago('NEQ-20260101-AB12'), true);
$dns = fn($d, $t) => in_array($d, ['gmail.com', 'mail.co'], true);
t('dominio existe', validar_correo_dominio('x@gmail.com', $dns), true);
t('dominio inventado', validar_correo_dominio('a@asd.asd', $dns), false, 'dominio');
t('sin internet no bloquea', validar_correo_dominio('a@asd.asd', fn($d, $t) => false), true);

// ---- Limpieza ----
t('limpiar espacios', val_limpiar("  Juan   \t Perez \n") === 'Juan Perez' ? null : 'mal', true);
t('limpiar control',  val_limpiar("Ju\x00an\x07") === 'Ju an' ? null : 'mal:' . bin2hex(val_limpiar("Ju\x00an\x07")), true);
t('multilinea',       val_limpiar_multilinea("hola  \r\n\r\n\r\n\r\nmundo") === "hola\n\nmundo" ? null : 'mal', true);
t('utf8 inválido no revienta', validar_nombre_usuario("Juan \xC3\x28 Perez"), false);
t('val_id',           (val_id('12') === 12 && val_id('12abc') === 0 && val_id('-3') === 0 && val_id('') === 0) ? null : 'mal', true);
t('primer_error',     primer_error(null, '', 'B', 'C') === 'B' ? null : 'mal', true);

echo "\n$total pruebas, $fallos fallos\n";
exit($fallos ? 1 : 0);
