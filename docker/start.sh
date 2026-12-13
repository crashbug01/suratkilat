#!/bin/sh
set -e

# Port dari platform (Vercel/Render) lewat variabel PORT
PORT="${PORT:-10000}"
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-}}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Default dimatikan: jalankan migrasi manual, bukan saat startup serverless.
# Set RUN_MIGRATIONS=true hanya jika memang dibutuhkan (mis. di Render).
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force || echo "WARN: migrate gagal, lanjut start"
    php artisan db:seed --force  || echo "WARN: seed gagal, lanjut start"
fi

# Optimasi bersifat opsional, jangan sampai menggagalkan startup
php artisan config:cache || true
php artisan route:cache  || true
php artisan view:cache   || true
php artisan pages:flush  || true

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# Apache harus selalu sampai dijalankan, di foreground
exec apache2-foreground
