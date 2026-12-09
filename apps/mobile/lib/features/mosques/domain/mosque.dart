/// Public mosque profile as returned by the API. Contains no staff data.
class Mosque {
  const Mosque({
    required this.id,
    required this.slug,
    required this.name,
    required this.countryCode,
    required this.timezone,
    this.description,
    this.addressText,
    this.city,
    this.latitude,
    this.longitude,
    this.publicPhone,
    this.shareUrl,
  });

  factory Mosque.fromJson(Map<String, dynamic> json) => Mosque(
    id: json['id'] as String,
    slug: json['slug'] as String,
    name: json['name'] as String,
    description: json['description'] as String?,
    addressText: json['address_text'] as String?,
    city: json['city'] as String?,
    countryCode: json['country_code'] as String? ?? 'SA',
    latitude: (json['latitude'] as num?)?.toDouble(),
    longitude: (json['longitude'] as num?)?.toDouble(),
    timezone: json['timezone'] as String? ?? 'Asia/Riyadh',
    publicPhone: json['public_phone'] as String?,
    shareUrl: json['share_url'] as String?,
  );

  final String id;
  final String slug;
  final String name;
  final String? description;
  final String? addressText;
  final String? city;
  final String countryCode;
  final double? latitude;
  final double? longitude;
  final String timezone;
  final String? publicPhone;
  final String? shareUrl;
}

class PageResult<T> {
  const PageResult({required this.items, required this.currentPage, required this.lastPage});

  final List<T> items;
  final int currentPage;
  final int lastPage;

  bool get hasMore => currentPage < lastPage;

  static PageResult<T> fromJson<T>(Map<String, dynamic> json, T Function(Map<String, dynamic>) item) {
    final meta = json['meta'] as Map<String, dynamic>;
    return PageResult(
      items: (json['data'] as List).cast<Map<String, dynamic>>().map(item).toList(),
      currentPage: meta['current_page'] as int,
      lastPage: meta['last_page'] as int,
    );
  }
}
