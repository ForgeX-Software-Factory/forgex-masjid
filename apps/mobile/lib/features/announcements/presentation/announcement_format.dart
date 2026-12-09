import 'package:flutter/material.dart';

/// Date and time in the device's local time, with Arabic month names.
String formatAnnouncementTime(BuildContext context, DateTime time) {
  final local = time.toLocal();
  final material = MaterialLocalizations.of(context);
  return '${material.formatMediumDate(local)} · ${material.formatTimeOfDay(TimeOfDay.fromDateTime(local))}';
}
