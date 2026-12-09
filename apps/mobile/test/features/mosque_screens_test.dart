import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:forgex_masjid/app/app.dart';
import 'package:forgex_masjid/app/app_config.dart';
import 'package:forgex_masjid/app/providers.dart';
import 'package:forgex_masjid/app/router.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';

import '../support/fakes.dart';

Future<void> pumpApp(
  WidgetTester tester, {
  required FakeMosqueRepository mosques,
  FakeAuthRepository? auth,
  String location = '/mosques',
}) async {
  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: [
        appConfigProvider.overrideWithValue(
          const AppConfig(supabaseUrl: 'x', supabasePublishableKey: 'x', apiBaseUrl: 'https://api.test/api/v1'),
        ),
        authRepositoryProvider.overrideWithValue(auth ?? FakeAuthRepository()),
        mosqueRepositoryProvider.overrideWithValue(mosques),
        profileRepositoryProvider.overrideWithValue(FakeProfileRepository()),
      ],
      child: ForgeXMasjidApp(router: buildRouter(initialLocation: location)),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('directory is right-to-left and lists public mosques', (tester) async {
    await pumpApp(
      tester,
      mosques: FakeMosqueRepository(mosques: [testMosque('1', name: 'مسجد النور')]),
    );

    expect(find.text('مسجد النور'), findsOneWidget);
    expect(Directionality.of(tester.element(find.text('مسجد النور'))), TextDirection.rtl);
  });

  testWidgets('search sends the query and shows the empty state', (tester) async {
    final repository = FakeMosqueRepository(mosques: [testMosque('1', name: 'مسجد النور')]);
    await pumpApp(tester, mosques: repository);

    await tester.enterText(find.byType(TextField), 'الرحمة');
    await tester.testTextInput.receiveAction(TextInputAction.search);
    await tester.pumpAndSettle();

    expect(repository.calls.last, 'directory:الرحمة:1');
    expect(find.text('لا توجد مساجد مطابقة.'), findsOneWidget);
  });

  testWidgets('loads more pages on request', (tester) async {
    final repository = FakeMosqueRepository(mosques: [for (var i = 1; i <= 3; i++) testMosque('$i')], pageSize: 2);
    await pumpApp(tester, mosques: repository);

    expect(find.text('مسجد 3'), findsNothing);
    await tester.tap(find.text('عرض المزيد'));
    await tester.pumpAndSettle();

    expect(find.text('مسجد 3'), findsOneWidget);
    expect(find.text('عرض المزيد'), findsNothing);
  });

  testWidgets('shows a network error with a working retry', (tester) async {
    final repository = FakeMosqueRepository(mosques: [testMosque('1')])
      ..directoryError = const ApiException(0, 'NETWORK_ERROR', 'offline');
    await pumpApp(tester, mosques: repository);

    expect(find.textContaining('تعذّر الاتصال بالخادم'), findsOneWidget);

    repository.directoryError = null;
    await tester.tap(find.text('إعادة المحاولة'));
    await tester.pumpAndSettle();

    expect(find.text('مسجد 1'), findsOneWidget);
  });

  testWidgets('signed-in user follows and unfollows from the detail screen', (tester) async {
    final repository = FakeMosqueRepository(mosques: [testMosque('1')]);
    await pumpApp(
      tester,
      mosques: repository,
      auth: FakeAuthRepository(userId: 'user-1'),
      location: '/mosques/mosque-1',
    );

    await tester.tap(find.text('متابعة'));
    await tester.pumpAndSettle();
    expect(repository.followedIds, {'1'});
    expect(find.text('إلغاء المتابعة'), findsOneWidget);

    await tester.tap(find.text('إلغاء المتابعة'));
    await tester.pumpAndSettle();
    expect(repository.followedIds, isEmpty);
    expect(find.text('متابعة'), findsOneWidget);
  });

  testWidgets('signed-out user is sent to sign in instead of following', (tester) async {
    final repository = FakeMosqueRepository(mosques: [testMosque('1')]);
    await pumpApp(tester, mosques: repository, auth: FakeAuthRepository(), location: '/mosques/mosque-1');

    await tester.tap(find.text('سجّل الدخول لمتابعة المساجد.'));
    await tester.pumpAndSettle();

    expect(find.widgetWithText(AppBar, 'تسجيل الدخول'), findsOneWidget);
    expect(repository.calls.where((call) => call.startsWith('follow')), isEmpty);
  });

  testWidgets('unknown mosque shows not found', (tester) async {
    await pumpApp(tester, mosques: FakeMosqueRepository(), location: '/mosques/does-not-exist');
    expect(find.text('المسجد غير موجود أو غير متاح.'), findsOneWidget);
  });

  testWidgets('malformed slugs from links are redirected to the directory', (tester) async {
    await pumpApp(
      tester,
      mosques: FakeMosqueRepository(mosques: [testMosque('1')]),
      location: '/mosques/Bad%20Slug',
    );
    expect(find.text('مسجد 1'), findsOneWidget);
  });

  testWidgets('followed list clears when the user signs out', (tester) async {
    final auth = FakeAuthRepository(userId: 'user-1');
    final repository = FakeMosqueRepository(mosques: [testMosque('1')])..followedIds.add('1');
    await pumpApp(tester, mosques: repository, auth: auth, location: '/following');

    expect(find.text('مسجد 1'), findsOneWidget);

    await auth.signOut();
    await tester.pumpAndSettle();

    expect(find.text('مسجد 1'), findsNothing);
    expect(find.text('سجّل الدخول لمتابعة المساجد.'), findsOneWidget);
  });

  testWidgets('profile shows the shareable account id', (tester) async {
    await pumpApp(
      tester,
      mosques: FakeMosqueRepository(),
      auth: FakeAuthRepository(userId: 'user-1'),
      location: '/profile',
    );

    expect(find.text('عبدالله'), findsOneWidget);
    expect(find.text('11111111-1111-4111-8111-111111111111'), findsOneWidget);
  });
}
