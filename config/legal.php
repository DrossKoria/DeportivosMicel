<?php
// config/legal.php
// Datos del RESPONSABLE del tratamiento de datos y del vendedor, en un solo lugar. Los usan la
// Politica de Tratamiento de Datos (cliente/privacidad.php), los Terminos y Condiciones
// (cliente/terminos.php), el pie de pagina y el canal PQRS.
//
// IMPORTANTE: antes de publicar la tienda, completa los datos marcados con [COMPLETAR].
// La Ley 1581 de 2012 y el Estatuto del Consumidor (Ley 1480 de 2011, art. 50) exigen que el
// comprador pueda identificar al vendedor: nombre o razon social, NIT/cedula, direccion,
// telefono y correo.

const LEGAL_RESPONSABLE = 'Juanita Millán Celis (Deportivos MICEL)';
const LEGAL_IDENTIFICACION = 'NIT 51669309-8';
const LEGAL_DIRECCION = 'Cl. 64 #23-28, Bogotá D.C., Colombia';
const LEGAL_CORREO = 'cristianrom2003@gmail.com';
const LEGAL_TELEFONO = '+57 310 5561242';  // tambien es el numero de WhatsApp de la tienda, facturas y reportes

// Redes sociales: se muestran en el pie de pagina y en Soporte SOLO si las llenas (antes enlazaban a cuentas
// inventadas). Ej.: 'https://instagram.com/tu_cuenta'
const LEGAL_INSTAGRAM = 'https://www.instagram.com/deportivosmicel/';
const LEGAL_FACEBOOK = 'https://www.facebook.com/miceldeportes/?locale=es_LA';


// Version vigente de los documentos. Si cambias la Politica o los Terminos, cambia la version y la
// fecha: la version queda guardada con la autorizacion de cada cliente (usuarios.POLITICA_VERSION).
const LEGAL_VERSION = '2026-10';
const LEGAL_VIGENCIA = '23 de octubre de 2026';

// Plazos de respuesta que se le informan al cliente (dias habiles).
const LEGAL_DIAS_CONSULTA_DATOS = 10;  // Ley 1581, art. 14
const LEGAL_DIAS_RECLAMO = 15;         // Ley 1581, art. 15 y quejas de consumo
