#!/bin/sh
set -eu

mkdir -p storage/app/private/participant-documents storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
php /usr/local/bin/collectiva-preflight.php
if [ "${1:-}" = php-fpm ]; then
    cp -R /var/www/html/public/. /srv/collectiva/public/
fi
exec "$@"
