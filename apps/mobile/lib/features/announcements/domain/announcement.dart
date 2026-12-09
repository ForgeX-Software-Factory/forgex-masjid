/// A published announcement inside its publication window.
class Announcement {
  const Announcement({
    required this.id,
    required this.title,
    required this.body,
    this.publishAt,
    this.expiresAt,
    this.mosque,
  });

  factory Announcement.fromJson(Map<String, dynamic> json) {
    final mosque = json['mosque'] as Map<String, dynamic>?;
    return Announcement(
      id: json['id'] as String,
      title: json['title'] as String,
      body: json['body'] as String,
      publishAt: _time(json['publish_at']),
      expiresAt: _time(json['expires_at']),
      mosque: mosque == null ? null : AnnouncementMosque.fromJson(mosque),
    );
  }

  final String id;
  final String title;
  final String body;
  final DateTime? publishAt;
  final DateTime? expiresAt;

  /// Present on the single-announcement endpoint (notification deep links).
  final AnnouncementMosque? mosque;

  static DateTime? _time(Object? value) => value is String ? DateTime.parse(value) : null;
}

class AnnouncementMosque {
  const AnnouncementMosque({required this.id, required this.slug, required this.name});

  factory AnnouncementMosque.fromJson(Map<String, dynamic> json) =>
      AnnouncementMosque(id: json['id'] as String, slug: json['slug'] as String, name: json['name'] as String);

  final String id;
  final String slug;
  final String name;
}
