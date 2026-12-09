import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';
import 'package:forgex_masjid/core/network/dio_factory.dart';
import 'package:forgex_masjid/features/competitions/data/competition_repository.dart';
import 'package:forgex_masjid/features/competitions/domain/competition.dart';

import '../support/fakes.dart';

HttpCompetitionRepository _repository(QueueAdapter adapter) => HttpCompetitionRepository(
  createApiDio(
    baseUrl: 'https://api.test/api/v1',
    auth: FakeAuthRepository(),
    onSessionExpired: () {},
    adapter: adapter,
  ),
);

Map<String, Object?> _attemptJson({String status = 'in_progress', Map<String, Object?> extra = const {}}) => {
  'id': attemptId,
  'competition_id': competitionId,
  'attempt_number': 1,
  'status': status,
  'started_at': '2027-02-10T18:00:00+00:00',
  'submitted_at': null,
  'ends_at': '2027-02-10T20:00:00+00:00',
  'server_time': '2027-02-10T18:30:00+00:00',
  'results_available': false,
  'questions': [
    {
      'id': 'q1',
      'question_text': 'سؤال',
      'question_type': 'single_choice',
      'points': '2.00',
      'options': [
        {'id': 'o1', 'option_text': 'أ'},
        {'id': 'o2', 'option_text': 'ب'},
      ],
      'selected_option_id': null,
    },
  ],
  ...extra,
};

void main() {
  group('repository', () {
    test('starts, saves and submits with option ids only', () async {
      final adapter = QueueAdapter([
        (201, {'data': _attemptJson()}),
        (200, {'data': _attemptJson()}),
        (200, {'data': _attemptJson(status: 'submitted')}),
      ]);
      final repository = _repository(adapter);

      final attempt = await repository.start(competitionId);
      await repository.saveAnswers(attempt.id, {'q1': 'o2'});
      final submitted = await repository.submit(attempt.id, {'q1': 'o2'});

      expect(adapter.requests.map((r) => '${r.method} ${r.uri.path}'), [
        'POST /api/v1/competitions/$competitionId/attempts',
        'PUT /api/v1/attempts/$attemptId/answers',
        'POST /api/v1/attempts/$attemptId/submit',
      ]);
      final body = jsonDecode(jsonEncode(adapter.requests[2].data)) as Map<String, dynamic>;
      expect(body, {
        'answers': [
          {'question_id': 'q1', 'selected_option_id': 'o2'},
        ],
      });
      expect(attempt.questions.single.options.map((o) => o.id), ['o1', 'o2']);
      expect(submitted.submitted, isTrue);
      expect(submitted.score, isNull);
    });

    test('maps business-rule conflicts to ApiException codes', () async {
      final repository = _repository(
        QueueAdapter([
          (
            409,
            {
              'error': {'code': 'ATTEMPT_LIMIT_REACHED', 'message': 'limit', 'details': <String, Object>{}},
            },
          ),
        ]),
      );

      await expectLater(
        repository.start(competitionId),
        throwsA(isA<ApiException>().having((e) => e.code, 'code', 'ATTEMPT_LIMIT_REACHED')),
      );
    });

    test('reads revealed correctness only when the server sends it', () async {
      final revealed = Attempt.fromJson(
        _attemptJson(
          status: 'submitted',
          extra: {
            'results_available': true,
            'score': '2.00',
            'max_score': '2.00',
            'questions': [
              {
                'id': 'q1',
                'question_text': 'سؤال',
                'points': '2.00',
                'options': [
                  {'id': 'o1', 'option_text': 'أ'},
                ],
                'selected_option_id': 'o1',
                'correct_option_id': 'o1',
                'is_correct': true,
                'explanation': 'شرح',
              },
            ],
          },
        ),
      );
      expect(revealed.score, '2.00');
      expect(revealed.questions.single.correctOptionId, 'o1');

      final hidden = Attempt.fromJson(_attemptJson());
      expect(hidden.questions.single.correctOptionId, isNull);
      expect(hidden.questions.single.isCorrect, isNull);
    });
  });

  test('server clock measures from server time, not the device clock', () async {
    final clock = ServerClock(DateTime.utc(2000));
    // The device clock (years later) does not matter: only elapsed time since the response counts.
    expect(clock.until(DateTime.utc(2000, 1, 1, 0, 5)), lessThanOrEqualTo(const Duration(minutes: 5)));
    expect(clock.until(DateTime.utc(2000, 1, 1, 0, 5)), greaterThan(const Duration(minutes: 4)));
    expect(clock.until(DateTime.utc(1999)), Duration.zero);
  });

  test('my result knows whether attempts remain', () {
    const fresh = MyResult(resultsAvailable: false, attemptsUsed: 0, maxAttempts: 1, attempts: []);
    const resumable = MyResult(
      resultsAvailable: false,
      attemptsUsed: 1,
      maxAttempts: 1,
      attempts: [MyAttemptSummary(id: 'a', attemptNumber: 1, submitted: false)],
    );
    const done = MyResult(
      resultsAvailable: false,
      attemptsUsed: 1,
      maxAttempts: 1,
      attempts: [MyAttemptSummary(id: 'a', attemptNumber: 1, submitted: true)],
    );
    expect(fresh.hasAttemptsLeft, isTrue);
    expect(resumable.hasAttemptsLeft, isTrue);
    expect(resumable.unfinished?.id, 'a');
    expect(done.hasAttemptsLeft, isFalse);
  });
}
