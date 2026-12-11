#!/bin/sh
set -e

port="${PORT:-80}"
sed -i "s/^Listen 80$/Listen ${port}/" /etc/apache2/ports.conf
sed -i "s/:80>/:${port}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
  APP_KEY="$(php artisan key:generate --show)"
  export APP_KEY
fi

php artisan package:discover --ansi
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
