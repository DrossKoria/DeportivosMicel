// tests/validacion_js_test.js  -  Uso: node tests/validacion_js_test.js
// Comprueba que js/validacion.js acepta/rechaza lo mismo que modelo/validaciones.php.
const { REGLAS } = require('../js/validacion.js');
let total = 0, fallos = 0;
function campo(attrs = {}, extra = {}) { return Object.assign({ getAttribute: k => attrs[k] === undefined ? null : attrs[k], validity: {} }, extra); }
function veredicto(regla, valor, c) { const r = REGLAS[regla]; return (r.ahora ? r.ahora(valor, c) : '') || r.validar(valor, c); }
function t(regla, valor, valido, c = campo()) {
  total++; const m = veredicto(regla, valor, c);
  if ((m === '') !== valido) { fallos++; console.log(`  FALLO ${regla} '${valor}' -> ${JSON.stringify(m)} (esperaba ${valido ? 'valido' : 'invalido'})`); }
}
['Juanes Esteban Benavides','ARANDIA CRISTHIAN',"María-José O'Connor",'benavides castro'].forEach(v => t('nombre-persona', v, true));
['Juan123 Perez','12345 67890','Juan @Perez','Juan'].forEach(v => t('nombre-persona', v, false));
['CONJ-VEST-XXL-AZUL-WILSON','BAL5','SKU_001'].forEach(v => t('sku', v, true));
['CONJ VEST','CAMISETA-ÑU','ABC#123','-ABC','ABC--123','AB'].forEach(v => t('sku', v, false));
['GU-2026-0010','1234567890'].forEach(v => t('guia', v, true));
['GU 2026','GU#2026','AB'].forEach(v => t('guia', v, false));
['Balón de Fútbol Nº5','Canilleras / Espinilleras','balon shiny','Camiseta Deportiva 2026'].forEach(v => t('producto', v, true));
['12345','@@@###','Balonnnnn','123456 ab'].forEach(v => t('producto', v, false));
['Bogotá','bogota d.c','Bogotá, D.C.'].forEach(v => t('ciudad', v, true));
['Bogota123','Bog@ta','B','Bogotaaaaa'].forEach(v => t('ciudad', v, false));
['Colombia','EE.UU'].forEach(v => t('pais', v, true)); t('pais', 'Colombia1', false);
['Ropa','mixta','Accesorios & Más'].forEach(v => t('categoria', v, true)); ['Ropa 2','Ropa@@'].forEach(v => t('categoria', v, false));
['Nike','3M','Under Armour'].forEach(v => t('marca', v, true)); ['12345','###'].forEach(v => t('marca', v, false));
['3001234567','3104567890','6017423350','+573001234567','+12025550123'].forEach(v => t('telefono', v, true));
['12345','3111313','1234567890','3333333333','3000000000','3123456789','312321312312','+1202'].forEach(v => t('telefono', v, false));
['juan.bena@mail.co','a+b@correo.com'].forEach(v => t('correo', v, true));
['sinarroba','a@b','a@b.c','a b@correo.com','@correo.com','a@@correo.com','a@correo..com'].forEach(v => t('correo', v, false));
['Clave2026'].forEach(v => t('password', v, true)); ['abc12','solotexto','12345678','        '].forEach(v => t('password', v, false));
['Calle 45 # 12-34 Apto 502','Cra 7 No. 32-16'].forEach(v => t('direccion', v, true)); ['12345678','abc','Calle <script>'].forEach(v => t('direccion', v, false));
['NEQ-20260101-AB12'].forEach(v => t('referencia-pago', v, true)); ['M 123456','ab'].forEach(v => t('referencia-pago', v, false));
// Texto sin sentido: lo mismo que tests/validaciones_test.php (el servidor y el navegador deben coincidir).
const basura = ['SADSADASDASDA','asdasd asdasd','qwerty','kjhkjh','xxxxx','aaa bbb','jajajaja','ghfjdks','zzzz','nada','test','hola hola','...a.a','a-a-a-a','ñññ','bbbbb ccc'];
const comentReq = campo({ 'data-etiqueta': 'El comentario', 'data-min-texto': '5', 'data-letras': '3' }, { required: true });
basura.forEach(v => { ['direccion','ciudad','categoria','marca','producto','pais'].forEach(r => t(r, v, false)); t('texto', v, false, comentReq); });
['Calle 45 # 12-34','Cra 7 No 12-30 Apto 501','Av. Boyacá 12-30','Manzana 4 Casa 12','Transversal 3 Bis # 45-12 sur',
 'Vereda El Rosal, finca La Esperanza','Km 5 vía La Calera','Diagonal 22B # 13-40','Urbanización Los Pinos etapa III casa 4','Blvd Niza 104-20'].forEach(v => t('direccion', v, true));
