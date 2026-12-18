#!/bin/sh
set -eu

mkdir -p storage/app/private/participant-documents storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
if [ "${1:-}" = php-fpm ]; then
    export HOME=/tmp
    if [ ! -f vendor/autoload.php ]; then
        composer install --no-dev --optimize-autoloader --no-interaction
        php artisan filament:assets
        php artisan wayfinder:generate --with-form
    fi
    if [ ! -f public/build/manifest.json ]; then
        npm ci --no-audit --no-fund
        npm run build
    fi
fi
php /usr/local/bin/collectiva-preflight.php
if [ "${1:-}" = php-fpm ]; then
    php artisan migrate --force --no-interaction
    php artisan optimize:clear
    php artisan optimize
    mkdir -p /var/lib/nginx/tmp /var/lib/nginx/logs
    nginx
fi
exec "$@"
