/// Public build-time configuration passed with `--dart-define`.
///
/// Only public values belong here: the Supabase URL and publishable key and
/// the API base URL. Never pass service-role keys or other secrets.
class AppConfig {
  const AppConfig({required this.supabaseUrl, required this.supabasePublishableKey, required this.apiBaseUrl});

  factory AppConfig.fromEnvironment() => const AppConfig(
    supabaseUrl: String.fromEnvironment('SUPABASE_URL'),
    supabasePublishableKey: String.fromEnvironment('SUPABASE_PUBLISHABLE_KEY'),
    apiBaseUrl: String.fromEnvironment('API_BASE_URL'),
  );

  final String supabaseUrl;
  final String supabasePublishableKey;
  final String apiBaseUrl;

  List<String> get missing => [
    if (supabaseUrl.isEmpty) 'SUPABASE_URL',
    if (supabasePublishableKey.isEmpty) 'SUPABASE_PUBLISHABLE_KEY',
    if (apiBaseUrl.isEmpty) 'API_BASE_URL',
  ];
}
