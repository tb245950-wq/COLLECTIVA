# Deployment Runbook (EndeavourOS)

## Gate

Do not deploy until resource safety is met, a protected beta hostname and Cloudflare Access policy are approved, the previously exposed Tunnel token has been rotated, SMTP and backup/restore are ready, and the existing port/service owners are identified. Current host gates are recorded in `PRODUCTION_BETA.md`. No host packages or services were changed by this preparation.

## Prepare a release

Run as an unprivileged release operator from a clean source checkout/copy (this project does not use Git):

```sh
cd /var/www/collectiva/releases/<release-id>
npm ci
npm run check
npm run types:check
npm run build
composer validate --no-check-publish
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
composer check-platform-reqs
```

Create `<release-id>` from the source copy before running these commands. Exclude all `.env*`, `vendor/` before install, `node_modules/`, `tests/`, `docs/evidence/`, `storage/`, logs, caches, local databases, and all private/test documents. Preserve `composer.lock` and `package-lock.json`. Never run release install/build commands in the developer workspace.

## Install and verify host services

On Arch/EndeavourOS, use a reviewed maintenance window. Do not partial-upgrade packages; inspect `pacman -Syu --print` first, review every package change, and obtain approval before applying an OS-wide upgrade that may affect unrelated services. The required `nginx` and `php-fpm` packages were available in repository metadata at inspection but absent on host. PHP CLI 8.5.13 and locked platform requirements were compatible; `php-fpm` has not been installed or verified.

For the immediate temporary beta, use an owner-private release directory, a shared private environment file, and a `current` symlink. An optional user unit at `infra/deploy/systemd/collectiva-beta.service.example` supervises `php artisan serve` on loopback port 8090 with a read-only project filesystem except Laravel storage/cache. Install/enable it only after DB/environment/access gates are met. This PHP built-in server is temporary and unsuitable for unrestricted public production traffic.

For the long-term Nginx/FPM deployment, create the dedicated `collectiva` system user and `/var/www/collectiva/{releases,shared}` plus `/srv/collectiva/shared/private` with least-privilege ownership. Install a release atomically, then point `current` to it. Copy and secure the production environment separately; never put it under `public/`. Configure a dedicated FPM pool from `infra/deploy/php-fpm/collectiva.conf.example` and a loopback Nginx vhost from `infra/deploy/nginx/collectiva.conf.example`. Confirm port 8084 remains free. Do not replace `/etc/nginx` or another application's vhost.

Before start/reload, run `php-fpm -tt`, `nginx -t`, inspect effective FPM values, socket ownership, temp/private storage capacity, and `MemAvailable`. If any check fails or memory is near the 2 GiB safety floor, stop. Start/reload only the dedicated pool and vhost after owner approval of system changes.

## Database and app startup

Use a new production DB and non-superuser role. The operator must run this local privileged command because this session's `sudo -n -u postgres` requires an interactive password:

```sh
sudo -u postgres psql -X -d postgres
```

First inspect whether either name already exists:

```sql
SELECT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'collectiva_production');
SELECT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'plai_collectiva_production');
```

Only if both are absent, create the least-privilege role/database and set its password at the hidden `\password` prompt. Never type the password into SQL or a shell argument:

```sql
CREATE ROLE collectiva_production LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT;
\password collectiva_production
CREATE DATABASE plai_collectiva_production OWNER collectiva_production;
\q
```

If either object already exists, stop and verify its owner, contents, and backup before reuse. Store the resulting password only in the protected production environment file on the host. Back up the intended DB before first migration and validate the backup. Confirm `current_database()`, effective role and server address immediately before `php artisan migrate --force`. Never run destructive reset commands. Then run `php artisan storage:link` only if required for public non-private assets, `php artisan optimize`, and `php artisan about` with sanitized output. Check `/up` via loopback.

Start `php artisan queue:work database --sleep=3 --tries=3 --timeout=120` as a dedicated systemd service only if the application has queued work; keep a worker count of one initially. Schedule `php artisan schedule:run` once per minute through a dedicated systemd timer or reviewed cron entry. Never configure deletion of accepted documents.

## Cloudflare and beta checks

After token rotation, hostname and Access approval, use Cloudflare's locally generated command without recording its token in history. Attach the hostname to `http://127.0.0.1:8084`. Confirm Access allow-list, TLS, redirects, secure cookies, cache exclusions and a synthetic email flow before opening beta to named testers.

## Stop and rollback

Disable the app-specific Access route or remove the beta hostname mapping first; do not stop a shared Cloudflared service until its owner is confirmed. Put the app in maintenance mode, stop only the dedicated worker/FPM pool, and leave PostgreSQL/ClamAV/shared services untouched. To roll back code, atomically repoint `current` to the previous release and restart only the dedicated FPM pool/worker. Database rollback requires a separately reviewed migration plan and validated backup; never reset production data. Preserve uploaded private documents and audit records.

## Common checks

```sh
systemctl status nginx php-fpm
nginx -t
php-fpm -tt
curl --fail --silent --show-error http://127.0.0.1:8084/up
df -h /var/www/collectiva /srv/collectiva
free -h
```

The current service names and configs must be adjusted to the actual dedicated pool/service units once installed; these commands have not been executed on the host.
