#!/bin/sh
set -eu

php artisan package:discover --ansi
php artisan config:cache
php artisan route:cache
chown "0:$COLLECTIVA_RUNTIME_GID" bootstrap/cache/*.php
chmod 0640 bootstrap/cache/*.php
chown "0:$COLLECTIVA_RUNTIME_GID" bootstrap/cache
chmod 0750 bootstrap/cache
