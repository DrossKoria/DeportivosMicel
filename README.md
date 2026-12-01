# Deportivos MICEL · Guía de instalación

Tienda en línea de ropa deportiva con panel administrativo. PHP + MySQL/MariaDB, pensada para correr en XAMPP.
La pasarela de pagos tiene su propia guía: `README_PASARELA.md`.

## 1. Requisitos

- XAMPP con **PHP 8.1 o más reciente** y MySQL/MariaDB (el de XAMPP sirve).
- Extensiones de PHP activas en `php.ini`: `mysqli`, `gd`, `mbstring`, `openssl`, `zip` (XAMPP las trae).
  Para correr `tests\panel_test.php` también hace falta `curl`.
- Un navegador actual: Chrome, Edge, Firefox o Safari.
- Las librerías de PHP (PHPMailer, FPDF) ya vienen en la carpeta `vendor/`; no hace falta Composer.

## 2. Instalar

1. Copia la carpeta `DeportivosMicel` dentro de `C:\xampp\htdocs\`.
2. Abre el panel de XAMPP y enciende **Apache** y **MySQL**.
3. Entra a `http://localhost/phpmyadmin`, crea la base de datos `deportivos_micel` (cotejamiento `utf8mb4_general_ci`)
   y en la pestaña **Importar** sube, en este orden:
   1. `sql/deportivos_micel.sql` (tablas y datos de ejemplo).
   2. `sql/2026-10-vistas-detalle.sql` (fotos de detalle de los productos).
   La tabla de auditoría (`sql/2026-11-auditoria.sql`) se crea sola; no hace falta importarla.
