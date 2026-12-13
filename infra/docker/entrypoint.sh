#!/bin/sh
set -eu

if [ ! -r /var/www/html/.env ]; then
    echo 'Private production environment is missing or unreadable.' >&2
    exit 1
fi

php /usr/local/bin/collectiva-preflight.php
exec "$@"
