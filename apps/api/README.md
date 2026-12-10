# ForgeX Masjid API

Laravel 13 API foundation for Supabase identity, user-profile provisioning, and mosque-scoped access control.

## Requirements

- PHP 8.3 or newer with OpenSSL, PDO PostgreSQL, and the Laravel-required extensions. Sodium is required when using EdDSA signing keys.
- Composer 2.
- A dedicated development Supabase project for PostgreSQL and Auth.

## Local configuration

From `apps/api`:

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
```

Set the development database connection in `.env` using the Supabase PostgreSQL connection details. TLS is required by default with `DB_SSLMODE=require`. Use a least-privilege database credential and do not commit `.env`.

Configure these values from the actual Supabase project's Auth/JWT settings:

- `SUPABASE_URL`
- `SUPABASE_AUTH_ISSUER` (defaults to `<SUPABASE_URL>/auth/v1`)
- `SUPABASE_JWKS_URL` (defaults to `<SUPABASE_URL>/auth/v1/.well-known/jwks.json`)
- `SUPABASE_JWT_AUDIENCE` (normally `authenticated`)
- `SUPABASE_JWT_ALLOWED_ALGORITHMS` (comma-separated, exact asymmetric signing algorithm(s) for the project's active keys)

The verifier supports `ES256`, `ES384`, `EdDSA`, `RS256`, `RS384`, and `RS512`, checks the selected key's type and `kid`, validates signature, expiry, issuer, audience, subject, and authenticated role, and refreshes the cached JWKS once when a token refers to an unknown key. Missing or unsupported signing configuration fails closed. Legacy symmetric signing keys are not supported.

## Database

After configuring a development Supabase database:

```powershell
php artisan migrate --seed
```

Laravel migrations own the application tables. The `user_profiles.auth_user_id` foreign key references the managed `auth.users(id)` table on PostgreSQL; no migration modifies Supabase's `auth` schema.

The first valid authenticated API request provisions a profile from the verified `sub`. A display name is copied from Supabase `user_metadata.full_name` or `user_metadata.name` only once; metadata and JWT role claims never grant application permissions. New profiles default to Arabic. Profile changes are not overwritten on later token requests.

No platform administrator is seeded automatically. After the designated operator has authenticated once and a profile exists, grant the initial platform role only from a trusted server shell:

```powershell
php artisan forgex:grant-platform-admin <supabase-auth-user-uuid> --confirm
```

The command requires explicit confirmation and does not expose a public promotion endpoint.

## Arabic demo data (local only)

`DemoSeeder` fills a local database with Arabic sample content for manual testing:
- Six mosques: four active, one pending and one suspended.
- Staff memberships, and worshippers following mosques.
- Ramadan seasons: past, upcoming, a running program that includes today, and a draft.
- Khatmah schedules.
- Competitions in every stage, with attempts and a leaderboard.
- Announcements inside and outside their publication window.

Dates are relative to now. Re-running the seeder replaces the demo mosques and everything under them. It refuses to run unless `APP_ENV=local`.

The accounts in `database/seeders/demo/accounts.json` must exist in a **local** Supabase Auth first. The script refuses any non-local URL:

```sh
SUPABASE_URL=http://127.0.0.1:54321 SUPABASE_SERVICE_ROLE_KEY=<local key from \`supabase status\`> \
  node ../../scripts/local/create-demo-users.mjs
php artisan db:seed --class=DemoSeeder
```

New demo accounts use the password `Demo12345!` (override with `DEMO_PASSWORD`). Each account sees a different part of the platform:

| Account | Sees |
|---|---|
| `admin@masjid.local` | Platform admin: every mosque, including pending and suspended |
| `noor.admin@masjid.local` | Mosque admin of جامع النور |
| `noor.content@masjid.local` | Content manager of جامع النور and مسجد الرحمة |
| `rahma.admin@masjid.local` | Mosque admin of مسجد الرحمة |
| `taqwa.admin@masjid.local` | Mosque admin of جامع التقوى and مسجد الهدى |
| `ahmad@`, `mohammed@`, `fatimah@`, `aisha@`, `yousef@`, `maryam@`, `omar@`, `noura@masjid.local` | Worshippers with follows and competition attempts |

## Queue, scheduler and push notifications

Announcement notifications are sent by queued jobs. In every deployed environment run a queue worker and the scheduler next to the API:

```powershell
php artisan queue:work --tries=5
php artisan schedule:work   # or a cron entry running `php artisan schedule:run` every minute
```

The scheduler runs `notifications:dispatch-due` every minute. It starts follower notifications for announcements whose publish time has arrived, and re-queues deliveries left behind by a crashed worker.

Push delivery uses Firebase Cloud Messaging HTTP v1 with a service account:

- `FCM_PROJECT_ID`: the Firebase project id.
- `FCM_CREDENTIALS_PATH`: the absolute path to the service-account JSON key. Keep the file outside the repository, readable only by the API user, and never put it in a client build.

When either value is empty, push is disabled: announcements still publish, and notification campaigns are skipped with a log warning.

## Security and operations

- Every response carries defensive headers (`nosniff`, `DENY` framing, no referrer, a locked-down CSP); authenticated responses are `no-store`; HTTPS requests get HSTS.
- With `APP_DEBUG=false`, unexpected failures return `500 SERVER_ERROR` without internal details.
- Behind a load balancer set `TRUSTED_PROXIES` so rate limits apply per client rather than per proxy.
- `php artisan forgex:check-production` fails when a deployed environment is misconfigured (debug on, non-HTTPS URLs, database without TLS, wildcard CORS, sync queue, unreadable FCM key). Run it during every deployment.
- The scheduler runs `forgex:apply-retention` daily: it deletes notification deliveries, long-revoked device tokens and old audit records, and revokes tokens of devices that stopped opening the app. Periods are set by the `RETENTION_*` variables.

## API and checks

- `GET /api/v1/me` — requires a valid Supabase access token.
- `GET /up` — Laravel health check.
- `php artisan test` — tests run against in-memory SQLite and fake JWKS responses; no live Supabase project is needed.
- `vendor/bin/pint --test` — PHP formatting check.
- `composer audit` — dependency advisory check.
