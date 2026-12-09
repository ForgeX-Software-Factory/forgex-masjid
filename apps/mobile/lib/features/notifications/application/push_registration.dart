import 'dart:async';

import '../data/device_token_repository.dart';
import '../domain/push_messaging.dart';

/// Keeps this device's push token registered for the signed-in user.
///
/// Registration is best effort: failures never block the app, and the next
/// sign-in or token refresh registers again (the API upserts by token).
class PushRegistration {
  PushRegistration(this._messaging, this._tokens);

  final PushMessaging _messaging;
  final DeviceTokenRepository _tokens;

  String? _registrationId;
  String? _registeredToken;

  String? get registrationId => _registrationId;

  /// Called when a user signs in (or the app starts signed in).
  Future<void> onSignedIn() async {
    if (!_messaging.isAvailable) return;
    try {
      if (!await _messaging.requestPermission()) return;
      final token = await _messaging.getToken();
      if (token != null) await _register(token);
    } catch (_) {
      // Best effort; retried on the next sign-in or token refresh.
    }
  }

  Future<void> onTokenRefreshed(String token) async {
    if (!_messaging.isAvailable || token == _registeredToken) return;
    try {
      await _register(token);
    } catch (_) {
      // Best effort.
    }
  }

  /// Unregisters before signing out, while the session can still authenticate the call.
  Future<void> unregister() async {
    final id = _registrationId;
    _registrationId = null;
    _registeredToken = null;
    if (id == null) return;
    try {
      await _tokens.unregister(id).timeout(const Duration(seconds: 5));
    } catch (_) {
      // The token moves to whoever signs in next on this device.
    }
  }

  Future<void> _register(String token) async {
    _registrationId = await _tokens.register(token: token, platform: _messaging.platform);
    _registeredToken = token;
  }
}
