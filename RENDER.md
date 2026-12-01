# Publicar Deportivos MICEL en Render con la base de datos aparte

Render corre la tienda (PHP en Docker, con el `Dockerfile` del proyecto) y la base MySQL vive en otro servicio.
La base debe ser MySQL 8 o MariaDB con procedimientos almacenados (ver el paso 1). Las claves NO van en un archivo `.env`:
se escriben en el panel de Render como variables de entorno.

## Lo que hay que saber del plan gratis de Render
- **Se duerme** tras 15 minutos sin visitas y tarda cerca de un minuto en despertar. Antes de la exposición, ábranla 2 minutos antes.
- **Borra los archivos nuevos** cada vez que se duerme o se vuelve a publicar: las fotos que suban desde el panel se pierden.
  Las fotos que deben quedarse se ponen en `img/productos/` del repositorio y se suben con Git. Las facturas no importan: se regeneran solas.
- **Bloquea el correo por los puertos 25, 465 y 587.** Por eso el correo va con **Brevo por el puerto 2525** (gratis, 300 correos al día).
- No hay tareas programadas gratis: la cancelación de pagos vencidos funciona igual (la tienda la revisa sola); los respaldos los hace el servicio de la base.

## 1. Base de datos MySQL aparte (con procedimientos almacenados)
La tienda hace su CRUD con **procedimientos almacenados** (ver `docs/MATRIZ_CRUD.md`), así que la base debe ser
**MySQL 8 o MariaDB** y permitir crear procedimientos. **TiDB Cloud NO sirve: no admite procedimientos.**
Opciones: Aiven for MySQL (plan Developer), Railway (MySQL), o el MySQL de un hosting con cPanel que permita
conexiones remotas. Elige la región más cercana a la de Render (por ejemplo, ambas en Virginia / us-east).

1. Crea el servicio MySQL y anota **host**, **puerto**, **usuario**, **contraseña** y el nombre de la base
   (créala como `deportivos_micel` si te deja elegir; si no, usa el nombre que te den en `DB_NAME`).
2. Exporta tu base de XAMPP **sin** los procedimientos (los de tu XAMPP llevan `DEFINER=root@localhost`, y las
   bases en la nube rechazan ese usuario). En XAMPP -> *Shell*:
   ```
   cd C:\xampp\mysql\bin
   mysqldump -u root --skip-routines --skip-triggers --skip-add-locks --no-tablespaces --default-character-set=utf8mb4 deportivos_micel > C:\micel_nube.sql
   ```
   (Para la base limpia usa en cambio `sql/produccion_limpia.sql`, que ya trae los procedimientos sin DEFINER.)
3. Súbela y después súbele los procedimientos, desde el mismo Shell (cada comando pide la contraseña):
   ```
   mysql -h HOST -P PUERTO -u USUARIO -p --default-character-set=utf8mb4 --ssl-ca=C:\xampp\apache\bin\curl-ca-bundle.crt NOMBRE_BASE < C:\micel_nube.sql
   mysql -h HOST -P PUERTO -u USUARIO -p --default-character-set=utf8mb4 --ssl-ca=C:\xampp\apache\bin\curl-ca-bundle.crt NOMBRE_BASE < C:\xampp\htdocs\DeportivosMicel\sql\2026-12-procedimientos.sql
   ```
   También sirve DBeaver o MySQL Workbench (con SSL activado): primero un archivo, después el otro. Si el servicio
   te da su propio certificado (`ca.pem`), úsalo en `--ssl-ca` y guárdalo como `config/ca.pem` en el repositorio
   (no es secreto) para poner `DB_SSL_CA=/var/www/html/config/ca.pem` en Render.
4. Comprueba que estén los 30 procedimientos: `SHOW PROCEDURE STATUS WHERE Db = 'NOMBRE_BASE';`
   El panel del administrador también avisa si faltan.
5. Borra `C:\micel_nube.sql` cuando termines: tiene datos de clientes.

## 2. Correo con Brevo (gratis)
1. Crea la cuenta en brevo.com y verifica el correo remitente de la tienda (*Senders*).
2. *SMTP & API* -> pestaña SMTP: anota el **login** (ej. `9a1b2c001@smtp-brevo.com`) y genera una **SMTP key**.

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
| `DB_PORT` | el puerto que te den (3306 u otro) |
| `DB_USER` | el usuario de la base |
| `DB_PASS` | la contraseña de la base |
| `DB_NAME` | el nombre de la base |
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
