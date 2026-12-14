# Testing Report — Phase 8

## Phase 9.10.2 focused verification before provisioning

- Focused `ProductionSyncApplyGuardTest`: first run failed 1 of 4 tests because the new directory check rejected a safe sticky `/tmp` fixture. The rule was corrected to require sticky protection and non-runtime ownership for writable parent directories; rerun passed **4 tests, 29 assertions**.
- PHPStan passed with zero errors. Pint on the changed guard and test passed. `npm run check` initially found formatting in two new documents; those were fixed and the rerun passed **129 formatted files, 112 linted files**, zero findings. `git diff --check` passed.
- The Phase 9.10.1 full-suite result of 203 tests/1,485 assertions is historical for this continuation. A new full run, production-like positive rehearsal, protected permit, restore and independent-process concurrency verification remain pending operator provisioning. No existing database was modified.

## Phase 9.10.1 verification (2026-12-12)

- Read-only local PostgreSQL identity and migration status: `plai_collectiva`, role `collectiva`, `127.0.0.1/32:5432`, eleven applied and four pending migrations. No migration or synchronization apply ran.
- Focused Pest after production-guard/contact changes: **22 passed, 167 assertions**. Final full Pest on isolated `plai_collectiva_test`: **203 passed, 1,485 assertions**. Unit checks cover disabled default, target/environment/revision mismatch and permit mismatch/expiration. A positive production-like permit, backup/restore and concurrent apply rehearsal was not possible without a separately provisioned isolated target and protected evidence files; this remains a release gate.
- PHPStan: passed, zero errors. Pint on changed PHP: passed. Frontend `npm run check`: 128 files formatted, 112 linted, zero warnings/errors. Vue TypeScript: passed. The first frontend check flagged formatting in the new NETISH document; it was fixed before the passing run.
- Production `npm run build`: passed, 90 Vite entries and local fonts validated. Synthetic artifact validation passed with a matching revision file and rejected a mismatched revision and `public/hot`. No actual Debian/NETISH release artifact was built or validated.
- Dependency audits were not repeated because no dependency manifests or lockfiles changed in Phase 9.10.1; the Phase 9.10 Composer and npm results remain the latest audit evidence. No browser or Chromium surface was available in this session. NETISH runtime and browser checks remain unverified.

## Phase 9.10 verification (2026-12-12)

- Initial `php artisan migrate:status --no-ansi` confirmed 11 applied and four pending migrations on local `plai_collectiva`; this was read-only. The test suite used the isolated PostgreSQL `plai_collectiva_test` target defined by `phpunit.xml`.
- Focused Pest: 21 passed, 146 assertions for schedule, unlimited capacity, availability, synchronization and public contact. Full Pest after the production build: **200 passed, 1,461 assertions**.
- `composer types:check`: passed, zero PHPStan errors. `vendor/bin/pint --test` on the two changed PHP scripts: passed. `npm run check`: 125 formatted files and 112 linted files, zero warnings/errors. `npm run types:check`: passed.
- `composer validate --no-interaction` and `composer check-platform-reqs --no-dev`: passed on Phantom. Production-mode route enumeration with `ACCOUNT_REGISTRATION_ENABLED=false` returned no `/register` route (`[]`); this is a local configuration simulation, not a NETISH runtime check.
- `npm run build`: passed, 90 Vite entries and local font stylesheet verified. The existing Vite checker was also run directly and passed. A synthetic sanitized runtime tree passed the new artifact checker; adding `public/hot` caused the expected rejection. This does not certify a production artifact.
- `composer audit --locked --no-interaction`: no advisory found. `npm audit --omit=dev --audit-level=moderate`: zero vulnerabilities. The first sandboxed network attempts failed at DNS; the authorized reruns reached the registries and produced the stated results.
- `git diff --check`: passed. No new Phase 9.10 browser or NETISH runtime verification was performed. Historical browser evidence covers selected public pages, widths and registration-disabled routes only; see `docs/evidence/task_c/release-readiness-2026-12-12.md`.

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


## Phase 9.8.7

Phase 9.8.7 baseline before changes was 164 tests and 1,188 assertions. The first post-change run overlapped a production build and failed one test while Vite replaced font assets; the suite was rerun sequentially after the build.

Sequential rerun after the build passed 171 tests and 1,263 assertions on the isolated PostgreSQL test database. TypeScript, frontend formatting and lint, Pint and PHPStan passed. The production Vite check verified 89 entries. Browser screenshots available for the pre-change home and login; post-change browser verification remains pending.

