import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:supabase_flutter/supabase_flutter.dart';

import 'app/app.dart';
import 'app/app_config.dart';
import 'app/providers.dart';
import 'core/auth/supabase_auth_repository.dart';
import 'core/network/api_exception.dart';
import 'features/notifications/data/firebase_push_messaging.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final config = AppConfig.fromEnvironment();

  if (config.missing.isNotEmpty) {
    runApp(ConfigErrorApp(missing: config.missing));
    return;
  }

  // Supabase is used for authentication only; business data goes through the API.
  await Supabase.initialize(url: config.supabaseUrl, publishableKey: config.supabasePublishableKey);

  // Push is optional: without Firebase configuration the app runs without notifications.
  FirebasePushMessaging? push;
  try {
    push = await FirebasePushMessaging.initialize(config.firebase);
  } catch (_) {
    push = null;
  }

  runApp(
    ProviderScope(
      // Retry only transient network failures automatically.
      retry: (retryCount, error) =>
          error is ApiException && error.isNetwork && retryCount < 3 ? Duration(seconds: 1 << retryCount) : null,
      overrides: [
        appConfigProvider.overrideWithValue(config),
        authRepositoryProvider.overrideWithValue(SupabaseAuthRepository(Supabase.instance.client.auth)),
        if (push != null) pushMessagingProvider.overrideWithValue(push),
      ],
      child: const ForgeXMasjidApp(),
    ),
  );
}
