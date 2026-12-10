import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/links/link_launcher.dart';

import '../../../l10n/app_localizations.dart';
import '../domain/khatmah.dart';
import 'khatmah_screen.dart';

/// Opens the details of one reading: surahs and their revelation type, the
/// opening and closing ayahs (with their verbatim text when the server sends
/// it), ayah count, juz, prayer, reference and notes.
Future<void> showKhatmahItemDetails(BuildContext context, KhatmahItem item) => showModalBottomSheet<void>(
  context: context,
  isScrollControlled: true,
  showDragHandle: true,
  useSafeArea: true,
  builder: (_) => KhatmahItemDetails(item: item),
);

class KhatmahItemDetails extends StatelessWidget {
  const KhatmahItemDetails({super.key, required this.item});

  final KhatmahItem item;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;
    final range = item.ayahRange;
    final summary = [
      l10n.khatmahDay(item.dayNumber),
      ?prayerLabel(l10n, item.prayerSlot),
      ?juzLabel(l10n, item.juzStart, item.juzEnd),
    ].join(' · ');

    return DraggableScrollableSheet(
      expand: false,
      initialChildSize: 0.75,
      minChildSize: 0.4,
      maxChildSize: 0.95,
      builder: (context, controller) => ListView(
        controller: controller,
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
        children: [
          Text(l10n.khatmahDetailsTitle, style: textTheme.titleLarge),
          const SizedBox(height: 4),
          Text(summary, style: textTheme.bodyLarge),
          if (range != null) ...[
            const SizedBox(height: 4),
            Text(
              '${ayahRangeLabel(l10n, range)} (${l10n.khatmahAyahCount(range.ayahCount)})',
              style: textTheme.bodyMedium,
            ),
            const SizedBox(height: 16),
            _AyahPointCard(label: l10n.khatmahStartLabel, point: range.start),
            const SizedBox(height: 12),
            _AyahPointCard(label: l10n.khatmahEndLabel, point: range.end),
          ],
          if (item.readingReference != null) ...[
            const SizedBox(height: 16),
            Text(l10n.khatmahReferenceLabel, style: textTheme.titleSmall),
            const SizedBox(height: 4),
            Text(item.readingReference!, style: textTheme.bodyMedium),
          ],
          const SizedBox(height: 16),
          Text(l10n.khatmahNotesLabel, style: textTheme.titleSmall),
          const SizedBox(height: 4),
          Text(item.notes ?? l10n.khatmahNoNotes, style: textTheme.bodyMedium),
          if (range != null && range.hasText) ...[const Divider(height: 32), const TanzilAttribution()],
          const SizedBox(height: 16),
          Align(
            alignment: AlignmentDirectional.centerEnd,
            child: TextButton(onPressed: () => Navigator.of(context).pop(), child: Text(l10n.khatmahClose)),
          ),
        ],
      ),
    );
  }
}

/// Credit required by the Tanzil text licence (CC BY 3.0): the source and a
/// link to tanzil.net, opened in the external browser.
class TanzilAttribution extends ConsumerWidget {
  const TanzilAttribution({super.key});

  static final Uri url = Uri.parse('https://tanzil.net');

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(l10n.khatmahTextSource, style: textTheme.bodySmall),
        TextButton.icon(
          style: TextButton.styleFrom(padding: EdgeInsets.zero, visualDensity: VisualDensity.compact),
          icon: const Icon(Icons.open_in_new, size: 18),
          label: Text(l10n.khatmahTextSourceLink),
          onPressed: () async {
            final messenger = ScaffoldMessenger.of(context);
            if (!await ref.read(linkLauncherProvider)(url)) {
              messenger.showSnackBar(SnackBar(content: Text(l10n.linkOpenFailed)));
            }
          },
        ),
      ],
    );
  }
}

class _AyahPointCard extends StatelessWidget {
  const _AyahPointCard({required this.label, required this.point});

  final String label;
  final AyahPoint point;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;
    final revelation = switch (point.revelation) {
      Revelation.meccan => l10n.khatmahRevelationMeccan,
      Revelation.medinan => l10n.khatmahRevelationMedinan,
      null => null,
    };

    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(label, style: textTheme.labelLarge),
            const SizedBox(height: 4),
            Text(point.surahName, style: textTheme.titleMedium),
            Wrap(
              spacing: 8,
              children: [
                Text(l10n.khatmahAyahNumber(point.ayah), style: textTheme.bodyMedium),
                if (revelation != null) Chip(label: Text(revelation), visualDensity: VisualDensity.compact),
              ],
            ),
            if (point.text != null) ...[const SizedBox(height: 8), QuranAyahText(point.text!)],
          ],
        ),
      ),
    );
  }
}

/// Displays verbatim Qur'anic text exactly as received: right to left, never
/// truncated, ellipsised or scaled down (docs/09-QURAN-TEXT-AND-FONT.md). The
/// approved Qur'an font is not bundled yet, so the text uses the platform
/// Arabic font; server-side display stays disabled for releases until it is.
class QuranAyahText extends StatelessWidget {
  const QuranAyahText(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Text(
    text,
    textDirection: TextDirection.rtl,
    textAlign: TextAlign.start,
    softWrap: true,
    overflow: TextOverflow.visible,
    style: Theme.of(context).textTheme.titleLarge?.copyWith(height: 2),
  );
}
