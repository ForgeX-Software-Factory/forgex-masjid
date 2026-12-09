import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/auth/auth_repository.dart';
import '../core/network/dio_factory.dart';
import '../features/competitions/data/competition_repository.dart';
import '../features/mosques/data/mosque_repository.dart';
import '../features/profile/data/profile_repository.dart';
import '../features/ramadan/data/ramadan_repository.dart';
import 'app_config.dart';

/// Overridden in main() and in tests.
final appConfigProvider = Provider<AppConfig>((ref) => throw UnimplementedError('appConfigProvider'));

/// Overridden in main() with the Supabase implementation and in tests with a fake.
final authRepositoryProvider = Provider<AuthRepository>((ref) => throw UnimplementedError('authRepositoryProvider'));

/// The signed-in Supabase user id, or null.
final authStateProvider = StreamProvider<String?>((ref) => ref.watch(authRepositoryProvider).authStateChanges());

final dioProvider = Provider<Dio>((ref) {
  final auth = ref.watch(authRepositoryProvider);
  return createApiDio(
    baseUrl: ref.watch(appConfigProvider).apiBaseUrl,
    auth: auth,
    onSessionExpired: () => auth.signOut(),
  );
});

final mosqueRepositoryProvider = Provider<MosqueRepository>((ref) => HttpMosqueRepository(ref.watch(dioProvider)));

final profileRepositoryProvider = Provider<ProfileRepository>((ref) => HttpProfileRepository(ref.watch(dioProvider)));

final ramadanRepositoryProvider = Provider<RamadanRepository>((ref) => HttpRamadanRepository(ref.watch(dioProvider)));

final competitionRepositoryProvider = Provider<CompetitionRepository>(
  (ref) => HttpCompetitionRepository(ref.watch(dioProvider)),
);
