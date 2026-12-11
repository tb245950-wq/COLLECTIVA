# Backup and Recovery Preparation

## Scope

Coordinate PostgreSQL backups with private participant-document backups and any public guidebooks so database metadata and file objects represent the same recovery point. Include application source and a separately protected recovery path for environment secrets; never put `.env`, credentials, participant documents, or backups in public web storage.

## PostgreSQL backup outline

Run from a controlled host using a restricted database account and password prompt or protected `.pgpass` file with restrictive permissions. Do not place passwords in command arguments or shell history.

```bash
umask 077
pg_dump --host="$PGHOST" --username="$PGUSER" --format=custom --file="$BACKUP_FILE" "$PGDATABASE"
```

Set the non-secret `PGHOST`, `PGUSER`, `PGDATABASE`, and `BACKUP_FILE` values for the intended source. Supply the password through a protected `.pgpass` entry or an interactive prompt, not a command argument.

Encrypt backup artifacts before moving them to approved storage. Retention period, encryption key custody, backup access, and off-site location require organizer approval. These are recommendations only; no backup was created.

## Private files

Back up the private participant document volume separately using an access-controlled tool and encryption. Coordinate start/end time with the database snapshot and record a manifest/checksum without logging filenames publicly. Do not expose the private volume through `public/storage`.

## Restore verification

Restore only into a separately named disposable database and private test volume. Never use restore commands against development or production without an explicit maintenance procedure. Validate migration state, row counts without exposing PII, document existence, and authorized application downloads using synthetic accounts. No restore test has been performed; recovery readiness is unverified.

## Operational decisions

The organizer must approve backup frequency, retention, encryption-key custody, restore-point objective, recovery-time objective, authorized operators, and deletion schedule. Document production access controls and test restore after deployment.
