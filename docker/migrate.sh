#!/bin/sh
set -e

cd /var/www

echo "[INIT] Running database migrations..."
php vendor/bin/phinx migrate

echo "[INIT] Migrations completed."

echo "[INIT] Running database seeders..."
php vendor/bin/phinx seed:run

echo "[INIT] Seeding completed."