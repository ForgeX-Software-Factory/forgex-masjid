import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import '../domain/competition.dart';
import 'competition_format.dart';
import 'competition_providers.dart';
import 'countdown.dart';

/// Competition instructions, the caller's participation state and, after
/// results are published, their result, the leaderboard and the answer review.
class CompetitionScreen extends ConsumerWidget {
  const CompetitionScreen({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final competition = ref.watch(competitionProvider(id));

    return Scaffold(
      appBar: AppBar(title: Text(competition.value?.title ?? l10n.competitionsTitle)),
      body: switch (competition) {
        AsyncData(:final value) => RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(myResultProvider(id));
            return ref.refresh(competitionProvider(id).future);
          },
          child: _CompetitionBody(competition: value),
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(competitionProvider(id))),
        _ => const LoadingView(),
      },
    );
  }
}

class _CompetitionBody extends ConsumerWidget {
  const _CompetitionBody({required this.competition});

  final Competition competition;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;
    final signedIn = ref.watch(authStateProvider).value != null;
    final myResult = ref.watch(myResultProvider(competition.id));

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (competition.mosqueName != null) Text(competition.mosqueName!, style: textTheme.labelLarge),
        Text(competition.title, style: textTheme.headlineSmall),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            Chip(label: Text(statusLabel(l10n, competition.status))),
            if (competition.questionCount != null)
              Chip(label: Text(l10n.competitionQuestions(competition.questionCount!))),
          ],
        ),
        if (competition.status == CompetitionStatus.scheduled)
          Countdown(
            clock: competition.clock,
            until: competition.startsAt,
            builder: (remaining) => Text(l10n.competitionStartsIn(formatDuration(l10n, remaining))),
            onFinished: () => ref.invalidate(competitionProvider(competition.id)),
          ),
        if (competition.status == CompetitionStatus.open)
          Countdown(
            clock: competition.clock,
            until: competition.endsAt,
            builder: (remaining) => Text(l10n.competitionEndsIn(formatDuration(l10n, remaining))),
            onFinished: () => ref.invalidate(competitionProvider(competition.id)),
          ),
        if (competition.description != null && competition.description!.isNotEmpty) ...[
          const SizedBox(height: 12),
          Text(competition.description!, style: textTheme.bodyLarge),
        ],
        const SizedBox(height: 12),
        Text(l10n.competitionRules, style: textTheme.bodySmall),
        const SizedBox(height: 16),
        if (!signedIn && competition.status == CompetitionStatus.open)
          OutlinedButton.icon(
            icon: const Icon(Icons.login),
            label: Text(l10n.competitionSignIn),
            onPressed: () => context.push('/sign-in'),
          ),
        if (signedIn)
          switch (myResult) {
            AsyncData(:final value) when value != null => _Participation(competition: competition, result: value),
            AsyncError(:final error) => ErrorView(
              error: error,
              onRetry: () => ref.invalidate(myResultProvider(competition.id)),
            ),
            AsyncData() => const SizedBox.shrink(),
            _ => const LoadingView(),
          },
        if (competition.resultsAvailable) ...[
          const SizedBox(height: 24),
          _Leaderboard(competitionId: competition.id),
          if (competition.review.isNotEmpty) ...[
            const SizedBox(height: 24),
            Text(l10n.competitionReview, style: textTheme.titleMedium),
            for (final (index, question) in competition.review.indexed)
              ReviewCard(number: index + 1, question: question, selectedOptionId: null),
          ],
        ],
      ],
    );
  }
}

class _Participation extends ConsumerStatefulWidget {
  const _Participation({required this.competition, required this.result});

  final Competition competition;
  final MyResult result;

  @override
  ConsumerState<_Participation> createState() => _ParticipationState();
}

class _ParticipationState extends ConsumerState<_Participation> {
  bool _busy = false;

