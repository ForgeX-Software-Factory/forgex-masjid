import 'package:dio/dio.dart';

import '../../../core/network/api_exception.dart';
import '../../mosques/domain/mosque.dart';
import '../domain/competition.dart';

abstract interface class CompetitionRepository {
  Future<PageResult<Competition>> forMosque(String mosqueSlug, {int page = 1});
  Future<Competition> byId(String id);
  Future<List<LeaderboardEntry>> leaderboard(String id);

  /// Starts a new attempt or resumes the caller's unfinished one.
  Future<Attempt> start(String competitionId);
  Future<Attempt> attempt(String attemptId);

  /// Saves selected option ids only; correctness is decided by the server.
  Future<Attempt> saveAnswers(String attemptId, Map<String, String?> selections);
  Future<Attempt> submit(String attemptId, Map<String, String?> selections);
  Future<MyResult> myResult(String competitionId);
}

class HttpCompetitionRepository implements CompetitionRepository {
  HttpCompetitionRepository(this._dio);

  final Dio _dio;

  @override
  Future<PageResult<Competition>> forMosque(String mosqueSlug, {int page = 1}) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>(
      'mosques/${Uri.encodeComponent(mosqueSlug)}/competitions',
      queryParameters: {'page': page},
    );
    return PageResult.fromJson(response.data!, Competition.fromJson);
  });

  @override
  Future<Competition> byId(String id) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>('competitions/${Uri.encodeComponent(id)}');
    return Competition.fromJson(response.data!['data'] as Map<String, dynamic>);
  });

  @override
  Future<List<LeaderboardEntry>> leaderboard(String id) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>('competitions/${Uri.encodeComponent(id)}/leaderboard');
    return (response.data!['data'] as List).cast<Map<String, dynamic>>().map(LeaderboardEntry.fromJson).toList();
  });

  @override
  Future<Attempt> start(String competitionId) => guardApi(() async {
    final response = await _dio.post<Map<String, dynamic>>(
      'competitions/${Uri.encodeComponent(competitionId)}/attempts',
    );
    return _attempt(response);
  });

  @override
  Future<Attempt> attempt(String attemptId) => guardApi(() async {
    return _attempt(await _dio.get<Map<String, dynamic>>('attempts/${Uri.encodeComponent(attemptId)}'));
  });

  @override
  Future<Attempt> saveAnswers(String attemptId, Map<String, String?> selections) => guardApi(() async {
    final response = await _dio.put<Map<String, dynamic>>(
      'attempts/${Uri.encodeComponent(attemptId)}/answers',
      data: {'answers': _answers(selections)},
    );
    return _attempt(response);
  });

  @override
  Future<Attempt> submit(String attemptId, Map<String, String?> selections) => guardApi(() async {
    final response = await _dio.post<Map<String, dynamic>>(
      'attempts/${Uri.encodeComponent(attemptId)}/submit',
      data: {'answers': _answers(selections)},
    );
    return _attempt(response);
  });

  @override
  Future<MyResult> myResult(String competitionId) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>(
      'competitions/${Uri.encodeComponent(competitionId)}/my-result',
    );
    return MyResult.fromJson(response.data!['data'] as Map<String, dynamic>);
  });

  Attempt _attempt(Response<Map<String, dynamic>> response) =>
      Attempt.fromJson(response.data!['data'] as Map<String, dynamic>);

  List<Map<String, String?>> _answers(Map<String, String?> selections) => [
    for (final entry in selections.entries) {'question_id': entry.key, 'selected_option_id': entry.value},
  ];
}
