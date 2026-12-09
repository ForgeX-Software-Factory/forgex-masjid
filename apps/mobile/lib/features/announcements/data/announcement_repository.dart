import 'package:dio/dio.dart';

import '../../../core/network/api_exception.dart';
import '../../mosques/domain/mosque.dart';
import '../domain/announcement.dart';

abstract interface class AnnouncementRepository {
  Future<PageResult<Announcement>> forMosque(String mosqueSlug, {int page = 1});

  /// A currently visible announcement; not found once it expires or is archived.
  Future<Announcement> byId(String id);
}

class HttpAnnouncementRepository implements AnnouncementRepository {
  HttpAnnouncementRepository(this._dio);

  final Dio _dio;

  @override
  Future<PageResult<Announcement>> forMosque(String mosqueSlug, {int page = 1}) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>(
      'mosques/${Uri.encodeComponent(mosqueSlug)}/announcements',
      queryParameters: {'page': page},
    );
    return PageResult.fromJson(response.data!, Announcement.fromJson);
  });

  @override
  Future<Announcement> byId(String id) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>('announcements/${Uri.encodeComponent(id)}');
    return Announcement.fromJson(response.data!['data'] as Map<String, dynamic>);
  });
}
