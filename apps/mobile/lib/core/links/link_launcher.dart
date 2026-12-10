import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

/// Opens [uri] outside the app; returns false when nothing could open it.
typedef LinkLauncher = Future<bool> Function(Uri uri);

/// Opens links in the external browser. Overridden in tests.
final linkLauncherProvider = Provider<LinkLauncher>(
  (ref) => (uri) async {
    try {
      return await launchUrl(uri, mode: LaunchMode.externalApplication);
    } on Exception {
      return false;
    }
  },
);