## Phase 9.8.8

The local dry-run found only a 2026 draft event and stopped without writes. The isolated PostgreSQL suite passed 173 tests and 1,279 assertions before the final seed-description edit. The subsequent focused seeder and synchronization tests passed 3 tests and 25 assertions. TypeScript, frontend lint and formatting, Pint, PHPStan, Composer validation and non-development platform requirements passed. The production build verified 89 Vite entries. Browser verification was not performed for this phase. Test-only synchronization is partial and does not establish non-test synchronization readiness.

## Phase 9.8.8 provisioning continuation

The final full isolated PostgreSQL regression completed with 174 tests and 1,291 assertions. TypeScript, frontend checks, Pint, PHPStan, Composer validation and platform checks passed. The production build verified 89 manifest entries. Chromium browser verification and screenshots for this continuation have not been performed. The local dry-run reported one new draft 2027 event, four draft competitions, and 14 timeline records. Non-test apply remains blocked until safety safeguards and a complete reviewed plan exist.

## Phase 9.8.8 closure continuation

Headless Chromium captured desktop and mobile screenshots of the four competition detail pages using a synthetic published event in the isolated PostgreSQL test database. Screenshots alone do not verify all viewport sizes, keyboard behavior, console, network, admin pages or accessibility. A private backup was created and archive listing passed; restore rehearsal was blocked by missing CREATEDB permission. No local non-test database apply was executed.

Final regression after the closure continuation passed 174 tests and 1,293 assertions. TypeScript, lint/formatting, Pint, PHPStan, Composer validation, non-dev platform checks and production build passed. The Vite verifier reported 89 entries. Only desktop 1440 and mobile 390 screenshots were captured, with no interactive, network or console assertions.

## Reviewed-plan continuation

Focused synchronization tests verify missing and existing editions, historic preservation, audit records and stale-plan rejection. Non-test apply remains blocked. Browser screenshots and restore limitations from the previous continuation remain applicable.

Reviewed-plan continuation: final isolated PostgreSQL regression passed 175 tests and 1,296 assertions. TypeScript, frontend formatting/lint, Pint, PHPStan, Composer validation, non-development platform checks and production build passed; 89 Vite entries verified. Restore rehearsal and full browser verification remain pending as described above.

## Task B continuation

The isolated PostgreSQL full regression passed 177 tests and 1,305 assertions. PHPStan and Pint passed. A two-session NOWAIT experiment demonstrated contention on a synthetic competition row but did not exercise concurrent application requests. No non-test apply occurred.

## Task B.1

Focused PostgreSQL tests exercised timeline creation, previously synchronized changes, chronological ordering, competition associations, manual record preservation, edited and stale-plan conflicts, uniqueness and transaction rollback on synthetic audit failure. See final report for full regression count. Local dry-run remained read-only and reported no existing 2027 event. No non-test migrations or apply were run.

Final Task B.1 isolated PostgreSQL full regression passed 181 tests and 1,326 assertions. Pint and PHPStan passed. No non-test migration or apply was performed.

## Task B.2

The final full isolated PostgreSQL regression passed 187 tests and 1,361 assertions. An earlier run overlapped further source edits and one stale-plan output assertion failed; the focused rerun and subsequent full run passed after edits stopped. Pint, PHPStan, TypeScript, frontend checks and production build passed. The build verifier reported 89 manifest entries. Local non-test dry-run stopped because the timeline and structured-content migrations have not been applied.

## Task B.3 final verification

Focused authorization and administrator tests passed 14 tests and 88 assertions. After all source changes, the isolated PostgreSQL full suite passed 188 tests and 1,366 assertions. Pint, PHPStan, TypeScript, frontend lint/formatting, Composer validation, non-dev platform requirements and production build passed. Vite verified 89 entries and public/hot was absent. A single actual CLI synchronization process was observed waiting on an event lock while a separate SQL transaction modified the event; stale-plan rejection preserved the draft and avoided a success audit. This is not the requested complete set of concurrent application scenarios.

A separate migration rehearsal restored the private archive and successfully ran four pending migrations. Two concurrent actual synchronization processes were observed waiting on the event lock, then produced one success and one stale-plan rejection. An actual sync process and the authorized content-draft service were also observed waiting and completed in serialized order, with draft fingerprint cleared and registration disabled. These are partial concurrency experiments, not the full required application matrix.

