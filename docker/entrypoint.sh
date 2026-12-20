#!/bin/sh
set -e

#echo "[INIT] Waiting for DB..."
#
#until mysql -h"$DB_HOST" -u"$DB_USER" -p"$DB_PASSWORD" -e "SELECT 1" >/dev/null 2>&1; do
#  sleep 1
#done

#echo "[INIT] DB ready"
if [ ! -f /var/www/.env ]; then
    echo "[INIT] Creating .env from .env.example"
    cp /var/www/.env.example /var/www/.env
fi

# Ser till att app.log är skrivbar i containern
echo "Sätter rättigheter på log-filen"
mkdir -p /var/www/logs
touch /var/www/logs/app.log
chmod -R 775 /var/www/logs
chown -R www-data:www-data /var/www/logs

echo "[INIT] Running migrations..."
/migrate.sh

echo "[INIT] Starting app..."

exec "$@"