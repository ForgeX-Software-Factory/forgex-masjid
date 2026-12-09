# 05 — Authentication, Authorization and Security

## 1. Authentication flow
1. Flutter/React uses the official Supabase client SDK to sign in.
2. Supabase Auth returns an access token and refresh token.
3. Client sends access token to Laravel as `Authorization: Bearer <JWT>`.
4. Laravel validates JWT signature and claims using Supabase's currently configured signing-key/JWKS mechanism. Support key rotation and the project's actual signing algorithm.
5. Laravel resolves `sub` to `user_profiles.auth_user_id`.
6. Laravel evaluates permissions from database membership and role assignments.
7. Expired/invalid token returns 401. Valid identity without permission returns 403.

Do not assume a fixed JWT algorithm or hard-code a legacy shared JWT secret. Inspect the Supabase project's Auth signing configuration and implement the matching supported verification approach. Cache JWKS safely and refresh on unknown `kid`.

## 2. Authorization model
- Platform roles: global, limited to platform operations.
- Mosque roles: assigned per mosque through `mosque_memberships`.
- Permissions are granular, e.g. `mosque.update`, `khatmah.manage`, `competition.manage`, `announcement.publish`, `members.manage`.
- A user may have multiple memberships and roles across different mosques.
- Every write use case receives an explicit mosque context and verifies membership/permission server-side.
- Public read endpoints return only active mosque and published content.

## 3. Supabase configuration
- Public anon/publishable key may be used in client SDK configuration; it is not a secret.
- `service_role`/secret key is server-only and bypasses RLS; never include in mobile bundle, browser bundle, screenshots or logs.
- Use separate Supabase projects for dev, staging and production.
- Restrict database credentials and enable TLS.
- Enable backups and document restore testing.
- Do not let Laravel use a superuser database account in production if a restricted role is practical.

The Laravel API verifies asymmetric signing keys exposed by the project's HTTPS JWKS endpoint. Configure the exact issuer, JWKS URL, audience, and allowed signing algorithm(s) for that Supabase project; never infer or hard-code a legacy shared JWT secret. The implementation fails closed when this configuration is missing or does not match the token. If a project uses symmetric signing, stop and agree on a server-only verification approach before enabling authenticated API routes.

## 4. RLS policy
Because clients do not directly access business tables in MVP, deny direct client access by default. If any client-side Supabase access is introduced (e.g. signed media or Realtime), create explicit RLS policies and test them with anonymous, authenticated and cross-mosque users. Never rely on hiding UI controls as authorization.

## 5. API security
- Rate-limit login-sensitive and competition submission endpoints.
- Validate all inputs server-side.
- Use idempotency for answer submission and notification campaign creation.
- Prevent mass assignment.
- Use secure CORS allowlists for admin origins.
- Protect admin browser sessions and use HTTPS only.
- Avoid exposing internal exception details.
- Log security events without logging bearer tokens or passwords.
- Apply upload MIME, size and content validation; use private buckets for non-public files.

## 6. Competition integrity
- Client submits selected option IDs only.
- Server loads authoritative questions/options and calculates score.
- Correct option and explanations are omitted until reveal time.
- Enforce attempt count transactionally.
- Prevent modifying submitted attempts.
- Use server time, not device time, for competition windows.

## 7. Privacy
Collect minimum personal data. Do not create religious-belief profiles or infer worship practices from app usage. Provide account deletion/data export policy before public launch. Define retention for attempts, audit records and device tokens.

## 8. Operational security
- Secrets in deployment secret manager/environment, never repository.
- Rotate leaked credentials immediately.
- Dependency scanning and code review.
- Database backup/restore drills.
- Audit privileged changes to mosque memberships, competitions and published schedules.
