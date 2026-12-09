import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../features/announcements/presentation/announcement_screen.dart';
import '../features/announcements/presentation/announcements_list_screen.dart';
import '../features/auth/presentation/sign_in_screen.dart';
import '../features/competitions/presentation/attempt_screen.dart';
import '../features/competitions/presentation/competition_screen.dart';
import '../features/competitions/presentation/competitions_list_screen.dart';
import '../features/follows/presentation/followed_mosques_screen.dart';
import '../features/mosques/presentation/mosque_detail_screen.dart';
import '../features/mosques/presentation/mosque_directory_screen.dart';
import '../features/profile/presentation/profile_screen.dart';
import '../features/ramadan/presentation/khatmah_screen.dart';
import '../l10n/app_localizations.dart';

final _slugPattern = RegExp(r'^[a-z0-9]+(?:-[a-z0-9]+)*$');
final _uuidPattern = RegExp(r'^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$');

/// Ids from links must be UUIDs; anything else goes back to the directory.
String? _requireUuid(GoRouterState state, String name) =>
    _uuidPattern.hasMatch(state.pathParameters[name] ?? '') ? null : '/mosques';

GoRouter buildRouter({String initialLocation = '/mosques'}) => GoRouter(
  initialLocation: initialLocation,
  routes: [
    GoRoute(path: '/', redirect: (_, _) => '/mosques'),
    StatefulShellRoute.indexedStack(
      builder: (context, state, shell) => _HomeShell(shell: shell),
      branches: [
        StatefulShellBranch(
          routes: [GoRoute(path: '/mosques', builder: (_, _) => const MosqueDirectoryScreen())],
        ),
        StatefulShellBranch(
          routes: [GoRoute(path: '/following', builder: (_, _) => const FollowedMosquesScreen())],
        ),
        StatefulShellBranch(
          routes: [GoRoute(path: '/profile', builder: (_, _) => const ProfileScreen())],
        ),
      ],
    ),
    GoRoute(
      path: '/mosques/:slug',
      // Only well-formed slugs are accepted from links or QR codes.
      redirect: (_, state) => _slugPattern.hasMatch(state.pathParameters['slug'] ?? '') ? null : '/mosques',
      builder: (_, state) => MosqueDetailScreen(slug: state.pathParameters['slug']!),
      routes: [
        GoRoute(
          path: 'khatmah',
          builder: (_, state) => KhatmahScreen(slug: state.pathParameters['slug']!),
        ),
        GoRoute(
          path: 'competitions',
          builder: (_, state) => CompetitionsListScreen(slug: state.pathParameters['slug']!),
        ),
        GoRoute(
          path: 'announcements',
          builder: (_, state) => AnnouncementsListScreen(slug: state.pathParameters['slug']!),
        ),
      ],
    ),
    GoRoute(
      path: '/competitions/:id',
      redirect: (_, state) => _requireUuid(state, 'id'),
      builder: (_, state) => CompetitionScreen(id: state.pathParameters['id']!),
    ),
    // Also opened from notification taps.
    GoRoute(
      path: '/announcements/:id',
      redirect: (_, state) => _requireUuid(state, 'id'),
      builder: (_, state) => AnnouncementScreen(id: state.pathParameters['id']!),
    ),
    GoRoute(
      path: '/attempts/:id',
      redirect: (_, state) => _requireUuid(state, 'id'),
      builder: (_, state) => AttemptScreen(attemptId: state.pathParameters['id']!),
    ),
    // Public share links (QR codes) use /m/{slug}.
    GoRoute(path: '/m/:slug', redirect: (_, state) => '/mosques/${state.pathParameters['slug']}'),
    GoRoute(path: '/sign-in', builder: (_, _) => const SignInScreen()),
  ],
);

class _HomeShell extends StatelessWidget {
  const _HomeShell({required this.shell});

  final StatefulNavigationShell shell;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      body: shell,
      bottomNavigationBar: NavigationBar(
        selectedIndex: shell.currentIndex,
        onDestinationSelected: (index) => shell.goBranch(index, initialLocation: index == shell.currentIndex),
        destinations: [
          NavigationDestination(
            icon: const Icon(Icons.mosque_outlined),
            selectedIcon: const Icon(Icons.mosque),
            label: l10n.tabMosques,
          ),
          NavigationDestination(
            icon: const Icon(Icons.favorite_border),
            selectedIcon: const Icon(Icons.favorite),
            label: l10n.tabFollowing,
          ),
          NavigationDestination(
            icon: const Icon(Icons.person_outline),
            selectedIcon: const Icon(Icons.person),
            label: l10n.tabProfile,
          ),
        ],
      ),
    );
  }
}
