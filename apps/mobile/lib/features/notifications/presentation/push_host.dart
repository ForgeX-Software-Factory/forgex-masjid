import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../app/providers.dart';
import '../../../l10n/app_localizations.dart';
import '../domain/push_route.dart';

/// Registers the device for push while a user is signed in, opens the screen
/// of a tapped notification, and shows foreground notifications as a snack bar.
class PushNotificationsHost extends ConsumerStatefulWidget {
  const PushNotificationsHost({super.key, required this.router, required this.messengerKey, required this.child});

  final GoRouter router;
  final GlobalKey<ScaffoldMessengerState> messengerKey;
  final Widget child;

  @override
  ConsumerState<PushNotificationsHost> createState() => _PushNotificationsHostState();
}

class _PushNotificationsHostState extends ConsumerState<PushNotificationsHost> {
  final _subscriptions = <StreamSubscription<Object?>>[];

  @override
  void initState() {
    super.initState();
    final messaging = ref.read(pushMessagingProvider);
    if (!messaging.isAvailable) return;

    ref.listenManual(authStateProvider, (previous, next) {
      final userId = next.value;
      if (userId != null && userId != previous?.value) {
        unawaited(ref.read(pushRegistrationProvider).onSignedIn());
      }
    }, fireImmediately: true);

    _subscriptions
      ..add(
        messaging.onTokenRefresh.listen((token) {
          if (ref.read(authStateProvider).value != null) {
            unawaited(ref.read(pushRegistrationProvider).onTokenRefreshed(token));
          }
        }),
      )
      ..add(messaging.onOpened.listen(_open))
      ..add(
        messaging.onForeground.listen((push) {
          final route = routeForPushData(push.data);
          final title = push.title;
          if (title == null || !mounted) return;
          final l10n = AppLocalizations.of(context);
          widget.messengerKey.currentState?.showSnackBar(
            SnackBar(
              content: Text(title),
              action: route == null
                  ? null
                  : SnackBarAction(label: l10n.notificationView, onPressed: () => _open(push.data)),
            ),
          );
        }),
      );

    unawaited(
      messaging.initialMessage().then((data) {
        if (data != null) _open(data);
      }),
    );
  }

  void _open(Map<String, dynamic> data) {
    final route = routeForPushData(data);
    if (route != null) unawaited(widget.router.push(route));
  }

  @override
  void dispose() {
    for (final subscription in _subscriptions) {
      unawaited(subscription.cancel());
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
