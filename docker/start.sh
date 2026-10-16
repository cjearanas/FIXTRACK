#!/bin/sh
# Runs every time the service starts on Render.
set -e
cd /var/www/html

# Render tells us which port to listen on
PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Better to set APP_KEY in Render's Environment tab; if it is missing we make one for this run
if [ -z "$APP_KEY" ]; then
  export APP_KEY="$(php artisan key:generate --show)"
fi

mkdir -p public/uploads storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite

php artisan package:discover --ansi
php artisan migrate --force
php artisan db:seed --force        # the starter accounts (the free plan starts with an empty database every time)

chown -R www-data:www-data storage bootstrap/cache database public/uploads
exec apache2-foreground
