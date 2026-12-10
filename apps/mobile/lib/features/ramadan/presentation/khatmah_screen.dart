import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import '../domain/khatmah.dart';
import 'khatmah_details_sheet.dart';
import 'khatmah_providers.dart';

/// Ramadan khatmah schedule of one mosque: season selector, today's reading
/// and the full schedule. Rows show ayah ranges by surah name and ayah number;
/// tapping a row opens its details, including the opening and closing ayah
/// text when the server provides it (ADR-013).
class KhatmahScreen extends ConsumerStatefulWidget {
  const KhatmahScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<KhatmahScreen> createState() => _KhatmahScreenState();
}

class _KhatmahScreenState extends ConsumerState<KhatmahScreen> {
  String? _selectedSeasonId;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final seasons = ref.watch(ramadanSeasonsProvider(widget.slug));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.khatmahTitle)),
      body: switch (seasons) {
        AsyncData(:final value) when value.isEmpty => EmptyView(
          message: l10n.khatmahNoSeasons,
          icon: Icons.menu_book_outlined,
        ),
        AsyncData(:final value) => _SeasonView(
          slug: widget.slug,
          seasons: value,
          season: value.firstWhere((s) => s.id == _selectedSeasonId, orElse: () => defaultSeason(value)!),
          onSelect: (id) => setState(() => _selectedSeasonId = id),
        ),
        AsyncError(:final error) => ErrorView(
          error: error,
          onRetry: () => ref.invalidate(ramadanSeasonsProvider(widget.slug)),
        ),
        _ => const LoadingView(),
      },
    );
  }
}

class _SeasonView extends ConsumerWidget {
  const _SeasonView({required this.slug, required this.seasons, required this.season, required this.onSelect});

  final String slug;
  final List<RamadanSeason> seasons;
  final RamadanSeason season;
  final ValueChanged<String> onSelect;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final key = (slug: slug, seasonId: season.id);
    final khatmah = ref.watch(khatmahProvider(key));

    return CustomScrollView(
      slivers: [
        if (seasons.length > 1)
          SliverToBoxAdapter(
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
              child: Row(
                children: [
                  for (final option in seasons)
                    Padding(
                      padding: const EdgeInsetsDirectional.only(end: 8),
                      child: ChoiceChip(
                        label: Text(option.label),
                        avatar: option.isArchived ? const Icon(Icons.history, size: 18) : null,
                        selected: option.id == season.id,
                        onSelected: (_) => onSelect(option.id),
                      ),
                    ),
                ],
              ),
            ),
          ),
        SliverToBoxAdapter(child: _SeasonHeader(season: season)),
        ...switch (khatmah) {
          AsyncData(:final value) => _scheduleSlivers(context, value),
          AsyncError(:final error) when error is ApiException && error.isNotFound => [
            SliverFillRemaining(
              hasScrollBody: false,
              child: EmptyView(message: l10n.khatmahNoPlan, icon: Icons.menu_book_outlined),
            ),
          ],
          AsyncError(:final error) => [
            SliverFillRemaining(
              hasScrollBody: false,
              child: ErrorView(error: error, onRetry: () => ref.invalidate(khatmahProvider(key))),
            ),
          ],
          _ => [const SliverFillRemaining(hasScrollBody: false, child: LoadingView())],
        },
      ],
    );
  }

  List<Widget> _scheduleSlivers(BuildContext context, Khatmah khatmah) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;
    final today = khatmah.today;
    final days = khatmah.days;

    return [
      SliverPadding(
        padding: const EdgeInsets.symmetric(horizontal: 16),
        sliver: SliverList.list(
          children: [
            Text(khatmah.planName, style: textTheme.titleLarge),
            if (khatmah.planDescription != null && khatmah.planDescription!.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(khatmah.planDescription!),
            ],
            const SizedBox(height: 12),
            if (khatmah.season.isOngoing) ...[
              Text(l10n.khatmahToday, style: textTheme.titleMedium),
              const SizedBox(height: 8),
              if (today != null)
                _DayCard(day: today, highlighted: true)
              else
                Card(
                  child: Padding(padding: const EdgeInsets.all(16), child: Text(l10n.khatmahNothingToday)),
                ),
              const SizedBox(height: 16),
            ],
          ],
        ),
      ),
      SliverPadding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
        sliver: SliverList.builder(
          itemCount: days.length,
          itemBuilder: (context, index) =>
              _DayCard(day: days[index], highlighted: today != null && days[index].dayNumber == today.dayNumber),
        ),
      ),
    ];
  }
}

