# Testing Report — Phase 8

## Phase 9.6.1 — public competition navigation

The focused Pest run on the verified loopback PostgreSQL database `plai_collectiva_test` passed 15 tests and 371 assertions (PublicCompetitionNavigationTest, PublicWebsiteTest and ProductionViteTest). The navigation projection was exercised on all nine public page types with published, closed, cancelled, draft, previous-edition and future-edition fixtures. PHPStan on the public controller, Pint on the changed PHP files, the frontend format/lint check on five files and TypeScript all passed.

Chromium exercised compiled pages at 320, 375, 390, 768, 1024, 1280, 1440 and 1920 px. The harness intercepted HTTPS requests and served actual Laravel/Inertia test responses without starting an application server. Checks covered all four detail links, a changed slug, the directory, active markers, noninteractive prelaunch previews, pointer and keyboard toggling, tab and arrow navigation, focus after Escape and navigation, desktop outside click, inline mobile disclosure, reduced motion and viewport bounds. On desktop the hero retained its position when the panel opened. Browser coverage used public pages only. [Desktop](evidence/phase_9_6_1/competition-nav-desktop.png) and [mobile](evidence/phase_9_6_1/competition-nav-mobile.png) captures show synthetic published records.

The production build passed and validated 80 manifest entries. A production-mode HTTPS FAQ render connected to the isolated test database and ignored a temporary stale hot marker. All 26 script and link references resolved to local files. There was no public/hot file, external asset request or HMR request. Live deployment, physical devices and assistive-technology readers were not tested.

## Phase 9.6 — festival homepage and partnerships (2026-12-11)

- Verified the connection used the PostgreSQL database `plai_collectiva_test` through loopback before testing. Focused Pest run across EventPartnershipTest, PublicWebsiteTest, AdminManagementTest, TrustedProxyTest and ProductionViteTest passed **27 tests, 372 assertions**. Coverage includes role and confirmed 2FA, edition and category ownership, draft visibility, orders, search, real logo replacement, URL/MIME/size/dimension rejection, audit records and stale hot-file behavior.
- The default PHPStan 128 MiB worker exhausted its limit. PHPStan passed with zero errors at 512 MiB. Full Pint check passed. Laravel listed 101 routes including vendor routes. TypeScript passed. Vite+ checked the 12 changed frontend source files for format and 11 lintable files with no findings. Repository-wide `npm run check` stopped on existing formatting in `docs/PHASE_9_3_6_VERIFICATION_REPORT.md`, `docs/UPLOAD_PERFORMANCE_REPORT.md`, and `docs/evidence/phase_9_3_6/host-snapshot.json`.
- Final production build passed in 8.59 seconds. The release check verified 81 manifest entries, referenced chunks, the compiled font stylesheet, absence of public/hot and absence of development-server asset references. Production container resolution selected the manifest-only Vite binding. Served assets in the simulated HTTPS page used the same origin. Node-side URL parsing fallbacks in dependencies are not asset requests.
- Chromium loaded actual Laravel/Inertia homepage HTML and compiled assets with request interception, without starting an application or tunnel service. Two fixture states (prelaunch and a published edition with competitions, a schedule, an announcement and a partner) passed at **320, 375, 390, 768, 1024, 1440 and 1920 px**. The edition fixture was rolled back and a local artwork stand-in supplied the test logo. Verified page scroll width, publication-dependent partner markup, absence of an empty gallery, keyboard FAQ toggling, mobile menu and Escape behavior, reduced-motion mode, no browser exceptions, missing asset requests or external fetches. Only the public homepage was reviewed in the browser. [Desktop capture](evidence/phase_9_6/home-desktop.png) and [mobile capture](evidence/phase_9_6/home-mobile.png).
- Full regression and upload benchmarks remain deferred under the host resource gate. Swap use rose from 4229 to 5639 MiB during this session, with observed kernel memory pressure. Live TLS/proxy behavior, screen-reader assessment and administrator browser interactions were outside this verification. No development or production migration, publication, or deployment was performed.

## Phase 9.3.6 verification update (2026-12-10)

