/*
 * js/validacion.js
 * Validacion EN VIVO de formularios (panel de gestion, tienda del cliente y pantallas de acceso).
 *
 * Replica las reglas de modelo/validaciones.php para avisar mientras se escribe y bloquear el envio
 * con un mensaje claro bajo el campo. NO sustituye al servidor: el servidor siempre vuelve a validar.
 *
 * Que hace:
 *  1. BLOQUEA al escribir/pegar los caracteres que un campo no admite (p. ej. numeros o simbolos en
 *     un nombre/apellido, letras en un telefono) y explica por que con un aviso corto bajo el campo.
 *  2. Revisa el formato completo al salir del campo y antes de enviar.
 *  3. Reemplaza TODAS las burbujas nativas del navegador ("Completa este campo", "El valor debe ser
 *     inferior o igual a 0", mensajes en ingles...) por un mensaje en espanol bajo cada campo, y lleva
 *     al usuario al primer campo con error. Aplica tambien a listas desplegables y fechas.
 *  4. Vuelve a revisar todo justo antes de enviar, asi un valor cambiado por codigo (botones +/-,
 *     modales de edicion, limites de stock que cambian) nunca deja un aviso viejo pegado.
 *
 * Uso: en cada <input>/<textarea> se pone  data-regla="<nombre>"  (ver REGLAS abajo). El campo sigue
 * usando los atributos nativos (required, maxlength, min, max). Opcionales:
 *   data-etiqueta="El stock"      nombre del campo para los mensajes (con articulo)
 *   data-aviso="idDeUnSmall"      <small> donde mostrar el mensaje (si no, se crea uno bajo el campo)
 *   data-tipo="idDeUnSelect"      (regla "documento") select del tipo de documento
 *   data-igual="idDeOtroCampo"    (regla "password-confirmar") campo con el que debe coincidir
 *   data-min-texto / data-letras  (regla "texto") minimo de caracteres / de letras
 *   data-desde="idDeOtroCampo"    (regla "fecha-hasta") fecha "Desde" que no puede ser posterior a esta
 *   data-aviso-max="Solo hay {max} unidades disponibles."   (regla "entero") texto cuando supera el maximo
 * Los campos SIN data-regla (listas, fechas, contrasena actual...) tambien reciben mensajes en espanol.
 */
