import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import 'announcement_format.dart';
import 'announcement_providers.dart';

/// Current announcements of one mosque.
class AnnouncementsListScreen extends ConsumerWidget {
  const AnnouncementsListScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final announcements = ref.watch(mosqueAnnouncementsProvider(slug));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.announcementsTitle)),
      body: switch (announcements) {
        AsyncData(:final value) when value.items.isEmpty => EmptyView(
          message: l10n.announcementsNone,
          icon: Icons.campaign_outlined,
        ),
        AsyncData(:final value) => RefreshIndicator(
          onRefresh: () => ref.refresh(mosqueAnnouncementsProvider(slug).future),
          child: ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: value.items.length,
            separatorBuilder: (_, _) => const SizedBox(height: 8),
            itemBuilder: (context, index) {
              final announcement = value.items[index];
              return Card(
                child: ListTile(
                  leading: const Icon(Icons.campaign_outlined),
                  title: Text(announcement.title),
                  subtitle: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (announcement.publishAt != null)
                        Text(formatAnnouncementTime(context, announcement.publishAt!)),
                      Text(announcement.body, maxLines: 2, overflow: TextOverflow.ellipsis),
                    ],
                  ),
                  isThreeLine: true,
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => context.push('/announcements/${announcement.id}'),
                ),
              );
            },
          ),
        ),
        AsyncError(:final error) => ErrorView(
          error: error,
          onRetry: () => ref.invalidate(mosqueAnnouncementsProvider(slug)),
        ),
        _ => const LoadingView(),
      },
    );
  }
}