The current full suite passed: **154 passed, 917 assertions, 19.896 seconds**. `npm run check` passed (162 formatted and 97 linted files); TypeScript passed; production build passed (3,833 modules; optional Fontaine optimization notice); Composer validation and platform checks passed; Pint passed; PHPStan passed with 0 errors at a 512 MiB limit. Route listing showed 64 routes. The development DB identity was sanitized and verified as local `plai_collectiva` on loopback; all migrations, including the Phase 9.3 lifecycle migration, report `Ran`. Migration status was read-only.

No upload performance or concurrency benchmark was run because current host swap use was about 14.75 GB and the prior Phase 9.3.5 scan crossed the 2 GiB available-memory guard. CUA reported no connected browser/apps. No PLAI-specific isolated PHP-FPM/reverse proxy runtime was available. Composer and npm audits completed with zero advisories/vulnerabilities. Registration and production activation remain disabled. Evidence: [Phase 9.3.6](evidence/phase_9_3_6/).

## Phase 9.3.5 verification update (2026-12-10)

This update supersedes earlier “pending” statements below. The full suite passed against explicitly pinned `plai_collectiva_test`: **154 passed, 0 failed, 0 errors, 0 skipped; 917 assertions; 16.67 seconds**. Frontend format/lint passed (162 files formatted; 97 linted), TypeScript and production build passed (3,833 modules; optional `fontaine` notice), Composer validation/platform checks, Pint, and PHPStan at 512 MiB passed. Route listing showed 64 routes; all test database migrations reported `Ran`; `php artisan about` identified the testing environment, debug off and PostgreSQL driver.

Verification evidence includes two concurrent 512 KiB clean PDF uploads with matching checksums, a repeatable 100 MiB upload (63 chunks; 4.761 s chunk transfer; 25.499 s finalization; clean scan and matching checksum), browser recovery after a network interruption and reload, automatic browser retry after a simulated 429/`Retry-After`, and safe handling of a simulated login redirect during upload. The host RAM guard was crossed during the 100 MiB scan (minimum observed available 2,069,938,176 bytes), so 5/10-user full concurrency and repeated 250/500 MiB timing were not run. No production-equivalent PLAI PHP-FPM/proxy runtime was available. Registration remains inactive and production readiness remains blocked. See [Phase 9.3.5 Verification Report](PHASE_9_3_5_VERIFICATION_REPORT.md) and its [raw evidence](evidence/phase_9_3_5/).

## Phase 9.3.2 verification update (2026-12-10)

See [Phase 9.3.2 Verification Report](PHASE_9_3_2_VERIFICATION_REPORT.md) for infrastructure and migration evidence. Current full suite result after the upload/scanner work: **148 passed, 0 failed, 0 errors, 0 skipped; 881 assertions; approximately 15 seconds**, against isolated `plai_collectiva_test`. Frontend format/lint, TypeScript and production build passed. Composer validation/platform requirements and Pint passed. PHPStan required a 512 MiB process limit because the CLI default memory limit is 128 MiB; its final outcome is recorded in the Phase 9.3.2 report.

Headless browser testing confirmed the synthetic registration start/edit wizard and no horizontal overflow at 320, 375, 768, 1024 and 1440 pixels. A browser-originated document upload attempt did not create a document, so upload E2E remains blocked. The 5–500 MiB performance matrix, concurrent HTTP profiling, host scheduler execution, and production runtime are not verified. Do not infer these from the PHP feature suite or the local scanner.

The persistent development database migration was authorized, backed up, and applied; test data and production databases were not targeted. Registration remains inactive.

## Phase 9.3.1 verification update (2026-12-10)

The Phase 8 result below is a historical snapshot. Host inspection found PostgreSQL already healthy; the earlier connection failure was sandbox loopback isolation. The dedicated `plai_collectiva_test` database was verified distinct from development and empty of user, registration, document, event, and competition rows before running tests. The Phase 9.3 additive migration was applied, rolled back, and reapplied only on that test database. Full `php artisan test`: **135 passed, 0 failed, 0 errors, 0 skipped; 804 assertions; 15.6 seconds**. The migration remains pending on persistent development DB. No production DB was accessed.

