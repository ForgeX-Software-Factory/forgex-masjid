import 'package:supabase_flutter/supabase_flutter.dart';

import 'auth_repository.dart';

class SupabaseAuthRepository implements AuthRepository {
  SupabaseAuthRepository(this._auth);

  final GoTrueClient _auth;

  @override
  Stream<String?> authStateChanges() async* {
    yield _auth.currentUser?.id;
    yield* _auth.onAuthStateChange.map((state) => state.session?.user.id);
  }

  @override
  String? get currentUserId => _auth.currentUser?.id;

  @override
  Future<String?> accessToken() async {
    final session = _auth.currentSession;
    if (session == null) return null;
    if (session.isExpired) return refreshAccessToken();
    return session.accessToken;
  }

  @override
  Future<String?> refreshAccessToken() async {
    try {
      final response = await _auth.refreshSession();
      return response.session?.accessToken;
    } on AuthException {
      return null;
    }
  }

  @override
  Future<void> signIn({required String email, required String password}) async {
    try {
      await _auth.signInWithPassword(email: email, password: password);
    } on AuthException {
      // Provider messages can reveal whether an account exists; hide them.
      throw const AuthFailure();
    }
  }

  @override
  Future<bool> signUp({required String email, required String password}) async {
    try {
      final response = await _auth.signUp(email: email, password: password);
      return response.session == null;
    } on AuthException {
      throw const AuthFailure();
    }
  }

  @override
  Future<void> signOut() => _auth.signOut();
}
