#!/bin/sh
set -e
cd /var/www/html

php artisan config:clear
php artisan migrate --force --no-interaction
php artisan db:seed --class=SuperAdminSeeder --force

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
