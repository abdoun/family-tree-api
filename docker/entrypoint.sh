#!/bin/sh
set -e

cd /var/www/html

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

echo "Applying database migrations..."
php artisan migrate --force --no-interaction

echo "Starting Apache..."
exec apache2-foreground
