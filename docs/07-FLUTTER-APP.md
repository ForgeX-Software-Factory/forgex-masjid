# 07 — Flutter Mobile Application Specification

## 1. Scope
One Arabic-first Flutter app for worshippers across all supported mosques. It is not a separate branded app per mosque.

## 2. Recommended structure
```text
apps/mobile/lib/
  app/                 # bootstrap, router, dependency setup
  core/
    auth/
    network/
    errors/
    localization/
    theme/
    storage/
    widgets/
  features/
    onboarding/
    auth/
    mosque_discovery/
    mosque_details/
    followed_mosques/
    khatmah/
    competitions/
    announcements/
    profile/
    notifications/
  shared/
  main.dart
```
Each feature may use `data/domain/presentation` separation. Keep widgets presentation-only.

## 3. Libraries
Use Flutter stable and pin versions. Proposed baseline:
- Supabase Flutter SDK for Auth/session.
- Dio for Laravel API.
- Riverpod for state management.
- GoRouter for navigation.
- Flutter localization/intl for Arabic and future languages.
- Firebase Messaging for push notifications.
- QR scanner package selected after platform permission and maintenance review.

Do not use Supabase client for direct business-table writes.

## 4. Main screens
1. Welcome / onboarding.
2. Sign in / sign up / OTP as enabled in Supabase Auth configuration.
3. Home: followed mosques, today's khatmah highlights, announcements and active competitions.
4. Mosque discovery/search.
5. Mosque detail: profile, follow state, schedule, announcements, competitions.
6. Khatmah: season selector, day selector, prayer rows, juz references.
7. Competition: instructions, questions, confirmation, result.
8. Profile: display name, language, followed mosques, sign out.
9. QR scan: resolve public mosque deep link safely.

## 5. UX rules
- Arabic RTL by default.
- Use accessible contrast and dynamic text sizing.
- Show loading, empty, error and retry states.
- Do not display stale competition state as open without server revalidation.
- Display mosque timezone-aware dates.
- Clearly distinguish draft/private admin content from public content (normally never returned).
- Provide “report content issue” contact route for Qur'an-related display concerns.

## 6. API and session handling
- Supabase SDK manages auth session and refresh.
- Dio interceptor obtains current access token and attaches it to Laravel requests.
- On 401, allow SDK refresh and retry once; avoid infinite retry loops.
- Never store credentials in plain preferences.
- Clear user-specific cached data on sign-out/account switch.

## 7. Offline behaviour
MVP may cache public mosque profile, published khatmah schedule and announcements for read-only access. Do not permit offline competition submission. Mark cached content with last-updated timestamp.

## 8. Tests
Widget tests for RTL, khatmah schedule, competition states and errors. Unit tests for API repositories and token interceptor. Integration tests for sign-in, mosque follow and competition submission against staging.
