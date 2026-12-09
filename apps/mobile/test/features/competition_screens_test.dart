import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/app/app.dart';
import 'package:forgex_masjid/app/app_config.dart';
import 'package:forgex_masjid/app/providers.dart';
import 'package:forgex_masjid/app/router.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';
import 'package:forgex_masjid/features/competitions/domain/competition.dart';

import '../support/fakes.dart';

Future<void> _pump(
  WidgetTester tester,
  FakeCompetitionRepository competitions, {
  String location = '/competitions/$competitionId',
  bool signedIn = true,
}) async {
  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: [
        appConfigProvider.overrideWithValue(
          const AppConfig(supabaseUrl: 'x', supabasePublishableKey: 'x', apiBaseUrl: 'https://api.test/api/v1'),
        ),
        authRepositoryProvider.overrideWithValue(FakeAuthRepository(userId: signedIn ? 'user-1' : null)),
        mosqueRepositoryProvider.overrideWithValue(FakeMosqueRepository(mosques: [testMosque('1')])),
        profileRepositoryProvider.overrideWithValue(FakeProfileRepository()),
        ramadanRepositoryProvider.overrideWithValue(FakeRamadanRepository()),
        competitionRepositoryProvider.overrideWithValue(competitions),
      ],
      child: ForgeXMasjidApp(router: buildRouter(initialLocation: location)),
    ),
  );
  await _settle(tester);
}

/// Countdowns tick every second, so pumpAndSettle would never settle: pump a bounded number of frames.
Future<void> _settle(WidgetTester tester) async {
  for (var i = 0; i < 8; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

Future<void> _tap(WidgetTester tester, Finder finder) async {
  await tester.ensureVisible(finder);
  await tester.tap(finder);
  await _settle(tester);
}

void main() {
  testWidgets('worshipper finds a competition from the mosque page', (tester) async {
    final competitions = FakeCompetitionRepository();
    await _pump(tester, competitions, location: '/mosques/mosque-1');

    await _tap(tester, find.text('مسابقات المسجد'));
    expect(find.text('مسابقة السيرة'), findsOneWidget);
    expect(find.textContaining('مفتوحة الآن'), findsOneWidget);

    await _tap(tester, find.text('مسابقة السيرة'));
    expect(find.text('ابدأ المسابقة'), findsOneWidget);
    expect(find.textContaining('تنتهي بعد'), findsOneWidget);
    expect(Directionality.of(tester.element(find.text('ابدأ المسابقة'))), TextDirection.rtl);
  });

  testWidgets('participant answers, confirms and submits; no result before reveal', (tester) async {
    final competitions = FakeCompetitionRepository();
    await _pump(tester, competitions);

    await _tap(tester, find.text('ابدأ المسابقة'));
    expect(competitions.calls, contains('start:$competitionId'));
    expect(find.text('في أي عام كانت الهجرة؟'), findsOneWidget);

    await _tap(tester, find.text('622م'));
    expect(competitions.saved.single, {'q1': 'o2'});

    await _tap(tester, find.text('تسليم الإجابات'));
    expect(find.textContaining('بقي سؤال واحد دون إجابة.'), findsOneWidget);
    expect(competitions.submitted, isNull);

    await _tap(tester, find.widgetWithText(FilledButton, 'تسليم الإجابات').last);
    expect(competitions.submitted, {'q1': 'o2', 'q2': null});
    expect(find.text('تم تسليم إجاباتك.'), findsOneWidget);
    expect(find.textContaining('بعد نشر النتائج'), findsOneWidget);
    expect(find.text('الإجابة الصحيحة'), findsNothing);
  });

  testWidgets('signed-out visitors are asked to sign in before participating', (tester) async {
    await _pump(tester, FakeCompetitionRepository(), signedIn: false);

    expect(find.text('سجّل الدخول للمشاركة'), findsOneWidget);
    expect(find.text('ابدأ المسابقة'), findsNothing);
  });

  testWidgets('scheduled competitions show when they start and cannot be started', (tester) async {
    await _pump(tester, FakeCompetitionRepository(competition: testCompetition(status: CompetitionStatus.scheduled)));

    expect(find.textContaining('تبدأ بعد'), findsOneWidget);
    expect(find.text('ابدأ المسابقة'), findsNothing);
  });

  testWidgets('server refusals are explained and the state is revalidated', (tester) async {
    final competitions = FakeCompetitionRepository()
      ..startError = const ApiException(409, 'ATTEMPT_LIMIT_REACHED', 'limit');
    await _pump(tester, competitions);
    final fetchesBefore = competitions.calls.where((c) => c.startsWith('byId')).length;

    await _tap(tester, find.text('ابدأ المسابقة'));

    expect(find.text('استخدمت جميع المحاولات المتاحة.'), findsOneWidget);
    expect(competitions.calls.where((c) => c.startsWith('byId')).length, greaterThan(fetchesBefore));
  });

  testWidgets('published results show rank, leaderboard and the answer review', (tester) async {
    final competitions = FakeCompetitionRepository(
      competition: testCompetition(
        status: CompetitionStatus.resultsPublished,
        resultsAvailable: true,
        review: const [
          AttemptQuestion(
            id: 'q1',
            text: 'في أي عام كانت الهجرة؟',
            points: '2.00',
            options: [
              OptionItem(id: 'o1', text: '610م'),
              OptionItem(id: 'o2', text: '622م'),
            ],
            correctOptionId: 'o2',
            explanation: 'السنة الأولى للهجرة.',
          ),
        ],
      ),
      result: const MyResult(
        resultsAvailable: true,
        attemptsUsed: 1,
        maxAttempts: 1,
        attempts: [MyAttemptSummary(id: attemptId, attemptNumber: 1, submitted: true, score: '2.00', maxScore: '3.00')],
        rank: 2,
        bestScore: '2.00',
        bestMaxScore: '3.00',
      ),
      board: const [
        LeaderboardEntry(rank: 1, displayName: 'عبدالله', score: '3.00', maxScore: '3.00'),
        LeaderboardEntry(rank: 2, score: '2.00', maxScore: '3.00'),
      ],
    );
    await _pump(tester, competitions);

    expect(find.text('ترتيبك: 2'), findsOneWidget);
    expect(find.text('عبدالله'), findsOneWidget);
    expect(find.text('مشارك'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('السنة الأولى للهجرة.'), 200);
    expect(find.text('الإجابة الصحيحة'), findsOneWidget);
  });

  testWidgets('malformed competition ids from links are rejected', (tester) async {
    await _pump(tester, FakeCompetitionRepository(), location: '/competitions/not-a-uuid');
    expect(find.text('مسجد 1'), findsOneWidget);
  });
}