class _SeasonHeader extends StatelessWidget {
  const _SeasonHeader({required this.season});

  final RamadanSeason season;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;

    return Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(season.label, style: textTheme.headlineSmall),
          const SizedBox(height: 4),
          Wrap(
            spacing: 8,
            children: [
              Text(l10n.khatmahDays(season.dayCount)),
              Text('${season.startDate} – ${season.endDate}', textDirection: TextDirection.ltr),
            ],
          ),
          if (season.isArchived) ...[
            const SizedBox(height: 8),
            _Banner(icon: Icons.history, text: l10n.khatmahArchived),
          ] else if (season.todayDayNumber == null) ...[
            const SizedBox(height: 8),
            _Banner(icon: Icons.event_outlined, text: l10n.khatmahOutsideSeason(season.todayDate)),
          ],
        ],
      ),
    );
  }
}

class _Banner extends StatelessWidget {
  const _Banner({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      color: Theme.of(context).colorScheme.surfaceContainerHighest,
      borderRadius: BorderRadius.circular(8),
    ),
    child: Padding(
      padding: const EdgeInsets.all(12),
      child: Row(
        children: [
          Icon(icon, size: 20),
          const SizedBox(width: 8),
          Expanded(child: Text(text)),
        ],
      ),
    ),
  );
}

class _DayCard extends StatelessWidget {
  const _DayCard({required this.day, required this.highlighted});

  final KhatmahDay day;
  final bool highlighted;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Card(
      color: highlighted ? scheme.primaryContainer : null,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text(l10n.khatmahDay(day.dayNumber), style: textTheme.titleMedium),
                if (highlighted) ...[
                  const SizedBox(width: 8),
                  Chip(label: Text(l10n.khatmahTodayBadge), visualDensity: VisualDensity.compact),
                ],
                const Spacer(),
                if (day.date != null) Text(day.date!, textDirection: TextDirection.ltr, style: textTheme.bodySmall),
              ],
            ),
            for (final item in day.items) _ItemRow(item: item),
          ],
        ),
      ),
    );
  }
}

class _ItemRow extends StatelessWidget {
  const _ItemRow({required this.item});

  final KhatmahItem item;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;
    final prayer = prayerLabel(l10n, item.prayerSlot);
    final juz = juzLabel(l10n, item.juzStart, item.juzEnd);

    return Padding(
      padding: const EdgeInsets.only(top: 8),
      child: Semantics(
        button: true,
        hint: l10n.khatmahShowDetails,
        child: InkWell(
          borderRadius: BorderRadius.circular(8),
          onTap: () => showKhatmahItemDetails(context, item),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 4),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text([?prayer, ?juz].join(' · '), style: textTheme.bodyLarge),
                      if (item.ayahRange != null)
                        Text(
                          '${ayahRangeLabel(l10n, item.ayahRange!)} (${l10n.khatmahAyahCount(item.ayahRange!.ayahCount)})',
                          style: textTheme.bodyMedium,
                        ),
                      if (item.readingReference != null) Text(item.readingReference!, style: textTheme.bodyMedium),
                      if (item.notes != null) Text(item.notes!, style: textTheme.bodySmall),
                    ],
                  ),
                ),
                Icon(Icons.chevron_right, semanticLabel: l10n.khatmahShowDetails),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

String? prayerLabel(AppLocalizations l10n, String? slot) => switch (slot) {
  'fajr' => l10n.prayerFajr,
  'dhuhr' => l10n.prayerDhuhr,
  'asr' => l10n.prayerAsr,
  'maghrib' => l10n.prayerMaghrib,
  'isha' => l10n.prayerIsha,
  'other' => l10n.prayerOther,
  _ => null,
};

/// "سُورَةُ البَقَرَةِ: الآيات 142–252", or both ends when the range crosses surahs.
String ayahRangeLabel(AppLocalizations l10n, AyahRange range) {
  final start = range.start;
  final end = range.end;
  if (!range.withinOneSurah) {
    return l10n.khatmahAyahsAcross(start.surahName, start.ayah, end.surahName, end.ayah);
  }
  return start.ayah == end.ayah
      ? l10n.khatmahAyah(start.surahName, start.ayah)
      : l10n.khatmahAyahs(start.surahName, start.ayah, end.ayah);
}

String? juzLabel(AppLocalizations l10n, int? start, int? end) {
  if (start == null) return null;
  return end == null || end == start ? l10n.khatmahJuz(start) : l10n.khatmahJuzRange(start, end);
}
