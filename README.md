# ForgeX Masjid

ForgeX Masjid is a standalone, multi-mosque platform for Ramadan Qur'an recitation schedules, Islamic competitions, and mosque announcements. It is an independent product repository; it does not depend on other ForgeX projects.

**Status:** Requirements and repository foundation (Phase 0)
**Product version:** 0.0.1
**Languages:** Arabic-first, with right-to-left support
**Planned clients:** Flutter mobile app and React administration dashboard
**Planned API:** Laravel modular monolith backed by Supabase Auth and PostgreSQL

## Project layout

```text
apps/
  admin/                 # React + TypeScript administration app (planned)
  api/                   # Laravel REST API (planned)
  mobile/                # Flutter app (planned)
packages/
  api-contracts/         # OpenAPI contract and generated client artifacts
infrastructure/
  docker/
  deploy/
docs/                    # Product, architecture, security and delivery specs
scripts/
.github/workflows/
```

The applications are not scaffolded yet. Their implementation is planned in phases in [docs/11-AI-AGENT-EXECUTION.md](docs/11-AI-AGENT-EXECUTION.md). The initial API contract scaffold is [packages/api-contracts/openapi.yaml](packages/api-contracts/openapi.yaml).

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

## Architecture boundaries

- Laravel is the only business-logic API for both clients.
- Supabase Auth provides identity; the API validates identity and owns authorization.
- Supabase PostgreSQL is the application's primary database.
- Client applications must not write business data directly to Supabase.
- Secrets, service-role credentials, and production configuration must never be committed.
- GitHub secret scanning and push protection are enabled for this public repository.
- Qur'anic source text and font assets must pass the verification and licensing gate in document 09 before integration.

See [CONTRIBUTING.md](CONTRIBUTING.md) before proposing changes. Never include secret values in issues, pull requests, logs, or test data.
