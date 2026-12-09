import 'package:dio/dio.dart';

/// An API failure in the backend's `{ error: { code, message, details } }` shape.
class ApiException implements Exception {
  const ApiException(this.statusCode, this.code, this.message, [this.details = const {}]);

  /// 0 means the server could not be reached.
  final int statusCode;
  final String code;
  final String message;
  final Map<String, List<String>> details;

  bool get isNetwork => statusCode == 0;
  bool get isUnauthenticated => statusCode == 401;
  bool get isForbidden => statusCode == 403;
  bool get isNotFound => statusCode == 404;

  factory ApiException.fromDio(DioException error) {
    final response = error.response;
    if (response == null) {
      return const ApiException(0, 'NETWORK_ERROR', 'The server could not be reached.');
    }

    final body = response.data;
    if (body is Map && body['error'] is Map) {
      final envelope = body['error'] as Map;
      final details = <String, List<String>>{};
      final rawDetails = envelope['details'];
      if (rawDetails is Map) {
        rawDetails.forEach((key, value) {
          if (value is List) details['$key'] = value.map((item) => '$item').toList();
        });
      }
      return ApiException(
        response.statusCode ?? 0,
        envelope['code'] is String ? envelope['code'] as String : 'HTTP_ERROR',
        envelope['message'] is String ? envelope['message'] as String : '',
        details,
      );
    }

    return ApiException(response.statusCode ?? 0, 'HTTP_ERROR', response.statusMessage ?? '');
  }

  @override
  String toString() => 'ApiException($statusCode, $code)';
}

/// Runs [request], converting Dio failures into [ApiException].
Future<T> guardApi<T>(Future<T> Function() request) async {
  try {
    return await request();
  } on DioException catch (error) {
    throw ApiException.fromDio(error);
  }
}
