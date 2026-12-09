/// A message received while the app is in the foreground.
class ForegroundPush {
  const ForegroundPush({this.title, this.body, this.data = const {}});

  final String? title;
  final String? body;
  final Map<String, dynamic> data;
}

/// Push provider boundary (Firebase Cloud Messaging in the app, fakes in tests).
abstract interface class PushMessaging {
  /// False when push is not configured for this build.
  bool get isAvailable;

  /// `android`, `ios` or `web`, as the API expects.
  String get platform;

  /// Asks the user for permission; returns whether notifications may be shown.
  Future<bool> requestPermission();

  Future<String?> getToken();

  Stream<String> get onTokenRefresh;

  /// Data of notifications the user tapped while the app was running in the background.
  Stream<Map<String, dynamic>> get onOpened;

  /// Data of the notification that launched the app, if any.
  Future<Map<String, dynamic>?> initialMessage();

  Stream<ForegroundPush> get onForeground;
}

/// Used when the build has no Firebase configuration.
class DisabledPushMessaging implements PushMessaging {
  const DisabledPushMessaging();

  @override
  bool get isAvailable => false;

  @override
  String get platform => 'android';

  @override
  Future<bool> requestPermission() async => false;

  @override
  Future<String?> getToken() async => null;

  @override
  Stream<String> get onTokenRefresh => const Stream.empty();

  @override
  Stream<Map<String, dynamic>> get onOpened => const Stream.empty();

  @override
  Future<Map<String, dynamic>?> initialMessage() async => null;

  @override
  Stream<ForegroundPush> get onForeground => const Stream.empty();
}