  Future<void> _start() async {
    final l10n = AppLocalizations.of(context);
    setState(() => _busy = true);
    try {
      // The server decides whether the competition is open and attempts remain.
      final attempt = await ref.read(competitionRepositoryProvider).start(widget.competition.id);
      if (!mounted) return;
      await context.push('/attempts/${attempt.id}');
      ref
        ..invalidate(myResultProvider(widget.competition.id))
        ..invalidate(competitionProvider(widget.competition.id));
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(describeCompetitionError(l10n, error))));
      ref
        ..invalidate(competitionProvider(widget.competition.id))
        ..invalidate(myResultProvider(widget.competition.id));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;
    final result = widget.result;
    final competition = widget.competition;
    final submittedAny = result.attempts.any((attempt) => attempt.submitted);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(l10n.competitionAttempts(result.attemptsUsed, result.maxAttempts), style: textTheme.bodyMedium),
        const SizedBox(height: 8),
        if (competition.status == CompetitionStatus.open && result.hasAttemptsLeft)
          FilledButton.icon(
            icon: const Icon(Icons.play_arrow),
            label: Text(result.unfinished != null ? l10n.competitionContinue : l10n.competitionStart),
            onPressed: _busy ? null : _start,
          )
        else if (competition.status == CompetitionStatus.open)
          Text(l10n.competitionNoAttemptsLeft),
        if (competition.status == CompetitionStatus.closed) Text(l10n.competitionClosedPending),
        if (submittedAny && !result.resultsAvailable && competition.status != CompetitionStatus.closed) ...[
          const SizedBox(height: 8),
          Text(l10n.competitionSubmittedPending),
        ],
        if (result.resultsAvailable)
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: result.rank == null
                  ? Text(l10n.competitionNoSubmission)
                  : Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l10n.competitionMyResult, style: textTheme.titleMedium),
                        const SizedBox(height: 4),
                        Text(
                          l10n.competitionScore(result.bestScore!, result.bestMaxScore!),
                          style: textTheme.headlineSmall,
                        ),
                        Text(l10n.competitionRank(result.rank!)),
                      ],
                    ),
            ),
          ),
      ],
    );
  }
}

class _Leaderboard extends ConsumerWidget {
  const _Leaderboard({required this.competitionId});

  final String competitionId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final board = ref.watch(leaderboardProvider(competitionId));

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(l10n.competitionLeaderboard, style: Theme.of(context).textTheme.titleMedium),
        switch (board) {
          AsyncData(:final value) when value.isEmpty => Padding(
            padding: const EdgeInsets.symmetric(vertical: 8),
            child: Text(l10n.competitionLeaderboardEmpty),
          ),
          AsyncData(:final value) => Column(
            children: [
              for (final entry in value)
                ListTile(
                  leading: CircleAvatar(child: Text('${entry.rank}')),
                  title: Text(entry.displayName ?? l10n.competitionParticipant),
                  trailing: Text(l10n.competitionScore(entry.score, entry.maxScore)),
                ),
            ],
          ),
          AsyncError(:final error) => ErrorView(
            error: error,
            onRetry: () => ref.invalidate(leaderboardProvider(competitionId)),
          ),
          _ => const LoadingView(),
        },
      ],
    );
  }
}

/// One question after reveal: options with the correct one and, when known,
/// the participant's selection marked.
class ReviewCard extends StatelessWidget {
  const ReviewCard({super.key, required this.number, required this.question, required this.selectedOptionId});

  final int number;
  final AttemptQuestion question;
  final String? selectedOptionId;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final scheme = Theme.of(context).colorScheme;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('${l10n.attemptQuestion(number)}: ${question.text}', style: Theme.of(context).textTheme.titleSmall),
            const SizedBox(height: 8),
            for (final option in question.options)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 2),
                child: Row(
                  children: [
                    Icon(
                      option.id == question.correctOptionId
                          ? Icons.check_circle
                          : option.id == selectedOptionId
                          ? Icons.cancel
                          : Icons.circle_outlined,
                      size: 20,
                      color: option.id == question.correctOptionId
                          ? Colors.green.shade700
                          : option.id == selectedOptionId
                          ? scheme.error
                          : scheme.outline,
                    ),
                    const SizedBox(width: 8),
                    Expanded(child: Text(option.text)),
                    if (option.id == question.correctOptionId)
                      Text(l10n.competitionCorrectAnswer, style: Theme.of(context).textTheme.labelSmall)
                    else if (option.id == selectedOptionId)
                      Text(l10n.competitionYourAnswer, style: Theme.of(context).textTheme.labelSmall),
                  ],
                ),
              ),
            if (question.explanation != null && question.explanation!.isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(question.explanation!, style: Theme.of(context).textTheme.bodySmall),
            ],
          ],
        ),
      ),
    );
  }
}
