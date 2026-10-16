# FixTrack on Render (or any Docker host): PHP 8.3 + Apache, SQLite database
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libzip-dev libsqlite3-dev \
 && docker-php-ext-install zip pdo_sqlite \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

# Apache serves the "public" folder
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Photos and videos up to 50 MB each
RUN { echo "upload_max_filesize=50M"; echo "post_max_size=120M"; echo "memory_limit=256M"; echo "max_file_uploads=20"; } \
    > /usr/local/etc/php/conf.d/fixtrack.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist

COPY . .
RUN composer dump-autoload --no-dev --optimize --no-interaction --no-scripts \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/uploads \
 && sed -i 's/\r$//' docker/start.sh \
 && chmod +x docker/start.sh \
 && chown -R www-data:www-data storage bootstrap/cache database public/uploads

# Settings (Render's Environment tab can override any of these)
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/database/database.sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync

EXPOSE 10000
CMD ["docker/start.sh"]
