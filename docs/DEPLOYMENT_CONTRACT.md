# PLAI COLLECTIVA production deployment contract

> **Current operator direction:** NETISH is not used for the current launch. The native NETISH profile below is retained as historical target-specific guidance, not a campus VPS deployment authorization. The VPS needs its own verified paths, runtime identities, database, storage, services, tunnel, backups and SMTP checks before any command is adapted or run.

## Active target: campus VPS — read-only discovery

The campus VPS is the sole production target. Its operating system, accounts, paths, runtime versions, service layout and capacity have not been verified. An operator should run the following **read-only** commands on the VPS and return redacted results. Do not print `.env`, private keys, database passwords, tunnel tokens, mail credentials or OAuth secrets. Do not install packages, start services, migrate or deploy during discovery. Existing hosted applications and service owners must be identified before proposing a deployment profile.

```sh
cat /etc/os-release
uname -m
lscpu
free -h
df -h
df -i
php -v
php -m
composer --version
node --version
npm --version
psql --version
nginx -v
clamd --version
command -v pdfinfo
command -v pdfdetach
ss -lnt
systemctl list-units --type=service --state=running --no-pager
systemctl list-timers --all --no-pager
crontab -l
```

Also report, without disclosing credentials: existing application hostnames and deployment conventions; PHP-FPM pool and runtime/deployment identities; PostgreSQL server version, dedicated role and private connection design; Redis, queue and scheduler ownership; ClamAV endpoint and signatures; firewall and SSH exposure; DNS, TLS and reverse-proxy ownership; outbound TCP connectivity to `smtp.gmail.com:587`; backup destination, encryption, retention and a verified isolated restore; free disk and memory under normal load. The operator must verify the actual production URL and Google callback `https://collectiva.plai.ac.id/auth/google/callback`. These checks establish inventory only. A target-specific deployment procedure requires review after discovery. The NETISH commands and paths below must **not** be run on the VPS.

## Historical NETISH profile: native Debian

The operator's final NETISH profile uses native Nginx, PHP-FPM, PostgreSQL, ClamAV and cloudflared. The dedicated `collectiva-deploy` account prepares immutable releases; the dedicated `collectiva` account runs Laravel. Queue workers use systemd and the scheduler uses the supplied systemd timer (or one reviewed cron entry, never both). Docker Compose is **not required** for this profile. The campus VPS needs its own infrastructure verification; do not copy NETISH accounts, service names or secrets blindly. Current application gates are in `docs/PRODUCTION_READINESS_AUDIT.md`.

| Purpose                               | Native NETISH path                               |
| ------------------------------------- | ------------------------------------------------ |
| Atomic application pointer            | `/var/www/collectiva/current`                    |
| Git repository and isolated builds    | `/var/www/collectiva/repository/`                |
| Immutable runtime releases            | `/var/www/collectiva/releases/`                  |
| Persistent `.env` and Laravel storage | `/var/www/collectiva/shared/`                    |
| Participant documents                 | `/srv/collectiva/private/participant-documents/` |
| Private backup archives               | `/srv/collectiva/backups/`                       |
| Deployment records                    | `/etc/collectiva/deployment/`                    |
| Sync permits and authorization        | `/etc/collectiva/authorization/`                 |

Use `infra/deploy/production.native.env.example` as the **native** template. The native PHP process sees PostgreSQL at `127.0.0.1:5432` and ClamAV at `127.0.0.1:13310`; it sees the actual host path `/srv/collectiva/private/participant-documents`. Database/cache/queue sessions use the Laravel database drivers unless the operator separately verifies another native service. `APP_ENV=production`, `APP_DEBUG=false`, `ACCOUNT_REGISTRATION_ENABLED=false`, `LOCAL_SYNTHETIC_REGISTRATION_ENABLED=false`, `APP_URL=https://collectiva.plai.ac.id` and a persistent existing `APP_KEY` are mandatory. `.env` and cached configuration must be readable by `collectiva` but not writable or replaceable by that account. Never put private files below `public/`.

Set `SESSION_LIFETIME=10` for the approved inactivity rule and rebuild the protected configuration cache after changing it. Laravel expires server-side sessions after more than ten minutes without a request; the next protected request requires a new login. The login form no longer offers persistent "remember me", the server ignores a manipulated `remember` field, and legacy remember cookies cannot silently restore an expired session. Existing sessions on a target release may need a controlled invalidation during cutover; verify participant and admin logout behavior on the private origin. This timeout does not refresh merely because a user types in an unsent form, so warn operators to save draft work frequently.

The native configuration examples are `infra/deploy/php-fpm/collectiva.conf.example`, `infra/deploy/nginx/collectiva.conf.example`, and `infra/deploy/systemd/collectiva-{queue,scheduler}.*.example`. They require target review before installation. The Nginx template listens on an operator-verified **loopback** port and deliberately omits URI/query strings from access logs to avoid OAuth codes and reset tokens. Its FPM socket is `/run/php/collectiva.sock`; verify the Debian `www-data` identity and `/run/php` directory. Native ClamAV needs a live scan and fail-closed test through the Laravel process; `clamd` merely listening is insufficient.

### Native build and artifact commands (operator only, after approving a new full Git SHA)

