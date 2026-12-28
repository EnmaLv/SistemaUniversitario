#!/bin/sh
set -e

export PORT=${PORT:-8000}

rm -f /etc/nginx/sites-enabled/default /etc/nginx/conf.d/default.conf
envsubst '${PORT}' < /var/www/docker/nginx-prod.conf.template > /etc/nginx/conf.d/default.conf

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

php-fpm -D
exec nginx -g "daemon off;"
