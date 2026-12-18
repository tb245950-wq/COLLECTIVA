#!/bin/sh
set -eu

# Official PostgreSQL runs this only when initializing an empty data directory.
app_password="$(cat /run/secrets/app_password)"
test -n "$app_password"
psql --username "$POSTGRES_USER" --dbname postgres \
    --set ON_ERROR_STOP=1 \
    --set app_password="$app_password" <<'SQL'
SELECT format('CREATE ROLE collectiva_app LOGIN PASSWORD %L', :'app_password')
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'collectiva_app')\gexec

SELECT 'CREATE DATABASE collectiva OWNER collectiva_app'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'collectiva')\gexec

ALTER DATABASE collectiva OWNER TO collectiva_app;
SQL
