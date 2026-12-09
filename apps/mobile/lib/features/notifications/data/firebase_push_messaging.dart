import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import '../../../app/app_config.dart';
import '../domain/push_messaging.dart';

/// Firebase Cloud Messaging. Initialized from public `--dart-define` values;
/// no Firebase server credentials ever ship in the app.
class FirebasePushMessaging implements PushMessaging {
  FirebasePushMessaging._(this._messaging);

  final FirebaseMessaging _messaging;

  /// Returns null when the build carries no Firebase configuration.
  static Future<FirebasePushMessaging?> initialize(FirebaseConfig? config) async {
    if (config == null) return null;
    await Firebase.initializeApp(
      options: FirebaseOptions(
        apiKey: config.apiKey,
        appId: config.appId,
        messagingSenderId: config.messagingSenderId,
        projectId: config.projectId,
        iosBundleId: config.iosBundleId,
      ),
    );
    return FirebasePushMessaging._(FirebaseMessaging.instance);
  }

  @override
  bool get isAvailable => true;

  @override
  String get platform => switch (defaultTargetPlatform) {
    _ when kIsWeb => 'web',
    TargetPlatform.iOS || TargetPlatform.macOS => 'ios',
    _ => 'android',
  };

  @override
  Future<bool> requestPermission() async {
    final settings = await _messaging.requestPermission();
    return settings.authorizationStatus == AuthorizationStatus.authorized ||
        settings.authorizationStatus == AuthorizationStatus.provisional;
  }

  // FCM registration tokens are what the API sends to (HTTP v1 `message.token`).
  // firebase_messaging 17 deprecates them in favour of installation ids
  // (register()/onRegistered); move both sides together once the server
  // send path for installation ids is verified.
  @override
  // ignore: deprecated_member_use
  Future<String?> getToken() => _messaging.getToken();

  @override
  // ignore: deprecated_member_use
  Stream<String> get onTokenRefresh => _messaging.onTokenRefresh;

  @override
  Stream<Map<String, dynamic>> get onOpened => FirebaseMessaging.onMessageOpenedApp.map((message) => message.data);

  @override
  Future<Map<String, dynamic>?> initialMessage() async => (await _messaging.getInitialMessage())?.data;

  @override
  Stream<ForegroundPush> get onForeground => FirebaseMessaging.onMessage.map(
    (message) =>
        ForegroundPush(title: message.notification?.title, body: message.notification?.body, data: message.data),
  );
}
