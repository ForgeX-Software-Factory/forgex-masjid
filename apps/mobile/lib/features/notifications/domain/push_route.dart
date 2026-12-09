final _uuidPattern = RegExp(r'^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$');
final _slugPattern = RegExp(r'^[a-z0-9]+(?:-[a-z0-9]+)*$');

/// The in-app location a tapped notification opens, or null to stay put.
///
/// Notification data comes from outside the app, so only well-formed ids are
/// turned into routes; the screens still load everything from the API.
String? routeForPushData(Map<String, dynamic> data) {
  final type = data['type'];
  final announcementId = data['announcement_id'];
  final slug = data['mosque_slug'];

  if (type == 'announcement' && announcementId is String && _uuidPattern.hasMatch(announcementId)) {
    return '/announcements/$announcementId';
  }
  if (slug is String && _slugPattern.hasMatch(slug)) {
    return '/mosques/$slug';
  }
  return null;
}
