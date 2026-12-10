/// Public Ramadan season. "Today" is computed by the server in the season's
/// timezone, so the app never derives it from the device clock.
class RamadanSeason {
  const RamadanSeason({
    required this.id,
    required this.label,
    required this.startDate,
    required this.endDate,
    required this.timezone,
    required this.status,
    required this.dayCount,
    required this.todayDate,
    this.hijriYear,
    this.todayDayNumber,
  });

  factory RamadanSeason.fromJson(Map<String, dynamic> json) {
    final today = json['today'] as Map<String, dynamic>;
    return RamadanSeason(
      id: json['id'] as String,
      label: json['label'] as String,
      hijriYear: json['hijri_year'] as int?,
      startDate: json['start_date'] as String,
      endDate: json['end_date'] as String,
      timezone: json['timezone'] as String,
      status: json['status'] as String,
      dayCount: json['day_count'] as int,
      todayDate: today['date'] as String,
      todayDayNumber: today['day_number'] as int?,
    );
  }

  final String id;
  final String label;
  final int? hijriYear;
  final String startDate;
  final String endDate;
  final String timezone;
  final String status;
  final int dayCount;

  /// The current date in the season's timezone (YYYY-MM-DD).
  final String todayDate;

  /// The current season day, or null when today is outside the season.
  final int? todayDayNumber;

  bool get isArchived => status == 'archived';
  bool get isOngoing => !isArchived && todayDayNumber != null;
}

/// Whether a surah is Meccan or Medinan, as recorded by the verified source.
enum Revelation { meccan, medinan }

/// One end of an ayah range: surah number, name and revelation type (as
/// published by the verified source) and the ayah number. [text] is the
/// verbatim ayah text when the server provides it (Tanzil Uthmani); the app
/// never alters, truncates or composes it.
class AyahPoint {
  const AyahPoint({required this.surah, required this.ayah, required this.surahName, this.revelation, this.text});

  factory AyahPoint.fromJson(Map<String, dynamic> json) => AyahPoint(
    surah: json['surah'] as int,
    ayah: json['ayah'] as int,
    surahName: json['surah_name'] as String,
    revelation: switch (json['revelation']) {
      'meccan' => Revelation.meccan,
      'medinan' => Revelation.medinan,
      _ => null,
    },
    text: json['text'] as String?,
  );

  final int surah;
  final int ayah;
  final String surahName;
  final Revelation? revelation;
  final String? text;
}

/// An inclusive range of ayahs in mushaf order (ADR-013).
class AyahRange {
  const AyahRange({required this.start, required this.end, required this.ayahCount});

  factory AyahRange.fromJson(Map<String, dynamic> json) => AyahRange(
    start: AyahPoint.fromJson(json['start'] as Map<String, dynamic>),
    end: AyahPoint.fromJson(json['end'] as Map<String, dynamic>),
    ayahCount: json['ayah_count'] as int,
  );

  final AyahPoint start;
  final AyahPoint end;
  final int ayahCount;

  bool get withinOneSurah => start.surah == end.surah;

  /// True when the server sent the opening or closing ayah text.
  bool get hasText => start.text != null || end.text != null;
}

/// One reading assignment: an exact ayah range and/or juz numbers, a short
/// reference and notes. Qur'anic text only ever comes verbatim from the server
/// inside [ayahRange].
class KhatmahItem {
  const KhatmahItem({
    required this.dayNumber,
    required this.displayOrder,
    this.scheduleDate,
    this.prayerSlot,
    this.juzStart,
    this.juzEnd,
    this.ayahRange,
    this.readingReference,
    this.notes,
  });

  factory KhatmahItem.fromJson(Map<String, dynamic> json) => KhatmahItem(
    dayNumber: json['day_number'] as int,
    scheduleDate: json['schedule_date'] as String?,
    prayerSlot: json['prayer_slot'] as String?,
    displayOrder: json['display_order'] as int? ?? 0,
    juzStart: json['juz_start'] as int?,
    juzEnd: json['juz_end'] as int?,
    ayahRange: json['ayah_range'] == null ? null : AyahRange.fromJson(json['ayah_range'] as Map<String, dynamic>),
    readingReference: json['reading_reference'] as String?,
    notes: json['notes'] as String?,
  );

  final int dayNumber;
  final String? scheduleDate;
  final String? prayerSlot;
  final int displayOrder;
  final int? juzStart;
  final int? juzEnd;
  final AyahRange? ayahRange;
  final String? readingReference;
  final String? notes;
}

class KhatmahDay {
  const KhatmahDay({required this.dayNumber, required this.items, this.date});

  final int dayNumber;
  final String? date;
  final List<KhatmahItem> items;
}

/// The published khatmah plan of a season with its schedule.
class Khatmah {
  const Khatmah({required this.season, required this.planName, required this.items, this.planDescription});

  factory Khatmah.fromJson(Map<String, dynamic> json) {
    final plan = json['plan'] as Map<String, dynamic>;
    return Khatmah(
      season: RamadanSeason.fromJson(json['season'] as Map<String, dynamic>),
      planName: plan['name'] as String,
      planDescription: plan['description'] as String?,
      items: (json['items'] as List).cast<Map<String, dynamic>>().map(KhatmahItem.fromJson).toList(),
    );
  }

  final RamadanSeason season;
  final String planName;
  final String? planDescription;
  final List<KhatmahItem> items;

  /// Items grouped by day, in day then display order. Days without items are omitted.
  List<KhatmahDay> get days {
    final sorted = [...items]
      ..sort((a, b) {
        final byDay = a.dayNumber.compareTo(b.dayNumber);
        return byDay != 0 ? byDay : a.displayOrder.compareTo(b.displayOrder);
      });
    final days = <KhatmahDay>[];
    for (final item in sorted) {
      if (days.isEmpty || days.last.dayNumber != item.dayNumber) {
        days.add(KhatmahDay(dayNumber: item.dayNumber, date: item.scheduleDate, items: []));
      }
      days.last.items.add(item);
    }
    return days;
  }

  /// The schedule for today in the mosque's timezone, as reported by the server.
  KhatmahDay? get today {
    final day = season.todayDayNumber;
    if (day == null || season.isArchived) return null;
    for (final entry in days) {
      if (entry.dayNumber == day) return entry;
    }
    return null;
  }
}

/// Picks the season to show first: one in progress, else the newest
/// published one, else the most recent archived one. [seasons] are newest first.
RamadanSeason? defaultSeason(List<RamadanSeason> seasons) {
  for (final season in seasons) {
    if (season.isOngoing) return season;
  }
  final published = seasons.where((season) => !season.isArchived).toList();
  if (published.isNotEmpty) return published.first;
  return seasons.isEmpty ? null : seasons.first;
}
