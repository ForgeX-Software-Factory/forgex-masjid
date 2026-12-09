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
- `GET /mosques/{slug}/ramadan-seasons/{seasonId}/khatmah` — the season's single published plan and schedule, with `season.today` computed in the season timezone.
- `GET /mosques/{slug}/announcements` — current published announcements.
- `GET /mosques/{slug}/competitions` — competitions safe for public display; no answers.
- `GET /competitions/{competitionId}` — public competition definition, excludes correct answers.

## Authenticated user endpoints
- `GET /me`
- `PATCH /me`
- `GET /me/mosques` — active mosques the caller follows.
- `POST /mosques/{mosqueId}/follow`
- `DELETE /mosques/{mosqueId}/follow`
- `POST /device-tokens`
- `DELETE /device-tokens/{id}`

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
- `PUT /admin/khatmah-plans/{planId}/schedule` — replaces the whole schedule of a draft plan.
- `POST /admin/khatmah-plans/{planId}/publish`
- `POST /admin/khatmah-plans/{planId}/unpublish` — returns the plan to draft for editing.
- `POST /admin/competitions`
- `PATCH /admin/competitions/{id}`
- `POST /admin/competitions/{id}/questions`
- `PATCH /admin/questions/{id}`
- `POST /admin/competitions/{id}/publish`
- `POST /admin/competitions/{id}/close`
- `POST /admin/competitions/{id}/publish-results`
- `POST /admin/announcements`
- `PATCH /admin/announcements/{id}`
- `POST /admin/announcements/{id}/publish`

## Competition participant endpoints
- `POST /competitions/{id}/attempts` — creates attempt if eligible.
- `PUT /attempts/{attemptId}/answers` — save/submit answers according to documented attempt model.
- `POST /attempts/{attemptId}/submit` — final submit; score calculated server-side.
- `GET /competitions/{id}/my-result` — own result when permitted.
- `GET /competitions/{id}/leaderboard` — only after publication or when configured public.

## Membership assignment (Phase 2 interim decision)
Staff are assigned by user profile id (`GET /me` returns `id`). A profile exists only after the person has signed in with Supabase Auth, so access is never granted from a typed email address. The membership becomes active immediately. An email invitation flow can replace this later; it requires a product decision and server-side Supabase lookup.

## Ramadan rules (Phase 3)
- Seasons move `draft` → `published` → `archived` only. Dates and timezone are editable while draft; archived seasons and their plans are read-only (ADR-010).
- Publishing a season that overlaps another published season of the same mosque returns `SEASON_OVERLAP`; a platform administrator may approve it with `allow_overlap: true`.
- One published plan per season (also enforced by a partial unique index). A plan must have at least one row to publish, and must be unpublished before its schedule is replaced.
- Schedule rows: `day_number` within the season, optional `prayer_slot`, a juz range (1–30) and/or a `reading_reference` (max 200 characters, a reference — never ayah text, see doc 09). `schedule_date` is derived from the season start date. Any number of rows per day.

## Error codes
`UNAUTHENTICATED` (401), `FORBIDDEN` (403), `NOT_FOUND` (404), `VALIDATION_ERROR` (422, `details` maps fields to messages), `TOO_MANY_REQUESTS` (429), `AUTH_PROVIDER_UNAVAILABLE` (503). Business-rule conflicts return 409 with a specific code: `MOSQUE_ARCHIVED`, `MOSQUE_NOT_EDITABLE`, `INVALID_STATUS_TRANSITION`, `MEMBERSHIP_EXISTS`, `CANNOT_MODIFY_OWN_MEMBERSHIP`, `SEASON_ARCHIVED`, `SEASON_DATES_LOCKED`, `SEASON_OVERLAP`, `SCHEDULE_OUTSIDE_SEASON`, `INVALID_SEASON_DATES`, `KHATMAH_PLAN_PUBLISHED`, `KHATMAH_PLAN_EMPTY`, `KHATMAH_PLAN_ALREADY_PUBLISHED`.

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