Current quality gates: `npm run check`, `npm run types:check`, `npm run build`, `composer validate`, `composer check-platform-reqs`, Pint, and PHPStan all passed. `php artisan route:list --except-vendor` listed 64 routes; `php artisan about` passed. Browser, scanner, actual HTTP upload settings, and large-file tests remain pending. See [Phase 9.3.1 Verification Report](PHASE_9_3_1_VERIFICATION_REPORT.md) for exact limitations.

## Baseline and execution environment

- Runtime reports Laravel 13.46.0, PHP 8.5.13, local environment, PostgreSQL configured, Asia/Jakarta. `php artisan about` reports debug enabled for the current local environment; `.env` was not inspected or changed.
- `php artisan route:list -vv`: passed; 83 routes were listed. The admin route group displays `auth`, `verified`, `role:admin`, and `admin.2fa`.
- `php artisan migrate:status`: blocked because this execution environment cannot connect to `127.0.0.1:5432` for `plai_collectiva`. No migrations or resets were run here. The developer separately reported applying the admin audit migration locally and later reported the prior test suite passed; the local final counts were not supplied.
- `php artisan test --list-tests`: 119 test entries listed. Pest's full run expands the discovered suite to 121 tests.
- Current full `php artisan test`: 121 tests, 2 passed, 119 setup errors, 6 assertions. Both passes are the isolated security-header tests; the other tests stop before their bodies because `plai_collectiva_test` at `127.0.0.1:5432` refuses the connection. This is an infrastructure block, not assertion failures.

## Phase 8 changes and checks

- Added 2 isolated `SecurityHeadersTest` unit tests: 2 passed, 6 assertions.
- Added an admin registration queue data-minimization regression test. It is present but has not run because it requires PostgreSQL.
- `composer validate`: passed.
- `composer check-platform-reqs`: passed.
- `composer run lint:check` (Pint): passed after formatting.
- `composer run types:check` (PHPStan): passed with 0 errors.
- `npm run check`: passed (120 formatted; 94 linted without warnings).
- `npm run types:check`: passed.
- `npm run build`: passed (3827 modules transformed); optional Fontaine optimization notice remains.
- `composer audit`: not completed; Packagist DNS/network unavailable (`curl error 6`).
- `npm audit`: not completed; npm advisory endpoint DNS/network unavailable (`EAI_AGAIN`). No package changes were made.
- Browser verification: unavailable; CUA reports no connected browsers/apps.

## Assertions and final status

The current run reports 121 tests: 2 passed (6 assertions) and 119 setup errors (no assertions from the affected tests). The admin serializer regression and full suite require a working isolated PostgreSQL `plai_collectiva_test` database.

Run locally after confirming PHPUnit targets only the isolated test database:

```bash
php artisan test --filter=SecurityHeadersTest
php artisan test --filter=AdminManagementTest
php artisan test
```

The developer should report the final passing/failed/skipped test and assertion counts. No test result from this audit is presented as a full-suite pass.
## Phase 9.8.1 verification (2026-12-12)

- Full Pest: **164 passed, 0 failed; 1,188 assertions** on isolated PostgreSQL.
- TypeScript, frontend check, Pint, and PHPStan (0 errors): passed.
- Production Vite build: passed; 88 manifest entries; `public/hot` absent.
- Chromium fixtures: passed at 320, 375, 390, 768, 1024, 1440, and 1920px.
- Public homepage, Four Arenas, dropdown, four competition details, overflow,
  console errors, and HMR/localhost request checks: passed.
- Admin/participant browser pages were not opened in this public fixture run.
## Phase 9.8.5 verification

- Focused public/dashboard Pest: 19 passed, 521 assertions.
- TypeScript, frontend check, Pint, dan PHPStan: passed.
- Production build: passed, 87 manifest entries.
- Chromium announcement navigation: passed pada 320, 375, 390, 768, 1024,
  1440, dan 1920px; overflow, Escape, mobile accordion, dan console/network
  checks lulus.
- Full suite setelah perubahan ini belum dijalankan.
