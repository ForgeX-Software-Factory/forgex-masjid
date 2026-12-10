import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import 'announcement_format.dart';
import 'announcement_providers.dart';

/// One announcement, opened from the list or from a notification.
class AnnouncementScreen extends ConsumerWidget {
  const AnnouncementScreen({super.key, required this.id});

  final String id;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final announcement = ref.watch(announcementProvider(id));
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.announcementTitle)),
      body: switch (announcement) {
        AsyncData(:final value) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (value.mosque != null)
              Align(
                alignment: AlignmentDirectional.centerStart,
                child: TextButton.icon(
                  icon: const Icon(Icons.mosque_outlined),
                  label: Text(value.mosque!.name),
                  onPressed: () => context.push('/mosques/${value.mosque!.slug}'),
                ),
              ),
            Text(value.title, style: textTheme.headlineSmall),
            if (value.publishAt != null) ...[
              const SizedBox(height: 4),
              Text(formatAnnouncementTime(context, value.publishAt!), style: textTheme.bodySmall),
            ],
            const SizedBox(height: 16),
            // Copyable without exposing the body as a read-only text field.
            SelectionArea(child: Text(value.body, style: textTheme.bodyLarge)),
          ],
        ),
        // Expired or archived announcements are no longer public.
        AsyncError(:final error) when error is ApiException && error.isNotFound => EmptyView(
          message: l10n.announcementUnavailable,
          icon: Icons.campaign_outlined,
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(announcementProvider(id))),
        _ => const LoadingView(),
      },
    );
  }
}
