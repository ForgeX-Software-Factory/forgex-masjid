import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/providers.dart';
import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import '../../mosques/presentation/mosque_providers.dart';
import '../../mosques/presentation/mosque_tile.dart';

class FollowedMosquesScreen extends ConsumerWidget {
  const FollowedMosquesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final signedIn = ref.watch(authStateProvider).value != null;
    final followed = ref.watch(followedMosquesProvider);

    Widget body;
    if (!signedIn) {
      body = EmptyView(
        message: l10n.signInToFollow,
        icon: Icons.login,
        action: FilledButton(onPressed: () => context.push('/sign-in'), child: Text(l10n.signIn)),
      );
    } else {
      body = switch (followed) {
        AsyncData(:final value) when value.isEmpty => EmptyView(message: l10n.noFollowed, hint: l10n.noFollowedHint),
        AsyncData(:final value) => RefreshIndicator(
          onRefresh: () => ref.refresh(followedMosquesProvider.future),
          child: ListView(children: [for (final mosque in value) MosqueTile(mosque: mosque)]),
        ),
        AsyncError(:final error) => ErrorView(error: error, onRetry: () => ref.invalidate(followedMosquesProvider)),
        _ => const LoadingView(),
      };
    }

    return Scaffold(
      appBar: AppBar(title: Text(l10n.tabFollowing)),
      body: body,
    );
  }
}
