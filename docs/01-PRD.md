# 01 — Product Requirements Document (PRD)

## 1. Overview
ForgeX Masjid is a unified Flutter application and lightweight web administration dashboard serving multiple mosques. Its MVP focuses on Ramadan Qur'an completion schedules, Islamic competitions, and announcements.

## 2. Goals
- Let a mosque publish a clear daily/ prayer-based Ramadan khatmah schedule.
- Let worshippers discover/follow one or more mosques.
- Let mosque managers create competitions, questions and publish results.
- Provide a simple, secure admin dashboard.
- Preserve a clean modular foundation for future mosque services.

## 3. Non-goals for version 0.0.1
- Donations, accounting, payment processing.
- Full Quran reader, audio recitation, tafsir or fatwa services.
- Live streaming, chat, social feed.
- Attendance tracking or biometric features.
- Native multi-tenant database isolation.
- Customer-specific white-label mobile apps.
- Advanced tournament engine or prize fulfilment.

## 4. User roles
### Platform Administrator
Manages platform-wide settings and mosque records, and can suspend/reactivate a mosque.

### Mosque Administrator
Manages one or more assigned mosques, their profile, Ramadan seasons, schedules, competitions and announcements.

### Content Manager / Imam
Can be assigned mosque-specific permissions such as managing khatmah content, competitions or announcements.

### Worshipper
Can browse mosque profiles, follow mosques, view schedules and announcements, and participate in eligible competitions.

A user may be a Mosque Administrator in Mosque A, Content Manager in Mosque B, and ordinary worshipper/follower of Mosque C. Roles are scoped to a mosque membership, not a single global role.

## 5. Core journeys
1. Platform admin creates or approves a mosque.
2. Mosque admin completes mosque profile and invites/assigns mosque staff.
3. Mosque admin creates a Ramadan season and khatmah plan.
4. Mosque admin creates schedule items associated with days and prayers.
5. Worshipper searches for a mosque or scans its QR code and follows it.
6. Worshipper views today's schedule and the full schedule.
7. Mosque manager creates a competition, adds questions/options, and publishes it.
8. Worshipper signs in, submits answers and sees eligible results/leaderboard.
9. Mosque manager publishes an announcement.

## 6. Functional requirements
### FR-01 Mosque directory
- List active, publicly visible mosques.
- Search by name and filter by city (coordinates/map are optional for MVP).
- View mosque details, public contact details and QR/deep-link identifier.
- Follow/unfollow a mosque.
- Do not expose private mosque staff data.

### FR-02 Mosque management
- Create/update mosque profile.
- Assign and revoke mosque memberships.
- Enforce that staff can only manage assigned mosques.
- Maintain active/suspended status.

### FR-03 Ramadan seasons
- Create a season with Hijri year/label, Gregorian date range, timezone and status.
- Support draft, published, archived states.
- Prevent overlapping active published seasons for the same mosque unless explicitly approved.
- Keep old seasons read-only/archived, not overwritten.

### FR-04 Khatmah plans and schedules
- A season may have one or more plans, but MVP UI may expose one published plan.
- Plan supports configurable daily portions and prayer allocation.
- Schedule item fields include day number, Gregorian date, prayer slot, juz range or custom reading description, display order and optional note.
- Support non-uniform schedules; do not hard-code exactly five juz per day or five prayers.
- Publish/unpublish plan.
- Public API returns only published plans and items.
- Validate that day numbers and schedule items belong to the same season/plan.
- Display “today” according to the mosque's configured timezone.

### FR-05 Competitions
- Create draft, scheduled, open, closed and published-result competitions.
- Configure start/end time, participation rules, attempts allowed and scoring.
- Question types for MVP: single choice and true/false.
- Each question has ordered options and one correct option.
- Randomize question order/options only if configured; preserve correctness mapping.
- A user may submit only within the competition window and within attempt limits.
- Server calculates scores. Never trust client-submitted scores or correctness flags.
- Avoid showing correct answers until the configured reveal time.
- Leaderboard tie-break rule: score descending, then submission timestamp ascending. This must be visible in product rules.

### FR-06 Announcements
- Create, schedule, publish and archive mosque announcements.
- Support title, body, optional image, publish time and expiry time.
- Public clients see published and currently valid announcements only.

### FR-07 User profile and following
- Profile data linked to Supabase Auth user UUID.
- User can follow multiple mosques.
- User can remove own follow relationship.
- Minimal profile fields only: display name, preferred language, optional phone if verified/needed.

### FR-08 Notifications
- Register/unregister FCM device tokens.
- MVP may send announcements/competition reminders through queued jobs.
- Notification delivery failures must not roll back content publication.
- Store notification status and avoid sending duplicate campaign notifications.

### FR-09 QR code
- Each mosque receives a stable public slug and QR code pointing to an app/web deep link.
- QR code must not contain private identifiers, staff details or access tokens.

## 7. Non-functional requirements
- Arabic-first, RTL, accessible typography and scalable text.
- API versioning under `/api/v1`.
- Pagination for lists.
- UTC timestamps in storage; mosque timezone for display and schedule interpretation.
- Input validation and rate limiting.
- Audit critical admin actions.
- Automated tests for authorization and scoring.
- App should provide a graceful empty/offline state; cached read-only public content is desirable.
- No unreviewed AI-generated Qur'anic content or text.

## 8. MVP acceptance criteria
- A platform admin can create/activate a mosque.
- A mosque admin cannot access another mosque's private administration data.
- A mosque admin can publish a Ramadan season, khatmah plan and schedule.
- An unauthenticated user can view public mosque and published schedule content.
- A worshipper can follow multiple mosques.
- A signed-in worshipper can submit a competition response within its allowed window.
- Backend computes score and prevents duplicate/over-limit submissions.
- Public clients never receive correct answers before reveal time.
- Announcements are visible only during their publication window.
- Arabic RTL is consistent across app and dashboard.
- Qur'anic text/font rendering passes the dedicated QA checklist in document 09.

## 9. Product analytics (privacy-conscious)
Track aggregate events only: mosque viewed, plan viewed, competition opened, submission completed, announcement viewed. Do not log Qur'anic reading behaviour as a personal religious profile. Avoid collecting unnecessary sensitive data.
