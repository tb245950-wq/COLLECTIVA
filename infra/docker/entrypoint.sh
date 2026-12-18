#!/bin/sh
set -eu

mkdir -p storage/app/private/participant-documents storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if ! su-exec www-data test -r bootstrap/app.php; then
    chmod -R a+rX app bootstrap config database lang public resources routes
fi
if [ -d vendor ] && ! su-exec www-data test -r vendor/autoload.php; then
    chown -R www-data:www-data vendor
fi
if [ -d public/build ] && ! su-exec www-data test -r public/build/manifest.json; then
    chown -R www-data:www-data public/build
fi

if [ "${1:-}" = php-fpm ]; then
    export HOME=/tmp
    export COMPOSER_ALLOW_SUPERUSER=1
    if [ ! -f vendor/autoload.php ]; then
        echo "[entrypoint] vendor/autoload.php tidak ditemukan, menjalankan composer install..."
        composer install --no-dev --optimize-autoloader --no-interaction
        chown -R www-data:www-data vendor
        su-exec www-data php artisan filament:assets
        su-exec www-data php artisan wayfinder:generate --with-form
    fi
    if [ ! -f public/build/manifest.json ]; then
        echo "[entrypoint] public/build/manifest.json tidak ditemukan, menjalankan build frontend..."
        if [ ! -d node_modules ]; then
            npm ci --no-audit --no-fund
        fi
        npm run build
        chown -R www-data:www-data public/build
    fi
fi

su-exec www-data php /usr/local/bin/collectiva-preflight.php

if [ "${1:-}" = php-fpm ]; then
    su-exec www-data php artisan migrate --force --no-interaction
    su-exec www-data php artisan optimize:clear
    su-exec www-data php artisan optimize
    mkdir -p /var/lib/nginx/tmp /var/lib/nginx/logs /run/nginx /var/log/nginx
    chown -R www-data:www-data /var/lib/nginx /var/log/nginx /run/nginx
    nginx
fi

exec su-exec www-data "$@"
