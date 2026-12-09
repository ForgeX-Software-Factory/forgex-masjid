import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/providers.dart';
import '../domain/khatmah.dart';

final ramadanSeasonsProvider = FutureProvider.autoDispose.family<List<RamadanSeason>, String>(
  (ref, slug) => ref.watch(ramadanRepositoryProvider).seasons(slug),
);

typedef KhatmahKey = ({String slug, String seasonId});

final khatmahProvider = FutureProvider.autoDispose.family<Khatmah, KhatmahKey>(
  (ref, key) => ref.watch(ramadanRepositoryProvider).khatmah(key.slug, key.seasonId),
);
