import '../../../core/network/api_exception.dart';
import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import '../domain/competition.dart';

String formatDuration(AppLocalizations l10n, Duration duration) {
  if (duration.inDays > 0) return l10n.durationDays(duration.inDays, duration.inHours % 24);
  if (duration.inHours > 0) return l10n.durationHours(duration.inHours, duration.inMinutes % 60);
  return l10n.durationMinutes(duration.inMinutes, duration.inSeconds % 60);
}

String statusLabel(AppLocalizations l10n, CompetitionStatus status) => switch (status) {
  CompetitionStatus.scheduled => l10n.competitionStatusScheduled,
  CompetitionStatus.open => l10n.competitionStatusOpen,
  CompetitionStatus.closed || CompetitionStatus.unknown => l10n.competitionStatusClosed,
  CompetitionStatus.resultsPublished => l10n.competitionStatusResults,
};

/// Messages for competition business-rule conflicts, falling back to the generic mapping.
String describeCompetitionError(AppLocalizations l10n, Object error) {
  if (error is ApiException && error.statusCode == 409) {
    switch (error.code) {
      case 'COMPETITION_NOT_OPEN':
        return l10n.errorCompetitionNotOpen;
      case 'ATTEMPT_LIMIT_REACHED':
        return l10n.errorAttemptLimit;
      case 'ATTEMPT_ALREADY_SUBMITTED':
        return l10n.errorAttemptSubmitted;
    }
  }
  return describeError(l10n, error);
}
