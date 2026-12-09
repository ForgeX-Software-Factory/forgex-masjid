import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import 'competition_format.dart';
import 'competition_providers.dart';

/// Public competitions of one mosque.
class CompetitionsListScreen extends ConsumerWidget {
  const CompetitionsListScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final competitions = ref.watch(mosqueCompetitionsProvider(slug));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.competitionsTitle)),
      body: switch (competitions) {
        AsyncData(:final value) when value.items.isEmpty => EmptyView(
          message: l10n.competitionsNone,
          icon: Icons.emoji_events_outlined,
        ),
        AsyncData(:final value) => RefreshIndicator(
          onRefresh: () => ref.refresh(mosqueCompetitionsProvider(slug).future),
          child: ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: value.items.length,
            separatorBuilder: (_, _) => const SizedBox(height: 8),
            itemBuilder: (context, index) {
              final competition = value.items[index];
              return Card(
                child: ListTile(
                  leading: const Icon(Icons.emoji_events_outlined),
                  title: Text(competition.title),
                  subtitle: Text(
                    [
                      statusLabel(l10n, competition.status),
                      if (competition.questionCount != null) l10n.competitionQuestions(competition.questionCount!),
                    ].join(' · '),
                  ),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => context.push('/competitions/${competition.id}'),
                ),
              );
            },
          ),
        ),
        AsyncError(:final error) => ErrorView(
          error: error,
          onRetry: () => ref.invalidate(mosqueCompetitionsProvider(slug)),
        ),
        _ => const LoadingView(),
      },
    );
  }
}