4. Copia `.env.example` como `.env` (en la misma carpeta de `index.php`) y completa:
   - `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`: los de tu MySQL. En XAMPP normalmente `127.0.0.1`, `3306`, `root` y clave vacía.
   - `APP_URL`: `http://localhost/DeportivosMicel`.
   - `SMTP_USER` y `SMTP_PASS`: el correo de Gmail que envía las notificaciones y su **contraseña de aplicación**
     (se crea en https://myaccount.google.com/apppasswords; no es la clave normal de la cuenta).
5. Abre `http://localhost/DeportivosMicel/login.php`.

**Primer administrador:** regístrate en `register.php` como cliente y luego, en phpMyAdmin, cambia en la tabla
`usuarios` el campo `ID_ROL` de tu cuenta a `2` (administrador).

## 3. Tareas programadas (Programador de tareas de Windows)

Crea dos tareas que ejecuten `C:\xampp\php\php.exe` con estos argumentos:

| Tarea | Argumento | Frecuencia |
| --- | --- | --- |
| Cancelar pagos vencidos (más de 5 días pendientes) | `C:\xampp\htdocs\DeportivosMicel\cron\cancelar_pagos_vencidos.php` | Cada hora |
| Copia de seguridad de la base de datos | `C:\xampp\htdocs\DeportivosMicel\cron\respaldar_bd.php` | Una vez al día |

Las tareas de usuario normal no necesitan permisos de administrador del equipo.

## 4. Copias de seguridad

- Cada respaldo queda en `storage/respaldos/` como `deportivos_micel_AAAA-MM-DD_HHMMSS.sql.gz`. Esa carpeta está
  bloqueada para el navegador. Se guardan los últimos 7 (`RESPALDOS_A_CONSERVAR` en `.env`).
- Para tener una copia fuera del equipo, pon en `.env` una carpeta sincronizada con la nube o una USB:
  `RESPALDO_COPIA_DIR=C:\Users\TuUsuario\OneDrive\RespaldosMICEL`.
- Hacer uno a mano: `C:\xampp\php\php.exe cron\respaldar_bd.php` desde la carpeta del proyecto.
- **Restaurar:** descomprime el `.sql.gz` con 7-Zip y en phpMyAdmin, sobre la base `deportivos_micel`, usa **Importar**.

## 5. Pruebas automáticas

Desde la carpeta del proyecto (con XAMPP encendido):

| Comando | Qué prueba |
| --- | --- |
| `C:\xampp\php\php.exe tests\validaciones_test.php` | Las reglas de validación del servidor |
| `node tests\validacion_js_test.js` | Las mismas reglas en el navegador (necesita Node.js) |
| `C:\xampp\php\php.exe tests\pagos_test.php` | Pagos, avisos de la pasarela y devoluciones de stock (usa una base aparte) |
| `C:\xampp\php\php.exe tests\correo_test.php` | El envío de correos |
| `C:\xampp\php\php.exe tests\panel_test.php http://localhost/DeportivosMicel` | Productos, usuarios, inventario, catálogo, pagos, ofertas, diseño de temporada, auditoría, permisos (guías y facturas ajenas) y bloqueo de inicio de sesión, por HTTP. Crea sus propios datos y los borra al final |
| `node tests\carga_test.js http://localhost/DeportivosMicel` | Rendimiento con 10 y 50 usuarios a la vez |

## 6. Ofertas y diseño de temporada (solo administrador)

- **Ofertas** (menú *Catálogo → Ofertas*): elige uno o varios productos, el descuento (5 a 90 %) y las fechas de
  inicio y fin. La tienda muestra el precio normal tachado, el nuevo precio y la insignia `-20 %`, y el carrito y el
  pago cobran ese precio solo mientras la oferta esté vigente. Al terminar, el producto vuelve solo a su precio normal.
  Si un cliente tenía el producto en el carrito cuando la oferta terminó, al pagar se le avisa el nuevo precio.
- **Diseño de temporada** (menú *Catálogo → Diseño de temporada*): Black Friday, Halloween, Navidad, Amor y Amistad,
  Día de la Madre y Día del Padre. Cambia los colores de la tienda, el banner de inicio y pone una barra con un
  mensaje arriba. Modo *Automático por fecha* (por defecto), *Siempre la que elija* o *Apagado*. El botón
  **Vista previa** abre la tienda con ese diseño solo en esa pestaña.
  Cada temporada puede llevar una **foto del banner** (JPG, PNG o WebP horizontal, mínimo 800 × 400 px, hasta 5 MB) que se
  sube en esa misma página; sin foto, el banner muestra la **ilustración animada** de la temporada (dibujo propio del
  proyecto en `cliente/includes/escenas/`: fantasma y calabazas, muñeco de nieve, letrero de neón, globos de corazón,
  flores y mariposas, estadio con balón) y un collage con las fotos reales de los productos en oferta. Cada temporada
  tiene también su tipografía (fuentes libres en `css/fonts/temporadas/`).
  Las animaciones (nieve, confeti, corazones...) se apagan solas si el equipo tiene activado "reducir movimiento".
- Las tablas `ofertas` y `ajustes_tienda` se crean solas (también vienen en `sql/2026-11-ofertas-temporadas.sql`).
- **Envío gratis** (menú *Ofertas y envío*, tarjeta "Envío gratis"): el envío es gratis cuando los productos del pedido
  suman el valor que se escriba (por defecto $100.000); si no llegan, se cobra el costo indicado (por defecto $12.000).
  Con 0 el envío es gratis siempre. En el carrito una barra se llena hasta ese valor; el costo se suma al total del
  pedido, sale en la factura y queda guardado por pedido (`pedidos_envio`), así un cambio no altera compras viejas.
  Los Términos y Condiciones muestran siempre la regla vigente.
- **Logos de pagos y redes:** van en `img/marcas/` (ver `img/marcas/LEEME.txt`). Ya vienen WhatsApp, Instagram, Facebook,
  Visa y Mastercard. Los de **Nequi, Daviplata, PSE y Bre-B** también están (los entregó el equipo). Para cambiar uno, reemplace el
  archivo con el mismo nombre.

## 7. Revisión en navegadores

Antes de una entrega, recorre en **Chrome, Edge, Firefox y un celular** (Safari en iPhone si hay uno a la mano):
registro e inicio de sesión, catálogo y ficha de producto, carrito y pago simulado, rastreo, reseñas, PQRS, y en el
panel: productos, pedidos, pagos y reportes. Anota cualquier diferencia de diseño o error.

## 8. Seguridad, en corto

- Contraseñas cifradas con bcrypt; consultas preparadas; token CSRF en todos los formularios.
- La sesión se cierra a los 15 minutos sin actividad; la cuenta se bloquea 15 minutos tras 5 intentos fallidos,
  también si llegan muchos intentos al mismo tiempo. PHP y la base usan la hora de Colombia (`modelo/zona_horaria.php`),
  aunque el `php.ini` de XAMPP diga `Europe/Berlin`.
- Un cliente solo ve sus propios envíos en Rastreo; la factura solo existe cuando el pago está aprobado.
- "Olvidé mi contraseña" manda máximo 3 correos por cuenta cada hora; las PQRS, máximo 3 por correo cada hora
  (y 20 por hora sin iniciar sesión). Así nadie gasta el cupo diario de correos de Gmail.
- Las carpetas `vista/`, `controlador/`, `modelo/`, `config/` y `cliente/includes/` no se pueden abrir desde el navegador.
- Los enlaces para recuperar la contraseña se guardan cifrados (SHA-256) y vencen a los 30 minutos.
- Fuera de `localhost` el sitio obliga a usar HTTPS.
- Encabezado `Content-Security-Policy` (en `config/seguridad.php`): la página solo carga scripts, estilos y marcos
  del propio sitio y de Wompi, no permite plugins y no puede mostrarse dentro de un iframe de otro sitio.
- Todo cambio del personal en productos, usuarios, pagos, catálogo, envíos, reseñas y PQRS queda en **Auditoría**
  (menú del panel, solo administradores).

## 9. Antes de entregar o compartir el proyecto

El zip **nunca** debe llevar `.env` (clave del correo y llaves de pago), `storage/facturas`, `storage/logs` ni
`storage/respaldos` (datos de clientes y copias de la base). Para armarlo limpio:

```
powershell -ExecutionPolicy Bypass -File herramientas\empaquetar_entrega.ps1
```

Deja `DeportivosMicel_entrega_AAAA-MM-DD.zip` en el Escritorio, sin esos archivos.

Datos del vendedor: escribe el NIT (o cédula) y la dirección física en `config/legal.php`. Mientras falten, la
tienda no los muestra y el Panel Principal le avisa al administrador.

## 10. Publicar en internet

Todo el paso a paso (SSL, base limpia `sql/produccion_limpia.sql`, primer administrador con
`php herramientas\crear_admin.php`, `.env` de producción desde `.env.produccion.example`, cron, Wompi y la
prueba final) está en **PUBLICAR.md**.

## 11. Publicar en Render (base de datos aparte)

Con el `Dockerfile` del proyecto, la base en TiDB Cloud o en un MySQL de la nube (`DB_SSL=true`) y las claves como
variables de entorno. Paso a paso, límites del plan gratis y correo con Brevo en **RENDER.md**.

## 12. Procedimientos almacenados (Matriz CRUD)

El CRUD de usuarios, productos, categorías, marcas, pedidos/envíos y PQRS se hace con 30 procedimientos almacenados
(`sql/2026-12-procedimientos.sql`), llamados desde PHP con `db_llamar()` (`modelo/procedimientos.php`). La matriz
completa está en **docs/MATRIZ_CRUD.md**. En una base existente: importa ese archivo en phpMyAdmin.
Prueba: `php tests/procedimientos_test.php`. En bases sin procedimientos (TiDB Cloud) la tienda usa sola el modo
compatibilidad (`modelo/procedimientos_php.php`): el mismo SQL ejecutado desde PHP.
