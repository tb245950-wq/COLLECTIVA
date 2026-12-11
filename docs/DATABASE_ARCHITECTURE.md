# Database Architecture

## Official 2027 event data

Phase 9.1 reuses the existing `events`, `competitions`, and `timelines` tables; it adds no migration. `OfficialEventInformationSeeder` creates draft information idempotently and leaves registration rule columns unset. Date-only records use midnight Asia/Jakarta as a storage convention; consumers use the serialized `dateOnly` flag rather than presenting that storage time as an announced event time. The Phase 9.1 seeder was not run against the developer database.

## Overview

PostgreSQL is the sole application database. Laravel Eloquent models use bigint identity primary keys, explicit foreign keys, string-backed PHP enums, and `timestamptz` for scheduled/published times. No competition rules are seeded unless confirmed. `EventSeeder` creates the legacy 2026 draft; `OfficialEventInformationSeeder` adds the 2027 draft event and four draft competitions without configuring registration rules. Phase 5 uses the existing registration/member/document tables without schema changes.

The existing `users`, password-reset, session, cache, jobs, and failed-jobs tables are preserved. A migration adds a participant-default user role. Registration workflows now use the domain tables below; no competition execution or scoring engine is included.

## Implemented tables

| Table                      | Purpose                                                                          |
| -------------------------- | -------------------------------------------------------------------------------- |
| `users`                    | Starter Kit accounts, plus a role string defaulting to `participant`.            |
| `events`                   | One annual PLAI COLLECTIVA edition per year.                                     |
| `competitions`             | Edition-specific CTF, Hackathon, Band, and MLBB records.                         |
| `competition_requirements` | Configurable registration/member requirements. Empty until official rules exist. |
| `registrations`            | Account-owned individual/team registration record and optional review metadata.  |
| `registration_members`     | Participant details for individual or team registrations; one leader at most.    |
| `registration_documents`   | Metadata for files stored on the private participant disk.                       |
| `timelines`                | Event-wide or competition-specific scheduled items.                              |
| `announcements`            | Draft/published event-wide or competition-specific information.                  |
| `admin_audits`             | Minimal administrator action history; additive Phase 7 table.                    |

Laravel's existing infrastructure tables are outside the domain ERD.

## Columns and constraints

All domain tables use `id bigint` primary keys and `created_at`/`updated_at timestamptz`, except the existing `users` table, which receives only the `role` column.

### `users` (extension)

| Column | Type        | Null/default            |
| ------ | ----------- | ----------------------- |
| `role` | varchar(20) | not null, `participant` |

Check values are `participant` or `admin`; indexed. `User::$fillable` excludes `role`, and Fortify registration explicitly selects name/email/password only.

### `events`

| Column               | Type         | Null/default               |
| -------------------- | ------------ | -------------------------- |
| `name`               | varchar(160) | not null                   |
| `slug`               | varchar(180) | not null, unique           |
| `year`               | smallint     | not null, unique, positive |
| `organizer`          | varchar(255) | nullable                   |
| `description`        | text         | nullable                   |
| `venue`              | varchar(255) | nullable                   |
| `start_at`, `end_at` | timestamptz  | nullable                   |
| `status`             | varchar(20)  | not null, `draft`          |
| `published_at`       | timestamptz  | nullable                   |

Statuses: `draft`, `published`, `completed`, `archived`. End must not precede start when both are set. A published event must have `published_at`. Public queries require a published event or a completed historical event and a reached publication time; archived/draft events are hidden.

### `competitions`

| Column                                            | Type                  | Null/default                |
| ------------------------------------------------- | --------------------- | --------------------------- |
| `event_id`                                        | bigint FK `events.id` | not null, delete restricted |
| `name`                                            | varchar(160)          | not null                    |
| `slug`                                            | varchar(120)          | not null                    |
| `short_description`, `description`                | text                  | nullable                    |
| `registration_type`                               | varchar(20)           | nullable                    |
| `minimum_members`, `maximum_members`              | smallint              | nullable                    |
| `quota`                                           | integer               | nullable                    |
| `registration_opens_at`, `registration_closes_at` | timestamptz           | nullable                    |
| `competition_starts_at`, `competition_ends_at`    | timestamptz           | nullable                    |
| `guidebook_path`                                  | varchar(1024)         | nullable                    |
| `status`                                          | varchar(20)           | not null, `draft`           |
| `sort_order`                                      | smallint              | not null, `0`               |

