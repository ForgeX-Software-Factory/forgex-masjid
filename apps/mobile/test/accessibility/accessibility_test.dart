import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/app/app.dart';
import 'package:forgex_masjid/app/app_config.dart';
import 'package:forgex_masjid/app/providers.dart';
import 'package:forgex_masjid/app/router.dart';

import '../support/fakes.dart';

/// Screens a worshipper reaches in the MVP, each checked against the platform
/// accessibility guidelines and at a large text scale in right-to-left layout.
const _screens = <String>[
  '/mosques',
  '/mosques/mosque-1',
  '/mosques/mosque-1/khatmah',
  '/mosques/mosque-1/competitions',
  '/mosques/mosque-1/announcements',
  '/competitions/$competitionId',
  '/announcements/$announcementId',
  '/following',
  '/profile',
  '/sign-in',
];

Future<void> _pump(WidgetTester tester, String location, {double textScale = 1}) async {
  tester.platformDispatcher.textScaleFactorTestValue = textScale;
  addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: [
        appConfigProvider.overrideWithValue(
          const AppConfig(supabaseUrl: 'x', supabasePublishableKey: 'x', apiBaseUrl: 'https://api.test/api/v1'),
        ),
        authRepositoryProvider.overrideWithValue(FakeAuthRepository(userId: 'user-1')),
        mosqueRepositoryProvider.overrideWithValue(FakeMosqueRepository(mosques: [testMosque('1')])),
        profileRepositoryProvider.overrideWithValue(FakeProfileRepository()),
        ramadanRepositoryProvider.overrideWithValue(FakeRamadanRepository(seasons: [testSeason('s1', todayDay: 2)])),
        competitionRepositoryProvider.overrideWithValue(FakeCompetitionRepository()),
        announcementRepositoryProvider.overrideWithValue(FakeAnnouncementRepository()),
        pushMessagingProvider.overrideWithValue(FakePushMessaging()),
        deviceTokenRepositoryProvider.overrideWithValue(FakeDeviceTokenRepository()),
      ],
      child: ForgeXMasjidApp(router: buildRouter(initialLocation: location)),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  for (final location in _screens) {
    testWidgets('$location meets tap target, label and contrast guidelines', (tester) async {
      final semantics = tester.ensureSemantics();
      await _pump(tester, location);

      expect(Directionality.of(tester.element(find.byType(Scaffold).first)), TextDirection.rtl);
      await expectLater(tester, meetsGuideline(androidTapTargetGuideline));
      await expectLater(tester, meetsGuideline(iOSTapTargetGuideline));
      await expectLater(tester, meetsGuideline(labeledTapTargetGuideline));
      await expectLater(tester, meetsGuideline(textContrastGuideline));
      semantics.dispose();
    });

    testWidgets('$location lays out without overflow at 200% text size', (tester) async {
      await _pump(tester, location, textScale: 2);
      expect(MediaQuery.textScalerOf(tester.element(find.byType(Scaffold).first)).scale(10), 20);
      expect(tester.takeException(), isNull);
    });
  }
}
