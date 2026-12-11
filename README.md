# PLAI COLLECTIVA

## Phase 9.5 deployment status

Production beta deployment is not ready and has not been exposed. Host resource pressure/swap activity, missing Nginx/PHP-FPM, unidentified existing listeners, missing approved hostname/rotated Tunnel token/Access policy, SMTP, production DB and backup readiness are blockers. Project-local deployment templates and runbooks are in `infra/deploy/` and `docs/DEPLOYMENT.md`. No production or unrelated service was changed.

## Phase 9.4 — UI/UX overhaul

The existing public, authentication, participant, and administrator interfaces now use a creative festival editorial direction and concise Indonesian copy. The suite passed 154 tests/917 assertions and frontend, Composer, Pint, and PHPStan checks passed; whole-repository formatting and browser verification limitations are recorded in `docs/UI_UX_REDESIGN.md`. Registration remains disabled; this phase does not change backend rules or enable production.

PLAI COLLECTIVA 2027 is organized by Politeknik Artificial Intelligence Budi Mulia Dua for SMA, SMK, MA, and equivalent-level students. Owner-approved rules include free registration, unlimited registration capacity, native website registration replacing Google Forms, PLAITHON maximum five participants, PLAI FLAGHUNT maximum three, PLAI CLASH Mobile Legends with up to five main players and one substitute, flexible PLAISONIC formation, and 10 finalists each for PLAITHON and PLAISONIC. Unconfirmed interpretations and privacy requirements still block real registration activation.

This repository keeps the official Laravel Vue Starter Kit and is the foundation for the event website, participant experience, and administration tools.

## Technology

Laravel 13, PHP 8.5, Fortify, Vue 3, TypeScript, Inertia.js, Tailwind CSS v4, shadcn-vue, Lucide Vue, Vite, PostgreSQL 18, Eloquent, Pest, and npm.

This project intentionally uses no version control. Do not initialize Git or require Git commands in the workflow.

## Production readiness

Registration remains disabled and the application is not cleared for production. Current Phase 9.3.6 evidence and blockers are summarized in `docs/PROJECT_STATUS.md`, `docs/UPLOAD_PERFORMANCE_REPORT.md`, and `docs/PRODUCTION_READINESS.md`. Do not treat successful automated tests as production approval. Production-equivalent PHP-FPM/reverse-proxy verification, resource-safe large-file/concurrency remeasurement, browser recovery verification, and operator approval of the document policy remain outstanding.

## Requirements

