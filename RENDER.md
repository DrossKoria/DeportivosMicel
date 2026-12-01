# Publicar Deportivos MICEL en Render con la base de datos aparte

Render corre la tienda (PHP en Docker, con el `Dockerfile` del proyecto) y la base MySQL vive en otro servicio.
La base puede ser TiDB Cloud (gratis, modo compatibilidad) o MySQL/MariaDB (ver el paso 1). Las claves NO van en un archivo `.env`:
se escriben en el panel de Render como variables de entorno.

## Lo que hay que saber del plan gratis de Render
- **Se duerme** tras 15 minutos sin visitas y tarda cerca de un minuto en despertar. Antes de la exposición, ábranla 2 minutos antes.
- **Borra los archivos nuevos** cada vez que se duerme o se vuelve a publicar: las fotos que suban desde el panel se pierden.
  Las fotos que deben quedarse se ponen en `img/productos/` del repositorio y se suben con Git. Las facturas no importan: se regeneran solas.
- **Bloquea el correo por los puertos 25, 465 y 587.** Por eso el correo va con **Brevo por el puerto 2525** (gratis, 300 correos al día).
- No hay tareas programadas gratis: la cancelación de pagos vencidos funciona igual (la tienda la revisa sola); los respaldos los hace el servicio de la base.

## 1. Base de datos aparte: TiDB Cloud (gratis) o MySQL

La tienda hace su CRUD con **procedimientos almacenados** (ver `docs/MATRIZ_CRUD.md`). Sirven dos tipos de base:

- **TiDB Cloud Starter (gratis).** TiDB no admite procedimientos, así que la tienda lo detecta sola y usa su
  **modo compatibilidad**: ejecuta exactamente el mismo SQL de cada procedimiento desde PHP
  (`modelo/procedimientos_php.php`). Todo funciona igual; el panel del administrador muestra un aviso informativo.
  Para la sustentación, los procedimientos se muestran en XAMPP.
- **MySQL 8 o MariaDB** (Aiven, Railway, hosting con cPanel): ahí se usan los procedimientos de verdad.

### Con TiDB Cloud
1. Crea el clúster **Starter** en tidbcloud.com. Región: la misma que vas a elegir en Render (por ejemplo,
   AWS us-east-1 / N. Virginia con Render Virginia).
2. *Connect* -> anota **host**, **puerto (4000)**, **usuario** (con prefijo, ej. `4Xk9abc.root`) y la **contraseña**.
3. Carga la base (cada archivo crea `deportivos_micel` si no existe y la selecciona solo):
   - con datos de ejemplo: el archivo `deportivos_micel_tidb.sql` que se generó desde tu XAMPP;
   - limpia, para la página real: `sql/produccion_limpia_tidb.sql` (y luego `php herramientas\crear_admin.php`).

   En el *SQL Editor* de TiDB pega y ejecuta el archivo; si es muy largo, desde XAMPP -> *Shell*:
   ```
   mysql -h HOST -P 4000 -u USUARIO -p --default-character-set=utf8mb4 --ssl-ca=C:\xampp\apache\bin\curl-ca-bundle.crt < C:\ruta\al\archivo.sql
   ```
   No uses la exportación normal de phpMyAdmin: agrega el `AUTO_INCREMENT` con `ALTER TABLE ... MODIFY` y
   TiDB lo rechaza (por eso no cargaban los datos). Los archivos `*_tidb.sql` ya vienen corregidos y con
   `AUTO_ID_CACHE=1`, para que los ID (y los números de factura) sigan de 1 en 1.

### Con MySQL 8 o MariaDB
1. Crea el servicio y anota host, puerto, usuario, contraseña y nombre de la base.
2. Exporta tu base de XAMPP **sin** procedimientos (los de XAMPP llevan `DEFINER=root@localhost`) y súbela;
   después sube `sql/2026-12-procedimientos.sql`:
   ```
   cd C:\xampp\mysql\bin
   mysqldump -u root --skip-routines --skip-triggers --skip-add-locks --no-tablespaces --default-character-set=utf8mb4 deportivos_micel > C:\micel_nube.sql
   mysql -h HOST -P PUERTO -u USUARIO -p --default-character-set=utf8mb4 --ssl-ca=C:\xampp\apache\bin\curl-ca-bundle.crt NOMBRE_BASE < C:\micel_nube.sql
   mysql -h HOST -P PUERTO -u USUARIO -p --default-character-set=utf8mb4 --ssl-ca=C:\xampp\apache\bin\curl-ca-bundle.crt NOMBRE_BASE < C:\xampp\htdocs\DeportivosMicel\sql\2026-12-procedimientos.sql
   ```
