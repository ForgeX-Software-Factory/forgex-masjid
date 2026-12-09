import 'package:dio/dio.dart';

import '../auth/auth_repository.dart';
import 'auth_interceptor.dart';

Dio createApiDio({
  required String baseUrl,
  required AuthRepository auth,
  required void Function() onSessionExpired,
  HttpClientAdapter? adapter,
}) {
  final dio = Dio(
    BaseOptions(
      baseUrl: baseUrl.endsWith('/') ? baseUrl : '$baseUrl/',
      connectTimeout: const Duration(seconds: 10),
      receiveTimeout: const Duration(seconds: 20),
      headers: {'Accept': 'application/json'},
      responseType: ResponseType.json,
    ),
  );
  if (adapter != null) dio.httpClientAdapter = adapter;
  dio.interceptors.add(AuthInterceptor(dio, auth, onSessionExpired: onSessionExpired));
  return dio;
}
