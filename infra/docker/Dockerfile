FROM postgres:17.12-bookworm@sha256:1eff563f6c868b9b433566e9f3cf6e5c79fbd3b95bf70ec7277d376cdbfc50d7 AS postgres-tools

FROM php:8.4-fpm-bookworm AS php-base

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends ca-certificates libpq-dev libonig-dev poppler-utils unzip; \
    docker-php-ext-install -j2 pdo_pgsql mbstring pcntl opcache; \
    pecl install redis-6.3.0; \
    docker-php-ext-enable redis; \
    rm -rf /var/lib/apt/lists/* /tmp/pear; \
    php -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") ? 0 : 1);'

COPY infra/docker/php.ini /usr/local/etc/php/conf.d/collectiva.ini
COPY infra/docker/fpm.conf /usr/local/etc/php-fpm.d/zz-collectiva.conf

FROM php-base AS builder
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node:24.24.0-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24.24.0-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

WORKDIR /var/www/html
COPY composer.json composer.lock package.json package-lock.json .npmrc ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress --optimize-autoloader
RUN npm ci --no-audit --no-fund --fetch-retries=5 --fetch-retry-mintimeout=20000 --fetch-retry-maxtimeout=120000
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
    && php artisan wayfinder:generate --with-form -vvv
RUN npm run build && composer check-platform-reqs --no-dev && test ! -e public/hot

FROM php-base AS app
ARG RELEASE_REVISION
LABEL org.opencontainers.image.revision=$RELEASE_REVISION
WORKDIR /var/www/html
COPY --from=postgres-tools /usr/lib/postgresql/17/bin/pg_restore /usr/local/bin/pg_restore
COPY --from=builder /var/www/html/app ./app
COPY --from=builder /var/www/html/artisan ./artisan
COPY --from=builder /var/www/html/bootstrap ./bootstrap
COPY --from=builder /var/www/html/composer.json /var/www/html/composer.lock ./
COPY --from=builder /var/www/html/package.json /var/www/html/package-lock.json ./
COPY --from=builder /var/www/html/config ./config
COPY --from=builder /var/www/html/database ./database
COPY --from=builder /var/www/html/lang ./lang
COPY --from=builder /var/www/html/public ./public
COPY --from=builder /var/www/html/resources ./resources
COPY --from=builder /var/www/html/routes ./routes
COPY --from=builder /var/www/html/vendor ./vendor
COPY infra/docker/entrypoint.sh /usr/local/bin/collectiva-entrypoint
COPY infra/docker/prepare.sh /usr/local/bin/collectiva-prepare
COPY infra/docker/preflight.php /usr/local/bin/collectiva-preflight.php
RUN set -eu; \
    printf '%s' "$RELEASE_REVISION" | grep -Eq '^[0-9a-f]{40}$'; \
    printf '%s\n' "$RELEASE_REVISION" > bootstrap/release-revision; \
    chmod 0444 bootstrap/release-revision /usr/local/bin/collectiva-preflight.php; \
    chmod 0555 /usr/local/bin/collectiva-entrypoint /usr/local/bin/collectiva-prepare; \
    mkdir -p storage/app/private/participant-documents storage/framework/cache storage/framework/sessions storage/framework/views storage/logs; \
    chown -R www-data:www-data storage; \
    php -r 'exit(extension_loaded("pdo_pgsql") && extension_loaded("redis") ? 0 : 1);'; \
    pg_restore --version | grep -Eq '^pg_restore \(PostgreSQL\) 17\.'; \
    ! ldd /usr/local/bin/pg_restore | grep -q 'not found'
USER www-data
ENTRYPOINT ["/usr/local/bin/collectiva-entrypoint"]
CMD ["php-fpm", "-F"]

FROM nginx:stable-alpine3.24 AS web
ARG RELEASE_REVISION
LABEL org.opencontainers.image.revision=$RELEASE_REVISION
COPY infra/docker/nginx.conf /etc/nginx/nginx.conf
COPY --from=builder /var/www/html/public /var/www/html/public
RUN mkdir -p /tmp/nginx && chown -R nginx:nginx /tmp/nginx
USER nginx
