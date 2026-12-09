import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/providers.dart';
import '../../mosques/domain/mosque.dart';
import '../domain/competition.dart';

final mosqueCompetitionsProvider = FutureProvider.autoDispose.family<PageResult<Competition>, String>(
  (ref, slug) => ref.watch(competitionRepositoryProvider).forMosque(slug),
);

/// Always fetched fresh so a stale "open" state is never shown (docs/07).
final competitionProvider = FutureProvider.autoDispose.family<Competition, String>(
  (ref, id) => ref.watch(competitionRepositoryProvider).byId(id),
);

/// The caller's attempts; null when signed out. Rebuilt on identity change.
final myResultProvider = FutureProvider.autoDispose.family<MyResult?, String>((ref, id) async {
  final userId = await ref.watch(authStateProvider.future);
  if (userId == null) return null;
  return ref.watch(competitionRepositoryProvider).myResult(id);
});

final leaderboardProvider = FutureProvider.autoDispose.family<List<LeaderboardEntry>, String>(
  (ref, id) => ref.watch(competitionRepositoryProvider).leaderboard(id),
);

final attemptProvider = FutureProvider.autoDispose.family<Attempt, String>(
  (ref, id) => ref.watch(competitionRepositoryProvider).attempt(id),
);
