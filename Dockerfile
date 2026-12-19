FROM php:8.4-fpm@sha256:89598ce2b089ebe8dd3772f7188a2d47300145fbcea6578de2db96c8e8f026bb AS php-base

RUN set -eux; \
    apt-get update; \
    apt-get upgrade -y; \
    apt-get install -y --no-install-recommends ca-certificates ffmpeg libcurl4t64 libpq5 libonig5 libicu76 libzip5 poppler-utils libpq-dev libonig-dev libicu-dev libzip-dev; \
    docker-php-ext-install -j2 pdo_pgsql mbstring pcntl opcache intl zip; \
    pecl install redis-6.3.0; \
    docker-php-ext-enable redis; \
    apt-get purge -y --auto-remove $PHPIZE_DEPS curl linux-libc-dev libpq-dev libonig-dev libicu-dev libzip-dev; \
    rm -rf /var/lib/apt/lists/* /tmp/pear
COPY config/infra/php/php.ini /usr/local/etc/php/conf.d/collectiva.ini
COPY config/infra/php/fpm.conf /usr/local/etc/php-fpm.d/zz-collectiva.conf

FROM php-base AS builder
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2@sha256:8de2184c6de224f4689e8f80ed5f5edaf0030b6b8b7839a22a2bcb6722ac87d0 /usr/bin/composer /usr/local/bin/composer
COPY --from=node:24.24.0@sha256:2eff7bfe375e165896a9398f15ec98647a1882909c9fb31fca16dd3e1dfe3624 /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24.24.0@sha256:2eff7bfe375e165896a9398f15ec98647a1882909c9fb31fca16dd3e1dfe3624 /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
WORKDIR /var/www/html
COPY composer.json composer.lock package.json package-lock.json .npmrc ./
RUN --mount=type=cache,target=/tmp/composer-cache COMPOSER_CACHE_DIR=/tmp/composer-cache composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress --optimize-autoloader
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund --maxsockets=1 --fetch-retries=5 --fetch-retry-mintimeout=20000 --fetch-retry-maxtimeout=120000
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY infra/deploy/check-vite-assets.php ./infra/deploy/check-vite-assets.php
COPY lang ./lang
COPY public ./public
COPY resources ./resources
COPY routes ./routes
COPY artisan vite.config.ts tsconfig.json ./
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-scripts \
    && php artisan package:discover --ansi \
    && php artisan filament:assets \
    && php artisan wayfinder:generate --with-form -vvv \
    && npm run build \
    && composer check-platform-reqs --no-dev \
    && test ! -e public/hot

FROM php-base
WORKDIR /var/www/html
COPY --from=builder /var/www/html/app ./app
COPY --from=builder /var/www/html/artisan ./artisan
COPY --from=builder /var/www/html/bootstrap ./bootstrap
COPY --from=builder /var/www/html/composer.json /var/www/html/composer.lock ./
COPY --from=builder /var/www/html/config ./config
COPY --from=builder /var/www/html/database ./database
COPY --from=builder /var/www/html/lang ./lang
COPY --from=builder /var/www/html/public ./public
COPY --from=builder /var/www/html/resources ./resources
COPY SOP-PERSETUJUAN-DATA-ANAK-DAN-PENGUNDURAN-DIRI.md ./SOP-PERSETUJUAN-DATA-ANAK-DAN-PENGUNDURAN-DIRI.md
COPY --from=builder /var/www/html/routes ./routes
COPY --from=builder /var/www/html/vendor ./vendor
COPY infra/docker/entrypoint.sh /usr/local/bin/collectiva-entrypoint
COPY infra/docker/preflight.php /usr/local/bin/collectiva-preflight.php
RUN set -eu; \
    chmod 0555 /usr/local/bin/collectiva-entrypoint; \
    chmod 0444 /usr/local/bin/collectiva-preflight.php; \
    chmod -R a+rX public; \
    mkdir -p storage/app/private/participant-documents storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /srv/collectiva/public; \
    chown -R www-data:www-data storage bootstrap/cache /srv/collectiva/public; \
    php -r 'exit(extension_loaded("pdo_pgsql") && extension_loaded("redis") && extension_loaded("intl") ? 0 : 1);'
USER www-data
ENTRYPOINT ["/usr/local/bin/collectiva-entrypoint"]
CMD ["php-fpm", "-F"]
