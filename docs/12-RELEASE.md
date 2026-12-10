# 12 — Release Runbook (Staging and Production)

This is the operating procedure for deploying ForgeX Masjid, checking it, backing it up and rolling it back. It implements the deployment shape in [10-TESTING-DEPLOYMENT.md](10-TESTING-DEPLOYMENT.md) §4. Product-owner acceptance is tracked separately in [13-ACCEPTANCE.md](13-ACCEPTANCE.md).

## 1. What gets deployed

| Component | Artifact | Notes |
|---|---|---|
| API (web) | `infrastructure/docker/api/Dockerfile`, `CONTAINER_ROLE=web` | Apache + PHP 8.5 on port 8080, read-only root filesystem, non-root user. TLS terminates at the platform load balancer. |
| Queue worker | same image, `CONTAINER_ROLE=worker` | `queue:work` on the `database` queue; sends announcement push campaigns. |
| Scheduler | same image, `CONTAINER_ROLE=scheduler` | `schedule:work`: due announcement campaigns every minute, data retention daily at 03:15. Run exactly **one** scheduler. |
| Admin dashboard | `infrastructure/docker/admin/Dockerfile` | Static Vite build on nginx with CSP. `VITE_*` values are public and fixed at build time. |
| Database, Auth | Managed Supabase project | Not self-hosted for the MVP. |
| Push | Firebase Cloud Messaging (HTTP v1) | Service-account key mounted as a secret file. |
| Mobile app | Flutter builds through the app stores | Built with `--dart-define` values for the environment. Outside this runbook. |

`infrastructure/deploy/compose.staging.yml` runs the API, worker, scheduler and admin on a single host. On a container platform (Cloud Run, ECS, Fly, Kubernetes) use the same images, roles and environment.

## 2. Configuration and secrets

- Template: [infrastructure/deploy/.env.staging.example](../infrastructure/deploy/.env.staging.example). Copy it to `.env.staging`, which git ignores. Fill it from the secret store; values never go in git, tickets or chat.
- Every environment gets its own `APP_KEY`, database role, Supabase project and FCM service account.
- The database user must be a dedicated least-privilege role. Do not use `postgres`.
- `DB_SSLMODE` must be `require` or `verify-full`.
- `php artisan forgex:check-production` checks the configuration. It exits non-zero if any of these are wrong:
  - debug mode or a non-production environment
  - missing key
  - a non-HTTPS URL or CORS origin
  - TLS-less database
  - a synchronous queue
  - an unreadable FCM key

  The deploy pipeline must run it and stop on failure.

## 3. Deploy procedure

```sh
COMPOSE="docker compose -f infrastructure/deploy/compose.staging.yml --env-file infrastructure/deploy/.env.staging"

# 1. Build (or pull) immutable images tagged with the commit SHA.
API_IMAGE=forgex-api:$SHA ADMIN_IMAGE=forgex-admin:$SHA $COMPOSE build

# 2. Back up the database (§5) and note the backup id.

# 3. Check configuration with the new image.
$COMPOSE run --rm migrate php artisan forgex:check-production

# 4. Apply migrations once, before new code takes traffic.
$COMPOSE run --rm migrate

# 5. Roll out web, worker, scheduler and admin.
$COMPOSE up -d

# 6. Smoke test (§4). On failure, roll back (§6).
scripts/smoke-test.sh https://api.staging.example.org https://admin.staging.example.org
```

Migrations must stay backward compatible with the previous release, so the old code keeps working during rollout. Additive changes go first; destructive changes ship in a later release. Every migration has a working `down()`. The Phase 6 index migration was verified up → down → up on PostgreSQL.

## 4. Smoke test

`scripts/smoke-test.sh <api-url> [admin-url]` is read-only and sends no credentials. It checks:

- `/up` health and the public mosque directory's paginated shape.
- Security headers: `nosniff`, `DENY`, `no-referrer` and the API CSP. It also checks that `X-Powered-By` and server versions are absent. On HTTPS it checks HSTS and that plain HTTP is not served.
- The error envelope (`{"error":{"code":"NOT_FOUND",…}}`) on an unknown mosque.
- 401 for anonymous and malformed-token calls to `/me`, `/me/mosques` and `/admin/mosques`, and `no-store` on bearer responses.
- CORS rejects an unknown origin.
- Admin checks: index, SPA deep-link fallback, CSP, framing denied, and that dotfiles are not served.

CI runs it on every push against freshly built images (job "Build and smoke-test deployment images").

After the script passes, run these manual checks on staging with test accounts:
1. Sign in to the admin as a mosque admin.
2. Confirm another mosque's administration returns 403 or is not listed.
3. Publish a test announcement for a test mosque followed by a test device. Confirm a single push arrives and the delivery shows as sent.
4. In the mobile app, open the test mosque and check today's khatmah day, the competition and the announcement.

## 5. Backup and restore

**Backups.** Use Supabase scheduled backups, plus point-in-time recovery for production (requires a paid plan; to be decided, see §8). Before every deploy that runs migrations, also take a logical dump:

```sh
pg_dump "$DATABASE_URL" --format=custom --no-owner --no-privileges \
  --schema=public --file=forgex-$(date -u +%Y%m%dT%H%MZ).dump
```

