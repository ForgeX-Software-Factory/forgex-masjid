import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/l10n/app_localizations.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';
import 'package:forgex_masjid/core/network/dio_factory.dart';
import 'package:forgex_masjid/features/ramadan/data/ramadan_repository.dart';
import 'package:forgex_masjid/features/ramadan/domain/khatmah.dart';

import '../support/fakes.dart';

HttpRamadanRepository _repository(QueueAdapter adapter) => HttpRamadanRepository(
  createApiDio(
    baseUrl: 'https://api.test/api/v1',
    auth: FakeAuthRepository(),
    onSessionExpired: () {},
    adapter: adapter,
  ),
);

Map<String, Object?> _seasonJson({String status = 'published', int? todayDay = 2}) => {
  'id': 's1',
  'label': 'رمضان 1448',
  'hijri_year': 1448,
  'start_date': '2027-02-08',
  'end_date': '2027-03-09',
  'timezone': 'Asia/Riyadh',
  'status': status,
  'day_count': 30,
  'today': {'date': '2027-02-09', 'day_number': todayDay},
};

Map<String, Object?> _itemJson(int day, int order, {String? prayer, int? juz}) => {
  'id': 'i$day$order',
  'day_number': day,
  'schedule_date': '2027-02-0${7 + day}',
  'prayer_slot': prayer,
  'display_order': order,
  'juz_start': juz,
  'juz_end': juz,
  'reading_reference': null,
  'notes': null,
};

KhatmahItem _item(int day, int order) => KhatmahItem(dayNumber: day, displayOrder: order, juzStart: day);

void main() {
  group('repository', () {
    test('loads seasons and the published khatmah from public paths', () async {
      final adapter = QueueAdapter([
        (
          200,
          {
            'data': [_seasonJson()],
          },
        ),
        (
          200,
          {
            'data': {
              'season': _seasonJson(),
              'plan': {'id': 'p1', 'name': 'ختمة التراويح', 'description': null, 'published_at': null},
              'items': [_itemJson(1, 0, prayer: 'isha', juz: 1), _itemJson(2, 0, prayer: 'isha', juz: 2)],
            },
          },
        ),
      ]);
      final repository = _repository(adapter);

      final seasons = await repository.seasons('al-noor');
      final khatmah = await repository.khatmah('al-noor', 's1');

      expect(adapter.requests.map((r) => r.uri.toString()), [
        'https://api.test/api/v1/mosques/al-noor/ramadan-seasons',
        'https://api.test/api/v1/mosques/al-noor/ramadan-seasons/s1/khatmah',
      ]);
      expect(seasons.single.todayDayNumber, 2);
      expect(khatmah.planName, 'ختمة التراويح');
      expect(khatmah.items.map((i) => i.prayerSlot), ['isha', 'isha']);
    });

    test('reports an unpublished plan as not found', () async {
      final repository = _repository(
        QueueAdapter([
          (
            404,
            {
              'error': {'code': 'NOT_FOUND', 'message': 'Not found', 'details': <String, Object>{}},
            },
          ),
        ]),
      );

      await expectLater(
        repository.khatmah('al-noor', 's1'),
        throwsA(isA<ApiException>().having((e) => e.isNotFound, 'isNotFound', isTrue)),
      );
    });
  });

  group('ayah ranges', () {
    test('counts ayahs with the matching Arabic noun form', () async {
      final l10n = await AppLocalizations.delegate.load(const Locale('ar'));
      expect([1, 2, 3, 10, 11, 100, 103].map(l10n.khatmahAyahCount).toList(), [
        'آية واحدة',
        'آيتان',
        '3 آيات',
        '10 آيات',
        '11 آية',
        '100 آية',
        '103 آيات',
      ]);
    });

    test('parses an ayah range and keeps juz-only rows working', () {
      final ranged = KhatmahItem.fromJson({
        'day_number': 1,
        'display_order': 0,
        'juz_start': 1,
        'juz_end': 1,
        'ayah_range': {
          'start': {'surah': 1, 'ayah': 1, 'surah_name': 'سُورَةُ ٱلْفَاتِحَةِ', 'revelation': 'meccan'},
          'end': {
            'surah': 2,
            'ayah': 141,
            'surah_name': 'سُورَةُ البَقَرَةِ',
            'revelation': 'medinan',
            'text': 'PLACEHOLDER',
          },
          'ayah_count': 148,
        },
      });
      expect(ranged.ayahRange!.start.surahName, 'سُورَةُ ٱلْفَاتِحَةِ');
      expect(ranged.ayahRange!.end.ayah, 141);
      expect(ranged.ayahRange!.ayahCount, 148);
      expect(ranged.ayahRange!.withinOneSurah, isFalse);
      expect(ranged.ayahRange!.start.revelation, Revelation.meccan);
      expect(ranged.ayahRange!.end.revelation, Revelation.medinan);
      expect(ranged.ayahRange!.start.text, isNull);
      expect(ranged.ayahRange!.end.text, 'PLACEHOLDER');
      expect(ranged.ayahRange!.hasText, isTrue);

      final juzOnly = KhatmahItem.fromJson({'day_number': 2, 'juz_start': 2, 'juz_end': 2, 'ayah_range': null});
      expect(juzOnly.ayahRange, isNull);
      expect(juzOnly.juzStart, 2);
    });
  });

  group('domain', () {
    test('groups items by day in display order', () {
      final khatmah = Khatmah(
        season: testSeason('1', todayDay: 2),
        planName: 'p',
        items: [_item(2, 0), _item(1, 1), _item(1, 0)],
      );
      expect(khatmah.days.map((d) => [d.dayNumber, ...d.items.map((i) => i.displayOrder)]), [
        [1, 0, 1],
        [2, 0],
      ]);
    });

    test("today comes from the server's season-local day, not the device clock", () {
      // The device date is irrelevant: the server says it is day 2 in Asia/Riyadh.
      final khatmah = Khatmah(
        season: testSeason('1', todayDay: 2, todayDate: '2027-02-09'),
        planName: 'p',
        items: [_item(1, 0), _item(2, 0)],
      );
      expect(khatmah.today?.dayNumber, 2);

      final outside = Khatmah(season: testSeason('1'), planName: 'p', items: [_item(1, 0)]);
      expect(outside.today, isNull);

      final archived = Khatmah(
        season: testSeason('1', status: 'archived', todayDay: 1),
        planName: 'p',
        items: [_item(1, 0)],
      );
      expect(archived.today, isNull);
    });

    test('defaults to the ongoing season, then the newest published, then archived history', () {
      final upcoming = testSeason('1449');
      final ongoing = testSeason('1448', todayDay: 5);
      final archived = testSeason('1447', status: 'archived');

      expect(defaultSeason([upcoming, ongoing, archived])?.id, '1448');
      expect(defaultSeason([upcoming, testSeason('1448'), archived])?.id, '1449');
      expect(defaultSeason([archived])?.id, '1447');
      expect(defaultSeason([]), isNull);
    });
  });
}