Final rerun after permitting the explicitly authorized migration rehearsal database passed 189 tests and 1,369 assertions on the isolated PostgreSQL test database. Pint, PHPStan, TypeScript, frontend lint/formatting, Composer validation and non-development platform checks passed. Production build verified 89 Vite manifest entries. The restored 2026 event and its four original competition fields fingerprint identically to the local source. The previously archived local database contained no registrations or documents; synthetic legacy rows present before the migration sequence have not been rehearsed. Complete concurrent application test coverage remains incomplete.

Final regression after the legacy rehearsal allowlist and rollback assertion changes passed 189 tests and 1,372 assertions. Pint, PHPStan, TypeScript, frontend checks, Composer validation, platform requirements and production build passed; the Vite verifier reported 89 entries. Synthetic legacy fixture fingerprints and file checksum matched after migrations and 2027 sync. The concurrent StartRegistration and SubmitRegistration results are documented in the concurrency evidence; remaining application paths were not tested concurrently.

Further B.3 verification exercised authenticated HTTP participant and 2FA administrator mutations against synchronization, simultaneous roster creation and a bounded lock-timeout StartRegistration. Results and limitations are in `docs/CONCURRENCY_TESTING.md` and task-b3 application-races evidence. These isolated HTTP experiments occurred after the final 189-test regression; no application source code changed afterward.

## Task C beta UI

Final isolated PostgreSQL regression passed 190 tests and 1,374 assertions. A focused public competition run passed 21 tests and 465 assertions before the final registration-gate test was added. TypeScript, frontend formatting/lint, Pint and PHPStan passed. Production build verified 90 Vite entries. Chromium results and screenshots are recorded in `docs/evidence/task_c/verification.md`. Local non-test event data, production runtime, full WCAG compliance, and Task B.3 safeguards were not verified by this UI review.
## Registration launch candidate — 2026-12-13

Before any test database mutation, the effective Laravel connection was verified as `APP_ENV=testing`, PostgreSQL `plai_collectiva_test` on local `127.0.0.1:5432`, role `collectiva`, with array cache/session/mail and sync queue. `tests/TestCase.php` now repeats this check before each test setup. The operator explicitly authorized this test database; no other existing database was refreshed. The final Pest run passed **217 tests, 1,556 assertions**. Focused OAuth tests passed **12 tests, 62 assertions**; email/password registration and authentication passed **14 tests, 60 assertions**. OAuth success tests use Socialite fake profiles; the state mismatch test exercises the real provider's pre-network state rejection. No real Google or GitHub end-to-end callback was tested.

PHPStan passed with zero errors using the project's 1 GiB analysis limit. Pint, TypeScript, and `npm run check` passed. The final `npm run build` passed with **91 Vite entries** and local fonts after the pre-existing development `public/hot` marker was temporarily moved; the marker was restored afterward. A sanitized actual release artifact tied to an approved commit has not been assembled. `composer audit --no-interaction` and `npm audit --omit=dev --audit-level=high` each reported zero vulnerabilities. No current browser QA was performed.
# Verification update — 2026-12-13

The latest full isolated PostgreSQL run passed **230 Pest tests / 1,657 assertions** against `plai_collectiva_test`. Focused registration activation and calendar tests passed 7 tests / 71 assertions. PHPStan passed with a 512 MiB per-worker limit after its default 128 MiB worker limit caused a resource error; Pint, TypeScript, frontend formatting and lint passed. The frontend compiled successfully. The combined `npm run build` command initially failed because the local Vite server left `public/hot`; after removing that generated HMR marker, `php infra/deploy/check-vite-assets.php` passed with **101 Vite manifest entries** and local fonts. This is source/build verification on PHANTOM, not a Debian release artifact or NETISH browser smoke test. Mock Google OAuth tests do not prove the real provider callback or SMTP delivery.

## Registration continuation — 2026-12-14

The first full run on a newly initialized temporary PostgreSQL cluster returned 266 passed and 11 failed out of 277 tests. Three live ClamAV integration tests could not reach port 13310. Eight synchronization tests failed because their test-only identity guard still expected port 5432; the guard was updated to verify the temporary cluster's data directory and port 55432. The focused synchronization rerun passed 12 tests and 68 assertions. The final full run excluding only the three tagged `live-scanner` tests passed **274 tests and 2,004 assertions**. PHPStan, Pint, frontend formatting/lint, TypeScript, and production Vite build passed; the build verifier reported 103 entries. The temporary test cluster avoided resetting an existing database. See `ENGINEERING_REPORT_2026_12_14.md` for scope and readiness limits.
