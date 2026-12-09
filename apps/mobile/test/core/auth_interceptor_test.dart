import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';
import 'package:forgex_masjid/core/network/dio_factory.dart';
import 'package:forgex_masjid/features/mosques/data/mosque_repository.dart';

import '../support/fakes.dart';

const _unauthorized = {
  'error': {'code': 'UNAUTHENTICATED', 'message': 'x', 'details': <String, Object>{}},
};

Map<String, Object> _me() => {
  'data': {'id': 'p1', 'display_name': 'x', 'preferred_locale': 'ar', 'is_platform_admin': false},
};

void main() {
  test('attaches the bearer token and keeps the /api/v1 base path', () async {
    final adapter = QueueAdapter([(200, _me())]);
    final dio = createApiDio(
      baseUrl: 'https://api.test/api/v1',
      auth: FakeAuthRepository(),
      onSessionExpired: () {},
      adapter: adapter,
    );

    await dio.get<Object>('me');

    expect(adapter.requests.single.uri.toString(), 'https://api.test/api/v1/me');
    expect(adapter.requests.single.headers['Authorization'], 'Bearer token-1');
  });

  test('refreshes once on 401 and retries with the new token', () async {
    final auth = FakeAuthRepository();
    var expired = 0;
    final adapter = QueueAdapter([(401, _unauthorized), (200, _me())]);
    final dio = createApiDio(
      baseUrl: 'https://api.test/api/v1',
      auth: auth,
      onSessionExpired: () => expired++,
      adapter: adapter,
    );

    final response = await dio.get<Map<String, dynamic>>('me');

    expect(response.statusCode, 200);
    expect(auth.refreshCalls, 1);
    expect(adapter.requests.last.headers['Authorization'], 'Bearer token-2');
    expect(expired, 0);
  });

  test('does not loop when the retry is still unauthorized', () async {
    final auth = FakeAuthRepository();
    var expired = 0;
    final adapter = QueueAdapter([(401, _unauthorized), (401, _unauthorized)]);
    final dio = createApiDio(
      baseUrl: 'https://api.test/api/v1',
      auth: auth,
      onSessionExpired: () => expired++,
      adapter: adapter,
    );

    await expectLater(
      HttpMosqueRepository(dio).followed(),
      throwsA(isA<ApiException>().having((e) => e.statusCode, 'status', 401)),
    );
    expect(adapter.requests, hasLength(2));
    expect(auth.refreshCalls, 1);
    expect(expired, 1);
  });

  test('anonymous requests are not refreshed', () async {
    final auth = FakeAuthRepository()..token = null;
    final adapter = QueueAdapter([(401, _unauthorized)]);
    final dio = createApiDio(baseUrl: 'https://api.test/api/v1', auth: auth, onSessionExpired: () {}, adapter: adapter);

    await expectLater(HttpMosqueRepository(dio).followed(), throwsA(isA<ApiException>()));
    expect(adapter.requests.single.headers.containsKey('Authorization'), isFalse);
    expect(auth.refreshCalls, 0);
  });
}
