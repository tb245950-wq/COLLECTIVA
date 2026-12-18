#!/bin/sh
set -eu

chmod a+rx .
mkdir -p storage/app/private/participant-documents storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if ! su-exec www-data test -r bootstrap/app.php; then
    chmod -R a+rX app bootstrap config database lang public resources routes
fi

if [ "${1:-}" = php-fpm ]; then
    export HOME=/tmp
    export COMPOSER_ALLOW_SUPERUSER=1

    if [ ! -d vendor ] || [ ! -f vendor/autoload.php ] || [ ! -f vendor/composer/installed.json ]; then
        echo "[entrypoint] vendor belum tersedia/lengkap, menjalankan composer install..."
        mkdir -p vendor
        chown -R www-data:www-data vendor
        composer install --no-dev --optimize-autoloader --no-interaction
        chown -R www-data:www-data vendor
        su-exec www-data php artisan filament:assets
        su-exec www-data php artisan wayfinder:generate --with-form
    else
        echo "[entrypoint] vendor sudah tersedia, skip composer install."
    fi

    if [ -d vendor ] && { ! su-exec www-data test -r vendor/autoload.php || ! su-exec www-data test -w vendor; }; then
        chown -R www-data:www-data vendor
    fi

    if [ ! -d public/build ] || [ ! -f public/build/manifest.json ]; then
        echo "[entrypoint] public/build belum tersedia/lengkap, menjalankan build frontend..."
        if [ ! -d node_modules ]; then
            npm ci --no-audit --no-fund
        fi
        npm run build
        chown -R www-data:www-data public/build
    else
        echo "[entrypoint] public/build sudah tersedia, skip npm build."
    fi

    if [ -d public/build ] && ! su-exec www-data test -r public/build/manifest.json; then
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

if [ "${1:-}" = php-fpm ]; then
    exec "$@"
fi

exec su-exec www-data "$@"
