# 04 — Database Design (PostgreSQL)

## Conventions
- UUID primary keys (`uuid`), generated server-side.
- `created_at`, `updated_at` timestamptz.
- Store timestamps in UTC; store an IANA timezone on each mosque.
- Use foreign keys, unique constraints and indexes.
- Application tables are managed by Laravel migrations.
- `auth.users` is managed by Supabase. Do not create, modify or migrate its schema.
- Use `auth_user_id` UUID to link local profiles to Supabase Auth.

## Core tables

### user_profiles
- `id uuid PK`
- `auth_user_id uuid NOT NULL UNIQUE` — references `auth.users(id)` where cross-schema FK is supported in the chosen Supabase setup; otherwise enforce via application and document why.
- `display_name varchar(120) NOT NULL`
- `preferred_locale varchar(10) NOT NULL DEFAULT 'ar'`
- `avatar_path text NULL`
- `phone_e164 varchar(20) NULL`
- `phone_verified_at timestamptz NULL`
- timestamps
Indexes: unique auth_user_id.

### platform_roles / platform_user_roles
`platform_roles(id, code UNIQUE, name)`; `platform_user_roles(user_profile_id FK, platform_role_id FK, assigned_by FK, created_at)`. Platform role examples: `platform_admin`.

### roles / permissions / role_permissions
- roles: `id`, `code UNIQUE`, `name`, `scope` (`mosque`).
- permissions: `id`, `code UNIQUE`, `description`.
- role_permissions: `role_id`, `permission_id`, composite PK.

### mosques
- `id uuid PK`
- `name varchar(200) NOT NULL`
- `slug varchar(180) NOT NULL UNIQUE`
- `description text NULL`
- `logo_path text NULL`
- `address_text text NULL`
- `city varchar(120) NULL`
- `country_code char(2) DEFAULT 'SA'`
- `latitude numeric(9,6) NULL`
- `longitude numeric(9,6) NULL`
- `timezone varchar(64) NOT NULL DEFAULT 'Asia/Riyadh'`
- `public_phone varchar(20) NULL`
- `status varchar(20) NOT NULL` (`pending`,`active`,`suspended`,`archived`)
- `created_by uuid FK user_profiles`
- timestamps
Indexes: status, city; check latitude/longitude ranges.

### mosque_memberships
- `id uuid PK`
- `mosque_id uuid FK`
- `user_profile_id uuid FK`
- `role_id uuid FK roles`
- `status varchar(20)` (`invited`,`active`,`revoked`)
- `created_by uuid FK user_profiles`
- `created_at`, `updated_at`
Unique: `(mosque_id,user_profile_id,role_id)`; indexes `(user_profile_id,status)`, `(mosque_id,status)`.

### mosque_follows
- `mosque_id uuid FK`
- `user_profile_id uuid FK`
- `created_at`
Composite PK `(mosque_id,user_profile_id)`.

### ramadan_seasons
- `id uuid PK`
- `mosque_id uuid FK`
- `label varchar(120) NOT NULL` (e.g. Ramadan 1448)
- `hijri_year smallint NULL`
- `start_date date NOT NULL`
- `end_date date NOT NULL`
- `timezone varchar(64) NOT NULL`
- `status varchar(20)` (`draft`,`published`,`archived`)
- `created_by uuid FK`
- timestamps
Check `end_date >= start_date`; index `(mosque_id,status,start_date)`.

### khatmah_plans
- `id uuid PK`
- `season_id uuid FK`
- `name varchar(160) NOT NULL`
- `description text NULL`
- `status varchar(20)` (`draft`,`published`,`archived`)
- `published_at timestamptz NULL`
- `created_by uuid FK`
- timestamps
Index `(season_id,status)`.

### khatmah_schedule_items
- `id uuid PK`
- `plan_id uuid FK`
- `day_number smallint NOT NULL`
- `schedule_date date NULL`
- `prayer_slot varchar(30) NULL` (fajr,dhuhr,asr,maghrib,isha,other)
- `display_order smallint NOT NULL DEFAULT 0`
- `juz_start smallint NULL`
- `juz_end smallint NULL` (derived from the ayah range when one is set)
- `ayah_start smallint NULL`, `ayah_end smallint NULL` — global ayah positions 1..6236 in mushaf order (ADR-013)
- `reading_reference text NULL`
- `notes text NULL`
- timestamps
Check day_number > 0; if juz fields are present require 1<=start<=end<=30; ayah fields are both null or 1<=ayah_start<=ayah_end<=6236.
Unique `(plan_id,day_number,display_order)`.
Do not encode a fixed “one juz per prayer” assumption.

### competitions
- `id uuid PK`
- `mosque_id uuid FK`
- `season_id uuid NULL FK`
- `title varchar(200) NOT NULL`
- `description text NULL`
- `status varchar(20)` (`draft`,`scheduled`,`open`,`closed`,`results_published`,`archived`)
- `starts_at timestamptz NOT NULL`
- `ends_at timestamptz NOT NULL`
- `results_reveal_at timestamptz NULL`
- `max_attempts smallint NOT NULL DEFAULT 1`
- `shuffle_questions boolean NOT NULL DEFAULT false`
- `shuffle_options boolean NOT NULL DEFAULT false`
- `created_by uuid FK`
- timestamps
Check ends_at > starts_at; max_attempts > 0.

