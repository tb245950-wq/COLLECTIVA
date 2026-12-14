# Production Readiness — Go/No-Go

> **14 December 2026 update:** The project operator approved the registration window, team sizes, one-account-per-edition policy, free unlimited capacity, school delegation PDF, and ClamAV. Older statements below calling those decisions unresolved are superseded by [the registration launch audit](REGISTRATION_LAUNCH_AUDIT_2026_12_14.md). Institutional legal approval, live scanner and database verification, and campus production activation remain separate gates. This update does not authorize VPS access or service startup.

> **Retention continuation:** The operator requested removal of competition-specific personal data within 30 days of official event closure. The additive metadata migration and a technical draft are in [RETENTION_POLICY_DRAFT.md](RETENTION_POLICY_DRAFT.md). They do not implement deletion or establish institutional approval. Keep the retention launch flag false until the institution approves the inventory, exceptions, legal wording, backups, and controlled execution procedure.

## Phase 9.5 deployment audit (2026-12-10)

**Decision: NOT READY FOR PRODUCTION BETA.** No application was deployed or exposed. Host safety is marginal: 4 CPUs, 15 GiB RAM, 2.36 GiB `MemAvailable` in the initial snapshot (later 2.69 GiB), 13.1–14.5 GiB swap used with measured swap-in/out, load 4.33 initially and up to 15 runnable processes, and a ClamAV process near 986 MiB. Keep the 2 GiB floor; do not start additional FPM/app load or run upload tests while swapping remains active. Nginx/PHP-FPM are absent, ports 8080/8083 are occupied by unidentified listeners, and no `/var/www/collectiva` release was created.

PostgreSQL is active and loopback-only, but production DB identity/role/backup were not verified or created: local `psql` role `partrick` does not exist and noninteractive `sudo -u postgres` requires a password. ClamAV Compose service is running and healthy on loopback-only host port 13310. Cloudflared is active but tunnel ownership/hostname/token were not inspected; rotate the previously shared token before use. The approved hostname, Access allow-list, SMTP, production DB, and backup/restore are missing. No system packages, DB, services, tunnel, migration, or activation flag were changed.

Three local-only deployment templates were added under `infra/deploy/`. A private staged release exists at `/home/partrick/.local/share/collectiva-production/releases/20261210-beta1` (no environment file, tests, docs, development storage, or SQLite file); Composer production install and platform checks passed, and its production-mode route list returned 64 routes. The Vite manifest had 77 entries and its app entry existed. Trusted-proxy handling is opt-in and restricted to explicit addresses; its two focused tests passed (4 assertions). The full regression suite was not rerun because of host pressure. PHP syntax checks passed. No app origin was started. See `docs/PRODUCTION_BETA.md`, `docs/DEPLOYMENT.md`, and `docs/CLOUDFLARE_DEPLOYMENT.md`.

## Phase 9.3.6 readiness decision (2026-12-10)

**Production activation: NOT READY. Public registration: DISABLED.** Automated regression and source-level upload correctness checks pass, but this is not production clearance. Host safety prevented new large-file/concurrency benchmarks; no browser was connected; no isolated PLAI PHP-FPM/reverse-proxy runtime was available; document acceptance policy and performance targets still need explicit operator approval; monitoring, restore and deployment evidence remain separate release gates. See `docs/UPLOAD_PERFORMANCE_REPORT.md`, `docs/DOCUMENT_ACCEPTANCE_POLICY.md`, and `docs/PRE_PRODUCTION_ACTIVATION_RUNBOOK.md`.

## Prior Phase 8 assessment (historical; current decision is above)

**Status: Not ready for launch.** Core public and participant surfaces, phase 7 admin management foundation, explicit publication filtering, ownership checks, private storage, and fail-closed registration checks are present. Static quality checks and production asset build pass in the audit workspace. Full regression testing could not connect to PostgreSQL in this execution environment. Admin review transitions are deliberately unavailable until quota semantics are approved. Dependency advisory checks and browser testing were blocked by network/browser availability.

## Infrastructure readiness

**Status: Not assessed/deployed.** Before deployment, choose compatible hosting with the document root set to Laravel `public/`; provision supported PostgreSQL and a restricted application role; set actual HTTPS `APP_URL`, unique `APP_KEY`, `APP_DEBUG=false`, secure cookie behavior, private document storage, SMTP, queue/cache/session infrastructure, log access/rotation, monitoring, and tested encrypted backups. Do not expose PostgreSQL or private storage publicly. No server was configured in Phase 8.

## Organizer readiness

**Status: Blocked.** Organizer approval is still required for registration deadlines, quota unit/consuming states/release rules, duplicate and multiple competition policy, eligibility, team rules, revision deadlines, required documents/declarations, privacy notice, guardian-consent applicability, data/document retention and deletion, export purpose/access, and administrative responsibilities.

## Go/no-go criteria for Phase 9

No-go until: the full PostgreSQL test suite passes locally; dependency advisories are reviewed online; browser/keyboard/mobile checks run; real concurrency tests are completed for any enabled quota path; organizer/privacy decisions are documented; a production domain and HTTPS are verified; private storage and SMTP are configured; backups are encrypted and restore-tested in a disposable environment; and operational incident/access responsibilities are assigned. Keep real registration closed until its readiness resolver is satisfied by approved configuration.
