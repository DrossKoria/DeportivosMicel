# Publicar Deportivos MICEL en un hosting (página real)

> ¿Van a usar Render con la base de datos aparte? Sigan **RENDER.md** en vez de esta guía.

Lista en orden. No saltes el paso 1: sin SSL la tienda manda todo a `https://` y la página no abre.

## 0. Lo que necesitas tener ANTES

| Qué | Para qué | Quién lo da |
|---|---|---|
| Dominio (ej. deportivosmicel.com) | La dirección de la tienda | Registrador / el mismo hosting |
| Hosting con **PHP 8.1 o superior**, **MySQL/MariaDB**, Apache o LiteSpeed (lee `.htaccess`) | Correr la tienda | cPanel, Hostinger, etc. |
| Certificado **SSL activo** (https) | Obligatorio: la tienda fuerza https fuera de localhost | Casi todos los hosting lo dan gratis (Let's Encrypt / AutoSSL) |
| NIT o C.C. del responsable y **dirección física** | Términos, privacidad y pie de página (ley 1581 y Estatuto del Consumidor) | Ustedes |
| Correo que envía (Gmail con contraseña de aplicación, o un buzón del hosting) | Registro, recuperar contraseña, facturas | Ustedes |
| Cuenta de comercio **Wompi en producción** (opcional el primer día) | Nequi, Daviplata, PSE, Bre-B | Wompi (la verificación puede tardar varios días) |

Sin Wompi la tienda funciona: solo ofrece **Efectivo (contra entrega)** y el panel muestra un aviso.

Extensiones de PHP que deben estar activas (en cPanel: *Seleccionar versión de PHP*): `mysqli`, `mbstring`, `gd`, `openssl`, `fileinfo`, `curl`, `zlib`.

## 1. SSL primero
En el panel del hosting activa SSL para el dominio y abre `https://tudominio.com` hasta ver el candado. Recién ahí sigue.

## 2. Base de datos
1. Panel del hosting -> *Bases de datos MySQL*: crea una base y un usuario con **todos los privilegios** sobre ella. Anota nombre, usuario y clave.
2. phpMyAdmin -> esa base -> *Importar* -> `sql/produccion_limpia.sql`.
   Trae la estructura y el catálogo (13 productos), **sin usuarios ni pedidos de prueba**.
   Si en tu XAMPP agregaste productos propios, en cambio: copia tu base (phpMyAdmin -> Operaciones -> Copiar), corre `sql/limpiar_para_produccion.sql` sobre la COPIA, expórtala e impórtala en el hosting.
3. Primer administrador: en tu PC, XAMPP -> *Shell*:
   ```
   cd C:\xampp\htdocs\DeportivosMicel
   php herramientas\crear_admin.php
   ```
   Responde las preguntas y pega en phpMyAdmin del hosting (pestaña SQL) lo que imprime. Tu contraseña no viaja: solo su hash.

### 2b. Si van a publicar con la base de EJEMPLO (para explicar) y limpiarla después
1. En tu XAMPP: phpMyAdmin -> `deportivos_micel` -> *Exportar* -> Rápido -> SQL -> Continuar.
2. En el hosting: phpMyAdmin -> su base -> *Importar* -> ese archivo (no hace falta `crear_admin.php`).
3. **Apenas suban, cambien las contraseñas** del administrador (Configuración -> Seguridad y Acceso) y de cada cuenta del
   personal (Usuarios -> editar). Las de ejemplo son conocidas y la página es pública: cualquiera podría entrar al panel.
4. Cuando terminen la exposición, limpien: exporten una copia, corran `sql/limpiar_para_produccion.sql` sobre
   la base del hosting (borra usuarios, pedidos, pagos...) y creen el administrador con `crear_admin.php`
   (o importen `sql/produccion_limpia.sql` en una base vacía).

## 3. Subir los archivos
Sube TODO el contenido de la carpeta del proyecto a `public_html` (o a la carpeta del dominio), **menos**:
- `.git/`, `node_modules/`, `tests/`, `herramientas/` (solo se usan en tu PC)
- tu `.env` de XAMPP (el del hosting es otro, paso 4)
- lo que haya dentro de `storage/facturas`, `storage/respaldos`, `storage/logs` (deja las carpetas y su `.htaccess`)

Permisos de escritura (755 en carpetas; el hosting suele dejarlo así): `img/productos`, `img/temporadas`, `storage/` y sus subcarpetas.

## 4. El archivo .env del hosting
Copia `.env.produccion.example` como `.env` en la misma carpeta de `index.php` y llena cada valor:
`APP_ENV=production`, `APP_URL=https://tudominio.com`, `DB_*` del paso 2, `SMTP_*`, y las llaves de Wompi cuando las tengas.
Guárdalo en **UTF-8** (no Unicode/UTF-16).

## 5. Datos legales
Edita `config/legal.php` en el hosting: reemplaza cada `[COMPLETAR]` (NIT/C.C. y dirección) y cambia `LEGAL_TELEFONO` (`+57 300 123 4567` es de ejemplo y es el número del botón de WhatsApp) y `LEGAL_CORREO` por un correo que de verdad revisen. Si tienen Instagram o Facebook, ponlos en `LEGAL_INSTAGRAM` / `LEGAL_FACEBOOK`.
Si la tienda no tiene NIT de empresa (lo normal en un negocio de persona natural), el responsable es el dueño con su cédula:
```php
const LEGAL_RESPONSABLE = 'Nombre Completo del Dueño (Deportivos MICEL)';
const LEGAL_IDENTIFICACION = 'C.C. 1012345678';
```
Si el dueño saca el RUT, su NIT es su misma cédula con un dígito de verificación (ej. `NIT 1012345678-5`).
Mientras falten, el panel avisa y el pie de página no los muestra.

## 6. Tareas programadas (cPanel -> Trabajos de cron)
```
# Respaldo diario de la base a las 2:00 a. m.
0 2 * * *  php /home/USUARIO/public_html/cron/respaldar_bd.php
# Cancelar pagos pendientes vencidos (5 días), cada hora
0 * * * *  php /home/USUARIO/public_html/cron/cancelar_pagos_vencidos.php
```
Cambia `USUARIO` por el de tu hosting (sale en la ruta de *Administrador de archivos*). El respaldo necesita `mysqldump` y la función `proc_open`; si el hosting no los permite, usa las copias automáticas del propio hosting.
Descarga un respaldo a tu PC o Drive al menos una vez por semana: si el servidor falla, los respaldos de `storage/respaldos` se pierden con él.

## 7. Wompi (cuando aprueben la cuenta)
1. comercios.wompi.co -> modo **Producción** -> *Desarrolladores*: copia la llave pública, el secreto de integridad y el de eventos al `.env`, y `WOMPI_API=https://production.wompi.co/v1`.
2. En la misma pantalla, *URL de eventos*: `https://tudominio.com/webhooks/wompi.php`.
3. Haz una compra real pequeña con Nequi y revisa en el panel que el pago quede **Aprobado** y llegue la factura.

## 7b. Mientras no haya Wompi: pasarela simulada (solo para demostrar)
En el `.env` del hosting:
```
APP_ENV=local
PASARELA_ACTIVA=simulada
SIMULADA_SECRET=una-cadena-larga-y-aleatoria-de-40-o-mas-caracteres
```
`APP_ENV=local` solo habilita la pasarela simulada; el https, las cookies seguras y lo demás siguen igual
(dependen del dominio, no de esta variable).
**Cuidado:** con la simulada cualquier visitante puede "pagar" sin dinero real y el pedido queda Aprobado con
factura. No despachen ningún pedido pagado así. Apenas Wompi apruebe, vuelvan a `APP_ENV=production`,
`PASARELA_ACTIVA=wompi` y las llaves reales.

## 8. Prueba final (15 minutos)
- [ ] `http://tudominio.com` redirige a `https://` y se ve el candado.
- [ ] `https://tudominio.com/.env` y `https://tudominio.com/sql/produccion_limpia.sql` dan **403 Prohibido**.
- [ ] Registrarse con un correo real: llega el correo de bienvenida.
- [ ] "¿Olvidaste tu contraseña?": llega el enlace y abre con `https://tudominio.com/...`.
- [ ] Comprar con Efectivo: el pedido aparece en el panel; pasarlo a Despacho y En Ruta; aprobar el pago en *Pagos*; marcar Entregado; llega la factura.
- [ ] Panel -> Configuración -> *Probar conexión del correo* dice "Conexión e inicio de sesión correctos".
- [ ] El panel ya no muestra avisos de datos legales pendientes.
- [ ] Subir una foto de producto desde el panel (prueba los permisos de `img/productos`).

## Reglas del negocio que conviene saber
- Un envío pagado por pasarela no sale (Despacho) sin pago **Aprobado**.
- **Efectivo es contra entrega**: puede salir con el pago pendiente, pero para marcarlo **Entregado** primero se aprueba el pago en *Pagos y Comprobantes* (confirmar que se recibió el dinero). El vencimiento de 5 días no cancela un pedido en efectivo que ya va en camino.
