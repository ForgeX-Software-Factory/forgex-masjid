import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import '../domain/mosque.dart';
import 'mosque_providers.dart';

class MosqueDetailScreen extends ConsumerWidget {
  const MosqueDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final mosque = ref.watch(mosqueDetailProvider(slug));

    return Scaffold(
      appBar: AppBar(title: Text(mosque.value?.name ?? '')),
      body: switch (mosque) {
        AsyncData(:final value) => _MosqueDetailBody(mosque: value),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(mosqueDetailProvider(slug))),
        _ => const LoadingView(),
      },
    );
  }
}

class _MosqueDetailBody extends StatelessWidget {
  const _MosqueDetailBody({required this.mosque});

  final Mosque mosque;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final textTheme = Theme.of(context).textTheme;
    final address = [mosque.addressText, mosque.city].whereType<String>().where((s) => s.isNotEmpty).join('، ');

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text(mosque.name, style: textTheme.headlineSmall),
        const SizedBox(height: 16),
        _FollowButton(mosque: mosque),
        if (mosque.description != null && mosque.description!.isNotEmpty) ...[
          const SizedBox(height: 16),
          Text(mosque.description!, style: textTheme.bodyLarge),
        ],
        const SizedBox(height: 8),
        Card(
          child: ListTile(
            leading: const Icon(Icons.menu_book_outlined),
            title: Text(l10n.khatmahOpen),
            subtitle: Text(l10n.khatmahOpenHint),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => context.push('/mosques/${mosque.slug}/khatmah'),
          ),
        ),
        Card(
          child: ListTile(
            leading: const Icon(Icons.emoji_events_outlined),
            title: Text(l10n.competitionsOpen),
            subtitle: Text(l10n.competitionsOpenHint),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => context.push('/mosques/${mosque.slug}/competitions'),
          ),
        ),
        Card(
          child: ListTile(
            leading: const Icon(Icons.campaign_outlined),
            title: Text(l10n.announcementsOpen),
            subtitle: Text(l10n.announcementsOpenHint),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => context.push('/mosques/${mosque.slug}/announcements'),
          ),
        ),
        if (address.isNotEmpty)
          ListTile(leading: const Icon(Icons.place_outlined), title: Text(l10n.address), subtitle: Text(address)),
        if (mosque.publicPhone != null)
          ListTile(
            leading: const Icon(Icons.phone_outlined),
            title: Text(l10n.phone),
            subtitle: Text(mosque.publicPhone!, textDirection: TextDirection.ltr, textAlign: TextAlign.end),
          ),
        ListTile(
          leading: const Icon(Icons.schedule_outlined),
          title: Text(l10n.timezone),
          subtitle: Text(mosque.timezone, textDirection: TextDirection.ltr, textAlign: TextAlign.end),
        ),
        if (mosque.shareUrl != null)
          ListTile(
            leading: const Icon(Icons.link),
            title: Text(l10n.shareLink),
            subtitle: Text(mosque.shareUrl!, textDirection: TextDirection.ltr, textAlign: TextAlign.end),
            trailing: IconButton(
              tooltip: l10n.copy,
              icon: const Icon(Icons.copy),
              onPressed: () async {
                await Clipboard.setData(ClipboardData(text: mosque.shareUrl!));
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.copied)));
                }
              },
            ),
          ),
      ],
    );
  }
}

class _FollowButton extends ConsumerStatefulWidget {
  const _FollowButton({required this.mosque});

  final Mosque mosque;

  @override
  ConsumerState<_FollowButton> createState() => _FollowButtonState();
}

class _FollowButtonState extends ConsumerState<_FollowButton> {
  bool _busy = false;

  Future<void> _toggle(bool following) async {
    final l10n = AppLocalizations.of(context);
    final controller = ref.read(followedMosquesProvider.notifier);
    setState(() => _busy = true);
    try {
      if (following) {
        await controller.unfollow(widget.mosque.id);
      } else {
        await controller.follow(widget.mosque);
      }
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(describeError(l10n, error))));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final signedIn = ref.watch(authStateProvider).value != null;

    if (!signedIn) {
      return OutlinedButton.icon(
        icon: const Icon(Icons.login),
        label: Text(l10n.signInToFollow),
        onPressed: () => context.push('/sign-in'),
      );
    }

    final followed = ref.watch(followedMosquesProvider);
    final following = followed.value?.any((item) => item.id == widget.mosque.id) ?? false;
    final busy = _busy || followed.isLoading;

    return following
        ? OutlinedButton.icon(
            icon: const Icon(Icons.check),
            label: Text(l10n.unfollow),
            onPressed: busy ? null : () => _toggle(true),
          )
        : FilledButton.icon(
            icon: const Icon(Icons.add),
            label: Text(l10n.follow),
            onPressed: busy ? null : () => _toggle(false),
          );
  }
}
