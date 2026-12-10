# 06 — REST API Contract (MVP)

Base path: `/api/v1`  
Format: JSON UTF-8. Dates/times ISO-8601. Paginated lists use `{data,meta,links}` or a single consistent documented format. All errors use a stable shape:
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The submitted data is invalid.",
    "details": {}
  }
}
```

## Public endpoints
- `GET /mosques?search=&city=&page=` — active public directory.
- `GET /mosques/{slug}` — public mosque profile.
- `GET /mosques/{slug}/ramadan-seasons` — published and archived (historical) seasons; drafts are never listed.
- `GET /mosques/{slug}/ramadan-seasons/{seasonId}/khatmah` — the season's single published plan and schedule, with `season.today` computed in the season timezone. Rows include `ayah_range` when set: surah names, ayah numbers and revelation type (`meccan`/`medinan`) for both ends, plus the verbatim text of the opening and closing ayahs only when the server enables `QURAN_TEXT_ENABLED` (doc 09, ADR-013).
- `GET /quran/surahs` — the 114 surahs with Arabic names and ayah counts, for choosing ranges.
- `GET /mosques/{slug}/announcements` — published announcements inside their publication window, newest first.
- `GET /announcements/{announcementId}` — one currently visible announcement with its mosque (`id`, `slug`, `name`); used by notification deep links. Anything else is 404.
- `GET /mosques/{slug}/competitions` — scheduled, open, closed and results-published competitions; no questions or answers.
- `GET /competitions/{competitionId}` — public definition with effective `status` and `server_time`; the answer review (`questions` with `correct_option_id` and `explanation`) only after reveal.
- `GET /competitions/{competitionId}/leaderboard` — top 100 after reveal; display names only, never account ids. `RESULTS_NOT_PUBLISHED` before.

## Authenticated user endpoints
- `GET /me`
- `PATCH /me`
- `GET /me/mosques` — active mosques the caller follows.
- `POST /mosques/{mosqueId}/follow`
- `DELETE /mosques/{mosqueId}/follow`
- `POST /device-tokens` — `{token, platform}` (`android`, `ios`, `web`). 201 when new, 200 when an existing registration was refreshed or moved to the caller. The token is never echoed back.
- `DELETE /device-tokens/{id}` — revokes one of the caller's tokens (204); other users' tokens are 404.

## Mosque administration endpoints
All require a valid Supabase JWT and mosque-scoped permission.
- `GET /admin/mosques` — mosques the caller can administer (all for platform admins), each with the caller's `my_permissions`.
- `POST /admin/mosques` — platform administrators only.
- `GET /admin/mosques/{mosqueId}`
- `PATCH /admin/mosques/{mosqueId}` — `status` changes require the platform administrator role; `slug` is immutable.
- `GET /admin/mosques/{mosqueId}/members`
- `POST /admin/mosques/{mosqueId}/members` — assigns a role to an existing user profile id (see Membership assignment).
- `PATCH /admin/mosques/{mosqueId}/members/{membershipId}`
- `GET /admin/mosques/{mosqueId}/seasons` — all seasons of a mosque.
- `POST /admin/mosques/{mosqueId}/seasons` — creates a draft; timezone defaults to the mosque's.
- `GET /admin/seasons/{seasonId}` — season with its plans.
- `PATCH /admin/seasons/{seasonId}` — fields and status (`draft` → `published` → `archived`).
- `POST /admin/seasons/{seasonId}/khatmah-plans`
- `GET /admin/khatmah-plans/{planId}` — plan with season and schedule (used for the admin preview).
- `PATCH /admin/khatmah-plans/{planId}` — name and description.
- `PUT /admin/khatmah-plans/{planId}/schedule` — replaces the whole schedule of a draft plan. Rows may carry an exact ayah range (`ayah_start`/`ayah_end` as `{surah, ayah}`, ADR-013); the plan response includes `coverage` of the whole Qur'an.
- `POST /admin/khatmah-plans/{planId}/schedule/distribution` — proposes a balanced ayah-range schedule over chosen days and sessions; nothing is saved.
- `POST /admin/khatmah-plans/{planId}/publish`
- `POST /admin/khatmah-plans/{planId}/unpublish` — returns the plan to draft for editing.
- `GET|POST /admin/mosques/{mosqueId}/competitions` — list and create (draft).
- `GET|PATCH /admin/competitions/{id}` — includes questions and the answer key.
- `POST /admin/competitions/{id}/questions`, `PUT /admin/competitions/{id}/question-order`
- `PATCH|DELETE /admin/questions/{id}` — `options` replaces all options.
- `POST /admin/competitions/{id}/publish`, `/unpublish`, `/close`, `/publish-results`, `/archive`
- `GET /admin/competitions/{id}/results` — ranked results for staff at any time.
- `GET|POST /admin/mosques/{mosqueId}/announcements` — list and create (draft). Requires `announcement.publish`.
- `GET|PATCH /admin/announcements/{id}` — includes `notifications` delivery counts (`queued`, `sent`, `failed`).
- `POST /admin/announcements/{id}/publish`, `/unpublish`, `/archive`

## Competition participant endpoints
All require a signed-in user and are rate-limited per user (`COMPETITION_RATE_LIMIT_PER_MINUTE`, default 60). Attempts of other users return 404.
- `POST /competitions/{id}/attempts` — starts an attempt (201) or resumes the caller's unfinished one (200).
- `GET /attempts/{attemptId}` — the attempt with its questions and saved selections.
- `PUT /attempts/{attemptId}/answers` — saves `{question_id, selected_option_id}` pairs while in progress.
- `POST /attempts/{attemptId}/submit` — optional final answers, then server-side scoring; idempotent.
- `GET /competitions/{id}/my-result` — own attempts; scores and rank only after reveal.

## Membership assignment (Phase 2 interim decision)
Staff are assigned by user profile id (`GET /me` returns `id`). A profile exists only after the person has signed in with Supabase Auth, so access is never granted from a typed email address. The membership becomes active immediately. An email invitation flow can replace this later; it requires a product decision and server-side Supabase lookup.

## Ramadan rules (Phase 3)
- Seasons move `draft` → `published` → `archived` only. Dates and timezone are editable while draft; archived seasons and their plans are read-only (ADR-010).
- Publishing a season that overlaps another published season of the same mosque returns `SEASON_OVERLAP`; a platform administrator may approve it with `allow_overlap: true`.
- One published plan per season (also enforced by a partial unique index). A plan must have at least one row to publish, and must be unpublished before its schedule is replaced.
- Schedule rows: `day_number` within the season, optional `prayer_slot`, a juz range (1–30) and/or a `reading_reference` (max 200 characters, a reference — never ayah text, see doc 09). `schedule_date` is derived from the season start date. Any number of rows per day.

## Competition rules (Phase 4, ADR-011)
- Stored statuses: `draft` → `scheduled` (publish) → `closed` (manual close) → `results_published` → `archived`. A scheduled competition is `open` while server time is within `[starts_at, ends_at)`; after `ends_at` it is effectively closed without a manual close.
- Questions, options, timing and rules change only while draft (`COMPETITION_LOCKED`); title, description and `results_reveal_at` stay editable until archived. Unpublishing is allowed only before the start with no attempts.
- Single-choice questions have 2–10 options and true/false exactly 2; exactly one option is correct. Publishing needs at least one question and more than zero points.
- One unfinished attempt per participant; starting again resumes it. The attempt limit is enforced in a transaction and by unique indexes. Answers and submission are accepted only while open; unfinished attempts are not scored after the window ends.
- Clients send option ids only. Scores are computed on the server from the stored answer key. Points are decimals with two places.
- Answers revealed = `results_published` and (`results_reveal_at` is null or has passed). Before that, participant responses contain no correct option, explanation or score — not even the caller's own score, since score differences between attempts would reveal answers.
- Leaderboard: each participant's best submitted attempt, ranked by score descending, then submission time ascending, then attempt id.
- With shuffling enabled, the order is stable per attempt (derived from the attempt id) and correctness follows option ids.

## Announcement and notification rules (Phase 5, ADR-012)
- Stored statuses: `draft` → `published` → `archived`. A published announcement is `scheduled` while `publish_at` is in the future and `expired` once `expires_at` has passed; both are derived from server time and never stored. Publishing without `publish_at` sets it to now.
- Public clients see only published announcements inside `[publish_at, expires_at)` of a publicly visible mosque.
- Title, body and `expires_at` stay editable until archived. `publish_at` and `notify_followers` change only before the announcement is visible (`ANNOUNCEMENT_LOCKED`). A scheduled announcement can be unpublished back to draft; a visible one can only be archived (`ANNOUNCEMENT_ALREADY_VISIBLE`). Publishing after the expiry time returns `ANNOUNCEMENT_EXPIRED`.
- With `notify_followers`, followers of the mosque with an active device are notified once, when the announcement becomes visible (immediately on publish, or by the scheduler at `publish_at`). The campaign is claimed atomically, and each person has at most one delivery per campaign (`announcement:{id}`), so retries never notify twice.
- Delivery happens in queued jobs after the publication commits; a queue or provider failure never rolls back the publication. Invalid tokens are revoked; transient failures are retried up to 3 sends with backoff; the final status and a short reason are stored per delivery.
- Push payloads carry the mosque name, title, a shortened body and routing data (`type`, `announcement_id`, `mosque_slug`) only.
- A person keeps at most 10 active device tokens; registering more revokes the least recently seen.

## Error codes
`UNAUTHENTICATED` (401), `FORBIDDEN` (403), `NOT_FOUND` (404), `VALIDATION_ERROR` (422, `details` maps fields to messages), `TOO_MANY_REQUESTS` (429), `AUTH_PROVIDER_UNAVAILABLE` (503). Business-rule conflicts return 409 with a specific code: `MOSQUE_ARCHIVED`, `MOSQUE_NOT_EDITABLE`, `INVALID_STATUS_TRANSITION`, `MEMBERSHIP_EXISTS`, `CANNOT_MODIFY_OWN_MEMBERSHIP`, `SEASON_ARCHIVED`, `SEASON_DATES_LOCKED`, `SEASON_OVERLAP`, `SCHEDULE_OUTSIDE_SEASON`, `INVALID_SEASON_DATES`, `KHATMAH_PLAN_PUBLISHED`, `KHATMAH_PLAN_EMPTY`, `KHATMAH_PLAN_ALREADY_PUBLISHED`, `COMPETITION_LOCKED`, `COMPETITION_ARCHIVED`, `COMPETITION_NOT_READY`, `COMPETITION_STARTED`, `COMPETITION_NOT_CLOSED`, `COMPETITION_NOT_OPEN`, `QUESTION_ORDER_MISMATCH`, `TOO_MANY_QUESTIONS`, `ATTEMPT_LIMIT_REACHED`, `ATTEMPT_ALREADY_SUBMITTED`, `RESULTS_NOT_PUBLISHED`, `ANNOUNCEMENT_ARCHIVED`, `ANNOUNCEMENT_LOCKED`, `ANNOUNCEMENT_ALREADY_VISIBLE`, `ANNOUNCEMENT_EXPIRED`.

Callers with no active membership in a mosque that is not publicly visible (pending, suspended, archived) receive 404 rather than 403, so the mosque is not revealed.

## API rules
- Use Form Requests or equivalent request validation.
- Use Resources/DTOs; never serialize ORM models blindly.
- Apply policies/use-case authorization on every admin operation.
- Use transactions for attempt creation/submission and membership changes.
- Return 401 for invalid identity; 403 for missing permission; 404 for unavailable/private resources where appropriate.
- Return 503 when Supabase signing-key configuration or JWKS access is unavailable; never bypass token verification.
- Do not reveal whether a private mosque/resource exists to unauthorized callers.
- Add OpenAPI documentation and contract tests before declaring API complete.
