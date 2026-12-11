#!/bin/sh
set -e

port="${PORT:-80}"
sed -i "s/^Listen 80$/Listen ${port}/" /etc/apache2/ports.conf
sed -i "s/:80>/:${port}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html

APP_KEY="$(RB_APP_KEY="${APP_KEY:-}" php -r '
$key = (string) getenv("RB_APP_KEY");
if ($key === "") {
    echo "base64:".base64_encode(random_bytes(32));
    exit;
}
if (str_starts_with($key, "base64:")) {
    $raw = base64_decode(substr($key, 7), true);
    if ($raw !== false && strlen($raw) === 32) {
        echo $key;
        exit;
    }
} elseif (strlen($key) === 32) {
    echo $key;
    exit;
}
echo "base64:".base64_encode(hash("sha256", $key, true));
')"
export APP_KEY

php artisan package:discover --ansi
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
