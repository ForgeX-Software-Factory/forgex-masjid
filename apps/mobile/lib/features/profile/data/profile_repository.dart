import 'package:dio/dio.dart';

import '../../../core/network/api_exception.dart';

class UserProfile {
  const UserProfile({required this.id, required this.displayName});

  factory UserProfile.fromJson(Map<String, dynamic> json) =>
      UserProfile(id: json['id'] as String, displayName: json['display_name'] as String);

  /// Shared with a mosque administrator to be assigned a staff role.
  final String id;
  final String displayName;
}

abstract interface class ProfileRepository {
  Future<UserProfile> me();
}

class HttpProfileRepository implements ProfileRepository {
  HttpProfileRepository(this._dio);

  final Dio _dio;

  @override
  Future<UserProfile> me() => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>('me');
    return UserProfile.fromJson(response.data!['data'] as Map<String, dynamic>);
  });
}
