import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:forgex_masjid/core/auth/auth_repository.dart';
import 'package:forgex_masjid/core/network/api_exception.dart';
import 'package:forgex_masjid/features/announcements/data/announcement_repository.dart';
import 'package:forgex_masjid/features/announcements/domain/announcement.dart';
import 'package:forgex_masjid/features/competitions/data/competition_repository.dart';
import 'package:forgex_masjid/features/competitions/domain/competition.dart';
import 'package:forgex_masjid/features/mosques/data/mosque_repository.dart';
import 'package:forgex_masjid/features/mosques/domain/mosque.dart';
import 'package:forgex_masjid/features/notifications/data/device_token_repository.dart';
import 'package:forgex_masjid/features/notifications/domain/push_messaging.dart';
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

const competitionId = '11111111-2222-4333-8444-555555555555';
const attemptId = '66666666-7777-4888-8999-000000000000';

Competition testCompetition({
  CompetitionStatus status = CompetitionStatus.open,
  bool resultsAvailable = false,
  List<AttemptQuestion> review = const [],
}) {
  final now = DateTime.utc(2027, 2, 10, 18, 30);
  return Competition(
    id: competitionId,
    title: 'مسابقة السيرة',
    description: 'أجب عن الأسئلة',
    mosqueName: 'مسجد 1',
    status: status,
    startsAt: status == CompetitionStatus.scheduled
        ? now.add(const Duration(hours: 2))
        : now.subtract(const Duration(hours: 1)),
    endsAt: now.add(const Duration(hours: 3)),
    maxAttempts: 1,
    questionCount: 2,
    resultsAvailable: resultsAvailable,
    clock: ServerClock(now),
    review: review,
  );
}

const testQuestions = [
  AttemptQuestion(
    id: 'q1',
    text: 'في أي عام كانت الهجرة؟',
    points: '2.00',
    options: [
      OptionItem(id: 'o1', text: '610م'),
      OptionItem(id: 'o2', text: '622م'),
    ],
  ),
  AttemptQuestion(
    id: 'q2',
    text: 'الصيام ركن من أركان الإسلام.',
    points: '1.00',
    options: [
      OptionItem(id: 'o3', text: 'صح'),
      OptionItem(id: 'o4', text: 'خطأ'),
    ],
  ),
];

Attempt testAttempt({bool submitted = false, List<AttemptQuestion> questions = testQuestions}) {
  final now = DateTime.utc(2027, 2, 10, 18, 30);
  return Attempt(
    id: attemptId,
    competitionId: competitionId,
    attemptNumber: 1,
    submitted: submitted,
    endsAt: now.add(const Duration(hours: 3)),
    resultsAvailable: false,
    questions: questions,
    clock: ServerClock(now),
  );
}

class FakeCompetitionRepository implements CompetitionRepository {
  FakeCompetitionRepository({
    Competition? competition,
    this.result = const MyResult(resultsAvailable: false, attemptsUsed: 0, maxAttempts: 1, attempts: []),
    this.board = const [],
  }) : competition = competition ?? testCompetition();

  Competition competition;
  MyResult result;
  List<LeaderboardEntry> board;
  Object? startError;
  final List<String> calls = [];
  final List<Map<String, String?>> saved = [];
  Map<String, String?>? submitted;

  @override
  Future<PageResult<Competition>> forMosque(String mosqueSlug, {int page = 1}) async {
    calls.add('forMosque:$mosqueSlug');
    return PageResult(items: [competition], currentPage: 1, lastPage: 1);
  }

  @override
  Future<Competition> byId(String id) async {
    calls.add('byId:$id');
    return competition;
  }

  @override
  Future<List<LeaderboardEntry>> leaderboard(String id) async => board;

  @override
  Future<Attempt> start(String competitionId) async {
    calls.add('start:$competitionId');
    if (startError != null) throw startError!;
    return testAttempt();
  }

  @override
  Future<Attempt> attempt(String attemptId) async => testAttempt();

  @override
  Future<Attempt> saveAnswers(String attemptId, Map<String, String?> selections) async {
    saved.add(selections);
    return testAttempt();
  }

  @override
  Future<Attempt> submit(String attemptId, Map<String, String?> selections) async {
    submitted = selections;
    return testAttempt(submitted: true);
  }

  @override
  Future<MyResult> myResult(String competitionId) async {
    calls.add('myResult');
    return result;
  }
}

const announcementId = '7c9e6679-7425-40de-944b-e07fc1f90ae7';

Announcement testAnnouncement({
  String id = announcementId,
  String title = 'درس بعد العشاء',
  AnnouncementMosque? mosque,
}) => Announcement(
  id: id,
  title: title,
  body: 'يقام درس في التفسير بعد صلاة العشاء.',
  publishAt: DateTime.utc(2027, 2, 10, 18),
  mosque: mosque,
);

class FakeAnnouncementRepository implements AnnouncementRepository {
  FakeAnnouncementRepository({List<Announcement>? announcements})
    : announcements = announcements ?? [testAnnouncement()];

  final List<Announcement> announcements;
  Object? byIdError;

  @override
  Future<PageResult<Announcement>> forMosque(String mosqueSlug, {int page = 1}) async =>
      PageResult(items: announcements, currentPage: 1, lastPage: 1);

  @override
  Future<Announcement> byId(String id) async {
    if (byIdError != null) throw byIdError!;
    return testAnnouncement(
      id: id,
      mosque: const AnnouncementMosque(id: 'm1', slug: 'mosque-1', name: 'مسجد 1'),
    );
  }
}

class FakePushMessaging implements PushMessaging {
  FakePushMessaging({this.permission = true, this.token = 'device-token-1', this.launchData});

  bool permission;
  String? token;
  Map<String, dynamic>? launchData;
  int permissionRequests = 0;
  final refreshes = StreamController<String>.broadcast();
  final opened = StreamController<Map<String, dynamic>>.broadcast();
  final foreground = StreamController<ForegroundPush>.broadcast();

  @override
  bool get isAvailable => true;

  @override
  String get platform => 'android';

  @override
  Future<bool> requestPermission() async {
    permissionRequests++;
    return permission;
  }

  @override
  Future<String?> getToken() async => token;

  @override
  Stream<String> get onTokenRefresh => refreshes.stream;

  @override
  Stream<Map<String, dynamic>> get onOpened => opened.stream;

  @override
  Future<Map<String, dynamic>?> initialMessage() async => launchData;

  @override
  Stream<ForegroundPush> get onForeground => foreground.stream;
}

class FakeDeviceTokenRepository implements DeviceTokenRepository {
  final List<String> calls = [];
  bool fail = false;

  @override
  Future<String> register({required String token, required String platform}) async {
    calls.add('register $token $platform');
    if (fail) throw const ApiException(0, 'NETWORK_ERROR', 'offline');
    return 'registration-${calls.length}';
  }

  @override
  Future<void> unregister(String registrationId) async {
    calls.add('unregister $registrationId');
    if (fail) throw const ApiException(0, 'NETWORK_ERROR', 'offline');
  }
}
