import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/providers.dart';
import '../domain/mosque.dart';

class DirectoryState {
  const DirectoryState({
    this.query = '',
    this.items = const [],
    this.page = 0,
    this.hasMore = true,
    this.loading = false,
    this.error,
  });

  final String query;
  final List<Mosque> items;
  final int page;
  final bool hasMore;
  final bool loading;
  final Object? error;

  bool get isInitialLoad => loading && items.isEmpty;

  DirectoryState copyWith({List<Mosque>? items, int? page, bool? hasMore, bool? loading, Object? error}) =>
      DirectoryState(
        query: query,
        items: items ?? this.items,
        page: page ?? this.page,
        hasMore: hasMore ?? this.hasMore,
        loading: loading ?? this.loading,
        error: error,
      );
}

/// Paged public directory with search. Pages are appended on [loadMore].
class MosqueDirectoryController extends Notifier<DirectoryState> {
  int _generation = 0;

  @override
  DirectoryState build() {
    Future.microtask(() => search(''));
    return const DirectoryState(loading: true);
  }

  Future<void> search(String query) async {
    final generation = ++_generation;
    state = DirectoryState(query: query.trim(), loading: true);
    await _load(generation, page: 1);
  }

  Future<void> loadMore() async {
    if (state.loading || !state.hasMore) return;
    state = state.copyWith(loading: true);
    await _load(_generation, page: state.page + 1);
  }

  Future<void> retry() => state.items.isEmpty ? search(state.query) : loadMore();

  Future<void> _load(int generation, {required int page}) async {
    try {
      final result = await ref.read(mosqueRepositoryProvider).directory(search: state.query, page: page);
      if (!ref.mounted || generation != _generation) return;
      state = state.copyWith(
        items: page == 1 ? result.items : [...state.items, ...result.items],
        page: result.currentPage,
        hasMore: result.hasMore,
        loading: false,
      );
    } catch (error) {
      if (!ref.mounted || generation != _generation) return;
      state = state.copyWith(loading: false, error: error);
    }
  }
}

final mosqueDirectoryProvider = NotifierProvider.autoDispose<MosqueDirectoryController, DirectoryState>(
  MosqueDirectoryController.new,
);

final mosqueDetailProvider = FutureProvider.autoDispose.family<Mosque, String>(
  (ref, slug) => ref.watch(mosqueRepositoryProvider).bySlug(slug),
);

/// Mosques the signed-in user follows; empty when signed out. Rebuilt on every
/// identity change so one account never sees another's follows.
class FollowedMosquesController extends AsyncNotifier<List<Mosque>> {
  @override
  Future<List<Mosque>> build() async {
    final userId = await ref.watch(authStateProvider.future);
    if (userId == null) return const [];
    return (await ref.read(mosqueRepositoryProvider).followed()).items;
  }

  Future<void> follow(Mosque mosque) async {
    await ref.read(mosqueRepositoryProvider).follow(mosque.id);
    final current = state.value ?? const <Mosque>[];
    if (!current.any((item) => item.id == mosque.id)) state = AsyncData([mosque, ...current]);
  }

  Future<void> unfollow(String mosqueId) async {
    await ref.read(mosqueRepositoryProvider).unfollow(mosqueId);
    state = AsyncData([...?state.value?.where((item) => item.id != mosqueId)]);
  }
}

final followedMosquesProvider = AsyncNotifierProvider<FollowedMosquesController, List<Mosque>>(
  FollowedMosquesController.new,
);
