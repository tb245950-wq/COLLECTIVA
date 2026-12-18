FROM php:8.4-fpm-alpine

RUN set -eux; \
    apk add --no-cache \
        ca-certificates \
        ffmpeg \
        icu-libs \
        libpq \
        libzip \
        nginx \
        nodejs \
        npm \
        oniguruma \
        poppler-utils \
        su-exec; \
    apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        icu-dev \
        linux-headers \
        oniguruma-dev \
        postgresql-dev \
        libzip-dev; \
    docker-php-ext-install -j"$(nproc)" pdo_pgsql mbstring pcntl opcache intl zip; \
    pecl install redis-6.3.0; \
    docker-php-ext-enable redis; \
    apk del --no-network .build-deps; \
    rm -rf /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY config/infra/php/php.ini /usr/local/etc/php/conf.d/collectiva.ini
COPY config/infra/php/fpm.conf /usr/local/etc/php-fpm.d/zz-collectiva.conf
COPY config/infra/nginx/default.conf /etc/nginx/http.d/default.conf
COPY infra/docker/entrypoint.sh /usr/local/bin/collectiva-entrypoint
COPY infra/docker/preflight.php /usr/local/bin/collectiva-preflight.php

RUN set -eu; \
    chmod 0555 /usr/local/bin/collectiva-entrypoint; \
    chmod 0444 /usr/local/bin/collectiva-preflight.php; \
    sed -i 's|^user .*;|user www-data;|' /etc/nginx/nginx.conf; \
    sed -i 's|^pid .*;|pid /tmp/nginx.pid;|' /etc/nginx/nginx.conf; \
    mkdir -p /var/www/html/storage/framework/cache /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/lib/nginx/tmp /var/log/nginx /run/nginx; \
    chown -R www-data:www-data /var/www/html /var/lib/nginx /var/log/nginx /run/nginx; \
    php -r 'exit(extension_loaded("pdo_pgsql") && extension_loaded("redis") && extension_loaded("intl") ? 0 : 1);'

WORKDIR /var/www/html
ENTRYPOINT ["/usr/local/bin/collectiva-entrypoint"]
CMD ["php-fpm", "-F"]
