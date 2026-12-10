# 13 — MVP Acceptance (Product-Owner Sign-off)

This document maps every MVP acceptance criterion in [01-PRD.md](01-PRD.md) §8 to its evidence. It lists what is still open and gives the product owner a place to sign off. Operations are covered in [12-RELEASE.md](12-RELEASE.md).

How to read the evidence:
- API tests live under `apps/api/tests`. CI runs them on SQLite. Before release they were also run on PostgreSQL 17: **163 tests, 1023 assertions, 0 failures** (2026-12-10).
- Admin tests live under `apps/admin/src` (61 tests). Mobile tests live under `apps/mobile/test` (74 tests).
- "Manual check" means a step the product owner (or delegate) performs on staging, with test accounts, before signing.

## 1. Acceptance criteria

| # | Criterion (PRD §8) | Automated evidence | Manual check on staging | Status |
|---|---|---|---|---|
| 1 | A platform admin can create/activate a mosque. | `AdminMosqueManagementTest`: `test_platform_admin_creates_mosque_with_generated_slug_and_audit_entry`, `test_only_platform_admins_can_create_mosques`, `test_status_changes_are_restricted_to_platform_admins_and_valid_transitions`. Admin: `MosquePages.test.tsx`. | Create a test mosque in the dashboard, activate it, then find it in the app directory. | Ready for check |
| 2 | A mosque admin cannot access another mosque's private administration data. | `MosqueAuthorizationTest` (all), `test_mosque_admin_updates_own_mosque_but_not_another`, `test_admin_of_another_mosque_cannot_access_member_data`, `test_staff_cannot_manage_seasons_of_another_mosque`, `test_only_staff_with_khatmah_permission_of_that_mosque_manage_plans`, `test_staff_cannot_manage_other_mosques_competitions`, `AnnouncementAdminTest::test_authorization_is_mosque_scoped`. | Sign in as admin of mosque A. Mosque B is not listed, and opening its URL directly shows "no access". | Ready for check |
| 3 | A mosque admin can publish a Ramadan season, khatmah plan and schedule. | `RamadanSeasonAdminTest`, `KhatmahPlanAdminTest::test_manager_builds_a_non_uniform_schedule_and_publishes_it`, `test_publishing_requires_items_and_only_one_published_plan_per_season`. Admin: `RamadanPages.test.tsx`. | Create a season, build a 30-day plan, publish both, then see them in the app. | Ready for check |
| 4 | An unauthenticated user can view public mosque and published schedule content. | `PublicMosqueDirectoryTest`, `PublicKhatmahTest` (drafts and foreign content are not found; today follows the mosque timezone). Mobile: `mosque_screens_test.dart`, `khatmah_screen_test.dart`. | Signed out in the app: open a mosque and its khatmah, and check that today is highlighted. | Ready for check |
| 5 | A worshipper can follow multiple mosques. | `MosqueFollowTest::test_user_can_follow_multiple_mosques_idempotently`, `test_followed_list_is_private_to_the_user_and_hides_suspended_mosques`. Mobile: `mosque_screens_test.dart`. | Follow two mosques; both appear under "Following". | Ready for check |
| 6 | A signed-in worshipper can submit a competition response within its allowed window. | `CompetitionParticipationTest::test_participant_answers_and_submits_with_server_side_scoring`, `test_windows_use_server_time`, `test_closing_early_stops_participation`. Mobile: `competition_screens_test.dart`. | Answer and submit an open test competition. A closed one refuses. | Ready for check |
| 7 | Backend computes score and prevents duplicate/over-limit submissions. | `test_client_cannot_claim_correctness_or_use_foreign_options`, `test_attempt_limits_are_enforced`, `test_database_rejects_duplicate_attempts_from_concurrent_requests`, `test_participation_is_rate_limited_per_user`. Unit: `CompetitionDomainTest`. | Try a second attempt beyond the limit; it is refused. | Ready for check |
| 8 | Public clients never receive correct answers before reveal time. | `test_public_definition_hides_questions_until_reveal`, `test_results_appear_only_after_publication_and_reveal_time`. Admin preview: `CompetitionPages.test.tsx` ("previews questions without the answer key"). | After submitting, no answer key shows until results are published and the reveal time passes. | Ready for check |
| 9 | Announcements are visible only during their publication window. | `PublicAnnouncementTest` (all three), `AnnouncementAdminTest::test_publishing_an_expired_announcement_is_refused`, `AnnouncementNotificationTest::test_announcement_that_expired_before_dispatch_is_not_notified`. Unit: `AnnouncementStatusTest`. | Schedule an announcement 10 minutes ahead with a short expiry. It appears only in that window, and one push arrives. | Ready for check |
| 10 | Arabic RTL is consistent across app and dashboard. | Admin `index.html` is `lang="ar" dir="rtl"`, and RTL-aware keyboard tabs are covered in `CompetitionPages.test.tsx`. Mobile: `test/accessibility/accessibility_test.dart` asserts RTL and passes Android/iOS tap-target, label and contrast guidelines on 10 screens. It also checks there is no overflow at 200% text. | Walk through every screen on a phone and in the dashboard: alignment, icons, numbers and dates. | Ready for check |
| 11 | Qur'anic text/font rendering passes the doc 09 checklist. | — | — | **Not applicable to this release.** No Qur'anic text is shown; khatmah uses juz numbers only. Displaying surah text needs the font and text-source decision in doc 09 (§3 below). |

## 2. Functional gaps against the PRD

These PRD items are partly delivered. The product owner should accept them as post-MVP or ask for them before release.

| PRD item | Delivered | Not delivered |
|---|---|---|
| FR-06 announcement image | Title, body, publish and expiry times | Images: a database column is reserved, but uploads need a storage decision (ADR-012) |
| FR-09 QR code | Stable slug and public deep link (`share_url`, app route `/m/{slug}`) containing no private data | Generating or printing the QR image in the dashboard |
| FR-08 competition reminders | Announcement push to followers | Competition reminder pushes (the PRD says "may") |
| §9 product analytics | — | Not implemented; needs a privacy-reviewed tool choice |

## 3. Open product decisions (blocking production, not staging)

1. **Privacy policy and terms of use.** The texts must be written and linked from the app and the dashboard.
2. **Account deletion and data export.** Users currently cannot delete their account or export their data in-app. App-store policies require in-app account deletion when sign-up exists, so this is likely mandatory before store release.
3. **Retention periods.** Approve or change the defaults in [12-RELEASE.md](12-RELEASE.md) §7.
4. **Monitoring and error reporting.** Choose the service and alert recipients ([12-RELEASE.md](12-RELEASE.md) §8).
5. **Staging hosting and secrets.** Choose the hosting platform, the Supabase staging project, the FCM project and the secret store. Then run the deploy, smoke test and restore drill on staging.
6. **Recovery targets.** Approve the proposed RPO and RTO, and decide whether to use PITR.
7. **Qur'an font and text source** (doc 09), if surah text is in scope for a later release.
8. **Mosque content approval** for each launch mosque.

## 4. Sign-off

| Area | Reviewer | Date | Decision (accept / accept with conditions / reject) | Notes |
|---|---|---|---|---|
| Acceptance criteria 1–10 on staging | | | | |
| Functional gaps (§2) | | | | |
| Open decisions (§3) | | | | |
| Release to production | | | | |
