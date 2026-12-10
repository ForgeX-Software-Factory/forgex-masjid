# ForgeX Masjid

ForgeX Masjid is a standalone, multi-mosque platform for Ramadan Qur'an recitation schedules, Islamic competitions, and mosque announcements. It is an independent product repository; it does not depend on other ForgeX projects.

**Status:** Phase 6 Hardening and release: MVP feature-complete, awaiting staging deployment and product-owner acceptance
**Product version:** 0.0.1
**Languages:** Arabic-first, with right-to-left support
**Clients:** Flutter mobile app and React administration dashboard
**API:** Laravel 13 modular monolith backed by Supabase Auth and PostgreSQL

## Project layout

```text
apps/
  admin/                 # React + TypeScript administration dashboard
  api/                   # Laravel REST API and Supabase identity/access foundation
  mobile/                # Flutter worshipper app
packages/
  api-contracts/         # OpenAPI contract and generated client artifacts
infrastructure/
  docker/
  deploy/
docs/                    # Product, architecture, security and delivery specs
scripts/
.github/workflows/
```

Implemented so far: the API identity and access-control foundation (Phase 1) the mosque vertical slice (Phase 2) — mosque directory, follows, administration and staff membership — Ramadan khatmah (Phase 3) — seasons, khatmah plans and day-by-day schedules with juz references, shown with today highlighted in the mosque timezone — and competitions (Phase 4) — questions with server-side scoring, attempt limits, answers hidden until results are published, and a leaderboard — and announcements and notifications (Phase 5) — scheduled announcements visible only inside their publication window, device token registration, and queued FCM push to mosque followers that is sent once per person and never rolls back publication. Each phase spans the API, the admin dashboard and the mobile app. Phase 6 hardened the platform for release. It added security headers, generic server errors, trusted proxies, data retention and a production configuration check. It also added database indexes with an N+1 query guard, and accessibility fixes covered by tests in both clients. For deployment it added container images, a staging stack, a smoke test, CI secret scanning and a release runbook. Deploying and operating the platform is described in [docs/12-RELEASE.md](docs/12-RELEASE.md); open product decisions and the sign-off are in [docs/13-ACCEPTANCE.md](docs/13-ACCEPTANCE.md). The phases are defined in [docs/11-AI-AGENT-EXECUTION.md](docs/11-AI-AGENT-EXECUTION.md). Setup for each app is in its README: [api](apps/api/README.md), [admin](apps/admin/README.md), [mobile](apps/mobile/README.md). The API contract is [packages/api-contracts/openapi.yaml](packages/api-contracts/openapi.yaml).

## Product documentation

- [Product requirements](docs/01-PRD.md)
- [Architecture](docs/02-ARCHITECTURE.md)
- [Architecture decisions](docs/03-ADR.md)
- [Database design](docs/04-DATABASE-ERD.md)
- [Authentication and security](docs/05-AUTH-SECURITY.md)
- [REST API contract](docs/06-API-CONTRACT.md)
- [Flutter application](docs/07-FLUTTER-APP.md)
- [React administration dashboard](docs/08-REACT-ADMIN.md)
- [Qur'an text and font requirements](docs/09-QURAN-TEXT-AND-FONT.md)
- [Testing and deployment](docs/10-TESTING-DEPLOYMENT.md)
- [Implementation phases](docs/11-AI-AGENT-EXECUTION.md)
- [Release runbook](docs/12-RELEASE.md)
- [MVP acceptance and sign-off](docs/13-ACCEPTANCE.md)

## Architecture boundaries

- Laravel is the only business-logic API for both clients.
- Supabase Auth provides identity; the API validates identity and owns authorization.
- Supabase PostgreSQL is the application's primary database.
- The API verifies asymmetric Supabase JWTs using the project's configured issuer, audience, JWKS endpoint, and allowed signing algorithms.
- Laravel does not provide password authentication; Supabase Auth is the sole identity provider.
- Client applications must not write business data directly to Supabase.
- Secrets, service-role credentials, and production configuration must never be committed.
- GitHub secret scanning and push protection are enabled for this public repository.
- Qur'anic source text and font assets must pass the verification and licensing gate in document 09 before integration.

See [CONTRIBUTING.md](CONTRIBUTING.md) before proposing changes. Never include secret values in issues, pull requests, logs, or test data.