### competition_questions
- `id uuid PK`
- `competition_id uuid FK`
- `question_text text NOT NULL`
- `question_type varchar(20)` (`single_choice`,`true_false`)
- `points numeric(7,2) NOT NULL DEFAULT 1`
- `display_order smallint NOT NULL`
- `explanation text NULL`
- timestamps
Check points >= 0.

### question_options
- `id uuid PK`
- `question_id uuid FK`
- `option_text text NOT NULL`
- `display_order smallint NOT NULL`
- `is_correct boolean NOT NULL DEFAULT false`
- timestamps
Unique `(question_id,display_order)`.
Enforce exactly one correct option for single-choice questions in application/domain validation and, if practical, a deferred/trigger constraint. Never return `is_correct` in participant-facing API before reveal.

### competition_attempts
- `id uuid PK`
- `competition_id uuid FK`
- `user_profile_id uuid FK`
- `attempt_number smallint NOT NULL`
- `started_at timestamptz NOT NULL`
- `submitted_at timestamptz NULL`
- `score numeric(9,2) NULL`
- `max_score numeric(9,2) NULL`
- `status varchar(20)` (`in_progress`,`submitted`,`voided`)
Unique `(competition_id,user_profile_id,attempt_number)`.
Index `(competition_id,score DESC,submitted_at ASC)`.

### competition_answers
- `id uuid PK`
- `attempt_id uuid FK`
- `question_id uuid FK`
- `selected_option_id uuid NULL FK`
- `is_correct boolean NULL` — server calculated only
- `awarded_points numeric(7,2) NOT NULL DEFAULT 0`
- `answered_at timestamptz NULL`
Unique `(attempt_id,question_id)`.
Validate selected option belongs to question in domain logic/DB-safe design.

### announcements
- `id uuid PK`
- `mosque_id uuid FK`
- `title varchar(200) NOT NULL`
- `body text NOT NULL`
- `image_path text NULL`
- `status varchar(20)` (`draft`,`scheduled`,`published`,`archived`)
- `publish_at timestamptz NULL`
- `expires_at timestamptz NULL`
- `created_by uuid FK`
- timestamps
- `notify_followers boolean NOT NULL DEFAULT false`
- `notification_dispatched_at timestamptz NULL` — set once when the follower campaign is claimed.

Check expires_at is null or greater than publish_at. `scheduled` is accepted by the status check but never stored: it is derived from `publish_at` (ADR-012). `image_path` is reserved; uploads await a storage decision.

### device_tokens
- `id uuid PK`
- `user_profile_id uuid FK`
- `token text NOT NULL UNIQUE`
- `platform varchar(20)` (`android`,`ios`,`web`)
- `last_seen_at timestamptz`
- `revoked_at timestamptz NULL`
- timestamps.

### notification_deliveries
- `id uuid PK`
- `user_profile_id uuid FK`
- `mosque_id uuid NULL FK`
- `announcement_id uuid NULL FK`
- `campaign_key varchar(180) NOT NULL`
- `provider_message_id text NULL`
- `status varchar(20)` (`queued`,`sent`,`failed`)
- `sent_at timestamptz NULL`
- `failure_reason varchar(120) NULL` — short provider reason, never message content.
- `attempts smallint NOT NULL DEFAULT 0`
- `claimed_at timestamptz NULL` — worker claim; a claim older than 10 minutes may be retaken.
- timestamps
Unique `(user_profile_id,campaign_key)` is the idempotency key; campaign keys look like `announcement:{id}`.

### audit_logs
- `id uuid PK`
- `actor_user_profile_id uuid NULL FK`
- `mosque_id uuid NULL FK`
- `action varchar(120) NOT NULL`
- `subject_type varchar(120) NOT NULL`
- `subject_id uuid NULL`
- `metadata jsonb NOT NULL DEFAULT '{}'`
- `created_at timestamptz NOT NULL`
Do not store passwords, tokens, full answer payloads or unnecessary sensitive data.

## Relationships (high-level)
- auth.users 1—1 user_profiles.
- user_profiles M—N mosques through mosque_memberships and mosque_follows.
- mosques 1—N ramadan_seasons, competitions, announcements.
- ramadan_seasons 1—N khatmah_plans; khatmah_plans 1—N schedule_items.
- competitions 1—N questions; questions 1—N options.
- competitions 1—N attempts; attempts 1—N answers.

## Migration order
1. user_profiles and platform roles
2. roles, permissions, role_permissions
3. mosques, mosque_memberships, mosque_follows
4. ramadan_seasons, khatmah_plans, schedule_items
5. competitions, questions, options, attempts, answers
6. announcements
7. device_tokens, notification_deliveries
8. audit_logs

Create indexes based on actual query plans. Add soft deletion only where restoration is a real requirement; use status/archive for historical business records.
