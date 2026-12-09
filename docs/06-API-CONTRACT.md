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
- `GET /mosques/{slug}/ramadan-seasons` — published seasons.
- `GET /mosques/{slug}/ramadan-seasons/{seasonId}/khatmah` — published plan and schedule.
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
- `POST /admin/mosques/{mosqueId}/seasons`
- `PATCH /admin/seasons/{seasonId}`
- `POST /admin/seasons/{seasonId}/khatmah-plans`
- `PUT /admin/khatmah-plans/{planId}/schedule`
- `POST /admin/khatmah-plans/{planId}/publish`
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

## Error codes
`UNAUTHENTICATED` (401), `FORBIDDEN` (403), `NOT_FOUND` (404), `VALIDATION_ERROR` (422, `details` maps fields to messages), `TOO_MANY_REQUESTS` (429), `AUTH_PROVIDER_UNAVAILABLE` (503). Business-rule conflicts return 409 with a specific code: `MOSQUE_ARCHIVED`, `MOSQUE_NOT_EDITABLE`, `INVALID_STATUS_TRANSITION`, `MEMBERSHIP_EXISTS`, `CANNOT_MODIFY_OWN_MEMBERSHIP`.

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
