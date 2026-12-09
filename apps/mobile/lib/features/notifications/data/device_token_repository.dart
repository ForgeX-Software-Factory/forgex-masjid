import 'package:dio/dio.dart';

import '../../../core/network/api_exception.dart';

abstract interface class DeviceTokenRepository {
  /// Registers this device's push token for the signed-in user; returns the registration id.
  Future<String> register({required String token, required String platform});

  Future<void> unregister(String registrationId);
}

class HttpDeviceTokenRepository implements DeviceTokenRepository {
  HttpDeviceTokenRepository(this._dio);

  final Dio _dio;

  @override
  Future<String> register({required String token, required String platform}) => guardApi(() async {
    final response = await _dio.post<Map<String, dynamic>>(
      'device-tokens',
      data: {'token': token, 'platform': platform},
    );
    return (response.data!['data'] as Map<String, dynamic>)['id'] as String;
  });

  @override
  Future<void> unregister(String registrationId) => guardApi(() async {
    await _dio.delete<void>('device-tokens/${Uri.encodeComponent(registrationId)}');
  });
}
