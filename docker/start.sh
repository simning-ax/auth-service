#!/bin/sh
set -e

# Registrera containerns starttid
export CONTAINER_STARTED_AT="$(date -u +%Y-%m-%dT%H:%M:%SZ)"

# Gör starttiden tillgänglig för PHP-FPM
echo "env[CONTAINER_STARTED_AT] = $CONTAINER_STARTED_AT" \
    >> /usr/local/etc/php-fpm.d/www.conf

echo "CONTAINER_STARTED_AT = $CONTAINER_STARTED_AT"

# Ser till att app.log är skrivbar i containern
echo "Sätter rättigheter på log-filen"
mkdir -p /var/www/logs
touch /var/www/logs/app.log
chmod -R 775 /var/www/logs
chown -R www-data:www-data /var/www/logs

echo "[INIT] Running migrations..."
/migrate.sh

echo "[INIT] Starting app..."

php-fpm -D

exec nginx -g "daemon off;"

