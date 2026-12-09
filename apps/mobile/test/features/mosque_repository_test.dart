import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';
import 'package:forgex_masjid/core/network/dio_factory.dart';
import 'package:forgex_masjid/features/mosques/data/mosque_repository.dart';

import '../support/fakes.dart';

HttpMosqueRepository _repository(QueueAdapter adapter) => HttpMosqueRepository(
  createApiDio(
    baseUrl: 'https://api.test/api/v1',
    auth: FakeAuthRepository(),
    onSessionExpired: () {},
    adapter: adapter,
  ),
);

void main() {
  test('parses the paginated public directory and sends search', () async {
    final adapter = QueueAdapter([
      (
        200,
        {
          'data': [
            {
              'id': 'a',
              'slug': 'al-noor',
              'name': 'مسجد النور',
              'country_code': 'SA',
              'timezone': 'Asia/Riyadh',
              'latitude': 24.7,
              'longitude': 46,
              'share_url': null,
            },
          ],
          'meta': {'current_page': 1, 'last_page': 3, 'per_page': 20, 'total': 41},
          'links': <String, Object>{},
        },
      ),
    ]);

    final page = await _repository(adapter).directory(search: ' النور ');

    expect(adapter.requests.single.uri.queryParameters, {'search': 'النور', 'page': '1'});
    expect(page.items.single.name, 'مسجد النور');
    expect(page.items.single.longitude, 46.0);
    expect(page.hasMore, isTrue);
  });

  test('maps the API error envelope and network failures to ApiException', () async {
    final notFound = QueueAdapter([
      (
        404,
        {
          'error': {'code': 'NOT_FOUND', 'message': 'missing', 'details': <String, Object>{}},
        },
      ),
    ]);
    await expectLater(
      _repository(notFound).bySlug('missing'),
      throwsA(
        isA<ApiException>().having((e) => e.code, 'code', 'NOT_FOUND').having((e) => e.isNotFound, 'isNotFound', true),
      ),
    );

    final offline = QueueAdapter([]);
    await expectLater(
      _repository(offline).bySlug('any'),
      throwsA(isA<ApiException>().having((e) => e.isNetwork, 'isNetwork', true)),
    );
  });

  test('follow and unfollow use the mosque id endpoints', () async {
    final adapter = QueueAdapter([
      (
        200,
        {
          'data': {'mosque_id': 'a', 'following': true},
        },
      ),
      (204, null),
    ]);
    final repository = _repository(adapter);

    await repository.follow('a');
    await repository.unfollow('a');

    expect(adapter.requests.map((r) => '${r.method} ${r.uri.path}'), [
      'POST /api/v1/mosques/a/follow',
      'DELETE /api/v1/mosques/a/follow',
    ]);
  });
}