(function (root) {
  'use strict';
  // Carpeta de este archivo (para cargar js/municipios.php desde cualquier pagina).
  var CARPETA_JS = (root.document && root.document.currentScript && root.document.currentScript.src || '').replace(/[^\/?#]*([?#].*)?$/, '');

  // ---------- utilidades ----------
  function uni(src, flags) { try { return new RegExp(src, (flags || '') + 'u'); } catch (e) { return null; } }
  var RE_NUM = uni('\\p{N}');
  function letras(v) { var m = v.match(uni('\\p{L}', 'g')); return m ? m.length : 0; }
  function digitos(v) { var m = v.match(uni('\\p{N}', 'g')); return m ? m.length : 0; }
  function limpiar(v) { return v.replace(/\s+/g, ' ').trim(); }
  function articuloF(e) { return /^las?\s/i.test(e); }
  function gen(e, m, f) { return articuloF(e) ? f : m; }
  function etq(campo, def) { return (campo && campo.getAttribute && campo.getAttribute('data-etiqueta')) || def; }
  function fmt(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function repetida(v) { return uni('(\\p{L})\\1{3,}', 'i').test(v); }
  function igualesTodos(v) { return /^(\d)\1+$/.test(v); }
  function minuscula(e) { return e.charAt(0).toLowerCase() + e.slice(1); }

  // ---------- "texto sin sentido" (igual que texto_sin_sentido() en modelo/validacion_nombre.php) ----------
  var TECLAZOS = ['asdf', 'sdfg', 'dfgh', 'fghj', 'ghjk', 'hjkl', 'qwer', 'qwert', 'zxcv', 'xcvb', 'cvbn', 'vbnm', 'uiop', 'poiu',
    'lkjh', 'mnbv', 'fdsa', 'rewq', 'vcxz', 'asd', 'sdf', 'dfg', 'fgh', 'ghj', 'hjk', 'jkl', 'qwe', 'zxc', 'xcv', 'cvb', 'vbn',
    'bnm', 'lkj', 'kjh', 'jhg', 'hgf', 'gfd', 'fds'];
  var RELLENO = ['test', 'testing', 'prueba', 'pruebas', 'probando', 'nada', 'null', 'none', 'ninguno', 'ninguna', 'xxx',
    'abc', 'abcd', 'asd', 'qwe', 'qwerty', 'hola', 'hello', 'fake', 'falso', 'falsa', 'random', 'lorem', 'ipsum',
    'ejemplo', 'example', 'na', 'no aplica', 'sin nombre', 'otro', 'otra', 'cualquiera'];
  var SIN_TILDE = { 'á': 'a', 'à': 'a', 'ä': 'a', 'â': 'a', 'é': 'e', 'è': 'e', 'ë': 'e', 'ê': 'e', 'í': 'i', 'ì': 'i', 'ï': 'i', 'î': 'i',
    'ó': 'o', 'ò': 'o', 'ö': 'o', 'ô': 'o', 'ú': 'u', 'ù': 'u', 'ü': 'u', 'û': 'u' };
  function palabras(v) {
    return v.toLowerCase().replace(/[áàäâéèëêíìïîóòöôúùüû]/g, function (c) { return SIN_TILDE[c]; })
      .split(uni('[^\\p{L}]+')).filter(Boolean);
  }
  function palabraSinSentido(p, sigla) {
    if (p.length < 2 || p === 'blvd') return false;
    if (/^m{0,3}(cm|cd|d?c{0,3})(xc|xl|l?x{0,3})(ix|iv|v?i{0,3})$/.test(p)) return false; // numero romano
    for (var i = 0; i < TECLAZOS.length; i++) { if (p.indexOf(TECLAZOS[i]) >= 0) return true; }
    return (!sigla && p.length >= 4 && !/[aeiouy]/.test(p)) || (!sigla && /[^aeiouy]{5,}/.test(p)) || uni('(.{1,3})\\1{2,}').test(p);
  }
  function textoSinSentido(v, mayoria) {
    var total = 0, malas = 0;
    v.split(uni('[^\\p{L}]+')).filter(Boolean).forEach(function (original) {
      var p = palabras(original)[0] || '';
      if (p.length < 2) return;
      total++;
      if (palabraSinSentido(p, original.length <= 5 && original === original.toUpperCase())) malas++;
    });
    return mayoria ? total > 0 && malas * 2 >= total : malas > 0;
  }
  function esRelleno(v) {
    var p = palabras(v);
    return RELLENO.indexOf(p.join(' ')) >= 0 || (p.length > 1 && p.every(function (x) { return x === p[0]; }));
  }
  function tienePalabra(v, min) { return palabras(v).some(function (p) { return p.length >= min; }); }
  function esSecuencia(d) { return d.length >= 5 && ('01234567890'.indexOf(d) >= 0 || '09876543210'.indexOf(d) >= 0); }

  // Municipios de Colombia (js/municipios.php los carga solo si la pagina tiene un campo de ciudad).
  function municipioClave(v) {
    return v.trim().toLowerCase().replace(/[áéíóúüñ]/g, function (c) { return { 'á': 'a', 'é': 'e', 'í': 'i', 'ó': 'o', 'ú': 'u', 'ü': 'u', 'ñ': 'n' }[c]; })
      .replace(/\bd\.?\s?c\.?$/, '').replace(/[^a-z]+/g, ' ').trim();
  }
  var municipios = null;
  function municipioExiste(v) {
    if (!root.MICEL_MUNICIPIOS) return true; // aun sin la lista: decide el servidor
    if (!municipios) { municipios = {}; root.MICEL_MUNICIPIOS.forEach(function (m) { municipios[municipioClave(m)] = true; }); }
    return !!(municipios[municipioClave(v)] || municipios[municipioClave(v.split(',')[0])]);
  }

  // Filtro por "lista blanca": deja solo los caracteres que cumplen la clase dada.
  function filtroClase(clase) {
    var re = uni('^[' + clase + ']$');
    return function (v) { return Array.from(v).filter(function (ch) { return re.test(ch); }).join(''); };
  }

  // Regla generica de "nombre" (ciudad, pais, categoria, marca...).
  function nombreGenerico(o) {
    var clase = '\\p{L}\\p{M}' + (o.digitos ? '\\p{N}' : '') + '\\s' + o.simbolos;
    var reOk = uni('^[' + clase + ']+$');
    function permitidos(e) { return e + ' solo admite letras' + (o.digitos ? ', números' : '') + ', espacios y ' + o.desc + (o.digitos ? '.' : ' (sin números ni otros símbolos).'); }
    return {
      etiqueta: o.etiqueta,
      filtrar: filtroClase(clase),
      avisoFiltro: function (c) { return permitidos(etq(c, o.etiqueta)); },
      ahora: function (v, c) {
        var e = etq(c, o.etiqueta);
        if (!o.digitos && RE_NUM.test(v)) return e + ' no puede contener números.';
        if (v !== '' && !reOk.test(v)) return permitidos(e);
        return '';
      },
      validar: function (v, c) {
        var e = etq(c, o.etiqueta);
        v = limpiar(v);
        if (v === '') return '';
        if (v.length > o.max) return e + ' no puede superar ' + o.max + ' caracteres.';
        if (v.length < o.min || letras(v) < o.minLetras) return e + ' es demasiado ' + gen(e, 'corto', 'corta') + ': escribe al menos ' + o.minLetras + (o.minLetras === 1 ? ' letra.' : ' letras.');
        if (repetida(v)) return e + ' no parece ' + gen(e, 'válido', 'válida') + ': hay una letra repetida demasiadas veces.';
        if (esRelleno(v) || textoSinSentido(v) || (!tienePalabra(v, 2) && !RE_NUM.test(v)))
          return e + ' no parece ' + gen(e, 'válido', 'válida') + ': escribe un nombre real, no letras al azar.';
        if (o.municipio && !municipioExiste(v))
          return e + ' debe ser un municipio de Colombia (ej. Bogotá, Medellín, Cali): elígela de la lista que aparece al escribir.';
        return '';
      }
    };
  }

  // Codigos en mayusculas (SKU, guia): el campo se pasa a mayusculas y se quitan los caracteres no validos.
  function codigoRegla(o) {
    var reOk = o.permiteGuionBajo ? /^[A-Z0-9]+([-_][A-Z0-9]+)*$/ : /^[A-Z0-9]+(-[A-Z0-9]+)*$/;
    var reChar = o.permiteGuionBajo ? /[A-Z0-9_-]/ : /[A-Z0-9-]/;
    return {
      etiqueta: o.nombre,
      transformar: function (v) { return v.toUpperCase(); },
      filtrar: function (v) { return Array.from(v.toUpperCase()).filter(function (ch) { return reChar.test(ch); }).join(''); },
      avisoFiltro: function () { return o.msgChars; },
      ahora: function (v) {
        if (v !== '' && !(o.permiteGuionBajo ? /^[A-Z0-9_-]+$/ : /^[A-Z0-9-]+$/).test(v)) return o.msgChars;
        return '';
      },
      validar: function (v) {
        if (v === '') return '';
        if (v.length < o.min || v.length > o.max) return o.nombre + ' debe tener entre ' + o.min + ' y ' + o.max + ' caracteres.';
        if (!reOk.test(v)) return /^[-_]|[-_]$/.test(v) ? o.nombre + ' no puede empezar ni terminar con guion.' : (/[-_]{2,}/.test(v) ? o.nombre + ' no puede tener dos guiones seguidos.' : o.msgChars);
        return '';
      }
    };
  }

  // ---------- reglas ----------
  var REGLAS = {

    // Nombre y apellido de una persona: SOLO letras, espacios, guion y apostrofe.
    'nombre-persona': {
      etiqueta: 'El nombre',
      filtrar: filtroClase("\\p{L}\\p{M} '’\\-"),
      avisoFiltro: function (c) { return etq(c, 'El nombre') + ' solo admite letras: no se permiten números ni símbolos (solo espacios, guion - y apóstrofe \').'; },
      ahora: function (v, c) {
        var e = etq(c, 'El nombre');
        if (RE_NUM.test(v)) return e + ' no puede contener números. Escribe solo letras.';
        if (uni("[^\\p{L}\\p{M}\\s'’-]").test(v)) return e + ' solo puede contener letras, sin símbolos ni caracteres especiales.';
        return '';
      },
      validar: function (v, c) {
        var e = etq(c, 'El nombre');
        v = limpiar(v);
        if (v === '') return '';
        if (v.length > 100) return e + ' no puede superar 100 caracteres.';
        if (!uni("^\\p{L}[\\p{L}\\p{M}\\s'’-]*\\p{L}$").test(v)) return e + ' debe empezar y terminar con una letra.';
        if (/['’-]{2,}/.test(v)) return e + ' no puede tener dos signos seguidos (-- o \'\').';
        if (letras(v) < 4 || v.split(' ').length < 2) return 'Escribe el nombre completo verdadero (nombre y apellido).';
        if (letras(v) > 60) return e + ' es demasiado largo.';
        if (textoSinSentido(v) || esRelleno(v)) return 'Solo se puede poner el nombre verdadero. Escribe tu nombre y apellido reales; no se admiten nombres inventados.';
        return '';
      }
    },

    // Documento: solo digitos, salvo pasaporte (PA) que admite letras (se guarda en mayusculas).
    'documento': {
      etiqueta: 'El documento',
      filtrarAlCargar: true,
      esPasaporte: function (c) {
        var id = c && c.getAttribute('data-tipo');
        var sel = id && root.document ? root.document.getElementById(id) : null;
        return !!sel && sel.value === 'PA';
      },
      filtrar: function (v, c) {
        return REGLAS.documento.esPasaporte(c) ? v.toUpperCase().replace(/[^A-Z0-9]/g, '') : v.replace(/[^0-9]/g, '');
      },
      avisoFiltro: function (c) {
        return REGLAS.documento.esPasaporte(c)
          ? 'El pasaporte solo admite letras y números (sin espacios ni signos).'
          : 'El documento solo admite números (sin letras, espacios, puntos ni signos).';
      },
      ahora: function () { return ''; },
      validar: function (v, c) {
        if (v === '') return '';
        if (v.length < 5 || v.length > 12) return (REGLAS.documento.esPasaporte(c) ? 'El pasaporte debe tener entre 5 y 12 caracteres.' : 'El documento debe tener entre 5 y 12 dígitos.');
        if (REGLAS.documento.esPasaporte(c)) return /\d/.test(v) ? '' : 'El número de pasaporte debe incluir al menos un número.';
        if (igualesTodos(v)) return 'El documento no parece válido (todos los dígitos son iguales).';
        if (esSecuencia(v)) return 'El documento no parece válido (es una secuencia de números seguidos, como 12345678).';
        var sel = c && c.getAttribute('data-tipo') && root.document ? root.document.getElementById(c.getAttribute('data-tipo')) : null;
        if (sel && (sel.value === 'CC' || sel.value === 'TI') && v.charAt(0) === '0')
          return 'El número de ' + (sel.value === 'CC' ? 'cédula' : 'tarjeta de identidad') + ' no puede empezar por 0.';
        return '';
      }
    },

    // Colombia: celular de 10 digitos que empieza por 3 o fijo que empieza por 60. Otro pais: "+" y codigo.
    'telefono': {
      etiqueta: 'El teléfono',
      filtrarAlCargar: true,
      filtrar: function (v) { return v.replace(/[^0-9+]/g, '').replace(/(?!^)\+/g, ''); },
      avisoFiltro: function () { return 'El teléfono solo admite números (y "+" al inicio si es de otro país), sin letras, espacios ni guiones.'; },
      ahora: function () { return ''; },
      validar: function (v) {
        if (v === '') return '';
        if (/^\+/.test(v) && !/^\+57/.test(v)) {
          if (!/^\+[1-9]\d{7,14}$/.test(v)) return 'Un teléfono de otro país debe tener "+", el código del país y el número, solo con dígitos (ej. +12025550123).';
          return /^\+\d(\d)\1+$/.test(v) ? 'El teléfono no parece válido (todos los dígitos son iguales).' : '';
        }
        var n = v.replace(/^\+57/, '');
        if (!/^(3\d{9}|60[1-8]\d{7})$/.test(n)) return 'Escribe un celular de 10 dígitos que empiece por 3 (ej. 3104567890) o un fijo con indicativo, que empiece por 60 (ej. 6017423350).';
        var resto = n.charAt(0) === '3' ? n.slice(1) : n.slice(3);
        if (/^(\d)\1+$/.test(resto) || esSecuencia(resto)) return 'El teléfono no parece válido (números repetidos o seguidos, como 3000000000 o 3123456789).';
        return '';
      }
    },

    'correo': {
      etiqueta: 'El correo electrónico',
      // Espacios y signos que nunca van en un correo: , ; : < > ( ) [ ] \ "
      filtrar: function (v) { return v.replace(/[\s,;:<>()[\]\\"]/g, ''); },
      avisoFiltro: function () { return 'El correo electrónico no admite espacios ni los signos , ; : < > ( ) [ ] " (ejemplo: nombre@correo.com).'; },
      ahora: function (v) { return /\s/.test(v) ? 'El correo electrónico no puede contener espacios.' : ''; },
      validar: function (v) {
        v = v.trim();
        if (v === '') return '';
        if (v.length > 100) return 'El correo electrónico no puede superar 100 caracteres.';
        if ((v.match(/@/g) || []).length === 0) return 'Al correo electrónico le falta la @ (ejemplo: nombre@correo.com).';
        if (!/^[^\s@]+@[^\s@]+\.\S{2,}$/.test(v) || /\.\./.test(v) || !uni('@[^@]+\\.\\p{L}{2,}$').test(v) || (v.match(/@/g) || []).length !== 1)
          return 'Escribe un correo electrónico válido (ejemplo: nombre@correo.com).';
        return '';
      }
    },

    'ciudad': nombreGenerico({ etiqueta: 'La ciudad', min: 2, max: 100, minLetras: 2, digitos: false, simbolos: "\\.,\\-'’", desc: '. , - \'', municipio: true }),
    'pais': nombreGenerico({ etiqueta: 'El país de origen', min: 2, max: 50, minLetras: 2, digitos: false, simbolos: "\\.,\\-'’", desc: '. , - \'' }),
    'categoria': nombreGenerico({ etiqueta: 'El nombre de la categoría', min: 2, max: 100, minLetras: 2, digitos: false, simbolos: "\\.,\\-'’/&", desc: '. , - / & \'' }),
    'marca': nombreGenerico({ etiqueta: 'El nombre de la marca', min: 2, max: 100, minLetras: 1, digitos: true, simbolos: "\\.,\\-'’&°", desc: '. , - & ° \'' }),

    'producto': {
      etiqueta: 'El nombre del producto',
      filtrar: filtroClase("\\p{L}\\p{M}\\p{N}\\s.,\\-'’/&+()#ºª°%"),
      avisoFiltro: function () { return "El nombre del producto solo admite letras, números y los signos . , - / ' & + ( ) # º %"; },
      ahora: function (v) {
        if (v !== '' && !uni("^[\\p{L}\\p{M}\\p{N}\\s.,\\-'’/&+()#ºª°%]+$").test(v))
          return "El nombre del producto solo puede contener letras, números y los signos . , - / ' & + ( ) # º";
        return '';
      },
      validar: function (v) {
        v = limpiar(v);
        if (v === '') return '';
        if (v.length > 150) return 'El nombre del producto no puede superar 150 caracteres.';
        if (letras(v) < 3) return 'El nombre del producto debe ser un nombre (con al menos 3 letras); no puede ser solo números o símbolos.';
        if (digitos(v) > letras(v)) return 'El nombre del producto debe ser un nombre: los números solo pueden acompañarlo (ej. "Balón Nº5"), no reemplazarlo.';
        if (repetida(v)) return 'El nombre del producto no parece válido: hay una letra repetida demasiadas veces.';
        if (esRelleno(v) || textoSinSentido(v) || !tienePalabra(v, 3)) return 'El nombre del producto no parece válido: escribe el nombre real del producto, no letras al azar.';
        return '';
      }
    },

    'sku': codigoRegla({
      nombre: 'El SKU', min: 3, max: 50, permiteGuionBajo: true,
      msgChars: 'El SKU solo admite letras (A-Z, sin tildes ni ñ), números, guion (-) y guion bajo (_), sin espacios. Ejemplo: CONJ-VEST-XXL-AZUL.'
    }),
    'guia': codigoRegla({
      nombre: 'El número de guía', min: 4, max: 50, permiteGuionBajo: false,
      msgChars: 'El número de guía solo admite letras (sin tildes), números y guiones, sin espacios. Ejemplo: GU-2026-0010.'
    }),

    'referencia-pago': {
      etiqueta: 'La referencia de pago',
      filtrar: function (v) { return v.replace(/[^A-Za-z0-9._-]/g, ''); },
      avisoFiltro: function () { return 'La referencia de pago solo admite letras (sin tildes), números, punto, guion y guion bajo, sin espacios.'; },
      ahora: function (v) { return /\s/.test(v) ? 'La referencia de pago no puede tener espacios.' : ''; },
      validar: function (v) {
        if (v === '') return '';
        if (v.length < 4 || v.length > 50) return 'La referencia de pago debe tener entre 4 y 50 caracteres.';
        if (!/^[A-Za-z0-9][A-Za-z0-9._-]*$/.test(v)) return 'La referencia de pago debe empezar con una letra o un número y solo puede tener letras, números, puntos y guiones, sin espacios.';
        if (!/\d/.test(v) || /^(.)\1+$/i.test(v.replace(/[._-]/g, ''))) return 'La referencia de pago no parece válida: debe incluir el número del comprobante (ej. NEQ-20260101-4521).';
        return '';
      }
    },

    'direccion': {
      etiqueta: 'La dirección',
      filtrar: filtroClase("\\p{L}\\p{M}\\p{N}\\s.,#\\-°ºª/:()'’"),
      avisoFiltro: function (c) { return etq(c, 'La dirección') + ' solo admite letras, números, espacios y los signos . , # - / ° º : ( )'; },
      ahora: function (v, c) {
        if (v !== '' && !uni("^[\\p{L}\\p{M}\\p{N}\\s.,#\\-°ºª/:()'’]+$").test(v)) return etq(c, 'La dirección') + ' solo puede contener letras, números, espacios y los signos . , # - / ° º : ( )';
        return '';
      },
      validar: function (v, c) {
        var e = etq(c, 'La dirección');
        v = limpiar(v);
        if (v === '') return '';
        if (v.length < 5) return e + ' es demasiado corta: escribe la dirección completa (ej. Calle 45 # 12-34).';
        if (v.length > 255) return e + ' no puede superar 255 caracteres.';
        if (letras(v) < 2) return e + ' debe incluir texto (ej. Calle, Carrera, barrio), no solo números.';
        if (v.split(/[\s.,#\-\/:()]+/).filter(Boolean).length < 2) return e + ' está incompleta: escribe la vía y el número (ej. Calle 45 # 12-34).';
        if (!RE_NUM.test(v) && !uni('(^|[^\\p{L}])(vereda|finca|corregimiento|km|kilometro|kilómetro|hacienda|parcela|predio|caserio|caserío|sector|lote)($|[^\\p{L}])', 'i').test(v))
          return e + ' debe llevar el número (ej. Calle 45 # 12-34). Si es rural, escribe la vereda o finca (ej. Vereda El Rosal, finca La Esperanza).';
        if (textoSinSentido(v)) return e + ' no parece válida: hay palabras que no forman una dirección (letras al azar).';
        return '';
      }
    },

    // Texto libre: data-min-texto, data-letras; el maximo lo da el atributo maxlength.
    'texto': {
      etiqueta: 'El texto',
      ahora: function (v, c) {
        if (/[<>]/.test(v)) return etq(c, 'El texto') + ' no puede contener los signos < >.';
        return '';
      },
      filtrar: function (v) { return v.replace(/[<>]/g, ''); },
      avisoFiltro: function (c) { return etq(c, 'El texto') + ' no admite los signos < >.'; },
      validar: function (v, c) {
        v = v.trim();
        if (v === '') return '';
        var e = etq(c, 'El texto');
        var min = parseInt(c.getAttribute('data-min-texto') || '0', 10);
        var minL = parseInt(c.getAttribute('data-letras') || '0', 10);
        if (v.length < min) return e + ' es demasiado ' + gen(e, 'corto', 'corta') + ': escribe al menos ' + min + ' caracteres.';
        if (minL > 0 && letras(v) < minL) return e + ' debe contener texto (al menos ' + minL + ' letras), no solo números o símbolos.';
        if (textoSinSentido(v, true) || (minL > 0 && !tienePalabra(v, 2)) || (c.required && esRelleno(v)))
          return e + (/^(los|las) /i.test(e) ? ' no parecen' : ' no parece') + ' un texto real: escribe palabras completas, no letras al azar ni texto de relleno.';
        return '';
      }
    },

    'password': {
      etiqueta: 'La contraseña',
      ahora: function () { return ''; },
      validar: function (v) {
        if (v === '') return '';
        if (v.length < 8) return 'La contraseña debe tener al menos 8 caracteres (llevas ' + v.length + ').';
        if (v.length > 72) return 'La contraseña no puede superar 72 caracteres.';
        if (v.trim() === '') return 'La contraseña no puede estar formada solo por espacios.';
        if (!uni('\\p{L}').test(v) || !uni('\\p{N}').test(v)) return 'La contraseña debe incluir al menos una letra y un número.';
        return '';
      }
    },

    'password-confirmar': {
      etiqueta: 'La confirmación de la contraseña',
      ahora: function () { return ''; },
      validar: function (v, c) {
        var id = c && c.getAttribute('data-igual');
        var otro = id && root.document ? root.document.getElementById(id) : null;
        if (v === '' || !otro) return '';
        return v === otro.value ? '' : 'Las contraseñas no coinciden.';
      }
    },

    'entero': {
      etiqueta: 'El valor',
      ahora: function (v, c) { return (c && c.validity && c.validity.badInput) ? etq(c, 'El valor') + ' solo admite números enteros.' : ''; },
      validar: function (v, c) {
        if (v === '') return '';
        var e = etq(c, 'El valor');
        var min = parseInt((c && c.getAttribute('min')) || '0', 10);
        var max = parseInt((c && c.getAttribute('max')) || '1000000', 10);
        if (/^-/.test(v)) return e + ' no puede ser ' + gen(e, 'negativo', 'negativa') + '.';
        if (!/^\d+$/.test(v)) return e + ' debe ser un número entero (sin letras, decimales, espacios ni signos).';
        var n = parseInt(v, 10);
        if (n < min) return e + ' debe ser como mínimo ' + fmt(min) + '.';
        if (n > max) {
          var aviso = c && c.getAttribute('data-aviso-max');
          return aviso ? aviso.replace('{max}', fmt(max)) : e + ' no puede ser mayor a ' + fmt(max) + '.';
        }
        return '';
      }
    },

    'dinero': {
      etiqueta: 'El valor',
      ahora: function (v, c) { return (c && c.validity && c.validity.badInput) ? 'Escribe solo números (sin símbolo $ ni letras).' : ''; },
      validar: function (v, c) {
        if (v === '') return '';
        var e = etq(c, 'El valor');
        var min = parseFloat((c && c.getAttribute('min')) || '0');
        var max = parseFloat((c && c.getAttribute('max')) || '99999999');
        if (/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/.test(v) || /^\d+[.,]\d{3,}$/.test(v)) return e + ' debe escribirse sin puntos ni comas de miles (ejemplo: 150000 o 150000.50).';
        if (/^-/.test(v)) return e + ' no puede ser ' + gen(e, 'negativo', 'negativa') + '.';
        if (!/^\d{1,10}([.,]\d{1,2})?$/.test(v)) return e + ' debe ser un valor numérico: solo dígitos y hasta 2 decimales (sin símbolo $, letras ni espacios).';
        var f = parseFloat(v.replace(',', '.'));
        if (f < min) return e + ' debe ser como mínimo $' + (min < 1 ? min.toFixed(2).replace('.', ',') : fmt(min)) + '.';
        if (f > max) return e + ' no puede superar $' + fmt(max) + '.';
        return '';
      }
    },

    'url': {
      etiqueta: 'El enlace',
      filtrar: function (v) { return v.replace(/\s/g, ''); },
      avisoFiltro: function (c) { return etq(c, 'El enlace') + ' no puede contener espacios.'; },
      ahora: function (v, c) { return /\s/.test(v) ? etq(c, 'El enlace') + ' no puede contener espacios.' : ''; },
      validar: function (v, c) {
        if (v === '') return '';
        var e = etq(c, 'El enlace');
        var ok = false;
        try {
          var u = new URL(v);
          ok = (u.protocol === 'http:' || u.protocol === 'https:') && (/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i.test(u.hostname) || u.hostname === 'localhost');
        } catch (err) { ok = false; }
        if (v.length > 255) return e + ' no puede superar 255 caracteres.';
        return ok ? '' : e + ' debe ser un enlace válido que empiece por http:// o https:// (ejemplo: https://www.ejemplo.com).';
      }
    },

    // Fecha "Hasta" que no puede ser anterior a la fecha "Desde" (reportes).
    'fecha-hasta': {
      etiqueta: 'La fecha "Hasta"',
      ahora: function () { return ''; },
      validar: function (v, c) {
        var id = c && c.getAttribute('data-desde');
        var desde = id && root.document ? root.document.getElementById(id) : null;
        if (v === '' || !desde || desde.value === '') return '';
        return desde.value > v ? 'La fecha "Desde" no puede ser posterior a la fecha "Hasta".' : '';
      }
    },

    // Fin de una oferta (fecha y hora): debe ser despues del inicio (data-desde) y no puede haber pasado.
    'fecha-fin': {
      etiqueta: 'La fecha de fin',
      ahora: function () { return ''; },
      validar: function (v, c) {
        if (v === '') return '';
        var id = c && c.getAttribute('data-desde');
        var desde = id && root.document ? root.document.getElementById(id) : null;
        if (desde && desde.value !== '' && v <= desde.value) return 'La oferta debe terminar después de empezar.';
        var d = new Date(), dos = function (n) { return (n < 10 ? '0' : '') + n; };
        var ya = d.getFullYear() + '-' + dos(d.getMonth() + 1) + '-' + dos(d.getDate()) + 'T' + dos(d.getHours()) + ':' + dos(d.getMinutes());
        return v <= ya ? 'La fecha de fin ya pasó: elige una fecha futura.' : '';
      }
    }
  };

  // ---------- mensajes en espanol para lo que revisa el propio navegador ----------
  // (obligatorio, minimo/maximo, fechas, listas). Sustituye las burbujas nativas, que salen en el
  // idioma del navegador y con textos poco claros ("El valor debe ser inferior o igual a 0").
  function fechaLegible(iso) {
    var p = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
    return p ? p[3] + '/' + p[2] + '/' + p[1] : iso;
  }

  function textoEtiqueta(campo) {
    var e = campo.getAttribute('data-etiqueta');
    if (e) return { texto: e, conArticulo: true };
    var regla = REGLAS[campo.getAttribute('data-regla')];
    if (regla && regla.etiqueta && regla.etiqueta !== 'El valor' && regla.etiqueta !== 'El texto') return { texto: regla.etiqueta, conArticulo: true };
    var doc = campo.ownerDocument, lab = null;
    if (campo.id && doc) lab = doc.querySelector('label[for="' + campo.id + '"]');
    if (!lab && campo.closest) lab = campo.closest('label');
    if (!lab && campo.parentNode) {
      // La etiqueta "hermana" mas cercana (mismo bloque del campo), subiendo como mucho 3 niveles.
      var cont = campo.parentNode;
      for (var i = 0; i < 3 && cont && cont.querySelector && !lab; i++) {
        try { lab = cont.querySelector(':scope > label'); } catch (err) { lab = null; }
        if (cont.tagName === 'FORM') break;
        cont = cont.parentNode;
      }
    }
    var t = lab ? limpiar(lab.textContent || '').replace(/\s*\(opcional\)\s*$/i, '').replace(/[:*]\s*$/, '') : '';
    return { texto: t, conArticulo: false };
  }

  function mensajeNativo(campo) {
    var val = campo.validity;
    if (!val || val.valid) return '';
    var et = textoEtiqueta(campo);
    var e = et.conArticulo ? et.texto : (et.texto ? 'El campo «' + et.texto + '»' : 'Este campo');
    var esSelect = campo.tagName === 'SELECT';
    var tipo = (campo.getAttribute('type') || '').toLowerCase();
    if (val.valueMissing) {
      if (esSelect) return et.texto ? 'Selecciona ' + (et.conArticulo ? minuscula(et.texto) : 'una opción en «' + et.texto + '»') + '.' : 'Selecciona una opción de la lista.';
      if (tipo === 'checkbox') return 'Para continuar, marca la casilla' + (et.texto ? ' de ' + minuscula(et.texto) : '') + '.';
      if (tipo === 'date') return et.texto ? 'Elige ' + (et.conArticulo ? minuscula(et.texto) : 'la fecha de «' + et.texto + '»') + '.' : 'Elige una fecha.';
      return e + ' es ' + gen(e, 'obligatorio', 'obligatoria') + '.';
    }
    if (val.badInput) return tipo === 'date' ? e + ' no es una fecha válida.' : e + ' solo admite números.';
    if (val.rangeUnderflow) {
      var mn = campo.getAttribute('min');
      return tipo === 'date' ? e + ' no puede ser anterior al ' + fechaLegible(mn) + '.' : e + ' debe ser como mínimo ' + fmt(mn) + '.';
    }
    if (val.rangeOverflow) {
      var mx = campo.getAttribute('max');
      var aviso = campo.getAttribute('data-aviso-max');
      if (aviso && tipo !== 'date') return aviso.replace('{max}', fmt(mx));
      return tipo === 'date' ? e + ' no puede ser posterior al ' + fechaLegible(mx) + '.' : e + ' no puede ser mayor a ' + fmt(mx) + '.';
    }
    if (val.stepMismatch) return tipo === 'number' && campo.getAttribute('step') === '1' ? e + ' debe ser un número entero.' : e + ' admite como máximo 2 decimales.';
    if (val.tooShort) return e + ' debe tener al menos ' + campo.getAttribute('minlength') + ' caracteres.';
    if (val.tooLong) return e + ' no puede superar ' + campo.getAttribute('maxlength') + ' caracteres.';
    if (val.typeMismatch) return tipo === 'email' ? 'Escribe un correo electrónico válido (ejemplo: nombre@correo.com).' : (tipo === 'url' ? e + ' debe ser un enlace que empiece por http:// o https://.' : e + ' no tiene un formato válido.');
    if (val.patternMismatch) return e + ' no tiene un formato válido.';
    return e + ' no es ' + gen(e, 'válido', 'válida') + '.';
  }

  // ---------- parte del navegador ----------
  // Las vistas escriben <label>Nombre</label><input> sin "for": se ve bien, pero un lector de pantalla anuncia solo
  // "campo de edicion". Aqui se enlaza cada etiqueta con el campo que la sigue (ids unicos, sirve tambien en los
  // modales que se repiten por fila) y los campos que siguen sin nombre toman su data-etiqueta o placeholder.
  var CONTROL = 'input:not([type=hidden]):not([type=submit]):not([type=button]),select,textarea';
  function asociarEtiquetas(doc) {
    var n = 0;
    Array.prototype.forEach.call(doc.querySelectorAll('label:not([for])'), function (lab) {
      if (lab.querySelector(CONTROL)) return; // la etiqueta envuelve su campo: ya esta asociada
      var campo = null;
      for (var el = lab.nextElementSibling; el && !campo; el = el.nextElementSibling) {
        if (el.tagName === 'LABEL') break;
        campo = el.matches(CONTROL) ? el : el.querySelector(CONTROL);
      }
      if (!campo && lab.parentNode && lab.parentNode.querySelectorAll(CONTROL).length === 1) campo = lab.parentNode.querySelector(CONTROL);
      if (!campo || (campo.labels && campo.labels.length)) return;
      if (!campo.id) campo.id = 'micel-campo-' + (++n);
      lab.htmlFor = campo.id;
    });
    Array.prototype.forEach.call(doc.querySelectorAll(CONTROL), function (c) {
      if ((c.labels && c.labels.length) || c.getAttribute('aria-label') || c.getAttribute('aria-labelledby')) return;
      var nombre = c.getAttribute('data-etiqueta') || c.getAttribute('placeholder') || c.getAttribute('title');
      if (nombre) c.setAttribute('aria-label', nombre);
    });
    // Los iconos son ligaduras de texto ("inventory_2"): fuera de botones/enlaces son decoracion, y dentro solo se
    // ocultan si el boton ya tiene texto o nombre propio (si no, el icono es lo unico que lo nombra).
    Array.prototype.forEach.call(doc.querySelectorAll('.material-symbols-outlined:not([aria-hidden])'), function (ic) {
      var control = ic.closest('a,button,[role=button],label');
      var resto = control ? (control.textContent || '').replace(ic.textContent, '').trim() : '';
      if (!control || resto || control.getAttribute('aria-label') || control.getAttribute('title')) ic.setAttribute('aria-hidden', 'true');
    });
  }

  // Una tabla mas ancha que la pantalla (celular) se desplaza de lado, pero si no tiene enlaces ni botones el
  // teclado no puede entrar a moverla. Las zonas que de verdad se desplazan reciben foco y el nombre de su seccion.
  var ENFOCABLE = 'a[href],button,input,select,textarea,[tabindex]';
  function regionesConDesplazamiento(doc) {
    Array.prototype.forEach.call(doc.querySelectorAll('.overflow-x-auto,.overflow-y-auto,.overflow-auto'), function (el) {
      if (el.hasAttribute('tabindex') || el.querySelector(ENFOCABLE) || el.closest('nav,#sidebar')) return;
      if (el.scrollWidth <= el.clientWidth + 1 && el.scrollHeight <= el.clientHeight + 1) return;
      var caja = el.parentElement, titulo = null;
      while (caja && !titulo && caja !== doc.body) { titulo = caja.querySelector('h1,h2,h3'); caja = caja.parentElement; }
      el.setAttribute('tabindex', '0');
      el.setAttribute('data-micel-scroll', '');
      if (!el.getAttribute('role')) el.setAttribute('role', 'region');
      if (!el.getAttribute('aria-label')) el.setAttribute('aria-label', titulo ? titulo.textContent.trim() : 'Contenido con desplazamiento');
    });
  }

  function iniciar(doc) {
    regionesConDesplazamiento(doc);
    var esperaResize;
    (doc.defaultView || root).addEventListener('resize', function () { clearTimeout(esperaResize); esperaResize = setTimeout(function () { regionesConDesplazamiento(doc); }, 200); });
    var css = doc.createElement('style');
    css.textContent =
      '[data-micel-scroll]:focus-visible{outline:2px solid #006a6a;outline-offset:2px}' +
      'html.dark [data-micel-scroll]:focus-visible{outline-color:#00dcdd}' +
      '.micel-error{display:block;margin-top:4px;font-size:12px;line-height:1.35;color:#b3261e;font-weight:500;text-align:left}' +
      'html.dark .micel-error{color:#ffb4ab}' +
      '.micel-invalido{border-color:#b3261e!important;box-shadow:0 0 0 1px #b3261e}' +
      '.micel-error[hidden]{display:none}';
    doc.head.appendChild(css);
    asociarEtiquetas(doc);

    function esCampo(el) {
      if (!el || !el.tagName) return false;
      var tag = el.tagName;
      if (tag === 'SELECT' || tag === 'TEXTAREA') return true;
      if (tag !== 'INPUT') return false;
      return !/^(hidden|submit|button|reset|image|file|radio)$/i.test(el.type);
    }

    function avisoDe(campo) {
      var id = campo.getAttribute('data-aviso');
      var el = id ? doc.getElementById(id) : null;
      if (!el) {
        el = campo.__micelAviso;
        if (!el) {
          el = doc.createElement('small');
          el.className = 'micel-error';
          el.setAttribute('role', 'alert');
          el.hidden = true;
          // Si el campo esta dentro de un contenedor con boton (p. ej. cantidad con - y +), el aviso
          // va debajo del grupo completo y no entre el campo y el boton.
          var ancla = campo;
          var padre = campo.parentNode;
          var caja = campo.closest ? campo.closest('.auth-textbox') : null;
          if (caja) {
            // Pantallas de acceso: la etiqueta flotante va pegada al campo, el aviso va bajo la caja/fila.
            el.className = 'auth-field-error-fila';
            ancla = (caja.parentNode && caja.parentNode.classList && caja.parentNode.classList.contains('auth-row')) ? caja.parentNode : caja;
          } else if (padre && padre.tagName === 'DIV' && padre.querySelector('button') && /\bflex\b/.test(padre.className || '') && !/flex-col/.test(padre.className || '')) ancla = padre;
          ancla.parentNode.insertBefore(el, ancla.nextSibling);
          campo.__micelAviso = el;
        }
      }
      return el;
    }

    function mostrar(campo, msg) {
      var el = avisoDe(campo);
      el.textContent = msg || '';
      el.hidden = !msg;
      if (msg) { campo.classList.add('micel-invalido'); campo.setAttribute('aria-invalid', 'true'); }
      else { campo.classList.remove('micel-invalido'); campo.removeAttribute('aria-invalid'); }
    }

    // Calcula el mensaje del campo (regla propia + lo que revisa el navegador) y lo deja como
    // validez personalizada. Muestra el aviso si el campo ya fue tocado o si se pide (al enviar).
    function revisar(campo, mostrarSiempre) {
      if (campo.disabled) { campo.setCustomValidity(''); mostrar(campo, ''); return ''; }
      var regla = REGLAS[campo.getAttribute('data-regla')];
      var v = campo.value;
      campo.setCustomValidity('');
      var ahora = regla && regla.ahora ? regla.ahora(v, campo) : '';
      var completo = ahora || (regla ? regla.validar(v, campo) : '') || mensajeNativo(campo);
      campo.setCustomValidity(completo);
      if (ahora) mostrar(campo, ahora);
      else if (campo.__micelTemporal) { /* se esta mostrando el aviso del filtro de caracteres: se deja 2,5 s */ }
      else if (mostrarSiempre || campo.__micelTocado) mostrar(campo, completo);
      else mostrar(campo, '');
      return completo;
    }

    function avisoTemporal(campo, msg) {
      mostrar(campo, msg);
      campo.__micelTemporal = true;
      clearTimeout(campo.__micelTemporizador);
      campo.__micelTemporizador = setTimeout(function () { campo.__micelTemporal = false; revisar(campo, false); }, 2500);
    }

    // Quita los caracteres no permitidos sin mover el cursor al final.
    // Devuelve true si se QUITO algun caracter (pasar a mayusculas no cuenta como error).
    function aplicarFiltro(campo, regla) {
      var valor = campo.value;
      var filtrado = regla.filtrar(valor, campo);
      var quitado = Array.from(filtrado).length < Array.from(valor).length;
      var limpio = regla.transformar ? regla.transformar(filtrado) : filtrado;
      if (limpio === valor) return false;
      var pos = null;
      try { pos = campo.selectionStart; } catch (e) { pos = null; }
      var antes = typeof pos === 'number' ? regla.filtrar(valor.slice(0, pos), campo) : null;
      campo.value = limpio;
      if (antes !== null) { try { campo.setSelectionRange(antes.length, antes.length); } catch (e) { /* email/number no admiten seleccion */ } }
      return quitado;
    }

    function preparar(campo) {
      if (campo.__micelListo || !esCampo(campo)) return;
      campo.__micelListo = true;
      var nombre = campo.getAttribute('data-regla');
      var regla = REGLAS[nombre] || null;

      // Teclas que no tienen sentido en un campo numerico.
      if (campo.type === 'number') {
        campo.addEventListener('keydown', function (e) {
          if (e.ctrlKey || e.metaKey || e.altKey || !e.key || e.key.length !== 1) return;
          if (nombre === 'entero' && /[.,]/.test(e.key)) { e.preventDefault(); avisoTemporal(campo, etq(campo, 'Este campo').replace(/^./, function (m) { return m.toUpperCase(); }) + ' solo admite números enteros (sin puntos ni comas).'); return; }
          if (/[^0-9.,]/.test(e.key)) { e.preventDefault(); avisoTemporal(campo, etq(campo, 'Este campo').replace(/^./, function (m) { return m.toUpperCase(); }) + ' solo admite números (sin letras, espacios ni signos).'); }
        });
        // La rueda del raton no debe cambiar la cantidad sin querer.
        campo.addEventListener('wheel', function () { if (doc.activeElement === campo) campo.blur(); }, { passive: true });
      }

      // Bloqueo de caracteres no permitidos: al escribir, pegar o arrastrar.
      if (regla && regla.filtrar) {
        campo.addEventListener('keydown', function (e) {
          if (e.ctrlKey || e.metaKey || e.altKey || !e.key || e.key.length !== 1 || e.isComposing) return;
          if (regla.filtrar(e.key, campo) === '') { e.preventDefault(); avisoTemporal(campo, regla.avisoFiltro(campo)); }
        });
        campo.addEventListener('input', function (e) {
          if (e.isComposing) return;
          if (aplicarFiltro(campo, regla)) avisoTemporal(campo, regla.avisoFiltro(campo));
        });
        campo.addEventListener('compositionend', function () {
          if (aplicarFiltro(campo, regla)) avisoTemporal(campo, regla.avisoFiltro(campo));
          revisar(campo, false);
        });
      } else if (regla && regla.transformar) {
        campo.addEventListener('input', function () { aplicarFiltro(campo, { filtrar: function (x) { return x; }, transformar: regla.transformar }); });
      }

      campo.addEventListener(campo.tagName === 'SELECT' ? 'change' : 'input', function () { revisar(campo, false); });
      if (campo.tagName !== 'SELECT') campo.addEventListener('change', function () { revisar(campo, false); });
      campo.addEventListener('blur', function () { campo.__micelTocado = true; revisar(campo, true); });

      // Campos relacionados: se revalidan cuando cambia el otro.
      ['data-igual', 'data-desde', 'data-tipo'].forEach(function (attr) {
        var id = campo.getAttribute(attr);
        var otro = id ? doc.getElementById(id) : null;
        if (otro) {
          var ev = otro.tagName === 'SELECT' ? 'change' : 'input';
          otro.addEventListener(ev, function () {
            if (regla && regla.filtrar && regla.filtrarAlCargar) campo.value = regla.filtrar(campo.value, campo);
            revisar(campo, !!campo.__micelTocado);
          });
        }
      });

      // Si otro script cambia min/max/required (p. ej. el stock de la talla elegida), se revisa de nuevo
      // en vez de dejar pegado un aviso viejo ("no puede ser mayor a 0").
      if (root.MutationObserver) {
        new root.MutationObserver(function () { revisar(campo, !!campo.__micelTocado); })
          .observe(campo, { attributes: true, attributeFilter: ['min', 'max', 'required', 'disabled', 'data-tipo'] });
      }

      if (campo.value !== '' && regla && regla.filtrar && regla.filtrarAlCargar) campo.value = regla.filtrar(campo.value, campo); // valor devuelto tras un error
      revisar(campo, false);
    }

    function prepararTodo(contenedor) {
      (contenedor || doc).querySelectorAll('form input, form select, form textarea, [data-regla]').forEach(preparar);
    }
    prepararTodo(doc);

    // Ciudad: se carga la lista de municipios de Colombia, se ofrece como sugerencias al escribir y se
    // vuelve a revisar el campo (el servidor exige lo mismo).
    var camposCiudad = doc.querySelectorAll('input[data-regla="ciudad"]');
    if (camposCiudad.length && CARPETA_JS && !root.MICEL_MUNICIPIOS) {
      var sc = doc.createElement('script');
      sc.src = CARPETA_JS + 'municipios.php?v=1';
      sc.onload = function () {
        if (!root.MICEL_MUNICIPIOS || doc.getElementById('micelMunicipios')) return;
        var lista = doc.createElement('datalist');
        lista.id = 'micelMunicipios';
        root.MICEL_MUNICIPIOS.forEach(function (m) { var o = doc.createElement('option'); o.value = m; lista.appendChild(o); });
        doc.body.appendChild(lista);
        camposCiudad.forEach(function (c) { c.setAttribute('list', 'micelMunicipios'); if (c.value) revisar(c, !!c.__micelTocado); });
      };
      doc.head.appendChild(sc);
    }

    // Antes de enviar: se revisan TODOS los campos del formulario con su valor actual. Sin esto, un
    // valor puesto por codigo (botones +/-, modal de edicion) conservaba el aviso calculado antes.
    function revisarFormulario(form) {
      if (!form || form.noValidate) return true;
      var ok = true;
      Array.prototype.forEach.call(form.elements, function (el) {
        if (!esCampo(el)) return;
        if (!el.__micelListo) preparar(el);
        if (revisar(el, false)) ok = false;
      });
      return ok;
    }

    doc.addEventListener('click', function (e) {
      var b = e.target && e.target.closest ? e.target.closest('button, input[type=submit], input[type=image]') : null;
      if (!b || !b.form) return;
      var tipo = (b.getAttribute('type') || 'submit').toLowerCase();
      if (tipo !== 'submit' && tipo !== 'image') return;
      if (b.formNoValidate) return;
      revisarFormulario(b.form);
    }, true);

    // Respaldo para envios sin clic (requestSubmit, Enter en un formulario sin boton).
    doc.addEventListener('submit', function (e) {
      var form = e.target;
      var b = e.submitter;
      if (b && b.formNoValidate) return;
      if (!revisarFormulario(form)) { e.preventDefault(); e.stopImmediatePropagation(); form.reportValidity(); }
    }, true);

    // Al intentar enviar, el navegador marca los campos invalidos (evento "invalid"). Se cancela la
    // burbuja nativa, se muestra el mensaje en espanol bajo CADA campo y se lleva al primero.
    var primeroEnfocado = false;
    doc.addEventListener('invalid', function (e) {
      var campo = e.target;
      if (!esCampo(campo)) return;
      e.preventDefault();
      if (!campo.__micelListo) preparar(campo);
      campo.__micelTocado = true;
      var msg = campo.validationMessage || revisar(campo, true);
      mostrar(campo, msg);
      if (!primeroEnfocado) {
        primeroEnfocado = true;
        setTimeout(function () { primeroEnfocado = false; }, 0);
        try { campo.scrollIntoView({ block: 'center', behavior: root.matchMedia && root.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); } catch (err) { campo.scrollIntoView(); }
        try { campo.focus({ preventScroll: true }); } catch (err) { campo.focus(); }
      }
    }, true);

    root.MicelValidacion.revisar = function (campo) { if (campo) { if (!campo.__micelListo) preparar(campo); return revisar(campo, !!campo.__micelTocado); } return ''; };
    root.MicelValidacion.avisar = function (campo, msg) { if (campo) avisoTemporal(campo, msg); };
    root.MicelValidacion.preparar = prepararTodo;
  }

  root.MicelValidacion = { REGLAS: REGLAS, mensajeNativo: mensajeNativo };
  if (typeof module !== 'undefined' && module.exports) { module.exports = { REGLAS: REGLAS, mensajeNativo: mensajeNativo }; }
  if (root.document && root.document.querySelectorAll) {
    if (root.document.readyState === 'loading') root.document.addEventListener('DOMContentLoaded', function () { iniciar(root.document); });
    else iniciar(root.document);
  }
})(typeof window !== 'undefined' ? window : globalThis);
