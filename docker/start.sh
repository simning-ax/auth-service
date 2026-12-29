#!/bin/sh
set -e

# Registrera containerns starttid
export CONTAINER_STARTED_AT="$(date -u +%Y-%m-%dT%H:%M:%SZ)"

# Gör starttiden tillgänglig för PHP-FPM
echo "env[CONTAINER_STARTED_AT] = $CONTAINER_STARTED_AT" \
    >> /usr/local/etc/php-fpm.d/www.conf

echo "CONTAINER_STARTED_AT = $CONTAINER_STARTED_AT"

php-fpm -D

exec nginx -g "daemon off;"
