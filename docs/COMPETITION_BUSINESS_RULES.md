# Competition Business Rules

## Explicit owner decisions

- PLAI COLLECTIVA 2027 registration costs IDR 0 across all four competitions.
- Registration capacity is unlimited; `competitions.quota` remains SQL `NULL` and `quota_policy` is explicitly `unlimited`.
- The website is approved to replace Google Forms. Existing responses are not assumed to be available.
- Hackathon and Band finalist limits are 10 each. They are not registration quotas.
- Team-size values and Clash game ID rules follow `COMPETITION_REQUIREMENTS.md`.
- One teacher advisor is recorded separately from student/player counts for each competition.

## Unresolved choices are not inferred

Minimum roster sizes, whether the PLAITHON/FLAGHUNT maximum includes the leader, substitute necessity/documents, Mobile Legends server/zone ID, closing date, document templates, judging criteria, and privacy/consent/retention decisions remain pending. Nullable rule fields mean “not confirmed,” not “no rule.” Duplicate limits remain unconfigured; the application supports explicit per-competition choices without assuming a cross-competition cap. Typed `*_configured` fields and `duplicate_registration_policy` distinguish an explicit decision from absence of data.

## Readiness and fail-closed behavior

Availability requires published event and competition information, explicit activation, event privacy approval, a valid period, the approved unlimited capacity with null quota, complete roster/eligibility/duplicate/document configuration, and safe requirements. Current 2027 seed configuration keeps `registration_enabled=false`, dates unset, event privacy approval false, unresolved rule flags false, duplicate policy unconfigured, and finalist selection disabled. Publishing event information does not open registration.

The `RegistrationAvailability` service is the shared authority for public CTAs, participant draft creation/editing, and submission. The backend repeats roster/member/document validation in the transactional submission action. Null quota means unlimited only when `quota_policy=unlimited`; it no longer means unavailable and is never translated to an arbitrary numeric cap.

## Finalist selection

Only a `finalist_limit` of 10 is configured for PLAITHON and PLAISONIC. There is no finalist-selection action or finalist state machine because judging/review approval is pending. Future selection must use a separate transactional action, enforce the per-competition limit under row locking, and create audit history. The first ten registrations must never be selected automatically.

## Administration and audit

Competition rule forms validate typed settings; changes to sensitive configuration are blocked after registrations exist. Registration approval/rejection is allowed only from the submitted state and only when capacity is explicitly unlimited. Revision requests additionally require a configured future revision deadline. Each transition creates a status-history row and admin audit row in the same transaction. Administrative routes retain verified email, role, and confirmed 2FA protections.
