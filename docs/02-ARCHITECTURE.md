# 02 — Software Architecture Document

## 1. Architectural style
Use a **Modular Monolith + Clean Architecture**. One Laravel deployment exposes a versioned REST API. Flutter and React are separate clients. Modules are business capability boundaries, not separate services.

## 2. System context
- Flutter mobile app: public worshipper experience.
- React admin: platform and mosque operations.
- Laravel API: authentication token validation, authorization, business use cases, validation, persistence and integrations.
- Supabase Auth: identity provider and session/token issuer.
- Supabase PostgreSQL: primary relational database.
- Supabase Storage: approved image/file storage.
- Firebase Cloud Messaging: push delivery.
- Queue/worker: asynchronous notification jobs.

## 3. Trust boundaries
- Mobile and browser clients are untrusted.
- Supabase Auth issues JWTs.
- Laravel validates JWT signature and claims using the project's configured Supabase JWT verification method/JWKS and issuer/audience rules.
- Laravel loads the application's user profile and membership/permissions from PostgreSQL.
- Never accept `role`, `mosque_id`, `is_admin`, score or `is_correct` from client as authoritative.
- Service-role credentials are server-only.

## 4. Backend module boundaries
Suggested modules:
- Identity: local application profile linked to Supabase Auth UUID; no password storage.
- AccessControl: roles, permissions, mosque memberships and policies.
- Mosques: mosque profile, public directory, QR slug.
- Ramadan: seasons, khatmah plans and schedule items.
- Competitions: competition lifecycle, questions, options, attempts and scoring.
- Announcements: publication lifecycle and media metadata.
- Follows: worshipper-to-mosque subscriptions.
- Notifications: FCM tokens, campaigns and delivery records.
- SharedKernel: clocks, IDs, domain exceptions, pagination and shared contracts.

Each module uses:
`Domain/`, `Application/`, `Infrastructure/`, `Presentation/`.
Controllers are thin. Application use cases orchestrate work. Domain rules stay out of controllers and ORM models.

## 5. Dependency rules
- Presentation may call Application.
- Application may depend on Domain and interfaces/ports.
- Infrastructure implements interfaces defined inward.
- Domain must not depend on Laravel, Supabase SDK, HTTP, database or other module infrastructure.
- Cross-module interaction through explicit application contracts/events, not direct table manipulation.
- SharedKernel must remain small; do not put business logic there.

## 6. Repository structure (monorepo)
```text
forgex-masjid/
  apps/
    api/                 # Laravel
    admin/               # React + TypeScript
    mobile/              # Flutter
  packages/
    api-contracts/       # OpenAPI schema/generated types if adopted
  infrastructure/
    docker/
    deploy/
  docs/
  scripts/
  .github/workflows/
  README.md
```

Backend example:
```text
apps/api/
  app/Providers/
  Modules/
    Identity/{Domain,Application,Infrastructure,Presentation}
    AccessControl/{Domain,Application,Infrastructure,Presentation}
    Mosques/{Domain,Application,Infrastructure,Presentation}
    Ramadan/{Domain,Application,Infrastructure,Presentation}
    Competitions/{Domain,Application,Infrastructure,Presentation}
    Announcements/{Domain,Application,Infrastructure,Presentation}
    Follows/{Domain,Application,Infrastructure,Presentation}
    Notifications/{Domain,Application,Infrastructure,Presentation}
  routes/
  database/migrations/
  tests/
```

## 7. Technology baseline
- Backend: supported Laravel release, PHP version compatible with that release, Composer.
- API: REST JSON, `/api/v1`.
- Auth: Supabase Auth JWT.
- Database: Supabase PostgreSQL; Laravel migrations are source of truth for application schema.
- Admin: React + TypeScript + Vite, Tailwind and accessible component library.
- Mobile: Flutter, Riverpod, Dio, GoRouter (or equivalent; document final selected versions).
- Push: FCM.
- Storage: Supabase Storage through server-authorized upload/signing flows where needed.
- Containerization: Docker for reproducible API/worker deployment.

Pin exact dependency versions in lockfiles; do not use floating `latest` in production.

## 8. Supabase database connection
Use the Supabase PostgreSQL connection string appropriate for the hosting environment (direct or pooler). Configure TLS and least-privilege database credentials. Test migrations against a non-production project first. Laravel migrations own application tables; do not alter Supabase-managed `auth` schema.

## 9. Qur'an content subsystem
Treat the Qur'an as controlled reference content, not user-generated content. Keep source edition, riwayah, source URL, version and checksum metadata. The app's first release only needs the schedule and may show juz/part references; if verse text is displayed, it must use a verified source and the exact paired script/font assets documented in 09.

## 10. Environments
- Local: local API and development Supabase project.
- Staging: separate Supabase project, test Auth users and test FCM.
- Production: separate Supabase project, restricted credentials, backups and monitoring.
Never share production secrets with agents or commit `.env` files.
