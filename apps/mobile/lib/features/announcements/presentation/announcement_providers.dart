import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../app/providers.dart';
import '../../mosques/domain/mosque.dart';
import '../domain/announcement.dart';

final mosqueAnnouncementsProvider = FutureProvider.autoDispose.family<PageResult<Announcement>, String>(
  (ref, slug) => ref.watch(announcementRepositoryProvider).forMosque(slug),
);

final announcementProvider = FutureProvider.autoDispose.family<Announcement, String>(
  (ref, id) => ref.watch(announcementRepositoryProvider).byId(id),
);
