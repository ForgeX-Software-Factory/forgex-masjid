import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/widgets/state_views.dart';
import '../../../l10n/app_localizations.dart';
import 'mosque_providers.dart';
import 'mosque_tile.dart';

class MosqueDirectoryScreen extends ConsumerStatefulWidget {
  const MosqueDirectoryScreen({super.key});

  @override
  ConsumerState<MosqueDirectoryScreen> createState() => _MosqueDirectoryScreenState();
}

class _MosqueDirectoryScreenState extends ConsumerState<MosqueDirectoryScreen> {
  final _search = TextEditingController();

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final state = ref.watch(mosqueDirectoryProvider);
    final controller = ref.read(mosqueDirectoryProvider.notifier);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.tabMosques)),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(12),
            // A full-height text field: the whole 48dp+ box is the tap target
            // and the hint doubles as the accessible label.
            child: TextField(
              controller: _search,
              decoration: InputDecoration(labelText: l10n.searchHint, prefixIcon: const Icon(Icons.search)),
              textInputAction: TextInputAction.search,
              onSubmitted: controller.search,
            ),
          ),
          Expanded(child: _body(context, l10n, state, controller)),
        ],
      ),
    );
  }

  Widget _body(
    BuildContext context,
    AppLocalizations l10n,
    DirectoryState state,
    MosqueDirectoryController controller,
  ) {
    if (state.isInitialLoad) return const LoadingView();
    if (state.items.isEmpty && state.error != null) return ErrorView(error: state.error!, onRetry: controller.retry);
    if (state.items.isEmpty) return EmptyView(message: l10n.noMosques);

    return RefreshIndicator(
      onRefresh: () => controller.search(state.query),
      child: ListView.builder(
        itemCount: state.items.length + 1,
        itemBuilder: (context, index) {
          if (index < state.items.length) return MosqueTile(mosque: state.items[index]);
          if (state.loading) return const LoadingView();
          if (state.error != null) return ErrorView(error: state.error!, onRetry: controller.retry);
          if (!state.hasMore) return const SizedBox(height: 24);
          return Padding(
            padding: const EdgeInsets.all(16),
            child: Center(
              child: OutlinedButton(onPressed: controller.loadMore, child: Text(l10n.loadMore)),
            ),
          );
        },
      ),
    );
  }
}
