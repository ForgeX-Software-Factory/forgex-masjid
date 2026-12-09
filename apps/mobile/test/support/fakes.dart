import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:forgex_masjid/core/auth/auth_repository.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';
import 'package:forgex_masjid/features/mosques/data/mosque_repository.dart';
import 'package:forgex_masjid/features/mosques/domain/mosque.dart';
import 'package:forgex_masjid/features/profile/data/profile_repository.dart';
import 'package:forgex_masjid/features/ramadan/data/ramadan_repository.dart';
import 'package:forgex_masjid/features/ramadan/domain/khatmah.dart';

class FakeAuthRepository implements AuthRepository {
  FakeAuthRepository({String? userId, this.token = 'token-1', this.refreshedToken = 'token-2'})
    : _signedInUser = userId;

  final _controller = StreamController<String?>.broadcast();
  String? _signedInUser;
  String? token;
  String? refreshedToken;
  int refreshCalls = 0;
  int signOutCalls = 0;
  bool failSignIn = false;

  @override
  Stream<String?> authStateChanges() async* {
    yield _signedInUser;
    yield* _controller.stream;
  }

  @override
  String? get currentUserId => _signedInUser;

  @override
  Future<String?> accessToken() async => token;

  @override
  Future<String?> refreshAccessToken() async {
    refreshCalls++;
    return refreshedToken;
  }

  @override
  Future<void> signIn({required String email, required String password}) async {
    if (failSignIn) throw const AuthFailure();
    _signedInUser = 'user-1';
    _controller.add(_signedInUser);
  }

  @override
  Future<bool> signUp({required String email, required String password}) async => true;

  @override
  Future<void> signOut() async {
    signOutCalls++;
    _signedInUser = null;
    _controller.add(null);
  }
}

Mosque testMosque(String id, {String? name, String? city}) => Mosque(
  id: id,
  slug: 'mosque-$id',
  name: name ?? 'مسجد $id',
  countryCode: 'SA',
  timezone: 'Asia/Riyadh',
  city: city ?? 'الرياض',
);

class FakeMosqueRepository implements MosqueRepository {
  FakeMosqueRepository({List<Mosque>? mosques, this.pageSize = 20}) : mosques = mosques ?? [];

  final List<Mosque> mosques;
  final int pageSize;
  final Set<String> followedIds = {};
  final List<String> calls = [];
  Object? directoryError;

  @override
  Future<PageResult<Mosque>> directory({String? search, int page = 1}) async {
    calls.add('directory:${search ?? ''}:$page');
    if (directoryError != null) throw directoryError!;
    final matches = mosques.where((m) => search == null || search.isEmpty || m.name.contains(search)).toList();
    final start = (page - 1) * pageSize;
    final lastPage = matches.isEmpty ? 1 : ((matches.length - 1) ~/ pageSize) + 1;
    return PageResult(items: matches.skip(start).take(pageSize).toList(), currentPage: page, lastPage: lastPage);
  }

  @override
  Future<Mosque> bySlug(String slug) async {
    calls.add('bySlug:$slug');
    return mosques.firstWhere(
      (m) => m.slug == slug,
      orElse: () => throw const ApiException(404, 'NOT_FOUND', 'not found'),
    );
  }

  @override
  Future<PageResult<Mosque>> followed({int page = 1}) async {
    calls.add('followed');
    return PageResult(items: mosques.where((m) => followedIds.contains(m.id)).toList(), currentPage: 1, lastPage: 1);
  }

  @override
  Future<void> follow(String mosqueId) async {
    calls.add('follow:$mosqueId');
    followedIds.add(mosqueId);
  }

  @override
  Future<void> unfollow(String mosqueId) async {
    calls.add('unfollow:$mosqueId');
    followedIds.remove(mosqueId);
  }
}

class FakeProfileRepository implements ProfileRepository {
  @override
  Future<UserProfile> me() async =>
      const UserProfile(id: '11111111-1111-4111-8111-111111111111', displayName: 'عبدالله');
}

/// Serves queued JSON responses and records each request.
class QueueAdapter implements HttpClientAdapter {
  QueueAdapter(this.responses);

  final List<(int, Object?)> responses;
  final List<RequestOptions> requests = [];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
    if (responses.isEmpty) throw StateError('No queued response for ${options.uri}');
    final (status, body) = responses.removeAt(0);
    return ResponseBody.fromString(
      body == null ? '' : jsonEncode(body),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

RamadanSeason testSeason(
  String id, {
  String status = 'published',
  int? todayDay,
  String todayDate = '2027-02-09',
  String? label,
}) => RamadanSeason(
  id: id,
  label: label ?? 'رمضان $id',
  startDate: '2027-02-08',
  endDate: '2027-03-09',
  timezone: 'Asia/Riyadh',
  status: status,
  dayCount: 30,
  todayDate: todayDate,
  todayDayNumber: todayDay,
);

class FakeRamadanRepository implements RamadanRepository {
  FakeRamadanRepository({List<RamadanSeason>? seasons, Map<String, Khatmah>? plans})
    : seasonList = seasons ?? [],
      plans = plans ?? {};

  final List<RamadanSeason> seasonList;
  final Map<String, Khatmah> plans;
  final List<String> calls = [];

  @override
  Future<List<RamadanSeason>> seasons(String mosqueSlug) async {
    calls.add('seasons:$mosqueSlug');
    return seasonList;
  }

  @override
  Future<Khatmah> khatmah(String mosqueSlug, String seasonId) async {
    calls.add('khatmah:$mosqueSlug:$seasonId');
    return plans[seasonId] ?? (throw const ApiException(404, 'NOT_FOUND', 'not found'));
  }
}
