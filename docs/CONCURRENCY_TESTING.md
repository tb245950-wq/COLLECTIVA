# Concurrency Testing and Transaction Strategy

## Existing critical paths

Participant submission and draft/member/document operations use PostgreSQL transactions and lock the competition/event state and registration rows before rechecking ownership, status, and the centralized availability resolver. Registration codes are generated as opaque random values and protected by a database unique constraint. Database foreign keys/check constraints protect event/competition/member/document relationships.

The owner approved unlimited capacity in Phase 9.2.1, so there is no finite quota allocation/release path. Registration availability remains closed by other unresolved gates, and duplicate policy still must be explicitly configured. Admin approve/reject is permitted only for submitted records under an explicit unlimited/null quota policy; revision requires a configured deadline. PostgreSQL concurrency behavior for these paths was not exercised in this environment.

## Actual verification

No real multi-connection or multi-process PostgreSQL concurrency test was executed in this audit environment. PostgreSQL refused connections to both `plai_collectiva` and `plai_collectiva_test`. Sequential feature tests do not establish race safety. Admin mutations affecting quota are intentionally disabled; capacity integrity must not be claimed for real registrations.

## Required local scenarios

After organizer policy is approved and a separate isolated test database is available, use independent PostgreSQL connections/processes and barriers to test:

1. Two submissions competing for the last quota slot.
2. Repeated/concurrent submission of one registration.
3. Concurrent duplicate draft creation under the approved account policy.
4. Two administrators reviewing one submitted registration.
5. Quota change versus participant submission.
6. Document update versus submission.
7. Revision resubmission versus review.

Assert final database rows and capacity, not only HTTP responses. Keep one documented lock order across competition/event, registration, members, and documents. Avoid running migrations/resets against development data. No concurrent result is claimed until these tests run against PostgreSQL.
