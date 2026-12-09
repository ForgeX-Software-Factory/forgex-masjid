# ForgeX Masjid — Admin dashboard

React + TypeScript + Vite dashboard for platform administrators and mosque staff.
Arabic (RTL) by default. See `docs/08-REACT-ADMIN.md` for the specification.

## Stack

| Concern | Library |
| --- | --- |
| UI | React 19, Tailwind CSS 4 (logical `ms-`/`ps-` utilities for RTL) |
| Routing | React Router 8 |
| Server state | TanStack Query 5 |
| Forms | React Hook Form + Zod (presence checks only; the API is authoritative) |
| Auth | Supabase JS — sign-in and session refresh only, never business data |
| Tests | Vitest + Testing Library (jsdom) |
| Lint | oxlint |

Dependency versions are pinned exactly in `package.json`.

## Setup

```bash
cp .env.example .env   # fill in public values only
npm ci
npm run dev            # http://localhost:5173
```

| Variable | Purpose |
| --- | --- |
| `VITE_SUPABASE_URL` | Supabase project URL |
| `VITE_SUPABASE_PUBLISHABLE_KEY` | Supabase publishable (anon) key — public by design |
| `VITE_API_BASE_URL` | Laravel API base, e.g. `http://localhost:8000/api/v1` |

Every `VITE_*` value is embedded in the browser bundle. Never put the Supabase
service-role key or any secret here. The API must list the dashboard origin in
`CORS_ALLOWED_ORIGINS`.

## Scripts

```bash
npm run typecheck
npm run lint
npm test
npm run build
```

## Structure

```text
src/
  app/          providers, query client, routes
  core/         api client, auth gateway, permissions (UI hints only), Arabic strings
  components/   shared accessible UI
  layouts/
  modules/      auth, mosques, members, ramadan, competitions, announcements
```

Navigation and button visibility follow `my_permissions` from the API as a
convenience; the API enforces every permission. 401 (session expired) and 403
(no permission) are shown differently. The API client refreshes the Supabase
session once on 401 and never loops.
