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
- `GET /me/mosques`
- `POST /mosques/{mosqueId}/follow`
- `DELETE /mosques/{mosqueId}/follow`
- `POST /device-tokens`
- `DELETE /device-tokens/{id}`

## Mosque administration endpoints
All require a valid Supabase JWT and mosque-scoped permission.
- `POST /admin/mosques`
- `PATCH /admin/mosques/{mosqueId}`
- `GET /admin/mosques/{mosqueId}/members`
- `POST /admin/mosques/{mosqueId}/members`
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

## API rules
- Use Form Requests or equivalent request validation.
- Use Resources/DTOs; never serialize ORM models blindly.
- Apply policies/use-case authorization on every admin operation.
- Use transactions for attempt creation/submission and membership changes.
- Return 401 for invalid identity; 403 for missing permission; 404 for unavailable/private resources where appropriate.
- Return 503 when Supabase signing-key configuration or JWKS access is unavailable; never bypass token verification.
- Do not reveal whether a private mosque/resource exists to unauthorized callers.
- Add OpenAPI documentation and contract tests before declaring API complete.
