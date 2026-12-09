# 08 — React Administration Dashboard Specification

## 1. Scope
A lightweight responsive dashboard for platform administrators and authorized mosque staff.

## 2. Stack
React + TypeScript + Vite, Tailwind CSS, accessible component system (e.g. shadcn/ui), TanStack Query, React Hook Form + schema validation, and Supabase JS SDK for Auth only. Pin versions.

## 3. Suggested structure
```text
apps/admin/src/
  app/
  core/
    auth/
    api/
    permissions/
    routing/
    localization/
  components/
  layouts/
  modules/
    dashboard/
    mosques/
    members/
    ramadan_seasons/
    khatmah/
    competitions/
    questions/
    participants/
    announcements/
    settings/
  main.tsx
```

## 4. Navigation
Platform admin:
- Overview
- Mosques
- Platform settings

Mosque staff:
- Mosque overview
- Team and roles (if permitted)
- Ramadan seasons
- Khatmah plans
- Competitions and questions
- Participants/results
- Announcements

Navigation visibility is a UX convenience only; Laravel enforces all permissions.

## 5. Key workflows
- Create/edit mosque profile.
- Invite/assign a staff member by verified account/email workflow; do not grant access merely because an email was typed.
- Create Ramadan season.
- Create khatmah plan and bulk-edit schedule rows.
- Preview public schedule before publishing.
- Create competition and questions.
- Preview competition without revealing answer key to participant API.
- Publish/close competition and publish results.
- Create/schedule announcement.

## 6. UX and security
- Arabic RTL default.
- Confirmation for publish, archive, suspend and revoke actions.
- Display current mosque context prominently.
- Prevent cross-mosque context confusion.
- Never store Supabase service-role key in Vite environment variables.
- Admin calls Laravel API with Supabase access token.
- Handle 401/403 distinctly.
- Audit sensitive administrative actions.

## 7. Tests
Component tests for forms and permission states; integration tests for CRUD and cross-mosque denial; end-to-end smoke tests for publishing a khatmah plan and competition.
