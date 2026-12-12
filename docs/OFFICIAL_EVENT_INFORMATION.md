# Official Event Information — PLAI COLLECTIVA 2027

## Sources

- Timeline V2 spreadsheet: https://docs.google.com/spreadsheets/d/15iQrMEwx-EZsSFfHD5XahoAV8pAhDsJqs0-za-JzThk/edit?gid=925784899#gid=925784899
- Referenced event proposal: https://docs.google.com/document/d/1dsm6tmzOkEf0uxqoRMUJVJM8218znPnrTKsd_MCnC7A/edit
- Approved Grand Design PLAI Collectiva 2027 presentation (private storage, `storage/app/private/official-sources/`): authoritative for the four competition days.

The spreadsheet's `Timeline Kegiatan` tab identifies Asia/Jakarta as its timezone. The referenced proposal was inspected before use. Internal run-of-show details, promotion plans, contact details, and private meeting information are not included in public event data.

## Confirmed information

| Competition   | Category and information                                                                       | Technical meeting                                               | Competition date |
| ------------- | ---------------------------------------------------------------------------------------------- | --------------------------------------------------------------- | ---------------- |
| PLAI FLAGHUNT | Capture The Flag (CTF); participants bring their own devices                                   | 13 January 2027, offline                                        | 14 January 2027  |
| PLAI CLASH    | E-Sport; Mobile Legends: Bang Bang; match/tournament format not confirmed                      | 12 January 2027, online, Room 2                                 | 16 January 2027  |
| PLAITHON      | Hackathon; proposal submission, top 10 teams advance to pitching                               | 12 January 2027, online, Room 1; finalists announced 11 January | 15 January 2027  |
| PLAI SONIC    | Band; initial video recording may be made at BMD Music or independently; top 10 teams selected | 12 January 2027, online, Room 3; finalists announced 11 January | 17 January 2027  |

Event timeline: Open Submission begins 10 December 2026 and closes on 10 January 2027 according to the approved Grand Design presentation (slides 4–5). Exact opening and closing hours remain unapproved and are not configured as operational registration timestamps. Finalists are announced on 11 January 2027; online technical meetings are on 12 January; the offline CTF technical meeting is on 13 January; opening and PLAI FLAGHUNT are on 14 January; PLAITHON final is on 15 January; PLAI CLASH is on 16 January; PLAI SONIC and awarding/closing are on 17 January. The four competition days match slides 4 and 6 of the approved presentation; an earlier table revision reversed PLAITHON and PLAI CLASH.

The referenced proposal gives the opening ceremony time as 08:00–10:45 WIB. No other exact competition or meeting times are available. Where the data model represents date-only events, records use midnight as a storage convention and the UI suppresses the time.

The intended audience is SMA, SMK, MA, and equivalent-level students. Competition-specific eligibility is still pending. The owner has confirmed registration is free (IDR 0) and capacity is unlimited. Registration close date and other launch requirements remain pending.

SMP remains readable in historical records, while new participant input accepts SMA, SMK, MA, and equivalent. An additive migration widens the school-level field to store `sederajat`; this migration has been authored but must be applied locally after review.

## Publication and data handling

`OfficialEventInformationSeeder` creates a 2027 event, four competitions, and timeline records with `draft` publication statuses. `CompetitionBusinessRulesSeeder` adds owner-approved fee/quota/finalist/roster facts and requirement metadata idempotently. Neither seeder publishes content or enables participant registration or finalist selection. Public pages continue to use the existing publication scopes. The new additive migration and seeders have not been executed in this workspace.

The 10 December Open Submission date is an event timeline item, not authorization to activate website registration. Top-10 finalist selection is not a registration quota. Competition-specific schedules are linked to their competition; general event dates are event-wide.

## Pending organizer decisions

Confirm the submission closing date; minimum counts; whether PLAITHON/FLAGHUNT maxima include the leader; Clash substitute rules and server/zone ID; Pakta Integritas/AI Usage Log templates; detailed eligibility and duplicate/account policy; privacy notice, consent, retention/deletion, and administrator access; judging criteria; official participant contact channels; and any exact times that should be published.

# Phase 9.2.1 owner-approved 2027 configuration

The owner confirms IDR 0 fees, unlimited registration capacity, website replacement of Google Forms, a 10-team finalist limit for PLAITHON and PLAISONIC, and the per-competition maximums documented in `COMPETITION_REQUIREMENTS.md`. PLAI CLASH is Mobile Legends: Bang Bang; its main roster maximum of five includes the captain, with at most one substitute. One teacher advisor is recorded separately for each competition.

The technical upload sizes and MIME defaults in the requirements document are implementation defaults, not organizer-published rules. Draft event/competition records remain unpublished. Registration remains closed; approved open submission dates do not replace the missing website closing date or required privacy/consent decisions.