3. Comprueba: `SHOW PROCEDURE STATUS WHERE Db = 'NOMBRE_BASE';` debe dar 30.

Borra los `.sql` exportados de tu PC cuando termines: tienen datos de clientes.

## 2. Correo con Brevo (gratis, 300 correos al día)
Render gratis bloquea los puertos de correo 25, 465 y 587; Brevo también atiende por el **2525**, que sí pasa.

1. Crea la cuenta en brevo.com.
2. **Remitente:** *Remitentes, dominios e IPs dedicadas* -> *Remitentes* -> agrega el correo de la tienda y confírmalo
   con el código que te llega. Ese correo va en `SMTP_FROM`.
   - Si es un @gmail.com, Brevo lo cambia al enviar por una dirección @brevosend.com (Gmail no deja que otros envíen
     a su nombre). Los correos llegan igual y, como la tienda pone `SMTP_FROM` como "responder a", las respuestas
     de los clientes llegan a ese Gmail. Cuando tengan dominio propio, verifiquen el dominio en Brevo y usen un
     correo de ese dominio (ej. ventas@deportivosmicel.com).
3. **Clave SMTP:** *SMTP & API* -> pestaña **SMTP** -> *Generar una nueva clave SMTP*. Anota:
   - **Servidor** `smtp-relay.brevo.com` -> `SMTP_HOST` (no va en SMTP_USER);
   - **Login** (se ve como `9a1b2c001@smtp-brevo.com`) -> `SMTP_USER`;
   - **Clave SMTP** (empieza por `xsmtpsib-`) -> `SMTP_PASS`. Una *API key* (`xkeysib-`) NO sirve aquí.
4. **IPs autorizadas:** en *Seguridad* -> *IPs autorizadas*, desactiva el bloqueo de IPs desconocidas. Render cambia
   de IP y, si está activo, Brevo responde `525 Unauthorized IP address`.
5. Ya en Render: panel -> *Configuración* -> **Probar conexión del correo**. Si falla, la tienda explica el motivo
   (login, clave, IP bloqueada, remitente o puerto) y si cambiar la clave sirve o no.

## 3. Render
1. Sube el proyecto a GitHub (el `.gitignore` ya deja fuera el `.env` y los datos privados).
2. render.com -> *New* -> *Web Service* -> elige el repositorio. Render detecta el `Dockerfile`.
3. **Region:** la más cercana a la base de datos: si están lejos, cada página tarda más.
4. **Instance type:** Free.
5. **Environment Variables** (botón *Add from .env* o una por una):

| Variable | Valor |
|---|---|
| `APP_ENV` | `local` mientras usen la pasarela simulada; `production` cuando tengan Wompi |
| `APP_URL` | `https://TU-SERVICIO.onrender.com` (o tu dominio), sin `/` al final |
| `DB_HOST` | el host de la base |
| `DB_PORT` | `4000` en TiDB; el que te den en MySQL |
| `DB_USER` | el usuario de la base |
| `DB_PASS` | la contraseña de la base |
| `DB_NAME` | `deportivos_micel` |
| `DB_SSL` | `true` (bases en la nube) |
| `DB_SSL_CA` | solo si el servicio te dio un `ca.pem`: `/var/www/html/config/ca.pem` |
| `PASARELA_ACTIVA` | `simulada` (luego `wompi`) |
| `SIMULADA_SECRET` | una cadena larga inventada (40+ caracteres) |
| `SMTP_HOST` | `smtp-relay.brevo.com` |
| `SMTP_PORT` | `2525` |
| `SMTP_USER` | el login SMTP de Brevo |
| `SMTP_PASS` | la SMTP key de Brevo |
| `SMTP_FROM` | el correo de la tienda verificado en Brevo |

6. *Create Web Service*. La primera publicación tarda unos minutos. Cuando diga **Live**, abre la URL.

## 4. Después de publicar
- Entra al panel y **cambia la contraseña del administrador y del personal** si usaron la base de ejemplo.
- *Configuración -> Probar conexión del correo* debe decir que la conexión es correcta.
- Llena `config/legal.php` con los datos del cliente, súbelo a GitHub y Render vuelve a publicar solo.
- Con Wompi: cambia `APP_ENV=production`, `PASARELA_ACTIVA=wompi`, agrega `WOMPI_API`, `WOMPI_PUBLIC_KEY`,
  `WOMPI_INTEGRITY_SECRET`, `WOMPI_EVENTS_SECRET`, y en Wompi la URL de eventos `https://TU-URL/webhooks/wompi.php`.
- Dominio propio (opcional): Render -> *Settings* -> *Custom Domains*; el SSL lo pone Render.
