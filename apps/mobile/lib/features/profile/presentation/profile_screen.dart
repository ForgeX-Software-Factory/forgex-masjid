import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import '../data/profile_repository.dart';

final currentProfileProvider = FutureProvider.autoDispose<UserProfile?>((ref) async {
  final userId = await ref.watch(authStateProvider.future);
  if (userId == null) return null;
  return ref.watch(profileRepositoryProvider).me();
});

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final profile = ref.watch(currentProfileProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.tabProfile)),
      body: switch (profile) {
        AsyncData(value: null) => EmptyView(
          message: l10n.signIn,
          icon: Icons.person_outline,
          action: FilledButton(onPressed: () => context.push('/sign-in'), child: Text(l10n.signIn)),
        ),
        AsyncData(:final value?) => ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(value.displayName, style: Theme.of(context).textTheme.headlineSmall),
            const SizedBox(height: 16),
            ListTile(
              leading: const Icon(Icons.badge_outlined),
              title: Text(l10n.accountId),
              subtitle: SelectableText(value.id, textDirection: TextDirection.ltr),
              trailing: IconButton(
                tooltip: l10n.copy,
                icon: const Icon(Icons.copy),
                onPressed: () async {
                  await Clipboard.setData(ClipboardData(text: value.id));
                  if (context.mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.copied)));
                  }
                },
              ),
            ),
            Padding(padding: const EdgeInsets.symmetric(horizontal: 16), child: Text(l10n.accountIdHint)),
            const SizedBox(height: 24),
            OutlinedButton.icon(
              icon: const Icon(Icons.logout),
              label: Text(l10n.signOut),
              onPressed: () async {
                // Stop notifications for this account while the session can still authorize it.
                await ref.read(pushRegistrationProvider).unregister();
                await ref.read(authRepositoryProvider).signOut();
              },
            ),
          ],
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(currentProfileProvider)),
        _ => const LoadingView(),
      },
    );
  }
}
