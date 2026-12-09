# 11 — AI Agent Execution Instructions

## 1. Role
You are the implementation agent for ForgeX Masjid. Follow the requirements and accepted ADRs in this repository. Do not silently change product or architecture decisions.

## 2. Mandatory workflow
1. Read all documents before coding.
2. Inspect repository state and report existing code; do not overwrite work.
3. Create an implementation plan with small, testable tasks.
4. Implement one vertical slice at a time.
5. Add tests with each feature.
6. Run formatting, static analysis, tests and builds before marking a task complete.
7. Update docs when an approved decision or contract changes.
8. Provide a concise completion report listing files changed, commands run, test outcomes and unresolved risks.

## 3. Phase plan
### Phase 0 — Repository foundation
- Create monorepo folders and README.
- Add contribution rules, `.editorconfig`, `.gitignore`, secret scanning.
- Add CI skeleton.
- Add architecture docs and OpenAPI skeleton.

### Phase 1 — Supabase and Laravel foundation
- Create dev Supabase project outside source control.
- Configure Laravel PostgreSQL connection.
- Implement Supabase JWT validation middleware/guard based on actual project's signing configuration.
- Implement user profile provisioning/synchronization strategy.
- Implement roles, permissions and mosque membership policies.
- Add authorization test matrix.

### Phase 2 — Mosque vertical slice
- Mosque migrations, domain entities/use cases, repositories, API resources/controllers.
- Admin React mosque CRUD.
- Flutter public mosque discovery/detail and follow.
- Tests for cross-mosque isolation.

### Phase 3 — Ramadan khatmah
- Season, plan and schedule entities/use cases.
- Admin schedule editor and preview.
- Public API and Flutter schedule UI.
- Historical season handling and timezone tests.
- If Quran ayah text is not required in MVP, display juz references only. Do not import/display ayah text until document 09 asset gate is satisfied.

### Phase 4 — Competitions
- Competition lifecycle and question management.
- Attempt creation, answer submission and server-side scoring.
- Participant UI and leaderboard.
- Concurrency, attempt-limit and answer-leak tests.

### Phase 5 — Announcements and notifications
- Announcement CRUD/publication.
- Device token registration.
- Queue-based FCM delivery with idempotency.
- Failure handling and tests.

### Phase 6 — Hardening and release
- Accessibility and RTL review.
- Security review.
- Performance checks and database indexes.
- Staging deployment, smoke tests and backup verification.
- Product-owner acceptance.

## 4. Rules for AI-generated code
- No giant files or god services.
- No business logic in controllers/widgets.
- No duplicated validation rules across clients; backend is authoritative.
- No secrets in source, logs or test fixtures.
- No guessed API fields or unapproved schema changes.
- No fabricated Qur'anic text, hadith, religious ruling or attribution.
- No direct client database writes.
- No bypassing tests to make CI green.
- Do not add packages without explaining need, maintenance status and security impact.
- Avoid premature abstractions and microservices.

## 5. Definition of done
A task is done only when:
- Acceptance criteria are met.
- Tests cover success, validation, authorization and failure paths.
- Formatting/static analysis pass.
- No secrets or sensitive data are exposed.
- API/UI docs are updated where relevant.
- Arabic RTL works for affected screens.
- Any Qur'anic content change passes document 09 review.
- The agent reports exact test commands and results.

## 6. Agent report template
- Task:
- Summary:
- Files changed:
- Database/API changes:
- Tests added:
- Commands executed:
- Test/build results:
- Security/authorization considerations:
- Remaining issues:
- Recommended next task:
