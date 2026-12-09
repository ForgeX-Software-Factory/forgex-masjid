/// Identity provider boundary. Supabase Auth is used for sign-in and session
/// management only; business data always goes through the Laravel API.
abstract interface class AuthRepository {
  /// Emits the signed-in user's id (or null) now and on every change.
  Stream<String?> authStateChanges();

  String? get currentUserId;

  /// The current access token, refreshed by the SDK when needed.
  Future<String?> accessToken();

  /// Forces a session refresh; returns the new token or null if the session ended.
  Future<String?> refreshAccessToken();

  Future<void> signIn({required String email, required String password});

  /// Returns true when the account needs email confirmation before sign-in.
  Future<bool> signUp({required String email, required String password});

  Future<void> signOut();
}

class AuthFailure implements Exception {
  const AuthFailure();
}
