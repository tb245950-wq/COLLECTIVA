# Application runtime requirements — Phase 9.10

This contract is derived from `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `config/`, `routes/console.php`, and the current local release candidate source. It describes the application; NETISH package versions and service state are reported by the operator but remain unverified by Codex on that server.

## PHP and database

- `composer.json` declares PHP `^8.3`, but the current `composer.lock` includes Symfony 8.2 packages requiring **PHP >=8.4.1**. The locked release therefore requires PHP 8.4.1 or newer (below 9.0) with Composer 2; PHP 8.3 is insufficient for this exact lockfile. The current Phantom CLI is PHP 8.5.13 and Composer 2.11.4; those are observations, not NETISH versions.
- Production Composer packages require `ctype`, `date`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `session`, and `tokenizer`. PostgreSQL operation additionally requires `PDO` and `pdo_pgsql`; PHP-FPM must load the same required extensions as CLI. `pcntl` and `posix` are needed for Laravel queue worker signal handling. OPcache is recommended for FPM. Do not use Composer platform bypass flags.
- The release candidate additionally locks `laravel/socialite` **5.33.0** for Google/GitHub OAuth. Its locked runtime dependencies are included in `composer.lock`; NETISH must run `composer check-platform-reqs --no-dev` after its own production install. This Phantom check passed on PHP 8.5.13, but does not verify Debian extensions or outbound HTTPS to Google/GitHub.
- PostgreSQL is the sole supported application database. The existing schema uses PostgreSQL JSONB, check constraints, row locks and advisory transaction locks. Confirm the NETISH server version and test compatibility; no version is assumed here. The production database and role must be distinct from `plai_collectiva` and `plai_collectiva_test`.
- PHP-FPM needs enough workers and per-process memory for chunked upload, PDF inspection, and streaming ClamAV scanning. Confirm effective FPM, Nginx and PHP limits in an isolated project runtime. Preserve the 2 GiB available-memory floor for heavy verification.

## Frontend build

- The locked `vite-plus` 1.8.0 requires Node `^22.18.0 || ^24.11.0 || >=26.0.0`; use a version satisfying this exact engine range. Phantom currently has Node 26.15.0 and npm 12.2.3. npm must support lockfile version 3; `npm ci` installs build dependencies including native platform packages on the build host.
- `npm run build` runs `vp build` and `php infra/deploy/check-vite-assets.php`. Node and npm are build-time requirements, not FPM runtime requirements. Do not copy Phantom `node_modules` to Debian. Install PHP production dependencies on NETISH or in a verified Debian-compatible build environment; do not copy Phantom `vendor` blindly.
- Release assets require `public/build/manifest.json`, `public/build/fonts-manifest.json`, local fonts, compiled JavaScript and CSS. `public/hot` and HMR references are forbidden.

## Application services and writable paths

- Keep `APP_ENV=production`, `APP_DEBUG=false`, `ACCOUNT_REGISTRATION_ENABLED=false`, an approved HTTPS `APP_URL`, and a stable production `APP_KEY`. Use the secret-free `infra/deploy/production.env.example` as a checklist, never as a deployed file with placeholders.
- Required persistent configuration: PostgreSQL `DB_*`, secure cookie/session settings, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, SMTP `MAIL_*`, and private document path `PARTICIPANT_PRIVATE_ROOT`. The default private document disk is `participant-private`; its root must be outside `public/` and persist across releases.
- Writable shared paths include Laravel `storage/framework/{cache,sessions,views}`, `storage/logs`, `bootstrap/cache`, `storage/app/partner-logos`, and private participant documents. Keep release code read-only to FPM where possible. Never serve private participant files or organizer presentations from `public/`.
- Run Laravel's database queue worker under a supervised service and restart workers after release switch. Run `php artisan schedule:run` every minute; the registered hourly task is `documents:cleanup-expired-uploads --execute`. Verify the `jobs`, `failed_jobs`, cache and session tables on the approved target before activation.
- SMTP is needed for Fortify verification and password reset. Configure the ClamAV `clamd` TCP endpoint (`CLAMAV_HOST`, `CLAMAV_PORT`, connection and scan timeouts), current signatures, `pdfinfo` and `pdfdetach`; `ffprobe` is optional only where the accepted video policy allows its absence. Scanner failure must reject documents.
- Source upload ceiling is 512000 KiB per file, with 5120 KiB target chunks, 24-hour upload sessions and configured rate limits. Effective FPM/Nginx request limits, timeouts, disk space and scanner stream size require NETISH measurement before participant uploads.
- `TRUSTED_PROXIES=127.0.0.1` is opt-in only for an approved loopback-only Cloudflare Tunnel origin. The app trusts forwarded client IP, scheme and port, never forwarded host. Verify actual topology before setting it.

## Readiness boundaries

The public information beta still requires approved production identity, hostname/HTTPS/Access policy, SMTP, private storage, backup and restore evidence, resource capacity and a sanitized release. Participant account registration and competition registration stay disabled until their separate gates are approved.
