# 10 — Testing, CI/CD and Deployment

## 1. Testing layers
### Backend
- Unit tests: domain rules, scoring, schedule validation.
- Feature/API tests: auth, policies, CRUD and publication lifecycle.
- Database tests: constraints, transactions and migrations.
- Security tests: cross-mosque access denial, token expiry, invalid issuer/signature, role escalation attempts.
- Contract tests: OpenAPI response/request schemas.

### React
- Unit/component tests for forms and UI states.
- API integration tests.
- E2E smoke tests for core admin workflows.

### Flutter
- Unit tests for repositories/use cases.
- Widget tests for RTL and key screens.
- Integration tests against staging Supabase/API.
- Device tests for Quran font rendering if Quran text is displayed.

## 2. Mandatory authorization test matrix
Test at minimum:
- Anonymous user → public content allowed, admin endpoints denied.
- Worshipper in Mosque A → cannot manage Mosque A.
- Mosque Admin A → can manage A, cannot manage B.
- Content Manager A → only permissions explicitly assigned.
- Mosque Admin B → cannot access A's private member data.
- Platform Admin → platform operations allowed and audited.
- User with multiple memberships → role differs correctly per mosque.

## 3. CI pipeline
On pull request:
- Formatting/lint.
- Static analysis.
- Unit and feature tests.
- Dependency/security scan.
- React typecheck/build.
- Flutter analyze/test.
- OpenAPI validation.
- Secret scanning.

On main/release:
- Build immutable artifacts/images.
- Deploy to staging.
- Run smoke tests.
- Require approval for production deployment.

## 4. Deployment
Recommended services:
- Laravel API container.
- Laravel queue worker container.
- Scheduler process.
- React static hosting/web server.
- Supabase managed Auth/PostgreSQL/Storage.
- FCM for push.

Do not self-host Supabase as part of MVP unless there is a separate approved infrastructure decision.

## 5. Environment variables
Document names and purpose, never commit values:
- `APP_ENV`, `APP_KEY`, `APP_URL`
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE`
- Supabase project URL and public key for server verification/config where required
- Supabase JWT/JWKS issuer/configuration
- Supabase service role secret (server-only, only if a backend operation genuinely needs it)
- FCM credentials: `FCM_PROJECT_ID` and `FCM_CREDENTIALS_PATH` (path to a service-account JSON key mounted as a secret file)
- CORS allowed origins
- queue/cache settings

Client builds may contain only public Supabase URL/key and public API base URL. Never embed database credentials, service-role key or FCM server credentials.

## 6. Release checklist
Current status and the operating procedure: [12-RELEASE.md](12-RELEASE.md); product-owner acceptance: [13-ACCEPTANCE.md](13-ACCEPTANCE.md).
- Migrations tested on staging.
- Backup and restore plan validated.
- Auth/JWT validation verified with current Supabase signing configuration.
- Cross-mosque authorization suite passes.
- Rate limits enabled.
- Monitoring and error reporting configured.
- Privacy policy and terms ready.
- Mosque content approved.
- Qur'an font/text gate passed if Quran text is displayed.
- Rollback procedure documented.
