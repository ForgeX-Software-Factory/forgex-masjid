# 03 — Architecture Decision Records (ADR)

## ADR-001: Modular Monolith
**Status:** Accepted  
Use one Laravel codebase organized into domain modules. Rationale: simpler deployment and AI-agent coordination while preserving clear boundaries. Revisit microservices only when independent scaling/ownership is proven necessary.

## ADR-002: Supabase Auth
**Status:** Accepted  
Supabase Auth is the only identity provider for MVP. Flutter and React authenticate with Supabase SDKs. Laravel validates Supabase-issued JWTs. Do not add Laravel password authentication or Sanctum as a second login system.

## ADR-003: Laravel owns authorization
**Status:** Accepted  
Supabase Auth proves identity; Laravel decides application access. Roles and permissions are stored in application tables and scoped to mosque membership. JWT user metadata is not an authoritative permission source.

## ADR-004: Supabase PostgreSQL
**Status:** Accepted  
Supabase PostgreSQL is the primary database. Laravel migrations define application tables. Do not create a parallel database.

## ADR-005: API-only business access
**Status:** Accepted  
All business operations flow through Laravel REST API. No direct client writes to business tables in MVP. This centralizes validation, authorization, scoring and audit.

## ADR-006: One app for many mosques
**Status:** Accepted  
One Flutter app serves multiple mosques. Users can follow multiple mosques and have distinct staff roles per mosque.

## ADR-007: Qur'anic script/font
**Status:** Accepted with asset verification gate  
Use the official Madinah Mushaf / KFGQPC Uthmani Hafs font and matching verified Qur'anic text edition, subject to confirming exact asset and terms from the official Complex source. Do not assume any generic font is equivalent. “خط مصحف المعتمد” must be clarified if it refers to a different named font.

## ADR-008: Monorepo
**Status:** Accepted  
One GitHub repository contains API, admin, mobile, infrastructure and docs for MVP. Use CODEOWNERS/path-aware CI later if team size grows.

## ADR-009: Mosque-scoped roles
**Status:** Accepted  
A person can hold different roles in different mosques. Platform-level roles are separate from mosque memberships.

## ADR-010: Historical Ramadan seasons
**Status:** Accepted  
A new Ramadan season never overwrites prior seasons. Published historical plans remain retrievable and become read-only unless explicitly reopened by authorized platform policy.

## ADR-011: Competition attempts and answer secrecy
**Status:** Accepted  
"Open" is derived from the competition window in server time rather than stored, so no scheduler is needed and device clocks are never trusted. A participant has at most one unfinished attempt; starting again resumes it, and the attempt limit is enforced in a transaction backed by unique indexes. Clients send selected option ids only and the server scores on submit, idempotently. Correct options, explanations, scores and the leaderboard stay hidden until results are published and the optional reveal time has passed — including the participant's own score, because score differences across attempts would expose the answer key. Questions reach participants only inside their own attempt.

## ADR-012: Announcement windows and notification delivery
**Status:** Accepted  
Announcements store only `draft`, `published` and `archived`; `scheduled` and `expired` are derived from `publish_at`/`expires_at` in server time, like competition windows (ADR-011), so no job has to flip states. Follower notifications are sent once, when an announcement first becomes visible: the campaign is claimed with a conditional update on `notification_dispatched_at` and fanned out by queued jobs after the publication commits, so a queue or FCM failure never rolls back content (FR-08). Idempotency rests on a unique `(user_profile_id, campaign_key)` delivery row and a per-delivery claim with a timeout, so neither a re-run campaign nor two workers can notify a person twice; a scheduler sweep re-queues deliveries left by crashed workers. The API talks to FCM HTTP v1 with a service-account key stored outside the repository; when it is not configured, push is disabled and publishing still works. Announcement images are deferred until a storage decision is made.

## ADR-013: Khatmah schedules by ayah range
**Status:** Accepted

Schedule rows may name an exact range from one ayah to another, not only whole juz.

**Storage.** A range is stored as two global ayah positions, 1 to 6236 in mushaf order. Validity and ordering are therefore a simple database check. The API accepts and returns `(surah, ayah)` points with surah names. The juz range of such a row is derived from its ayahs, so juz-only clients keep working. Rows with only a juz range or a reading reference remain valid.

**Reference data.** Positions, surah names, ayah counts and juz/page/quarter-hizb boundaries come from vendored, checksummed structure metadata taken from alquran.cloud ([QURAN-METADATA-MANIFEST.md](QURAN-METADATA-MANIFEST.md)). Nothing calls an external service at run time. Each range end also carries its surah's revelation type (Meccan or Medinan).

**Opening and closing ayah text.** A schedule item's range may also carry the verbatim text of its first and last ayah. The text comes from the vendored Tanzil Uthmani XML (CC BY 3.0, recorded in the manifest), which the server checks against its pinned SHA-256 and the structure metadata. Only these two ayahs are sent: never the text in between, and never in proposals or coverage. Clients show the text unaltered and untruncated, with the Tanzil attribution. Serving the text is behind `QURAN_TEXT_ENABLED`, off by default, because the doc 09 gate applies. It must stay off in production until the approved font is bundled in both clients and a reviewer has approved the §7 comparison set.

**Balanced proposals.** The server can propose a balanced split of the whole Qur'an over chosen days and sessions. Boundaries fall only at the start of a mushaf page or quarter-hizb, so every portion begins at a natural stopping point and lengths stay even. A proposal is not saved: staff review and adjust it, then save it as the schedule. The admin plan view reports coverage: ayahs read, gaps and overlaps. Staff can then see whether the plan reads the whole Qur'an exactly once. Coverage is reported but never enforced, because partial or repeated readings are legitimate plans.