The following commands are a reviewable procedure, not authorization to run them now. Run as the dedicated deploy user with verified directory ownership, using a clean repository. Replace `APPROVED_SHA` with the **new committed** full revision; the current uncommitted HEAD is not a release revision. Do not run Composer as root. The source archive excludes `.env`, `public/hot`, tests' runtime output and local development artifacts. Keep build and release on the same filesystem for the final atomic pointer switch.

```sh
set -euo pipefail
APPROVED_SHA='REPLACE_WITH_APPROVED_FULL_SHA'
APPROVED_REF='REPLACE_WITH_APPROVED_REMOTE_REF'
REPO=/var/www/collectiva/repository
BUILD="$REPO/build/$APPROVED_SHA"
RELEASE="/var/www/collectiva/releases/$APPROVED_SHA"
test ! -e "$BUILD" && test ! -e "$RELEASE"
git -C "$REPO" fetch origin "$APPROVED_REF"
test "$(git -C "$REPO" rev-parse FETCH_HEAD)" = "$APPROVED_SHA"
install -d -m 0755 "$BUILD" "$RELEASE"
git -C "$REPO" archive "$APPROVED_SHA" | tar -x -C "$BUILD"
cd "$BUILD"
composer install --no-dev --no-scripts --prefer-dist --no-interaction --optimize-autoloader
composer check-platform-reqs --no-dev
export PATH="/opt/nodejs/v24.24.0/bin:$PATH"
node --version
npm --version
npm ci
npm run build
cp -a app artisan bootstrap composer.json composer.lock config database lang package.json package-lock.json public resources routes vendor "$RELEASE/"
printf '%s\n' "$APPROVED_SHA" > "$RELEASE/bootstrap/release-revision"
php infra/deploy/check-release-artifact.php "$RELEASE" "$APPROVED_SHA"
```

Store the artifact checker's JSON (approved revision, tree SHA-256 and file checksums) in an operator-controlled release record outside the release. The digest does not authenticate its own expected value: compare it with the separately approved Git SHA and record. Verify the release owner is `collectiva-deploy`, the runtime can read application files but cannot write/replace the release, and native Nginx can read only the required public assets. Do **not** attach shared `.env` or storage until after the artifact checker passes; it rejects symlinks and private data. Then attach the protected `.env` and shared storage, run Laravel package discovery and configuration/route cache preparation under the deploy identity, and protect cached PHP files from runtime modification. Use the canonical `$RELEASE` path, not the `current` symlink, for a separately authorized production sync apply because its guard rejects symlinked trusted evidence paths.

After the operator verifies the artifact and shared-path ownership, the native release attachment and cache commands are:

```sh
RELEASE="/var/www/collectiva/releases/$APPROVED_SHA"
test -d "$RELEASE" && test ! -L "$RELEASE"
test -f /var/www/collectiva/shared/.env && test ! -L /var/www/collectiva/shared/.env
test -d /var/www/collectiva/shared/storage && test ! -L /var/www/collectiva/shared/storage
test ! -e "$RELEASE/.env" && test ! -e "$RELEASE/storage"
ln -s /var/www/collectiva/shared/.env "$RELEASE/.env"
ln -s /var/www/collectiva/shared/storage "$RELEASE/storage"
cd "$RELEASE"
php artisan package:discover --no-ansi
php artisan config:cache --no-ansi
php artisan route:cache --no-ansi
```

Run those commands only as the verified deploy identity, never the PHP-FPM runtime identity. The operator must make `bootstrap/cache` and its generated PHP files readable to `collectiva` but not writable or replaceable by it, and verify that every parent of the shared `.env` is runtime non-writable. Re-run the effective production configuration and exact database identity checks before any application switch. Do not run `key:generate` on an existing installation.

### Native activation checkpoints and rollback

Before any database mutation, verify effective `pgsql` target identity and role, create a fresh custom-format backup under `/srv/collectiva/backups`, verify SHA-256, restore to a **separate approved database**, and compare schema/data. Obtain **migration approval** before `php artisan migrate --database=pgsql --force --no-interaction --no-ansi`. New release migration `2026_12_13_000004_add_legal_document_hashes` is additive and unexecuted on production. Generate a fresh 2027 sync dry-run only after migration, then obtain a separate target-specific permit and **sync approval**; retain the production guard. Publication and account/competition activation are later independent checkpoints. Never use `migrate:fresh` on production.

After approval for the application switch, verify the earlier release's schema compatibility, create a temporary symlink to `$RELEASE` beside `current`, and atomically rename it over `current`. Validate native `php8.4-fpm`, Nginx syntax, systemd queue/timer units, private `/up`, scanner readiness, SMTP and OAuth. Restart only the dedicated application queue; reload only its approved FPM/Nginx services. For code rollback, atomically point `current` to the prior verified release **only if that code accepts the current schema**. A code rollback does not reverse migrations, synced event data, sent mail or uploaded documents. Database/private-storage restore needs a separate recovery decision.

The operator's approved pointer switch uses the following Linux commands after verifying the exact target and retaining the previous pointer for rollback. The temporary path must not already exist:

```sh
RELEASE="/var/www/collectiva/releases/$APPROVED_SHA"
test -d "$RELEASE" && test ! -L "$RELEASE"
test ! -e /var/www/collectiva/current.next
test ! -L /var/www/collectiva/current.next
ln -s "$RELEASE" /var/www/collectiva/current.next
mv -Tf /var/www/collectiva/current.next /var/www/collectiva/current
readlink -f /var/www/collectiva/current
```