Registration types: `individual`, `team`, nullable while unconfigured. Statuses: `draft`, `published`, `closed`, `cancelled`. Slug is unique within an event. Draft competitions are hidden; published, closed, and cancelled competitions remain visible under a public event so status and registration-period availability are distinct. Checks constrain enum strings, positive configured member counts, min <= max when both are set, positive configured quota, nonnegative order, and valid date ranges. `(id,event_id)` is unique to support same-event composite foreign keys.

### `competition_requirements`

| Column                 | Type                        | Null/default                   |
| ---------------------- | --------------------------- | ------------------------------ |
| `competition_id`       | bigint FK `competitions.id` | not null, delete restricted    |
| `name`                 | varchar(160)                | not null                       |
| `description`          | text                        | nullable                       |
| `type`                 | varchar(20)                 | not null                       |
| `applies_to`           | varchar(20)                 | not null                       |
| `is_required`          | boolean                     | not null, `true`               |
| `allowed_mime_types`   | jsonb                       | nullable array of MIME strings |
| `maximum_file_size_kb` | integer                     | nullable, positive when set    |
| `sort_order`           | smallint                    | not null, `0`                  |

Types: `document`, `declaration`, `information`. Scopes: `registration`, `member`. Requirement name is unique within its competition; `(id,competition_id)` supports document consistency constraints. MIME JSONB is limited to a list, not used for general metadata. No requirement rows are seeded.

### `registrations`

| Column              | Type                        | Null/default                                   |
| ------------------- | --------------------------- | ---------------------------------------------- |
| `competition_id`    | bigint FK `competitions.id` | not null, delete restricted                    |
| `user_id`           | bigint FK `users.id`        | not null, delete restricted                    |
| `registration_code` | varchar(20)                 | not null, unique, generated opaque random code |
| `team_name`         | varchar(160)                | nullable                                       |
| `contact_email`     | varchar(255)                | nullable                                       |
| `contact_phone`     | varchar(32)                 | nullable                                       |
| `status`            | varchar(24)                 | not null, `draft`                              |
| `submitted_at`      | timestamptz                 | nullable                                       |
| `reviewed_at`       | timestamptz                 | nullable                                       |
| `reviewed_by`       | bigint FK `users.id`        | nullable, delete restricted                    |
| `review_notes`      | text                        | nullable                                       |

Statuses: `draft`, `submitted`, `revision_required`, `approved`, `rejected`, `withdrawn`. Non-drafts require `submitted_at`; reviewed states require reviewer and review time, which must be set together. No uniqueness constraint limits registrations per user. `(id,competition_id)` is unique for document constraints.

`contact_name`, `school_name`, and `school_level` are not duplicated on this table. The leader's name and each member's school details live on `registration_members`; contact channels remain on the registration. This supports teams whose members may have different schools without asserting that they must match.

### `registration_members`

| Column            | Type                         | Null/default                |
| ----------------- | ---------------------------- | --------------------------- |
| `registration_id` | bigint FK `registrations.id` | not null, delete restricted |
| `full_name`       | varchar(160)                 | not null                    |
| `school_name`     | varchar(255)                 | nullable                    |
| `school_level`    | varchar(8)                   | nullable                    |
| `member_role`     | varchar(20)                  | not null, `member`          |
| `sort_order`      | smallint                     | not null, `0`               |

School levels: `smp`, `sma`, `smk`; member roles: `leader`, `member`. Sort order is unique within a registration. A PostgreSQL partial unique index permits at most one leader. `(id,registration_id)` supports same-registration document constraints. Drafts may have zero members; submission-time count/leader validation is future application logic.

### `registration_documents`

| Column                       | Type         | Null/default                                 |
| ---------------------------- | ------------ | -------------------------------------------- |
| `registration_id`            | bigint       | not null                                     |
| `competition_id`             | bigint       | not null, duplicated for composite integrity |
| `competition_requirement_id` | bigint       | not null                                     |
| `registration_member_id`     | bigint       | nullable                                     |
| `disk`                       | varchar(64)  | not null, `participant-private`              |
| `file_path`                  | varchar(500) | not null                                     |
| `original_filename`          | varchar(255) | not null                                     |
| `mime_type`                  | varchar(127) | not null                                     |
| `file_size`                  | bigint       | not null, positive                           |

