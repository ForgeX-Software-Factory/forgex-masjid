import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:go_router/go_router.dart';

import '../core/theme/app_theme.dart';
import '../features/notifications/presentation/push_host.dart';
import '../l10n/app_localizations.dart';
import 'router.dart';

class ForgeXMasjidApp extends StatefulWidget {
  const ForgeXMasjidApp({super.key, this.router});

  final GoRouter? router;

  @override
  State<ForgeXMasjidApp> createState() => _ForgeXMasjidAppState();
}

class _ForgeXMasjidAppState extends State<ForgeXMasjidApp> {
  late final GoRouter _router = widget.router ?? buildRouter();
  final _messengerKey = GlobalKey<ScaffoldMessengerState>();

  @override
  Widget build(BuildContext context) => MaterialApp.router(
    onGenerateTitle: (context) => AppLocalizations.of(context).appTitle,
    theme: buildAppTheme(),
    // Arabic-first: the locale makes every screen right-to-left.
    locale: const Locale('ar'),
    supportedLocales: AppLocalizations.supportedLocales,
    localizationsDelegates: const [
      AppLocalizations.delegate,
      GlobalMaterialLocalizations.delegate,
      GlobalWidgetsLocalizations.delegate,
      GlobalCupertinoLocalizations.delegate,
    ],
    routerConfig: _router,
    scaffoldMessengerKey: _messengerKey,
    builder: (context, child) =>
        PushNotificationsHost(router: _router, messengerKey: _messengerKey, child: child ?? const SizedBox.shrink()),
  );
}

/// Shown when required --dart-define values are missing.
class ConfigErrorApp extends StatelessWidget {
  const ConfigErrorApp({super.key, required this.missing});

  final List<String> missing;

  @override
  Widget build(BuildContext context) => MaterialApp(
    locale: const Locale('ar'),
    supportedLocales: AppLocalizations.supportedLocales,
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    home: Builder(
      builder: (context) => Scaffold(
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Text(AppLocalizations.of(context).configMissing(missing.join(', '))),
          ),
        ),
      ),
    ),
  );
}
