import 'package:dio/dio.dart';

import '../../../core/network/api_exception.dart';
import '../domain/mosque.dart';

abstract interface class MosqueRepository {
  Future<PageResult<Mosque>> directory({String? search, int page = 1});
  Future<Mosque> bySlug(String slug);
  Future<PageResult<Mosque>> followed({int page = 1});
  Future<void> follow(String mosqueId);
  Future<void> unfollow(String mosqueId);
}

class HttpMosqueRepository implements MosqueRepository {
  HttpMosqueRepository(this._dio);

  final Dio _dio;

  @override
  Future<PageResult<Mosque>> directory({String? search, int page = 1}) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>(
      'mosques',
      queryParameters: {if (search != null && search.trim().isNotEmpty) 'search': search.trim(), 'page': page},
    );
    return PageResult.fromJson(response.data!, Mosque.fromJson);
  });

  @override
  Future<Mosque> bySlug(String slug) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>('mosques/${Uri.encodeComponent(slug)}');
    return Mosque.fromJson(response.data!['data'] as Map<String, dynamic>);
  });

  @override
  Future<PageResult<Mosque>> followed({int page = 1}) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>(
      'me/mosques',
      queryParameters: {'page': page, 'per_page': 50},
    );
    return PageResult.fromJson(response.data!, Mosque.fromJson);
  });

  @override
  Future<void> follow(String mosqueId) => guardApi(() => _dio.post<void>('mosques/$mosqueId/follow'));

  @override
  Future<void> unfollow(String mosqueId) => guardApi(() => _dio.delete<void>('mosques/$mosqueId/follow'));
}
