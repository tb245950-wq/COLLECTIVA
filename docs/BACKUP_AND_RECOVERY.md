# Backup and recovery

On 2026-12-12 a custom-format `pg_dump` of local PostgreSQL database `plai_collectiva` was saved privately to `storage/app/private/backups/plai_collectiva_20261212_phase988.dump` with mode 0600. Size 98138 bytes; SHA-256 `de5112fb60eeeb7f03705b341ed84404a6b026fd3aea2ac1bbaf577e342f1c32`. `pg_restore --list` succeeded. PostgreSQL client and server version 18.7 matched.

Restore rehearsal could not begin: `createdb --no-password -h 127.0.0.1 -U collectiva plai_restore_phase988_20261212` returned `permission denied to create database`. A database administrator must provision a uniquely named isolated rehearsal database owned by the application role or grant appropriately scoped creation permission. Never restore over the existing database. After provisioning, an operator can use `pg_restore --no-password -h 127.0.0.1 -U collectiva -d <isolated-rehearsal-database> <private-backup-file>` and compare schema and aggregate record counts. Do not put credentials in arguments. A readable archive listing is not a verified restore.

## Restore rehearsal completed

The administrator provisioned `plai_collectiva_restore` on 127.0.0.1. Before restore, it was owned by `collectiva` and contained no non-system relations, extra extensions or other active sessions. The existing archive checksum and mode 0600 matched the original record. This command completed with exit 0:

```sh
pg_restore --no-password -h 127.0.0.1 -U collectiva -d plai_collectiva_restore --single-transaction --exit-on-error --no-owner --no-privileges storage/app/private/backups/plai_collectiva_20261212_phase988.dump
```

The destination is now populated and must not be restored over without a separately reviewed empty target. Source and restored database each had 22 public tables, 253 constraints, 71 indexes and 11 migration records. All 22 public table row fingerprints matched the source at verification time. Previous backup-time counts also matched: one event, four competitions, zero timelines, registrations, competition requirements and announcements. The source counts did not change during restore.

Column definitions, index definitions, migration history and constraint name/type/validation inventories matched. The textual definitions of 20 CHECK constraints differed in cast serialization; semantic equivalence was not independently proved. Review these expressions before treating recovery verification as complete. See `docs/evidence/phase_9_8_8/recovery-verification.md`.

## Constraint equivalence closure

All 20 differing CHECK expressions were individually compared using catalog expression trees, resolved operators, collation and cast properties. All are classified equivalent: the same fixed varchar literal array is converted to text as an array in the source and element-by-element in the restore. Both resolve to the same text comparison operator and default collation; PostgreSQL records varchar-to-text as an implicit binary coercion. Read-only evaluation of 541 synthetic combinations on both databases showed no three-valued truth or CHECK-acceptance differences. Empty, NULL and NULL-containing arrays were also explored separately. The detailed inventory, exact expressions, per-constraint cases and reasoning are in `docs/evidence/phase_9_8_8/constraint-equivalence.md`.

This closes the CHECK-expression comparison for this database restore. The archive covers the PostgreSQL database only. It does not include private uploaded documents, application configuration or a complete application disaster-recovery backup. The full-table row fingerprints were captured after the restore, rather than at backup time. Both source and recovered database fingerprints were unchanged by this comparison.

## Task B.3 readiness check

The private archive checksum remains `de5112fb60eeeb7f03705b341ed84404a6b026fd3aea2ac1bbaf577e342f1c32`. Current source and preserved restore table fingerprints match except for the `sessions` table, which changed after the backup. A current pre-migration backup and review are required before an authorized migration. A separate migration rehearsal database has not been provisioned; do not overwrite the preserved restore database. Database backup does not include private participant files or application configuration.

The verified archive was also restored to the separately provisioned, previously empty `plai_collectiva_migration_rehearsal` database. The preserved `plai_collectiva_restore` evidence database was not modified. Subsequent migrations and synthetic tests occurred only on migration rehearsal. The current local source has changed `sessions` data compared with the archived snapshot and requires a fresh backup decision before migration.

## Fresh pre-migration backup procedure

Before a separately approved migration, independently query the intended PostgreSQL database identity and confirm database `plai_collectiva`, host and operator authorization. Create a new uniquely named custom-format archive outside public and Git with a restrictive umask, for example `umask 077` followed by `pg_dump --no-password -h 127.0.0.1 -U collectiva -Fc -f <new-private-path> plai_collectiva`. Do not overwrite the earlier verified archive or put credentials in arguments. Verify file owner/mode, size, SHA-256 and `pg_restore --list`; restore into a separately provisioned empty rehearsal database and compare schema, migrations, business records and relevant private files before relying on the backup. Session records are volatile and have changed since the existing snapshot; plan whether they should be restored after recovery without exposing session contents. This database archive excludes private uploads and configuration.

A separate administrator-provisioned empty `plai_collectiva_legacy_rehearsal` database was restored from the existing private archive. Synthetic historical registration, member, reviewer and document records were inserted before the four pending migrations. Record fingerprints and the synthetic private document checksum remained unchanged after migration and 2027 rehearsal synchronization. See `docs/evidence/phase_9_8_8/legacy-migration-rehearsal.md`. This does not include real private uploads in the database backup.