Composite foreign keys ensure the registration and requirement share a competition, and any member belongs to the same registration. A unique `(disk,file_path)` prevents duplicate metadata paths. Deletes are restricted to preserve auditability. The added `participant-private` disk is local-only and has public serving disabled. No upload/download endpoint is implemented.

### `timelines`

| Column                 | Type                  | Null/default                      |
| ---------------------- | --------------------- | --------------------------------- |
| `event_id`             | bigint FK `events.id` | not null, delete restricted       |
| `competition_id`       | bigint                | nullable, same-event composite FK |
| `title`                | varchar(200)          | not null                          |
| `description`          | text                  | nullable                          |
| `starts_at`, `ends_at` | timestamptz           | nullable                          |
| `location`             | varchar(255)          | nullable                          |
| `sort_order`           | smallint              | not null, `0`                     |

End must not precede start when both are set. A null competition means event-wide. No unconfirmed dates/locations are seeded.

### `announcements`

| Column           | Type                  | Null/default                      |
| ---------------- | --------------------- | --------------------------------- |
| `event_id`       | bigint FK `events.id` | not null, delete restricted       |
| `competition_id` | bigint                | nullable, same-event composite FK |
| `title`          | varchar(200)          | not null                          |
| `slug`           | varchar(180)          | not null, unique within event     |
| `content`        | text                  | not null                          |
| `status`         | varchar(20)           | not null, `draft`                 |
| `published_at`   | timestamptz           | nullable                          |

Statuses: `draft`, `published`, `archived`. A published announcement must have `published_at`; public queries require published status and a reached publication time.

## Relationships and deletion behavior

- Event has many competitions, timelines, and announcements.
- Competition belongs to an event and has many requirements, registrations, timelines, and announcements.
- User owns registrations and may be a reviewer. Deleting an owner or reviewer is restricted while historical registration records refer to them.
- Registration has many members and documents; requirement/member documents retain valid same-competition/same-registration references through composite foreign keys.
- Historical event, competition, registration, member, requirement, and document references use restrictive deletion. No cascade can erase participant history.
- Competition-specific timelines and announcements must refer to a competition belonging to their event.

## Indexes

- Unique: event slug/year; `(event_id, competition slug)`; `(competition_id, requirement name)`; registration code; `(registration_id, sort_order)`; `(event_id, announcement slug)`; `(disk,file_path)`; required composite parent keys.
- Lookup: event/status/publication; competition/event/status/order and registration period; registrations by owner/status and competition/status/submission; members/documents by parent; timelines and announcements by event/schedule or publication.
- Partial unique: one `leader` member per registration.

## Design decisions and deviations

- Added `events.organizer` because organizer identity is confirmed and belongs to an edition.
- Added a unique event year because this annual series has one edition per year.
- School details are per member, not duplicated at registration level. `contact_name` is omitted because the leader member is the name source.
- `registration_documents.competition_id` is deliberately duplicated only to allow PostgreSQL composite FKs to enforce competition consistency.
- `allowed_mime_types` uses one JSONB array because the list is variable per configured requirement; other relationships and stable fields remain relational.
- All historical relationships restrict deletion. No soft-delete or retention job is introduced in this phase.
- No PostgreSQL enums, extensions, or triggers are used. The Phase 7 audit table is the only additive administrative workflow table.

## Security and privacy

- User role defaults to participant, has a database check, and is excluded from mass assignment. Fortify registration does not accept a role field.
- Internal numeric IDs are not intended as public registration codes; registration codes are random and contain no participant information.
- Registration/member model fields containing participant details must be sent only through authorized server-side pages in future phases.
- The private disk does not make future downloads automatically authorized; any download must verify ownership or admin authorization.
- No sensitive identifiers, birth dates, home addresses, document requirements, or fake participant seed data are added.

# Phase 7 addition

The additive `admin_audits` table stores an actor reference, action key, subject type/id, optional minimal JSONB metadata, and timestamp. It is append-only through application routes and is not tamper-proof against direct database access. See [Admin Audit](ADMIN_AUDIT.md). The migration `2026_12_09_000001_create_admin_audits_table` must be reviewed and applied explicitly to the local development database; do not use destructive resets.
