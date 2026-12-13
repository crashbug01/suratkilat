#!/bin/sh
set -e

# Render memberi nomor port lewat variabel PORT
PORT="${PORT:-10000}"
# Pakai URL bawaan Render bila APP_URL tidak diisi
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Siapkan database (aman dijalankan berulang)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan pages:flush

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