['Barrio Kennedy central','Calle45'].forEach(v => t('direccion', v, false));
['Nike','3M','DKNY','Under Armour'].forEach(v => t('marca', v, true));
['asdasd asdasd','Hola Hola'].forEach(v => t('nombre-persona', v, false));
['aaaa','1111','asdasd'].forEach(v => t('referencia-pago', v, false));
t('texto', 'Me encantó jajaja', true, campo({ 'data-etiqueta': 'Las notas', 'data-letras': '2' }));
global.MICEL_MUNICIPIOS = ['Bogotá', 'Medellín', 'Cartagena de Indias', 'Cartagena', 'Chía'];
['Bogotá','bogota d.c','Chía, Cundinamarca','Cartagena'].forEach(v => t('ciudad', v, true)); t('ciudad', 'Nueva York', false);
delete global.MICEL_MUNICIPIOS;
const stock = campo({ min: '0', max: '1000000', 'data-etiqueta': 'El stock' });
['0','15'].forEach(v => t('entero', v, true, stock)); ['-5','3.7','12abc','1e3','1000001'].forEach(v => t('entero', v, false, stock));
const precio = campo({ min: '1', max: '99999999', 'data-etiqueta': 'El precio' });
['150000','150000.50','1500,5'].forEach(v => t('dinero', v, true, precio)); ['abc','$100','-100','150.000','1.500,50','10.123','0','999999999','1e5'].forEach(v => t('dinero', v, false, precio));
['https://www.instagram.com/micel','http://micel.co'].forEach(v => t('url', v, true)); ['javascript:alert(1)','www.micel.co','ftp://micel.co/a','https://micel .co'].forEach(v => t('url', v, false));
const coment = campo({ 'data-etiqueta': 'El comentario', 'data-min-texto': '5', 'data-letras': '3' });
t('texto', 'Muy buen producto', true, coment); ['ok','!!!!!!!!!'].forEach(v => t('texto', v, false, coment));
// documento segun tipo
global.document = { getElementById: id => ({ value: id === 'tipoPA' ? 'PA' : 'CC' }) };
const docCC = campo({ 'data-tipo': 'tipoCC' }), docPA = campo({ 'data-tipo': 'tipoPA' });
t('documento', '1248458145', true, docCC); t('documento', '1098765432', true, docCC); ['1234', '11111111', '1234567890123', '12345678', '87654321', '01234599'].forEach(v => t('documento', v, false, docCC));
t('documento', 'AB123456', true, docPA); t('documento', 'ABCDEFGH', false, docPA);
// Bloqueo de caracteres al escribir: lo que queda en el campo tras escribir/pegar.
function f(regla, entrada, esperado, c = campo()) {
  total++; const r = REGLAS[regla]; const sal = r.filtrar(entrada, c);
  if (sal !== esperado) { fallos++; console.log(`  FALLO filtro ${regla} '${entrada}' -> '${sal}' (esperaba '${esperado}')`); }
}
f('nombre-persona', 'Juan123 Pérez@#', 'Juan Pérez'); f('nombre-persona', "María-José O'Connor", "María-José O'Connor");
f('ciudad', 'Bogotá 2 D.C.!', 'Bogotá  D.C.'); f('pais', 'EE.UU1', 'EE.UU');
f('categoria', 'Ropa & Más #1', 'Ropa & Más '); f('marca', '3M@', '3M');
f('producto', 'Balón Nº5 <script>', 'Balón Nº5 script');
f('direccion', 'Calle 45 # 12-34 *Apto*', 'Calle 45 # 12-34 Apto'); f('sku', 'conj vest-ñ_1', 'CONJVEST-_1');
f('guia', 'gu_2026 10', 'GU202610'); f('telefono', '300 123-4567', '3001234567'); f('telefono', '+57 300+123', '+57300123'); f('correo', 'juan perez@correo.com', 'juanperez@correo.com');
f('referencia-pago', 'NEQ 2026/01', 'NEQ202601'); f('url', 'https://mi sitio.co', 'https://misitio.co'); f('texto', 'Hola <b>', 'Hola b');
// Mensajes en espanol de lo que revisa el navegador (obligatorio, rango, listas, fechas).
const { mensajeNativo } = require('../js/validacion.js');
function n(attrs, validity, contiene, extra = {}) {
  total++; const c = Object.assign({ getAttribute: k => attrs[k] === undefined ? null : attrs[k], validity: Object.assign({ valid: false }, validity), tagName: 'INPUT' }, extra);
  const m = mensajeNativo(c);
  if (!m.includes(contiene)) { fallos++; console.log(`  FALLO nativo ${JSON.stringify(validity)} -> ${JSON.stringify(m)} (esperaba "${contiene}")`); }
}
n({ 'data-etiqueta': 'El método de pago' }, { valueMissing: true }, 'Selecciona el método de pago.', { tagName: 'SELECT' });
n({ 'data-etiqueta': 'La dirección' }, { valueMissing: true }, 'La dirección es obligatoria.');
n({ 'data-etiqueta': 'La cantidad', max: '4', type: 'number' }, { rangeOverflow: true }, 'no puede ser mayor a 4');
n({ 'data-etiqueta': 'La cantidad', max: '4', 'data-aviso-max': 'Solo hay {max} unidades.' }, { rangeOverflow: true }, 'Solo hay 4 unidades.');
n({ 'data-etiqueta': 'La fecha estimada', min: '2026-10-22', type: 'date' }, { rangeUnderflow: true }, 'anterior al 22/10/2026');
n({ type: 'email' }, { typeMismatch: true }, 'correo electrónico válido');
console.log(`\n${total} pruebas, ${fallos} fallos`); process.exit(fallos ? 1 : 0);
