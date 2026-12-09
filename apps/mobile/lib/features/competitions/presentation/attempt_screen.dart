import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import '../domain/competition.dart';
import 'competition_format.dart';
import 'competition_providers.dart';
import 'competition_screen.dart';
import 'countdown.dart';

/// Answering an attempt. Each selection is saved to the server (option ids
/// only); submission is confirmed and scored by the server. Nothing is
/// submitted offline: failures are shown and the answers stay on screen.
class AttemptScreen extends ConsumerWidget {
  const AttemptScreen({super.key, required this.attemptId});

  final String attemptId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final attempt = ref.watch(attemptProvider(attemptId));

    return Scaffold(
      appBar: AppBar(title: Text(attempt.value == null ? '' : l10n.attemptTitle(attempt.value!.attemptNumber))),
      body: switch (attempt) {
        AsyncData(:final value) => _AttemptBody(key: ValueKey(value.id), attempt: value),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(attemptProvider(attemptId))),
        _ => const LoadingView(),
      },
    );
  }
}

class _AttemptBody extends ConsumerStatefulWidget {
  const _AttemptBody({super.key, required this.attempt});

  final Attempt attempt;

  @override
  ConsumerState<_AttemptBody> createState() => _AttemptBodyState();
}

class _AttemptBodyState extends ConsumerState<_AttemptBody> {
  late Map<String, String?> _selections = widget.attempt.selections;
  late Attempt _attempt = widget.attempt;
  late bool _timeUp = widget.attempt.clock.until(widget.attempt.endsAt) == Duration.zero;
  bool _submitting = false;

  bool get _readOnly => _attempt.submitted || _timeUp || _submitting;

  Future<void> _select(String questionId, String optionId) async {
    final l10n = AppLocalizations.of(context);
    setState(() => _selections = {..._selections, questionId: optionId});
    try {
      await ref.read(competitionRepositoryProvider).saveAnswers(_attempt.id, {questionId: optionId});
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.attemptSaveFailed)));
    }
  }

  Future<void> _submit() async {
    final l10n = AppLocalizations.of(context);
    final unanswered = _attempt.questions.where((q) => _selections[q.id] == null).length;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(l10n.attemptSubmit),
        content: Text('${l10n.attemptSubmitConfirm}\n${l10n.attemptUnanswered(unanswered)}'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(l10n.attemptSubmit)),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _submitting = true);
    try {
      final submitted = await ref.read(competitionRepositoryProvider).submit(_attempt.id, _selections);
      if (!mounted) return;
      setState(() => _attempt = submitted);
      ref
        ..invalidate(myResultProvider(submitted.competitionId))
        ..invalidate(competitionProvider(submitted.competitionId));
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(describeCompetitionError(l10n, error))));
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;

    if (_attempt.submitted) {
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Icon(Icons.check_circle_outline, size: 56, color: Theme.of(context).colorScheme.primary),
          const SizedBox(height: 12),
          Text(l10n.attemptSubmitted, style: textTheme.titleLarge, textAlign: TextAlign.center),
          const SizedBox(height: 8),
          if (_attempt.resultsAvailable && _attempt.score != null) ...[
            Text(l10n.competitionScore(_attempt.score!, _attempt.maxScore!), textAlign: TextAlign.center),
            for (final (index, question) in _attempt.questions.indexed)
              ReviewCard(number: index + 1, question: question, selectedOptionId: question.selectedOptionId),
          ] else
            Text(l10n.competitionSubmittedPending, textAlign: TextAlign.center),
          const SizedBox(height: 16),
          OutlinedButton(onPressed: () => Navigator.of(context).maybePop(), child: Text(l10n.attemptBack)),
        ],
      );
    }

    return Column(
      children: [
        Material(
          color: Theme.of(context).colorScheme.surfaceContainerHigh,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Row(
              children: [
                const Icon(Icons.timer_outlined, size: 20),
                const SizedBox(width: 8),
                Expanded(
                  child: _timeUp
                      ? Text(l10n.attemptTimeUp)
                      : Countdown(
                          clock: _attempt.clock,
                          until: _attempt.endsAt,
                          builder: (remaining) => Text(l10n.attemptTimeLeft(formatDuration(l10n, remaining))),
                          onFinished: () => setState(() => _timeUp = true),
                        ),
                ),
              ],
            ),
          ),
        ),
        Expanded(
          child: ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: _attempt.questions.length,
            itemBuilder: (context, index) {
              final question = _attempt.questions[index];
              return Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: RadioGroup<String>(
                    groupValue: _selections[question.id],
                    onChanged: (value) {
                      if (!_readOnly && value != null) _select(question.id, value);
                    },
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l10n.attemptQuestion(index + 1), style: textTheme.labelLarge),
                        const SizedBox(height: 4),
                        Text(question.text, style: textTheme.titleMedium),
                        Text(l10n.attemptPoints(question.points), style: textTheme.bodySmall),
                        for (final option in question.options)
                          RadioListTile<String>(
                            value: option.id,
                            enabled: !_readOnly,
                            title: Text(option.text),
                            contentPadding: EdgeInsets.zero,
                          ),
                      ],
                    ),
                  ),
                ),
              );
            },
          ),
        ),
        SafeArea(
          top: false,
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                icon: const Icon(Icons.send),
                label: Text(l10n.attemptSubmit),
                onPressed: _readOnly ? null : _submit,
              ),
            ),
          ),
        ),
      ],
    );
  }
}