- PHP 8.3+ with `iconv`, `PDO`, `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `tokenizer`, `xml`, `dom`, `ctype`, `session`, and `filter` enabled.
- Composer 2.x, Node.js (use a current supported LTS release), npm, and PostgreSQL.

Check PHP modules with `php -m`. On EndeavourOS/Arch, PHP modules are provided by the `php` package; ensure `iconv` is enabled in `/etc/php/php.ini` and restart long-running PHP processes after configuration changes.

## Local setup

1. Install PHP/Composer, Node/npm, and PostgreSQL using the distribution's packages.
2. Configure PHP extensions listed above. Do not use Composer platform requirement overrides.
3. Create a local PostgreSQL database named `plai_collectiva` and a dedicated non-superuser role named `collectiva`. Set a local password if required by PostgreSQL authentication; do not publish it.
4. For tests, check whether `plai_collectiva_test` exists. Run the creation command only if the query returns no row:

    ```bash
    sudo -u postgres psql -Atc "SELECT datname FROM pg_database WHERE datname='plai_collectiva_test';"
    # Only if the query returns no row:
    sudo -u postgres createdb --owner=collectiva plai_collectiva_test
    ```

    Pest/PHPUnit may reset this dedicated test database. Never use the application or a production database for tests.

5. Copy `.env.example` to `.env` only when `.env` does not already exist. Keep existing local credentials intact.
6. Set `APP_KEY` if it is empty, then configure the local database variables:

    ```dotenv
    DB_CONNECTION=pgsql
    DB_HOST=127.0.0.1
    DB_PORT=5432
    DB_DATABASE=plai_collectiva
    DB_USERNAME=collectiva
    DB_PASSWORD=your-local-password
    ```

    Configure `DB_PASSWORD` locally; never publish it. For trust-based local authentication, it may be blank.

7. Install dependencies: `composer install` and `npm ci` when `package-lock.json` exists (otherwise use `npm install`).
8. Run `php artisan config:clear`, inspect `php artisan migrate:status`, then run `php artisan migrate` only after confirming the connection targets the intended local development database.
9. Start the application with `composer run dev`.

For tests, create a separate local PostgreSQL database named `plai_collectiva_test`, owned by `collectiva`. Pest/PHPUnit is configured to migrate and reset only this testing database; never point tests at `plai_collectiva` or a production database.

The local environment must have PHP `iconv` enabled and PostgreSQL running before setup can complete.

## Development commands

```bash
composer run dev
php artisan about
php artisan route:list
php artisan migrate:status
php artisan test
composer run lint:check
composer run types:check
npm run dev
npm run check
npm run types:check
php artisan db:seed
php artisan app:create-admin
```

## Authentication and authorization

Fortify provides registration, login/logout, email verification, password reset/confirmation, optional participant 2FA, and recovery codes. Administrators must verify their email and confirm 2FA before `/admin` access. Public registration always creates a participant. To create an administrator, run `php artisan app:create-admin` in a trusted local terminal and follow its hidden password prompts; verify the account email and complete 2FA setup before using the admin dashboard. No admin account is seeded.

Local email uses the configured mailer. Production SMTP delivery has not been configured or verified; see [Authentication](docs/AUTHENTICATION.md) and [Authorization](docs/AUTHORIZATION.md) for operational and security requirements. Account deletion is disabled pending participant data-retention policy.

## Production build

```bash
npm run build
```

Use deployment-specific environment settings, `APP_DEBUG=false`, secure HTTPS, and managed secret storage in production. Never expose `.env` or production credentials.

## Troubleshooting

- **Composer reports `ext-iconv` missing:** verify `php --ini`, `php -m`, and `/etc/php/php.ini`; enable the installed extension, then rerun `composer install`.
- **Composer cannot reach Packagist:** check DNS and network access, then retry without changing dependency constraints.
- **PostgreSQL connection refused:** check `systemctl status postgresql`, `pg_isready`, the local database, role, and `.env` credentials. Never initialize over an existing cluster.
- **PHP PostgreSQL driver missing:** ensure `pdo_pgsql` and `pgsql` appear in `php -m`.
- **Vite assets are missing:** install npm dependencies and run `npm run build`.
- **Tests cannot connect to PostgreSQL:** create `plai_collectiva_test` locally and verify the `collectiva` role can connect. The isolated testing configuration in `phpunit.xml` must not point at production or valuable local data.

## Current phase

Phase 9.3.6 — Resource Optimization & Final Upload Verification. The current automated suite passes at 154 tests/917 assertions and static/frontend checks pass. Large-file/concurrency remeasurement was withheld because the host had high swap use and prior scanning crossed the 2 GiB available-memory safety threshold. No browser surface or isolated PLAI FPM/proxy runtime was available. Uploads remain private and fail-closed; registration and production activation remain off. See `docs/UPLOAD_RESOURCE_OPTIMIZATION.md` and `docs/UPLOAD_PERFORMANCE_REPORT.md`.

Phase 9.2.1 approved business rules and Phase 9.1 organizer event information are documented in `docs/COMPETITION_BUSINESS_RULES.md`, `docs/OFFICIAL_EVENT_INFORMATION.md`, and `docs/EVENT_SOURCE_DISCREPANCIES.md`. Seed records remain drafts until reviewed and published by an authorized administrator.

Phase 9.0.1 completes public About, FAQ, and Contact destinations and verifies public, participant, and administrator navigation inventories. See [Navigation Map](docs/NAVIGATION_MAP.md) and [Page Inventory](docs/PAGE_INVENTORY.md).

Phase 7 administrator management foundations include event and competition controls, requirements, schedules, announcements, registration review, private document access, and administrative activity. Document review is separate from registration decisions. CSV export is deferred; no registration or finalist selection is automatically enabled.

Public routes and the Phase 5/6 participant registration and dashboard flows remain protected and database-driven. Admin business routes require authenticated, verified administrators with confirmed 2FA. Phase 9.3 adds a separate additive document lifecycle migration; its database-backed behavior still needs local verification.

Before applying pending schema updates, verify `.env` points to the intended local development database with `php artisan migrate:status`. The Phase 9.3 migration is additive; do not run it against production or an unconfirmed database target.

Run `npm run check`, `npm run types:check`, and `npm run build` for frontend verification. Run `composer run lint:check`, `composer run types:check`, and `php artisan test` against the isolated `plai_collectiva_test` database for PHP verification.

Run `php artisan migrate` only after confirming `.env` points to the local `plai_collectiva` development database. Run `php artisan test` only with `phpunit.xml` targeting the isolated `plai_collectiva_test` database. The project does not use Git or any version control workflow.
# COLLECTIVA