Do not perform this switch until the dedicated native FPM pool, Nginx loopback virtual host, private storage, queue and scheduler units pass target-side review. The operator must run `php-fpm8.4 -t`, `nginx -t`, `systemd-analyze verify` on the installed application units, and `systemctl is-active` on the verified native services. The loopback port and Cloudflare Tunnel origin must match; no public database, Redis or ClamAV listener is permitted. The scheduler example is an alternative to an approved single cron entry, not an additional scheduler.

For native SMTP verification after the protected `.env` has been reviewed and Laravel's configuration cache rebuilt, keep account registration disabled and run the following from the **approved current release**. It reports only pass/fail, never credentials. A pass does not prove delivery; the operator must also confirm the message in the authorized mailbox and exercise verification/reset links over HTTPS. Do not enter the recipient address in the command history.

```sh
cd /var/www/collectiva/current
sudo -u collectiva php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$smtp = config("mail.mailers.smtp");
$ok = $app->environment("production") && config("mail.default") === "smtp"
    && ($smtp["scheme"] ?? null) === "smtp"
    && ($smtp["host"] ?? null) === "smtp.gmail.com"
    && (int) ($smtp["port"] ?? 0) === 587
    && ($smtp["require_tls"] ?? false) === true
    && ($smtp["verify_peer"] ?? false) === true
    && filled($smtp["username"] ?? null) && filled($smtp["password"] ?? null)
    && filled(config("mail.from.address"));
echo $ok ? "mail_config=PASS\n" : "mail_config=FAIL\n";
exit($ok ? 0 : 1);
'
read -r -p 'Authorized operator test recipient: ' COLLECTIVA_TEST_RECIPIENT
printf '%s\n' "$COLLECTIVA_TEST_RECIPIENT" | sudo -u collectiva php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$recipient = trim((string) fgets(STDIN));
if (! filter_var($recipient, FILTER_VALIDATE_EMAIL) || preg_match("/[\r\n]/", $recipient)) {
    fwrite(STDERR, "invalid_recipient\n"); exit(1);
}
try {
    Illuminate\Support\Facades\Mail::raw("Uji pengiriman email PLAI COLLECTIVA 2027.", function ($message) use ($recipient): void {
        $message->to($recipient)->subject("Uji email COLLECTIVA 2027");
    });
    echo "smtp_accepted=PASS\n";
} catch (Throwable $error) {
    echo "smtp_accepted=FAIL\n"; exit(1);
}
'
unset COLLECTIVA_TEST_RECIPIENT
sudo -u collectiva php artisan queue:failed --no-ansi
```

If SMTP acceptance or mailbox receipt fails, keep registration disabled, correct the private settings, rebuild configuration cache under the deploy identity, and restart only `collectiva-queue.service` after operator review. The queue and native service names must be verified on the actual host before installation.

The native profile's browser smoke and unresolved infrastructure evidence are listed in `docs/PRODUCTION_READINESS_AUDIT.md`. The optional container package and its distinct environment template follow below; do not mix their network addresses, storage paths or service commands with native NETISH.

## Optional container profile (separate from native NETISH)

`compose.production.yaml` and `infra/docker/Dockerfile` provide a single source build for PHP-FPM, Nginx, Redis, and an **opt-in** PostgreSQL 17 service. The Node 24 build stage installs locked npm dependencies and compiles Vite assets; Node and `node_modules` are absent from the PHP runtime image. The PHP image installs locked production Composer dependencies on Debian, `pdo_pgsql`, `mbstring`, `pcntl`, OPcache, PhpRedis, and Poppler utilities. This remains an optional container package for a separately approved target. It is not the native NETISH deployment procedure above. Never start it alongside the live origin without operator planning and a separately verified private origin. The host release artifact checker validates directory artifacts; it does not certify Docker images.

The Compose `database` service has profile `container-db` and uses a separately pre-provisioned **external** Docker volume. A normal `up` does not start it. This prevents an accidental empty database from replacing NETISH's existing PostgreSQL 17.12 instance. Choose either the approved existing database through a private container-reachable endpoint or a separately approved database migration and restore into the container volume. The container's `postgres` bootstrap identity is for database provisioning only; the Laravel `.env` must use a separate least-privilege application role. PostgreSQL, Redis, and container Nginx publish **no host ports**. Redis requires a pre-provisioned external persistent volume. The web image contains only `public/`, never `.env`, source, uploads, or `vendor`.

