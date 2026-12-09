/// Competition models. Correctness fields are only present when the server
/// has revealed answers; the app never computes or stores correctness.
library;

enum CompetitionStatus {
  scheduled,
  open,
  closed,
  resultsPublished,
  unknown;

  static CompetitionStatus parse(String? value) => switch (value) {
    'scheduled' => scheduled,
    'open' => open,
    'closed' => closed,
    'results_published' => resultsPublished,
    _ => unknown,
  };
}

/// Server time captured with a response. Durations are measured from it with
/// a monotonic clock, so a wrong device clock cannot open or extend a window.
class ServerClock {
  ServerClock(this.serverTime) : _since = Stopwatch()..start();

  final DateTime serverTime;
  final Stopwatch _since;

  DateTime now() => serverTime.add(_since.elapsed);

  Duration until(DateTime instant) {
    final remaining = instant.difference(now());
    return remaining.isNegative ? Duration.zero : remaining;
  }
}

class OptionItem {
  const OptionItem({required this.id, required this.text});

  factory OptionItem.fromJson(Map<String, dynamic> json) =>
      OptionItem(id: json['id'] as String, text: json['option_text'] as String);

  final String id;
  final String text;
}

class Competition {
  Competition({
    required this.id,
    required this.title,
    required this.status,
    required this.startsAt,
    required this.endsAt,
    required this.maxAttempts,
    required this.resultsAvailable,
    required this.clock,
    this.description,
    this.mosqueName,
    this.questionCount,
    this.review = const [],
  });

  factory Competition.fromJson(Map<String, dynamic> json) => Competition(
    id: json['id'] as String,
    title: json['title'] as String,
    description: json['description'] as String?,
    mosqueName: (json['mosque'] as Map<String, dynamic>?)?['name'] as String?,
    status: CompetitionStatus.parse(json['status'] as String?),
    startsAt: DateTime.parse(json['starts_at'] as String),
    endsAt: DateTime.parse(json['ends_at'] as String),
    maxAttempts: json['max_attempts'] as int,
    questionCount: json['question_count'] as int?,
    resultsAvailable: json['results_available'] as bool? ?? false,
    clock: ServerClock(DateTime.parse(json['server_time'] as String)),
    review: ((json['questions'] as List?) ?? const [])
        .cast<Map<String, dynamic>>()
        .map(AttemptQuestion.fromJson)
        .toList(),
  );

  final String id;
  final String title;
  final String? description;
  final String? mosqueName;
  final CompetitionStatus status;
  final DateTime startsAt;
  final DateTime endsAt;
  final int maxAttempts;
  final int? questionCount;
  final bool resultsAvailable;
  final ServerClock clock;

  /// Answer review (questions with correct options), only after reveal.
  final List<AttemptQuestion> review;
}

class AttemptQuestion {
  const AttemptQuestion({
    required this.id,
    required this.text,
    required this.points,
    required this.options,
    this.selectedOptionId,
    this.correctOptionId,
    this.isCorrect,
    this.explanation,
  });

  factory AttemptQuestion.fromJson(Map<String, dynamic> json) => AttemptQuestion(
    id: json['id'] as String,
    text: json['question_text'] as String,
    points: json['points'] as String? ?? '0',
    options: (json['options'] as List).cast<Map<String, dynamic>>().map(OptionItem.fromJson).toList(),
    selectedOptionId: json['selected_option_id'] as String?,
    correctOptionId: json['correct_option_id'] as String?,
    isCorrect: json['is_correct'] as bool?,
    explanation: json['explanation'] as String?,
  );

  final String id;
  final String text;
  final String points;
  final List<OptionItem> options;
  final String? selectedOptionId;
  final String? correctOptionId;
  final bool? isCorrect;
  final String? explanation;
}

class Attempt {
  Attempt({
    required this.id,
    required this.competitionId,
    required this.attemptNumber,
    required this.submitted,
    required this.endsAt,
    required this.resultsAvailable,
    required this.questions,
    required this.clock,
    this.score,
    this.maxScore,
  });

  factory Attempt.fromJson(Map<String, dynamic> json) => Attempt(
    id: json['id'] as String,
    competitionId: json['competition_id'] as String,
    attemptNumber: json['attempt_number'] as int,
    submitted: json['status'] == 'submitted',
    endsAt: DateTime.parse(json['ends_at'] as String),
    resultsAvailable: json['results_available'] as bool? ?? false,
    score: json['score'] as String?,
    maxScore: json['max_score'] as String?,
    clock: ServerClock(DateTime.parse(json['server_time'] as String)),
    questions: (json['questions'] as List).cast<Map<String, dynamic>>().map(AttemptQuestion.fromJson).toList(),
  );

  final String id;
  final String competitionId;
  final int attemptNumber;
  final bool submitted;
  final DateTime endsAt;
  final bool resultsAvailable;
  final String? score;
  final String? maxScore;
  final List<AttemptQuestion> questions;
  final ServerClock clock;

  Map<String, String?> get selections => {for (final q in questions) q.id: q.selectedOptionId};
}

class MyAttemptSummary {
  const MyAttemptSummary({
    required this.id,
    required this.attemptNumber,
    required this.submitted,
    this.score,
    this.maxScore,
  });

  factory MyAttemptSummary.fromJson(Map<String, dynamic> json) => MyAttemptSummary(
    id: json['id'] as String,
    attemptNumber: json['attempt_number'] as int,
    submitted: json['status'] == 'submitted',
    score: json['score'] as String?,
    maxScore: json['max_score'] as String?,
  );

  final String id;
  final int attemptNumber;
  final bool submitted;
  final String? score;
  final String? maxScore;
}

class MyResult {
  const MyResult({
    required this.resultsAvailable,
    required this.attemptsUsed,
    required this.maxAttempts,
    required this.attempts,
    this.rank,
    this.bestScore,
    this.bestMaxScore,
  });

  factory MyResult.fromJson(Map<String, dynamic> json) {
    final best = json['best'] as Map<String, dynamic>?;
    return MyResult(
      resultsAvailable: json['results_available'] as bool? ?? false,
      attemptsUsed: json['attempts_used'] as int,
      maxAttempts: json['max_attempts'] as int,
      attempts: (json['attempts'] as List).cast<Map<String, dynamic>>().map(MyAttemptSummary.fromJson).toList(),
      rank: best?['rank'] as int?,
      bestScore: best?['score'] as String?,
      bestMaxScore: best?['max_score'] as String?,
    );
  }

  final bool resultsAvailable;
  final int attemptsUsed;
  final int maxAttempts;
  final List<MyAttemptSummary> attempts;
  final int? rank;
  final String? bestScore;
  final String? bestMaxScore;

  MyAttemptSummary? get unfinished => attempts.where((a) => !a.submitted).firstOrNull;
  bool get hasAttemptsLeft => unfinished != null || attemptsUsed < maxAttempts;
}

class LeaderboardEntry {
  const LeaderboardEntry({required this.rank, required this.score, required this.maxScore, this.displayName});

  factory LeaderboardEntry.fromJson(Map<String, dynamic> json) => LeaderboardEntry(
    rank: json['rank'] as int,
    displayName: json['display_name'] as String?,
    score: json['score'] as String,
    maxScore: json['max_score'] as String,
  );

  final int rank;
  final String? displayName;
  final String score;
  final String maxScore;
}
