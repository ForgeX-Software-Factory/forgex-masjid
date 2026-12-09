import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/core/network/dio_factory.dart';
import 'package:forgex_masjid/features/announcements/data/announcement_repository.dart';
import 'package:forgex_masjid/features/notifications/application/push_registration.dart';
import 'package:forgex_masjid/features/notifications/data/device_token_repository.dart';
import 'package:forgex_masjid/features/notifications/domain/push_messaging.dart';
import 'package:forgex_masjid/features/notifications/domain/push_route.dart';

import '../support/fakes.dart';

Dio _dio(QueueAdapter adapter) => createApiDio(
  baseUrl: 'https://api.test/api/v1',
  auth: FakeAuthRepository(),
  onSessionExpired: () {},
  adapter: adapter,
);

void main() {
  test('parses mosque announcements and a single announcement with its mosque', () async {
    final adapter = QueueAdapter([
      (
        200,
        {
          'data': [
            {
              'id': announcementId,
              'title': 'درس',
              'body': 'نص',
              'publish_at': '2027-02-10T18:00:00+00:00',
              'expires_at': null,
            },
          ],
          'meta': {'current_page': 1, 'last_page': 1, 'per_page': 20, 'total': 1},
          'links': <String, Object>{},
        },
      ),
      (
        200,
        {
          'data': {
            'id': announcementId,
            'mosque': {'id': 'm1', 'slug': 'al-noor', 'name': 'مسجد النور'},
            'title': 'درس',
            'body': 'نص',
            'publish_at': '2027-02-10T18:00:00+00:00',
            'expires_at': '2027-02-11T18:00:00+00:00',
          },
        },
      ),
    ]);
    final repository = HttpAnnouncementRepository(_dio(adapter));

    final page = await repository.forMosque('al-noor');
    final one = await repository.byId(announcementId);

    expect(adapter.requests.first.uri.path, '/api/v1/mosques/al-noor/announcements');
    expect(page.items.single.publishAt, DateTime.utc(2027, 2, 10, 18));
    expect(one.mosque?.slug, 'al-noor');
    expect(one.expiresAt, DateTime.utc(2027, 2, 11, 18));
  });

  test('device tokens are registered and unregistered through the API', () async {
    final adapter = QueueAdapter([
      (
        201,
        {
          'data': {'id': 'reg-1', 'platform': 'android', 'last_seen_at': '2027-02-10T18:00:00+00:00'},
        },
      ),
      (204, null),
    ]);
    final repository = HttpDeviceTokenRepository(_dio(adapter));

    expect(await repository.register(token: 'abc', platform: 'android'), 'reg-1');
    await repository.unregister('reg-1');

    expect(adapter.requests[0].method, 'POST');
    expect(adapter.requests[0].data, {'token': 'abc', 'platform': 'android'});
    expect(adapter.requests[1].method, 'DELETE');
    expect(adapter.requests[1].uri.path, '/api/v1/device-tokens/reg-1');
  });

  test('notification data maps only well-formed ids to routes', () {
    expect(
      routeForPushData({'type': 'announcement', 'announcement_id': announcementId}),
      '/announcements/$announcementId',
    );
    expect(
      routeForPushData({'type': 'announcement', 'announcement_id': '../admin', 'mosque_slug': 'al-noor'}),
      '/mosques/al-noor',
    );
    expect(routeForPushData({'mosque_slug': 'Al Noor'}), isNull);
    expect(routeForPushData({}), isNull);
  });

  group('push registration', () {
    test('registers after permission and skips an unchanged token', () async {
      final messaging = FakePushMessaging();
      final tokens = FakeDeviceTokenRepository();
      final registration = PushRegistration(messaging, tokens);

      await registration.onSignedIn();
      await registration.onTokenRefreshed('device-token-1');
      await registration.onTokenRefreshed('device-token-2');

      expect(tokens.calls, ['register device-token-1 android', 'register device-token-2 android']);
      expect(registration.registrationId, 'registration-2');
    });

    test('does nothing without permission or push configuration', () async {
      final tokens = FakeDeviceTokenRepository();

      await PushRegistration(FakePushMessaging(permission: false), tokens).onSignedIn();
      await PushRegistration(const DisabledPushMessaging(), tokens).onSignedIn();

      expect(tokens.calls, isEmpty);
    });

    test('unregisters once and never throws', () async {
      final tokens = FakeDeviceTokenRepository();
      final registration = PushRegistration(FakePushMessaging(), tokens);
      await registration.onSignedIn();

      await registration.unregister();
      await registration.unregister();
      expect(tokens.calls, ['register device-token-1 android', 'unregister registration-1']);

      tokens.fail = true;
      await registration.onSignedIn();
      await registration.unregister();
      expect(registration.registrationId, isNull);
    });
  });
}