The operator reports Docker Engine 26.1.5 on NETISH. [Docker warns that releases before 28 can expose localhost-published container ports to hosts on the same local network](https://docs.docker.com/engine/network/port-publishing/). For this reason the production Compose file does not publish the web container's port 8080. OpenCode NETISH must use its host Nginx as the loopback-only Cloudflare Tunnel origin and proxy to the verified static `COLLECTIVA_NGINX_IP:8080` on the private Docker bridge. Verify bridge routing, Nginx ownership, Host and forwarded scheme/client-IP handling, and absence of direct external access before public exposure. The existing `infra/deploy/nginx/collectiva.conf.example` targets native host PHP-FPM and must not be reused unmodified for this container path. Cloudflare Tunnel, host Nginx, DNS, and origin exposure remain OpenCode's infrastructure responsibility.

Before building, the operator must verify a **clean checkout of the approved full Git SHA**. `RELEASE_REVISION` writes that value into the image and OCI label; this label is not cryptographic source authentication. Record the approved SHA and image digest in the trusted operator release record. Keep `infra/docker/compose.env.example` as a template only. Put the actual Compose variable file and Laravel `.env` outside the repository, owner-controlled. Never copy a development `.env` into an image. The Compose file bind-mounts `.env` read-only, persistent storage read-write, and protected bootstrap cache read-only for PHP runtime containers. Its preflight refuses a missing `.env`, wrong SHA, non-production/debug configuration, non-HTTPS app origin, SQLite, missing key, insecure session cookie or synthetic registration mode. This explicitly prevents the observed SQLite fallback when a release has no `.env`.

`infra/deploy/production.env.example` now describes the **container's** network and filesystem view. Replace the verified private Nginx, database proxy and scanner proxy placeholders using target-specific evidence; do not use `127.0.0.1` inside the PHP container for host-native PostgreSQL or ClamAV. The participant document root is `/var/www/html/storage/app/private/participant-documents`, which maps to the protected persistent storage bind mount. Redis is the container service named `redis`. Never copy host paths such as `/srv/collectiva/shared/...` into a path expected to exist inside the container.

The application containers run the operator-verified numeric `COLLECTIVA_RUNTIME_UID:COLLECTIVA_RUNTIME_GID`, not a fixed image UID. On the server inventory supplied on 2026-12-13, the dedicated `collectiva` account is **997:989**; verify these values again with `id -u collectiva` and `id -g collectiva` on the actual deployment target. The protected bootstrap-cache directory must be owned by root and the verified runtime GID with mode `0750`; cached PHP files must be `root:<runtime-GID>` with mode `0640`. `.env` should be readable by the runtime GID but not writable by the runtime account or another untrusted account. Every parent directory of `.env` and bootstrap cache must prevent the runtime UID from replacement. The one-shot `prepare` service is the only container step that writes config and route cache; it runs as root with only the extra `CHOWN` capability, does not mount participant storage, and must be invoked only by the operator after verifying the private environment. It also generates Laravel package discovery metadata. The application release and `bootstrap/release-revision` are read-only in runtime containers. Set `PRODUCTION_SYNC_RUNTIME_UID` to the verified container runtime UID for any separately approved synchronization; the applying CLI identity must differ from that UID. Production synchronization still requires a separately protected permit, backup, restore proof, target-specific plan, and independent approval; this Compose package does not weaken or automate the guard. Do not use a runtime `docker compose exec app` session to apply official synchronization.

Recommended private Laravel configuration for this package: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://collectiva.plai.ac.id`, `DB_CONNECTION=pgsql`, `DB_HOST=database` **only if** the approved `container-db` profile is used, `REDIS_CLIENT=phpredis`, `REDIS_HOST=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `LOCAL_SYNTHETIC_REGISTRATION_ENABLED=false`, and `PARTICIPANT_PRIVATE_ROOT=/var/www/html/storage/app/private/participant-documents`. Set `TRUSTED_PROXIES` to the one exact `COLLECTIVA_NGINX_IP` chosen in a verified unused private subnet; never use `*` or trust forwarded host. Laravel trusts only forwarded client IP, scheme, and port from that proxy; the origin remains loopback-only. The private environment also needs the already documented Google OAuth, SMTP, registration policy, scanner, and production sync settings. The 5 MiB upload chunk fits the image's 16 MiB PHP and Nginx per-request limits; the PHP and Nginx response timeouts are 660 seconds, above the configured 600-second scanner timeout. The existing total document limits and fail-closed scanner remain application-controlled.

**Scanner integration must be verified before registration activation.** NETISH's native ClamAV listens on host loopback `127.0.0.1:13310`; that address is _not_ reachable as host loopback from a bridged PHP container. OpenCode must provide a private, access-controlled container-reachable scanner endpoint and set `CLAMAV_HOST` and `CLAMAV_PORT` accordingly, then verify a real benign scan and rejection on scanner failure. Do not set `DOCUMENT_SCANNER=unavailable` for production registration. The host's existing `docker-compose.clamav.yml` is separate and must not be started to replace the native service without owner/impact review.

Manual container package preparation, after operator approval of the source and target paths:

```sh
APPROVED_SHA='REPLACE_WITH_APPROVED_FULL_GIT_SHA'
cd "/srv/collectiva/build/$APPROVED_SHA"
test "$(git rev-parse HEAD)" = "$APPROVED_SHA"
test -z "$(git status --porcelain)"
docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml config --quiet
docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml build app web
docker image inspect "collectiva-app:$APPROVED_SHA" --format '{{.Id}} {{index .Config.Labels "org.opencontainers.image.revision"}}'
docker image inspect "collectiva-web:$APPROVED_SHA" --format '{{.Id}} {{index .Config.Labels "org.opencontainers.image.revision"}}'
```

The operator must verify private paths, UID permissions, image digests, database identity, backup/restore, Nginx IP and origin port before any `up`. For the container database option, first approve new volume provisioning and restore, then enable the `container-db` profile; never treat a new empty volume as the existing production database. After the database and secrets are independently ready, the operator runs `docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml --profile ops run --rm prepare` to build protected caches, and may start `app web queue scheduler redis` under the separately approved deployment procedure. Migrations, official synchronization, publication, and registration activation are four distinct approval checkpoints. `GET /up` tests application availability only. Verify database, Redis, queue, SMTP, scanner, OAuth, private storage and registration gates separately before exposure.

The uncommitted source is **not** an immutable release candidate. After separate commit and push approval, resolve its final full SHA and verify the approved remote ref before an operator fetches it. The operator and DevOps own native infrastructure, release switching and execution. `docs/NETISH_INFRASTRUCTURE.md` records previously reported inventory, which must be verified on the actual target.

PHANTOM's synthetic registration mode is **never** a production activation mechanism. Keep `LOCAL_SYNTHETIC_REGISTRATION_ENABLED=false` on NETISH and the campus VPS. After the approved policy and child-data procedure are installed as private versioned files with matching SHA-256, production SMTP and Google OAuth are verified, and the production database, backup/restore, scanner, queue and HTTPS checks pass, the operator may set `ACCOUNT_REGISTRATION_ENABLED=true` with all `REGISTRATION_*_APPROVED` values individually confirmed. Keep competition registration disabled during this configuration step. Rebuild Laravel's configuration cache and verify `/register` and the exact Google callback. An authorized administrator with confirmed 2FA must then record edition 2027 privacy readiness at `/admin/events`, review each competition's eligibility, roster, duplicate policy, official requirements and registration window, and activate each competition separately at `/admin/competitions`. The new admin actions audit each transition. `RegistrationAvailability` remains authoritative for public CTAs and the inclusive-open/exclusive-close window. Emergency closure is available through each competition's admin action; it preserves registration history.

## Handoff for an isolated release

1. Fetch the operator-approved commit into a new release directory and verify its full SHA. Keep the production `.env`, participant documents, partner logos, logs and cache/session state in protected shared paths. Do not use the mutable Git checkout as the permanent document root.
2. Confirm PHP **>=8.4.1** for the exact locked dependencies, required extensions, PostgreSQL, Node and npm against `docs/RUNTIME_REQUIREMENTS.md`. On Debian or a compatible isolated builder, run `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader` and `npm ci`, followed by `npm run build`. Do not run `composer setup`, `php artisan key:generate`, or `php artisan migrate` as part of dependency installation.
3. Assemble a runtime tree with only `app`, `artisan`, `bootstrap`, `composer.json`, `composer.lock`, `config`, `database`, optional `lang`, `package.json`, `package-lock.json`, `public`, `resources`, `routes`, and production `vendor`. Keep tests, documentation, `.env`, `node_modules`, `storage`, backup archives, private uploads, presentations and credentials out of the artifact. After verifying the checked-out full SHA, write that exact SHA plus newline to the read-only release file `bootstrap/release-revision`. Before attaching shared paths, run `php infra/deploy/check-release-artifact.php <release-directory> <approved-full-commit-sha>` from the source checkout. It rejects a mismatched revision file, unknown entries, symlinks, sensitive files and invalid compiled assets, then prints the revision, a whole-tree SHA-256 digest and checksums for lockfiles and manifests. Store its JSON output in the operator's release record.
4. Attach the protected shared production `.env` and persistent storage. Verify `APP_ENV=production`, `APP_DEBUG=false`, `ACCOUNT_REGISTRATION_ENABLED=false`, approved HTTPS `APP_URL`, stable `APP_KEY`, PostgreSQL target identity and role, private paths, scanner and SMTP without printing secrets. `TRUSTED_PROXIES` requires loopback-origin verification. Only then run `php artisan config:cache` and `php artisan route:cache`; verify cached settings and route availability.
5. Migration is a separate checkpoint. Run `php artisan migrate:status --no-ansi` read-only after target identity verification. The older additive migrations cover partnerships, announcement fields, timeline sync identity, competition public content, OAuth identities, participant consents and terms acceptances. This uncommitted candidate additionally adds `2026_12_13_000004_add_legal_document_hashes`; verify actual target status rather than assuming any migration is pending. NETISH must capture a fresh private backup, SHA-256, isolated restore and compatibility review before a separately approved `php artisan migrate --database=pgsql --force --no-interaction`. Code rollback does not reverse schema/data changes.
6. Official 2027 synchronization is another checkpoint. The approved 2027 timeline now includes the 12 January PLAITHON technical meeting by explicit operator confirmation; registration boundaries remain midnight WIB with an exclusive close. Public calendar export reads published timeline records from PostgreSQL and must be checked after synchronization and publication. Run `php artisan app:sync-event-information --edition=2027 --dry-run --create-missing` only after migrations. A production guard is implemented but **has not passed a positive NETISH-like rehearsal**. Keep `PRODUCTION_SYNC_ENABLED=false` until the target identity, runtime UID, release revision, operator permit, backup and isolated restore are independently verified. See the production authorization procedure below. Event publication and registration activation remain further independent decisions.
7. After a verified atomic release switch, reload only the dedicated application FPM service and run `php artisan queue:restart` for its supervised worker. NETISH owns service names and commands; none are inferred here. Run `php artisan schedule:list` to confirm the registered cleanup job. The application availability endpoint is `GET /up` (`bootstrap/app.php`); check it through the approved private origin. Then smoke-check public pages, draft isolation, direct `/register` rejection, static assets, HTTPS/cookies, private storage, SMTP and scanner readiness. `/up` is an availability check, not proof of database, queue, storage or scanner readiness; keep detailed diagnostics restricted.

## Rollback and release gates

Retain the previous sanitized release and its source SHA. Roll back application code only after checking schema compatibility with both versions; leave migrations and synced records intact pending a separate recovery decision. The previously rejected `20261210-beta1` artifact has 77 Vite entries and `public/hot`; never reuse it. The current workspace compilation has 104 manifest entries, but the live development tree also has `public/hot` and is not a sanitized release artifact. Build from an isolated approved checkout.

Public exposure requires NETISH evidence for DNS, Cloudflare token and Access policy, SMTP, database identity, fresh backup/restore, host capacity, shared storage, deployment and smoke checks. Participant registration also requires approved privacy, terms, lawful child-data consent, retention procedure, and remaining competition decisions. The registration hours are now approved. No production operation is authorized by this contract.

## Production synchronization authorization procedure

For a container-to-native-PostgreSQL socket proxy, the container-facing port must equal PostgreSQL's reported `inet_server_port()`: the production guard checks both. NETISH PostgreSQL reports port `5432`, so the bridge proxy endpoint used for synchronization must also listen on port `5432`, on the bridge address only. This does not change PostgreSQL's loopback listener. The application image includes PostgreSQL 17 `pg_restore` to inspect custom-format backup archives. An approved operator-only apply still requires separately mounted, protected permit and backup evidence. Do not run apply through the runtime `app` service.

The guard is opt-in. OpenCode NETISH must first verify the actual PostgreSQL `current_database()`, `current_user`, `inet_server_addr()` and `inet_server_port()`, the configured DB host/port/database/user, the isolated restore database and its owner, and the approved full 40-character source SHA. Configure `PRODUCTION_SYNC_ENABLED`, `PRODUCTION_SYNC_HOST`, `PRODUCTION_SYNC_PORT`, `PRODUCTION_SYNC_DATABASE`, `PRODUCTION_SYNC_ROLE`, `PRODUCTION_SYNC_SERVER_ADDRESS`, `PRODUCTION_SYNC_RESTORE_DATABASE`, `PRODUCTION_SYNC_RUNTIME_UID`, `PRODUCTION_SYNC_RELEASE_REVISION` and `PRODUCTION_SYNC_PERMIT_SHA256` in the protected production environment. The operator reported NETISH target values on 2026-12-13; the container endpoint and protected permit remain unverified for apply. The first flag remains `false` until a separate synchronization approval. Apply requires a cached configuration and a release-revision file owned outside the application runtime UID, with protected parent directories and no symlinks. The runtime UID cannot be the applying CLI UID. The operator must protect both the cached config and release file; a checksum written by the runtime account would not authenticate a permit.

After a fresh backup and isolated restore, the operator prepares a protected JSON permit outside the release and document root. Its exact fields are `operation` (`sync-event-information:2027:production`), `database`, `host`, integer `port`, `role`, `server_address`, `release_revision`, `restore_database`, `plan`, random 32-hex-character `nonce`, `approved_by`, `approved_at`, `backup_path`, `backup_sha256`, `restore_backup_sha256`, and `restore_verified_at`. The operator sets the permit's SHA-256 in the protected cached configuration through `PRODUCTION_SYNC_PERMIT_SHA256`. The permit and backup must be owned by an account other than the configured application runtime UID, have no group/world write permissions, and have parent directories that the runtime UID cannot replace. The backup must be younger than one hour; approval must be younger than 30 minutes; restore verification must be younger than one hour. The guard checks the backup archive, checksum, restore identity/owner, public-table inventory and row fingerprints (excluding volatile sessions), then rechecks after taking the advisory transaction lock. A successful audit consumes the nonce. A changed plan, permit or target fails closed.

Only after separate approval, the command syntax is:

```sh
php artisan app:sync-event-information --edition=2027 --dry-run --create-missing
php artisan app:sync-event-information --edition=2027 --apply --create-missing --plan=<current-target-plan-id> --authorization-file=<protected-production-permit-path>
```

The second line is **not authorized for execution** by this document. Never use a local permit or a rehearsal plan on NETISH. The positive guard path, including file ownership and restore equality, still needs an isolated production-like PostgreSQL rehearsal before the production synchronization gate can become GO.

## Registration and OAuth launch checkpoint

The production hostname supplied by the operator is `https://collectiva.plai.ac.id`; DNS and private staging verification remain pending. Set `APP_URL` to this exact origin after HTTPS is verified. Register these exact OAuth callbacks with the providers:

- Google: `https://collectiva.plai.ac.id/auth/google/callback`

Privately set `GOOGLE_OAUTH_CLIENT_ID`, `GOOGLE_OAUTH_CLIENT_SECRET`, and `GOOGLE_OAUTH_REDIRECT_URI` in the persistent production environment. Never put them in the source release, CLI output or frontend bundle. Google OAuth is currently in Testing mode; the operator must configure authorized tester accounts or obtain the appropriate publishing approval. GitHub initiation and callback routes are disabled; historical identity records are preserved. OAuth registration uses `POST /auth/google/register` with separate privacy and terms checkboxes; linked-account login uses `GET /auth/google/redirect`. Explicit account linking starts at `GET /settings/oauth/google/link` after participant authentication, email verification and password confirmation. Socialite uses server-side session state and PKCE. The callback binds identities by provider user ID and never automatically links an existing email address.

Keep `ACCOUNT_REGISTRATION_ENABLED=false` until the organizer and campus approve privacy text, terms, participant consent, a lawful child-data consent procedure, and a lifecycle-based retention/deletion policy. The exact registration window is approved: 2026-12-10 00:00 through 2027-01-10 00:00 Asia/Jakarta, with an exclusive close. Approved privacy and terms text must be separate private operator-managed UTF-8 files outside the release. Configure `REGISTRATION_PRIVACY_POLICY_FILE`, `REGISTRATION_PRIVACY_POLICY_SHA256`, `REGISTRATION_PRIVACY_POLICY_VERSION` and the analogous `REGISTRATION_TERMS_*` variables; only then set their `*_APPROVED` flags, `REGISTRATION_PARTICIPANT_CONSENT_APPROVED`, `REGISTRATION_GUARDIAN_CONSENT_PROCEDURE_APPROVED`, and `REGISTRATION_RETENTION_POLICY_APPROVED`. The app fails closed if files or checksums are absent. `/privacy-policy` and `/terms-of-service` show only checksum-matching approved text or visible unapproved drafts. Account creation records both versioned acceptances. The guardian procedure flag does not collect or verify guardian consent; the campus must establish the lawful process before collecting minor data. Registration closure, event completion, and official event closure remain distinct; no automatic deletion runs before an approved retention execution procedure.

The supplied full Draft v1.0 legal documents are bundled at `resources/legal/privacy-policy-v1.0.md` and `resources/legal/terms-of-service-v1.0.md` for public review. Bundling is not approval. When the organizer approves those exact texts, the operator must install protected copies outside the release, set both `REGISTRATION_*_VERSION=1.0`, both approved SHA-256 values, and the separately approved `REGISTRATION_PRIVACY_POLICY_EFFECTIVE_DATE` and `REGISTRATION_TERMS_EFFECTIVE_DATE`. Version 1.0 is rejected if its private content differs from the bundled authoritative draft. The additive `2026_12_13_000004_add_legal_document_hashes` migration stores the exact SHA-256 accepted by email, Google and returning participant accounts; historical acceptance rows remain intact. This migration needs its own target review and approval. When an approved document version changes, participant routes require a separate unchecked acknowledgment or acceptance on `/legal/acceptance`. Public documents, contact and logout remain reachable. A prior version never counts as acceptance of a new version. Keep a version stable for immaterial copy corrections; a material policy change needs a new version and renewed approval.

The welcome announcement defaults to `WELCOME_ANNOUNCEMENT_STATE=off`. An explicit operator-controlled `prelaunch` value can show the approved notice after the scheduled opening while the published 2027 event is not completed, its registration window has not closed, every visible competition remains published with `registration_enabled=false`, and the availability resolver reports no active registration. This state is the organizer's declaration of a planned opening, not an automatic interpretation of an administrative suspension. `upcoming` retains the stricter future-opening behavior. Refresh the native configuration cache after an approved private environment change; neither state changes the official schedule or activates registration.

For private prelaunch checks, keep registration disabled and verify `GET /up`, `GET /`, four competition pages, `/timeline`, `/timeline/calendar.ics`, `/announcements`, `/privacy-policy`, `/terms-of-service`, `/login`, and direct `/register` rejection, followed by OAuth redirect/callback with approved tester accounts. Verify FPM outbound TLS, session persistence through the callback, proxy HTTPS detection, 429 responses, SMTP delivery, scanner/PDF tooling, private file access and queue/scheduler health. Do not perform synthetic participant testing on NETISH or the campus VPS. Account and competition activation are separate operator checkpoints after production migrations, official event synchronization, publication, policy approval, email and OAuth end-to-end checks, and a safe participant-data review.

## Google SMTP operator check (container profile only)

The approved transport is `smtp.gmail.com:587` with `MAIL_SCHEME=smtp`. The application requires STARTTLS and verifies the TLS peer certificate. It has no automatic fallback from SMTP to the log mailer. Set `MAIL_MAILER=smtp`, `MAIL_USERNAME` to the approved Google sender, `MAIL_PASSWORD` to its App Password without spaces, `MAIL_FROM_ADDRESS` to an address Google permits for that account, and `MAIL_FROM_NAME="PLAI COLLECTIVA 2027"` in the protected Laravel environment. Leave `MAIL_URL` unset. Google OAuth credentials are unrelated to SMTP. Never paste either credential into a command, shell history, release tree, or report. The operator or DevOps owns the private environment path and runtime account on the VPS; NETISH-specific UID, network, and service names in this document do not automatically apply there.

The following Compose commands apply only where the optional container profile has been separately approved. For native NETISH, run equivalent Artisan checks under the dedicated deploy/runtime accounts and manage the native systemd queue service. Keep account registration closed during this check.

```sh
cd /PATH/TO/APPROVED/RELEASE
docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml config --quiet
docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml --profile ops run --rm prepare
docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml up -d --no-build queue
docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml exec -T app php artisan queue:restart
docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml exec -T app php artisan queue:failed --no-ansi
```

Check effective mail configuration **without printing values** from the running app. A PASS establishes only that configuration is present; it does not prove Gmail accepted a message:

```sh
docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml exec -T app php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$smtp = config("mail.mailers.smtp");
$ok = $app->environment("production") && config("app.url") === "https://collectiva.plai.ac.id"
    && config("mail.default") === "smtp" && ($smtp["scheme"] ?? null) === "smtp"
    && ($smtp["host"] ?? null) === "smtp.gmail.com" && (int) ($smtp["port"] ?? 0) === 587
    && ($smtp["require_tls"] ?? false) === true && ($smtp["verify_peer"] ?? false) === true
    && blank($smtp["url"] ?? null) && filled($smtp["username"] ?? null)
    && filled($smtp["password"] ?? null) && filled(config("mail.from.address"));
echo $ok ? "mail_config=PASS\n" : "mail_config=FAIL\n";
exit($ok ? 0 : 1);
'
```

The operator should verify outbound port 587 and certificate validation from the application network, send **one** authorized test message through the running application, and confirm receipt in the destination mailbox. Do not use a real participant address for this test. Check email verification and forgot/reset password through the approved private production URL; reset links must use HTTPS, expire, and work once. Check the queue worker status and failed-job count, but do not print failed-job payloads, reset tokens, or message bodies into logs or tickets. If Gmail rejects authentication or delivery, keep registration disabled, correct the private configuration, rerun `prepare`, restart the queue, and repeat the one-message acceptance test. Registration data remains stored when an after-commit email job fails; operators must review failed jobs and retry only after resolving the cause. Delivery can be duplicated if SMTP accepts a message but the worker loses its acknowledgment, so status notifications are not an exactly-once channel.

For the one-message test, the operator can enter an authorized mailbox interactively and pass it over standard input. The command prints only whether the SMTP transport accepted the message; independently check the inbox and spam folder for receipt. Run it only after the effective configuration check passes:

```sh
read -r -p 'Authorized operator test recipient: ' COLLECTIVA_TEST_RECIPIENT
printf '%s\n' "$COLLECTIVA_TEST_RECIPIENT" | docker compose --env-file /PRIVATE/PATH/compose.env -f compose.production.yaml exec -T app php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$recipient = trim((string) fgets(STDIN));
if (! filter_var($recipient, FILTER_VALIDATE_EMAIL) || preg_match("/[\r\n]/", $recipient)) {
    fwrite(STDERR, "invalid_recipient\n"); exit(1);
}
try {
    Illuminate\Support\Facades\Mail::raw("Uji pengiriman email PLAI COLLECTIVA 2027.", function ($message) use ($recipient): void {
        $message->to($recipient)->subject("Uji email COLLECTIVA 2027");
    });
    echo "smtp_accepted=PASS\n";
} catch (Throwable $error) {
    echo "smtp_accepted=FAIL\n";
    exit(1);
}
'
unset COLLECTIVA_TEST_RECIPIENT
```

## Historical container-profile artifact commands (not native NETISH)

These older `/srv/collectiva/build` commands document a separately approved container-profile experiment. Use the native `/var/www/collectiva` procedure at the top of this contract for NETISH. The older commands do not authorize deployment, migration, synchronization, publication or registration activation.

```sh
APPROVED_SHA='REPLACE_WITH_APPROVED_FULL_GIT_SHA'
SOURCE=/srv/collectiva/build/$APPROVED_SHA
RELEASE=/srv/collectiva/releases/$APPROVED_SHA
git clone --no-checkout https://github.com/tb245950-wq/COLLECTIVA "$SOURCE"
git -C "$SOURCE" checkout --detach "$APPROVED_SHA"
test "$(git -C "$SOURCE" rev-parse HEAD)" = "$APPROVED_SHA"
cd "$SOURCE"
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
composer check-platform-reqs --no-dev
export PATH="/opt/nodejs/v24.24.0/bin:$PATH"
node --version
npm --version
npm ci
npm run build
install -d -m 0755 "$RELEASE"
cp -a app artisan bootstrap composer.json composer.lock config database package.json package-lock.json public resources routes vendor "$RELEASE/"
printf '%s\n' "$APPROVED_SHA" > "$RELEASE/bootstrap/release-revision"
php infra/deploy/check-release-artifact.php "$RELEASE" "$APPROVED_SHA"
```

If `lang/` exists in the approved source, include it in the runtime copy. The artifact checker computes SHA-256 for every regular file under the runtime allow-list, sorts path/hash pairs and hashes that JSON tree; `bootstrap/release-revision` is included, while the digest output itself is stored separately in the trusted operator release record. A checksum proves integrity only against that separately approved source and digest. The clean checkout must not contain `public/hot` or a configuration cache. The checker rejects either, as well as `.env`, `storage`, `node_modules` and symlinks. Do not copy Phantom `vendor` or `node_modules` to Debian.

After a separate database approval and private backup/restore verification, the application commands are `php artisan migrate:status --no-ansi` and then `php artisan migrate --database=pgsql --force --no-interaction --no-ansi` from the prepared release with the attached protected production environment. The 2027 synchronization dry-run command is `php artisan app:sync-event-information --edition=2027 --dry-run --create-missing`; apply additionally requires the exact current plan and operator-sealed permit shown earlier. Publication, `ACCOUNT_REGISTRATION_ENABLED=true`, individual competition registration flags and public exposure are distinct later decisions. Use `php artisan queue:restart`, `php artisan schedule:list` and `GET /up` only after the approved release switch; OpenCode supplies the actual FPM, queue, scheduler and Nginx service names.
