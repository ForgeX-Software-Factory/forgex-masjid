# 03 — Architecture Decision Records (ADR)

## ADR-001: Modular Monolith
**Status:** Accepted  
Use one Laravel codebase organized into domain modules. Rationale: simpler deployment and AI-agent coordination while preserving clear boundaries. Revisit microservices only when independent scaling/ownership is proven necessary.

## ADR-002: Supabase Auth
**Status:** Accepted  
Supabase Auth is the only identity provider for MVP. Flutter and React authenticate with Supabase SDKs. Laravel validates Supabase-issued JWTs. Do not add Laravel password authentication or Sanctum as a second login system.

## ADR-003: Laravel owns authorization
**Status:** Accepted  
Supabase Auth proves identity; Laravel decides application access. Roles and permissions are stored in application tables and scoped to mosque membership. JWT user metadata is not an authoritative permission source.

## ADR-004: Supabase PostgreSQL
**Status:** Accepted  
Supabase PostgreSQL is the primary database. Laravel migrations define application tables. Do not create a parallel database.

## ADR-005: API-only business access
**Status:** Accepted  
All business operations flow through Laravel REST API. No direct client writes to business tables in MVP. This centralizes validation, authorization, scoring and audit.

## ADR-006: One app for many mosques
**Status:** Accepted  
One Flutter app serves multiple mosques. Users can follow multiple mosques and have distinct staff roles per mosque.

## ADR-007: Qur'anic script/font
**Status:** Accepted with asset verification gate  
Use the official Madinah Mushaf / KFGQPC Uthmani Hafs font and matching verified Qur'anic text edition, subject to confirming exact asset and terms from the official Complex source. Do not assume any generic font is equivalent. “خط مصحف المعتمد” must be clarified if it refers to a different named font.

## ADR-008: Monorepo
**Status:** Accepted  
One GitHub repository contains API, admin, mobile, infrastructure and docs for MVP. Use CODEOWNERS/path-aware CI later if team size grows.

## ADR-009: Mosque-scoped roles
**Status:** Accepted  
A person can hold different roles in different mosques. Platform-level roles are separate from mosque memberships.

## ADR-010: Historical Ramadan seasons
**Status:** Accepted  
A new Ramadan season never overwrites prior seasons. Published historical plans remain retrievable and become read-only unless explicitly reopened by authorized platform policy.