Store dumps encrypted in a separate account or bucket. They contain personal data, so they follow the same retention rules as the live data (§7).

**Restore drill.** Run it before the first production release, then quarterly:
1. Create an empty PostgreSQL database of the same major version.
   `public.user_profiles` references `auth.users`. Restore into a Supabase project whose Auth users are present (a restored Supabase backup, or `pg_dump --schema=auth --data-only` restored first). For a plain PostgreSQL rehearsal, first create `auth.users(id uuid primary key)` and load the user ids.
2. Restore: `pg_restore --no-owner --no-privileges --dbname "$RESTORE_URL" forgex-….dump`. The single "schema public already exists" error is expected.
3. Point an API container at it: `php artisan migrate:status`. It must show every migration as `Ran` and none pending.
4. Compare row counts for `mosques`, `ramadan_seasons`, `khatmah_plans`, `competitions`, `competition_attempts`, `announcements` and `user_profiles` against the source.
5. Run `scripts/smoke-test.sh` against that API.
6. Record the date, dump size, restore time and any problem in the drill log below.

| Date | Environment | Dump → restore time | Result | By |
|---|---|---|---|---|
| 2026-12-10 | Local rehearsal: local Supabase (PostgreSQL 17.6) → throwaway PostgreSQL 17 | 76 KB, about 3 s end to end | Passed. 14/14 migrations `Ran`, row counts identical, smoke test passed apart from the PHP dev server's `X-Powered-By` (the image hides it). Repeat on staging. | Implementation agent |

**Recovery targets** are proposed and pending product-owner approval:
- RPO 24 h with daily backups, or minutes with PITR.
- RTO 4 h.

## 6. Rollback

- **Application:** redeploy the previous image tags (`API_IMAGE`/`ADMIN_IMAGE` set to the last good SHA) with `$COMPOSE up -d`. Re-run the smoke test.
- **Migrations:** prefer rolling forward with a fix. If a migration itself must be undone, run `$COMPOSE run --rm migrate php artisan migrate:rollback --step=1 --force` once per migration of the release, before redeploying the old image. Check `down()` on staging first.
- **Data damage:** restore the pre-deploy dump to a new database (§5), verify it, then switch `DB_*` to it. Never restore over the live database in place.
- **Push storms:** set `FCM_PROJECT_ID` empty and restart the worker and scheduler. New campaigns are then skipped with a logged warning, deliveries already queued are rejected rather than sent, and content publication is unaffected.

## 7. Data retention

`forgex:apply-retention` runs daily. Defaults are below; they are configurable through `RETENTION_*` and **pending product-owner and privacy approval**:

| Data | Rule | Default |
|---|---|---|
| Notification delivery records | deleted after | 90 days |
| Device tokens not seen | revoked after | 180 days |
| Revoked device tokens | deleted after | 30 days |
| Audit log entries | deleted after | 730 days |

Account deletion and data export are not part of the MVP API yet. See [13-ACCEPTANCE.md](13-ACCEPTANCE.md) §3.

## 8. Monitoring and alerting

Available now:
- `/up` for platform health checks. The container `HEALTHCHECK`s use it.
- Structured logs on stderr (`LOG_CHANNEL=stderr`) from every role.
- Failed jobs in the `failed_jobs` table.
- Delivery status in `notification_deliveries`.
- The audit log.

Each item needs a product decision before production; §6 of the release checklist below tracks them:
- **Error reporting service**, e.g. Sentry or the platform's own. It needs a DPA, and must not capture request bodies or tokens.
- **Uptime monitor and alerts.** Suggested alerts:
  - `/up` failing for 2 minutes
  - 5xx rate above 1% for 5 minutes
  - `failed_jobs` growing
  - scheduler heartbeat missing
- **Supabase plan:** whether to use PITR, and its backup retention.

## 9. Release checklist status

From [10-TESTING-DEPLOYMENT.md](10-TESTING-DEPLOYMENT.md) §6:

| Item | Status |
|---|---|
| Migrations tested on staging | Pending staging environment. Verified on PostgreSQL in CI-equivalent local runs, including rollback of the index migration. |
| Backup and restore plan validated | Procedure written and rehearsed locally (§5). Pending a staging drill. |
| Auth/JWT validation verified with current Supabase signing configuration | Verified against local Supabase with ES256 signing keys over JWKS. Repeat on staging. |
| Cross-mosque authorization suite passes | Yes. Automated, see [13-ACCEPTANCE.md](13-ACCEPTANCE.md). |
| Rate limits enabled | Yes: API 120/min per user or IP; participation limits per user. |
| Monitoring and error reporting configured | Pending decision (§8). |
| Privacy policy and terms ready | Pending product owner. |
| Mosque content approved | Pending product owner, per mosque. |
| Qur'an font/text gate passed if Quran text is displayed | **Blocked; keep `QURAN_TEXT_ENABLED=false`.** The text source is recorded (Tanzil Uthmani 1.1, manifest §2). The approved KFGQPC font file and its terms are still needed from the product owner, followed by reviewer approval of the doc 09 §7 comparison set on Android, iOS and the admin preview. Without the flag, only surah names, ayah numbers, revelation type and juz are shown. |
| Rollback procedure documented | Yes (§6). |
