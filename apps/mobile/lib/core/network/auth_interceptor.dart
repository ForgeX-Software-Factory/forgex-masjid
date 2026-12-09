import 'package:dio/dio.dart';

import '../auth/auth_repository.dart';

/// Attaches the Supabase access token to API requests. On a 401 it refreshes
/// the session and retries exactly once, so it can never loop.
class AuthInterceptor extends Interceptor {
  AuthInterceptor(this._dio, this._auth, {required this.onSessionExpired});

  static const _hadTokenKey = 'auth.hadToken';
  static const _retriedKey = 'auth.retried';

  final Dio _dio;
  final AuthRepository _auth;
  final void Function() onSessionExpired;

  @override
  Future<void> onRequest(RequestOptions options, RequestInterceptorHandler handler) async {
    if (options.extra[_retriedKey] != true) {
      final token = await _auth.accessToken();
      if (token != null) {
        options.headers['Authorization'] = 'Bearer $token';
        options.extra[_hadTokenKey] = true;
      }
    }
    handler.next(options);
  }

  @override
  Future<void> onError(DioException err, ErrorInterceptorHandler handler) async {
    final options = err.requestOptions;
    final unauthorized = err.response?.statusCode == 401;

    if (!unauthorized || options.extra[_hadTokenKey] != true) {
      return handler.next(err);
    }

    if (options.extra[_retriedKey] == true) {
      onSessionExpired();
      return handler.next(err);
    }

    final token = await _auth.refreshAccessToken();
    if (token == null) {
      onSessionExpired();
      return handler.next(err);
    }

    options.headers['Authorization'] = 'Bearer $token';
    options.extra[_retriedKey] = true;
    try {
      handler.resolve(await _dio.fetch<dynamic>(options));
    } on DioException catch (retryError) {
      handler.next(retryError);
    }
  }
}
