import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/app/app.dart';
import 'package:forgex_masjid/app/app_config.dart';
import 'package:forgex_masjid/app/providers.dart';
import 'package:forgex_masjid/app/router.dart';
import 'package:forgex_masjid/features/ramadan/domain/khatmah.dart';

import '../support/fakes.dart';

Future<void> _pump(WidgetTester tester, FakeRamadanRepository ramadan, {String? location}) async {
  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: [
        appConfigProvider.overrideWithValue(
          const AppConfig(supabaseUrl: 'x', supabasePublishableKey: 'x', apiBaseUrl: 'https://api.test/api/v1'),
        ),
        authRepositoryProvider.overrideWithValue(FakeAuthRepository()),
        mosqueRepositoryProvider.overrideWithValue(FakeMosqueRepository(mosques: [testMosque('1')])),
        profileRepositoryProvider.overrideWithValue(FakeProfileRepository()),
        ramadanRepositoryProvider.overrideWithValue(ramadan),
      ],
      child: ForgeXMasjidApp(router: buildRouter(initialLocation: location ?? '/mosques/mosque-1/khatmah')),
    ),
  );
  await tester.pumpAndSettle();
}

Khatmah _khatmah(RamadanSeason season, String name) => Khatmah(
  season: season,
  planName: name,
  items: [
    for (var day = 1; day <= 3; day++)
      KhatmahItem(
        dayNumber: day,
        displayOrder: 0,
        scheduleDate: '2027-02-${(7 + day).toString().padLeft(2, '0')}',
        prayerSlot: 'isha',
        juzStart: day,
        juzEnd: day,
        readingReference: day == 2 ? 'البقرة 1–141' : null,
      ),
  ],
);

void main() {
  testWidgets('opens from the mosque page and highlights today in RTL', (tester) async {
    final season = testSeason('s1', todayDay: 2);
    final ramadan = FakeRamadanRepository(seasons: [season], plans: {'s1': _khatmah(season, 'ختمة التراويح')});
    await _pump(tester, ramadan, location: '/mosques/mosque-1');

    await tester.tap(find.text('جدول ختمة رمضان'));
    await tester.pumpAndSettle();

    expect(find.widgetWithText(AppBar, 'ختمة رمضان'), findsOneWidget);
    expect(find.text('ختمة التراويح'), findsOneWidget);
    expect(find.text('قراءة اليوم'), findsOneWidget);
    // Today's card appears at the top and again, highlighted, in the full schedule.
    expect(find.text('العشاء · الجزء 2'), findsNWidgets(2));
    expect(find.text('البقرة 1–141'), findsNWidgets(2));
    expect(find.widgetWithText(Chip, 'اليوم'), findsNWidgets(2));
    expect(Directionality.of(tester.element(find.text('ختمة التراويح'))), TextDirection.rtl);
    expect(ramadan.calls, ['seasons:mosque-1', 'khatmah:mosque-1:s1']);
  });

  testWidgets('switches to an archived season shown as read-only history', (tester) async {
    final current = testSeason('s2', label: 'رمضان 1448');
    final past = testSeason('s1', status: 'archived', label: 'رمضان 1447');
    final ramadan = FakeRamadanRepository(
      seasons: [current, past],
      plans: {'s2': _khatmah(current, 'ختمة 1448'), 's1': _khatmah(past, 'ختمة 1447')},
    );
    await _pump(tester, ramadan);

    expect(find.text('ختمة 1448'), findsOneWidget);
    expect(find.textContaining('خارج أيام هذا الموسم'), findsOneWidget);
    expect(find.text('قراءة اليوم'), findsNothing);

    await tester.tap(find.widgetWithText(ChoiceChip, 'رمضان 1447'));
    await tester.pumpAndSettle();

    expect(find.text('ختمة 1447'), findsOneWidget);
    expect(find.text('موسم سابق محفوظ للاطلاع فقط.'), findsOneWidget);
  });

  testWidgets('explains when no plan is published for the season', (tester) async {
    await _pump(tester, FakeRamadanRepository(seasons: [testSeason('s1', todayDay: 1)]));
    expect(find.text('لم تُنشر خطة الختمة لهذا الموسم بعد.'), findsOneWidget);
  });

  testWidgets('explains when the mosque has no public seasons', (tester) async {
    await _pump(tester, FakeRamadanRepository());
    expect(find.text('لا يوجد جدول ختمة منشور لهذا المسجد بعد.'), findsOneWidget);
  });
}
