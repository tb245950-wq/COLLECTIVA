#!/bin/sh
set -eu

php /usr/local/bin/collectiva-preflight.php
if [ "${1:-}" = php-fpm ]; then
    cp -R /var/www/html/public/. /srv/collectiva/public/
fi
exec "$@"
