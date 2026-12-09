# ForgeX Masjid — Mobile app

One Arabic-first (RTL) Flutter app for worshippers across all mosques. See
`docs/07-FLUTTER-APP.md` for the specification.

## Phase 2 scope

- Mosque discovery: search by name, paged list, pull to refresh.
- Mosque detail by slug, including `/m/{slug}` share links (malformed slugs are rejected).
- Follow / unfollow (signed-in users) and a followed-mosques tab.
- Email/password sign-in and sign-up through Supabase Auth.
- Profile with the account id a mosque administrator uses to assign staff roles.

## Stack

| Concern | Package |
| --- | --- |
| Auth/session | `supabase_flutter` — authentication only; no direct table access |
| HTTP | `dio` with an auth interceptor (refresh once on 401, never loops) |
| State | `flutter_riverpod` 3 |
| Navigation | `go_router` |
| Localization | `flutter_localizations` + gen-l10n (`lib/l10n/app_ar.arb`) |

Versions are pinned exactly in `pubspec.yaml`; `pubspec.lock` is committed.

## Running

Configuration is passed at build time. Only public values are allowed:

```bash
flutter run \
  --dart-define=SUPABASE_URL=https://<project>.supabase.co \
  --dart-define=SUPABASE_PUBLISHABLE_KEY=<publishable key> \
  --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

`10.0.2.2` reaches the host machine from the Android emulator. Never pass the
service-role key or any other secret.

## Checks

```bash
flutter analyze
dart format --output=none --set-exit-if-changed lib test
flutter test
```

## Structure

```text
lib/
  app/        config, providers, router, MaterialApp
  core/       auth boundary, Dio + interceptor, API errors, theme, state widgets
  features/   mosques, follows, auth, profile (data / domain / presentation)
  l10n/       Arabic strings (generated Dart files are committed)
```

## Not yet implemented

- QR scanning (the scanner package still needs a maintenance and permission review);
  the `/m/{slug}` route is ready for it.
- Android App Links / iOS Universal Links (need the production domain).
- Offline caching of public content.
- The application id `com.forgex.forgex_masjid` should be confirmed before store release.
