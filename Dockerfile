# Dockerfile - Deportivos MICEL en Render (o cualquier servicio que corra contenedores).
# PHP 8.3 + Apache. La base de datos va APARTE (TiDB Cloud, Aiven, etc.): sus datos y las demás claves
# se ponen como variables de entorno en el panel de Render (ver RENDER.md), no en un archivo .env.

FROM php:8.3-apache

# Extensiones que usa la tienda: mysqli (base), gd con JPEG/WebP (fotos), zip (reportes Excel).
# mariadb-client trae mysqldump para cron/respaldar_bd.php; ca-certificates verifica el TLS de la base.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
        libzip-dev mariadb-client ca-certificates \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" mysqli gd zip \
 && rm -rf /var/lib/apt/lists/*

# Apache: lee los .htaccess del proyecto (bloqueos de carpetas, cabeceras) y escucha en el puerto que da Render.
RUN a2enmod rewrite headers expires \
 && sed -ri 's#AllowOverride None#AllowOverride All#g' /etc/apache2/apache2.conf \
 && sed -ri 's#^Listen 80$#Listen ${PORT}#' /etc/apache2/ports.conf \
 && sed -ri 's#<VirtualHost \*:80>#<VirtualHost *:${PORT}>#' /etc/apache2/sites-available/000-default.conf \
 && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/zz-micel.conf \
 && a2enconf zz-micel

# PHP de producción: sin errores en pantalla, hora de Colombia, fotos de hasta 8 MB.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'date.timezone=America/Bogota\nexpose_php=Off\nupload_max_filesize=8M\npost_max_size=12M\nmemory_limit=256M\n' \
        > "$PHP_INI_DIR/conf.d/micel.ini"

ENV PORT=10000
EXPOSE 10000

COPY . /var/www/html/
RUN rm -rf /var/www/html/tests /var/www/html/herramientas /var/www/html/.git \
 && mkdir -p /var/www/html/storage/facturas /var/www/html/storage/logs /var/www/html/storage/respaldos \
 && chown -R www-data:www-data /var/www/html/img/productos /var/www/html/img/temporadas /var/www/html/storage /var/www/html/cron
