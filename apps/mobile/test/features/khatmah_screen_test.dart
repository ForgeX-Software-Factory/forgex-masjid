import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/app/app.dart';
import 'package:forgex_masjid/app/app_config.dart';
import 'package:forgex_masjid/app/providers.dart';
import 'package:forgex_masjid/app/router.dart';
import 'package:forgex_masjid/core/links/link_launcher.dart';
import 'package:forgex_masjid/features/ramadan/domain/khatmah.dart';
import 'package:forgex_masjid/features/ramadan/presentation/khatmah_details_sheet.dart';

import '../support/fakes.dart';

Future<void> _pump(
  WidgetTester tester,
  FakeRamadanRepository ramadan, {
  String? location,
  LinkLauncher? launcher,
}) async {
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
        linkLauncherProvider.overrideWithValue(launcher ?? (_) async => true),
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

  testWidgets('shows exact ayah ranges by surah name and ayah number', (tester) async {
    final season = testSeason('s1', todayDay: 1);
    final khatmah = Khatmah(
      season: season,
      planName: 'ختمة بالآيات',
      items: const [
        KhatmahItem(
          dayNumber: 1,
          displayOrder: 1,
          prayerSlot: 'fajr',
          juzStart: 2,
          juzEnd: 2,
          ayahRange: AyahRange(
            start: AyahPoint(surah: 2, ayah: 142, surahName: 'سُورَةُ البَقَرَةِ'),
            end: AyahPoint(surah: 2, ayah: 252, surahName: 'سُورَةُ البَقَرَةِ'),
            ayahCount: 111,
          ),
        ),
        KhatmahItem(
          dayNumber: 2,
          displayOrder: 1,
          prayerSlot: 'isha',
          juzStart: 3,
          juzEnd: 4,
          ayahRange: AyahRange(
            start: AyahPoint(surah: 2, ayah: 253, surahName: 'سُورَةُ البَقَرَةِ'),
            end: AyahPoint(surah: 3, ayah: 92, surahName: 'سُورَةُ آلِ عِمۡرَانَ'),
            ayahCount: 126,
          ),
        ),
      ],
    );
    await _pump(tester, FakeRamadanRepository(seasons: [season], plans: {'s1': khatmah}));

    expect(find.text('سُورَةُ البَقَرَةِ: الآيات 142–252 (111 آية)'), findsNWidgets(2));
    expect(find.text('الفجر · الجزء 2'), findsNWidgets(2));
    await tester.scrollUntilVisible(find.text('من سُورَةُ البَقَرَةِ 253 إلى سُورَةُ آلِ عِمۡرَانَ 92 (126 آية)'), 200);
    expect(find.text('العشاء · الأجزاء 3–4'), findsOneWidget);
  });

  testWidgets('opens a row\'s details with surahs, revelation, ayah text and notes', (tester) async {
    // Placeholders stand in for ayah text: tests never contain Qur'anic text.
    final season = testSeason('s1', todayDay: 1);
    final khatmah = Khatmah(
      season: season,
      planName: 'ختمة بالآيات',
      items: const [
        KhatmahItem(
          dayNumber: 1,
          displayOrder: 1,
          prayerSlot: 'isha',
          juzStart: 3,
          juzEnd: 4,
          notes: 'يُقرأ بعد صلاة العشاء مباشرة',
          readingReference: 'الحزب الخامس',
          ayahRange: AyahRange(
            start: AyahPoint(
              surah: 2,
              ayah: 253,
              surahName: 'سُورَةُ البَقَرَةِ',
              revelation: Revelation.medinan,
              text: 'OPENING-AYAH-PLACEHOLDER',
            ),
            end: AyahPoint(
              surah: 3,
              ayah: 92,
              surahName: 'سُورَةُ آلِ عِمۡرَانَ',
              revelation: Revelation.medinan,
              text: 'CLOSING-AYAH-PLACEHOLDER',
            ),
            ayahCount: 126,
          ),
        ),
      ],
    );
    final opened = <Uri>[];
    await _pump(
      tester,
      FakeRamadanRepository(seasons: [season], plans: {'s1': khatmah}),
      launcher: (uri) async {
        opened.add(uri);
        return opened.length == 1;
      },
    );

    await tester.tap(find.text('العشاء · الأجزاء 3–4').first);
    await tester.pumpAndSettle();

    final sheet = find.byType(KhatmahItemDetails);
    expect(sheet, findsOneWidget);
    Finder inSheet(String text) => find.descendant(of: sheet, matching: find.text(text));
    expect(inSheet('تفاصيل القراءة'), findsOneWidget);
    expect(inSheet('اليوم 1 · العشاء · الأجزاء 3–4'), findsOneWidget);
    expect(inSheet('بداية القراءة'), findsOneWidget);
    expect(inSheet('نهاية القراءة'), findsOneWidget);
    expect(inSheet('سُورَةُ البَقَرَةِ'), findsOneWidget);
    expect(inSheet('سُورَةُ آلِ عِمۡرَانَ'), findsOneWidget);
    expect(inSheet('الآية 253'), findsOneWidget);
    expect(inSheet('الآية 92'), findsOneWidget);
    expect(inSheet('سورة مدنية'), findsNWidgets(2));
    final opening = tester.widget<Text>(inSheet('OPENING-AYAH-PLACEHOLDER'));
    expect(opening.maxLines, isNull);
    expect(opening.textDirection, TextDirection.rtl);
    expect(find.descendant(of: sheet, matching: find.byType(QuranAyahText)), findsNWidgets(2));

    await tester.scrollUntilVisible(
      inSheet('إغلاق'),
      200,
      scrollable: find.descendant(of: sheet, matching: find.byType(Scrollable)),
    );
    expect(inSheet('الحزب الخامس'), findsOneWidget);
    expect(inSheet('يُقرأ بعد صلاة العشاء مباشرة'), findsOneWidget);
    final link = find.descendant(
      of: sheet,
      matching: find.widgetWithText(TextButton, 'زيارة موقع مشروع تنزيل tanzil.net'),
    );
    expect(link, findsOneWidget);
    await tester.tap(link);
    await tester.pumpAndSettle();
    expect(opened, [Uri.parse('https://tanzil.net')]);
    // A failure to open the browser is reported, not swallowed.
    await tester.tap(link);
    await tester.pumpAndSettle();
    expect(find.text('تعذّر فتح الرابط.'), findsOneWidget);

    await tester.tap(inSheet('إغلاق'));
    await tester.pumpAndSettle();
    expect(find.byType(KhatmahItemDetails), findsNothing);
  });

  testWidgets('details without ayah text show no attribution', (tester) async {
    final season = testSeason('s1', todayDay: 2);
    await _pump(tester, FakeRamadanRepository(seasons: [season], plans: {'s1': _khatmah(season, 'ختمة')}));

    await tester.tap(find.text('العشاء · الجزء 2').first);
    await tester.pumpAndSettle();

    final sheet = find.byType(KhatmahItemDetails);
    expect(find.descendant(of: sheet, matching: find.text('لا توجد ملاحظات.')), findsOneWidget);
    expect(find.descendant(of: sheet, matching: find.byType(QuranAyahText)), findsNothing);
    expect(find.descendant(of: sheet, matching: find.textContaining('tanzil.net')), findsNothing);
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
