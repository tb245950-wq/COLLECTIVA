# Manual production deployment

Campus DevOps operates the existing Ubuntu server. This repository does not deploy automatically. Deploy only an approved `main` revision after local quality checks, image vulnerability review, an isolated restore rehearsal, capacity and network checks, and authorization. New installations default account registration to open; published legal documents remain required before signup. The current unresolved image HIGH and CRITICAL findings require institutional security review; this guide does not approve exceptions.

## Prerequisites and initial configuration

Install Docker Engine and Compose on the approved host under campus policy. Confirm the target and ownership of existing services, available disk and memory, the `172.30.10.0/24` and `172.30.20.0/24` networks, and access to the internal Nginx service with campus infrastructure owners. Do not change DNS, TLS, or the external proxy as part of this procedure. The Compose file publishes no host ports.

The canonical files are `Dockerfile` and `compose.yaml`. App, queue and scheduler use the single locally built `collectiva-app:manual` image. PostgreSQL, Redis, ClamAV, and application storage live under `./data/` relative to the project root. Protect the required `./shared/.env` and the two secret files under `./shared/secrets/`. Keep backups under `./backups/`. See [directory migration](DOCKER_DIRECTORY_MIGRATION.md) before moving an existing deployment. Start from `.env.production.example` only when creating a new environment; retain the existing production `APP_KEY`, database credentials, configuration and storage during updates. Match the application password and PostgreSQL app secret. The PostgreSQL initialization script applies only to a new empty data directory; never reinitialize an existing database. Confirm the existing database identity, storage ownership, restore procedure and host access before the first use of Compose on an existing server.

## Update procedure

1. Use a deployment lock and verify the host, working tree, approved revision and database identity. In the existing checkout, fetch and fast-forward `main` only after checking for local modifications:

   ```sh
   git status --short
   git fetch origin main
   git switch main
   git pull --ff-only origin main
   docker compose --env-file /dev/null config -q
   python3 scripts/deployment/check-network-conflicts.py
   ```

2. Establish a consistent backup window: enable maintenance, stop queue and scheduler, and coordinate all external database and file writers so neither database nor private files change. Take a PostgreSQL `pg_dump` and a private storage archive in that same quiesced window, using the approved campus backup procedure. Verify checksums and demonstrate restoration to isolated paths and a separate database; do not overwrite the live database or files. Stop if this cannot be established. Preserve the production environment and APP_KEY separately in protected backup storage.
3. Record the existing image ID and tag it for rollback before rebuilding (`docker image inspect collectiva-app:manual`; `docker tag collectiva-app:manual collectiva-app:rollback`). Keep the previous source revision and its Compose/configuration files. Review all pending migrations and confirm compatibility with both versions and the existing database. Stop on destructive or unknown migrations.
4. Build the image, scan it manually for HIGH and CRITICAL vulnerabilities, and obtain the required institutional decision before continuing. Never suppress findings or assume an exception is approved:

   ```sh
   docker compose --env-file /dev/null build app
   trivy image --severity HIGH,CRITICAL --exit-code 1 collectiva-app:manual
   ```

5. With writers still quiesced, apply only reviewed, authorized migrations using the newly built image and the existing app configuration. `docker compose --env-file /dev/null run --rm --no-deps app php artisan migrate --force` requires the existing healthy database and Redis; the entrypoint performs production preflight. Stop and investigate any error. Never use `migrate:fresh`, seed production, or reset the database.
6. Update application services with `docker compose --env-file /dev/null up -d --no-build --no-deps app queue scheduler web`, verify `docker compose --env-file /dev/null ps`, then disable maintenance after health checks. Inspect logs and test the approved production URL, login, admin access, queue, scheduler, private document authorization, and scanner behavior with authorized non-destructive checks. Confirm the account registration setting matches the organizer’s intention.

## Legal documents and account registration

After the reviewed additive migrations have run, an authorized administrator with confirmed 2FA must review the privacy policy, terms, and school-consent SOP in **Dokumen Legal**. Enter the officially approved text, version and effective date, then publish each document only after its institutional approval is established. The imported drafts are not approvals and are not published automatically. Existing acceptance records remain in place; only matching version and content evidence can be linked to a published version.

New installations default account registration to open. Existing databases retain their saved setting when upgraded; administrators can change it in **Registrasi Akun**. Signup still requires published privacy and terms documents. Verify the current documents and existing event, competition, registration-period and requirements data. Existing account login is independent of this setting. Verify SMTP delivery, the configured Google callback and document scanning on the relevant features. DevOps does not configure document paths, versions, dates or hashes in the environment.

## Rollback

Stop and assess if health or smoke tests fail. If the previous code is compatible with the current database and data, restore the previous approved source and Compose/configuration, retag the preserved rollback image as `collectiva-app:manual`, and recreate only app, queue, scheduler and web with `--no-build --no-deps`. Verify health and smoke tests. If migration or data compatibility is uncertain, keep maintenance in place and follow the campus incident procedure; database or private-file restoration requires a separately reviewed recovery plan. Never use `down -v`, prune volumes, or overwrite live data as an automatic rollback.
