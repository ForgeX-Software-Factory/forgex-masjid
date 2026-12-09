import 'package:dio/dio.dart';

import '../../../core/network/api_exception.dart';
import '../domain/khatmah.dart';

abstract interface class RamadanRepository {
  /// Published and archived seasons of a public mosque, newest first.
  Future<List<RamadanSeason>> seasons(String mosqueSlug);

  /// The published khatmah of a season. Throws a 404 [ApiException] when none is published.
  Future<Khatmah> khatmah(String mosqueSlug, String seasonId);
}

class HttpRamadanRepository implements RamadanRepository {
  HttpRamadanRepository(this._dio);

  final Dio _dio;

  @override
  Future<List<RamadanSeason>> seasons(String mosqueSlug) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>('mosques/${Uri.encodeComponent(mosqueSlug)}/ramadan-seasons');
    return (response.data!['data'] as List).cast<Map<String, dynamic>>().map(RamadanSeason.fromJson).toList();
  });

  @override
  Future<Khatmah> khatmah(String mosqueSlug, String seasonId) => guardApi(() async {
    final response = await _dio.get<Map<String, dynamic>>(
      'mosques/${Uri.encodeComponent(mosqueSlug)}/ramadan-seasons/${Uri.encodeComponent(seasonId)}/khatmah',
    );
    return Khatmah.fromJson(response.data!['data'] as Map<String, dynamic>);
  });
}
