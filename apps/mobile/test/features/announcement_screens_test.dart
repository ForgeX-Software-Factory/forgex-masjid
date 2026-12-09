import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/app/app.dart';
import 'package:forgex_masjid/app/app_config.dart';
import 'package:forgex_masjid/app/providers.dart';
import 'package:forgex_masjid/app/router.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';
import 'package:forgex_masjid/features/notifications/domain/push_messaging.dart';

import '../support/fakes.dart';

class _Harness {
  final announcements = FakeAnnouncementRepository();
  final push = FakePushMessaging();
  final tokens = FakeDeviceTokenRepository();
  late FakeAuthRepository auth;
}

Future<_Harness> _pump(
  WidgetTester tester, {
  String location = '/mosques/mosque-1',
  bool signedIn = true,
  _Harness? harness,
}) async {
  final h = harness ?? _Harness();
  h.auth = FakeAuthRepository(userId: signedIn ? 'user-1' : null);
  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: [
        appConfigProvider.overrideWithValue(
          const AppConfig(supabaseUrl: 'x', supabasePublishableKey: 'x', apiBaseUrl: 'https://api.test/api/v1'),
        ),
        authRepositoryProvider.overrideWithValue(h.auth),
        mosqueRepositoryProvider.overrideWithValue(FakeMosqueRepository(mosques: [testMosque('1')])),
        profileRepositoryProvider.overrideWithValue(FakeProfileRepository()),
        announcementRepositoryProvider.overrideWithValue(h.announcements),
        pushMessagingProvider.overrideWithValue(h.push),
        deviceTokenRepositoryProvider.overrideWithValue(h.tokens),
      ],
      child: ForgeXMasjidApp(router: buildRouter(initialLocation: location)),
    ),
  );
  await tester.pumpAndSettle();
  return h;
}

Future<void> _tap(WidgetTester tester, Finder finder) async {
  await tester.ensureVisible(finder);
  await tester.tap(finder);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('worshipper reads announcements from the mosque page', (tester) async {
    await _pump(tester);

    await _tap(tester, find.text('إعلانات المسجد'));
    expect(find.text('درس بعد العشاء'), findsOneWidget);

    await _tap(tester, find.text('درس بعد العشاء'));
    expect(find.text('يقام درس في التفسير بعد صلاة العشاء.'), findsOneWidget);
    expect(find.text('مسجد 1'), findsOneWidget);
    expect(Directionality.of(tester.element(find.text('مسجد 1'))), TextDirection.rtl);
  });

  testWidgets('empty list and announcements that are no longer public', (tester) async {
    final harness = _Harness();
    harness.announcements.announcements.clear();
    harness.announcements.byIdError = const ApiException(404, 'NOT_FOUND', 'gone');
    await _pump(tester, location: '/mosques/mosque-1/announcements', harness: harness);
    expect(find.text('لا توجد إعلانات حالية لهذا المسجد.'), findsOneWidget);
  });

  testWidgets('an announcement that is no longer public says so', (tester) async {
    final harness = _Harness();
    harness.announcements.byIdError = const ApiException(404, 'NOT_FOUND', 'gone');
    await _pump(tester, location: '/announcements/$announcementId', harness: harness);
    expect(find.text('لم يعد هذا الإعلان متاحًا.'), findsOneWidget);
  });

  testWidgets('malformed announcement links go back to the directory', (tester) async {
    await _pump(tester, location: '/announcements/not-a-uuid');
    expect(find.text('درس بعد العشاء'), findsNothing);
  });

  testWidgets('a signed-out device does not register for push', (tester) async {
    final signedOut = await _pump(tester, signedIn: false);
    expect(signedOut.push.permissionRequests, 0);
    expect(signedOut.tokens.calls, isEmpty);
  });

  testWidgets('a signed-in device registers for push and re-registers refreshed tokens', (tester) async {
    final signedIn = await _pump(tester);
    expect(signedIn.push.permissionRequests, 1);
    expect(signedIn.tokens.calls, ['register device-token-1 android']);

    signedIn.push.refreshes.add('device-token-2');
    await tester.pumpAndSettle();
    expect(signedIn.tokens.calls.last, 'register device-token-2 android');
  });

  testWidgets('tapping a notification opens its announcement', (tester) async {
    final harness = await _pump(tester);

    harness.push.opened.add({'type': 'announcement', 'announcement_id': announcementId, 'mosque_slug': 'mosque-1'});
    await tester.pumpAndSettle();

    expect(find.text('يقام درس في التفسير بعد صلاة العشاء.'), findsOneWidget);
  });

  testWidgets('a notification that launched the app is opened', (tester) async {
    final harness = _Harness();
    harness.push.launchData = {'type': 'announcement', 'announcement_id': announcementId};
    await _pump(tester, harness: harness);

    expect(find.text('يقام درس في التفسير بعد صلاة العشاء.'), findsOneWidget);
  });

  testWidgets('foreground notifications show a snack bar with a link', (tester) async {
    final harness = await _pump(tester);

    harness.push.foreground.add(
      const ForegroundPush(title: 'مسجد 1 · درس', data: {'type': 'announcement', 'announcement_id': announcementId}),
    );
    await tester.pumpAndSettle();
    expect(find.text('مسجد 1 · درس'), findsOneWidget);

    await tester.tap(find.text('عرض'));
    await tester.pumpAndSettle();
    expect(find.text('يقام درس في التفسير بعد صلاة العشاء.'), findsOneWidget);
  });

  testWidgets('signing out unregisters the device first', (tester) async {
    final harness = await _pump(tester, location: '/profile');

    await _tap(tester, find.text('تسجيل الخروج'));

    expect(harness.tokens.calls, ['register device-token-1 android', 'unregister registration-1']);
    expect(harness.auth.signOutCalls, 1);
  });
}
