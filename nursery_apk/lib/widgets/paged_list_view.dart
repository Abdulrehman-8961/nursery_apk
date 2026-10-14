import 'package:flutter/material.dart';

import '../core/sync/live_refresh.dart';
import '../providers/paged_list_controller.dart';
import 'state_views.dart';

/// List bound to a [PagedListController]: loading, error, empty,
/// pull-to-refresh and loading the next page near the bottom.
class PagedListView<T> extends StatefulWidget {
  const PagedListView({
    super.key,
    required this.controller,
    required this.itemBuilder,
    this.emptyMessage = 'Nothing here yet',
    this.emptyIcon = Icons.inbox_outlined,
    this.header,
    this.padding = const EdgeInsets.fromLTRB(16, 8, 16, 96),
    this.separator = 8,
  });

  final PagedListController<T> controller;
  final Widget Function(BuildContext context, T item) itemBuilder;
  final String emptyMessage;
  final IconData emptyIcon;
  final Widget? header;
  final EdgeInsets padding;
  final double separator;

  @override
  State<PagedListView<T>> createState() => _PagedListViewState<T>();
}

class _PagedListViewState<T> extends State<PagedListView<T>> with LiveRefresh<PagedListView<T>> {
  final _scroll = ScrollController();

  @override
  Future<void> liveReload() => widget.controller.refreshSilently();

  @override
  DateTime get lastLoadStartedAt {
    final own = super.lastLoadStartedAt;
    final list = widget.controller.lastRefreshAt;
    return list.isAfter(own) ? list : own;
  }

  @override
  void initState() {
    super.initState();
    _scroll.addListener(() {
      if (_scroll.position.pixels > _scroll.position.maxScrollExtent - 300) {
        widget.controller.loadMore();
      }
    });
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.controller,
      builder: (context, _) {
        final c = widget.controller;
        if (c.isLoading && c.items.isEmpty) return const LoadingView();

        Widget body;
        if (c.error != null && c.items.isEmpty) {
          body = ErrorView(error: c.error!, onRetry: c.refresh);
        } else if (c.items.isEmpty) {
          body = EmptyView(message: widget.emptyMessage, icon: widget.emptyIcon);
        } else {
          final hasHeader = widget.header != null;
          final footer = c.isLoadingMore || (c.error != null) || c.hasMore;
          final count = c.items.length + (hasHeader ? 1 : 0) + (footer ? 1 : 0);
          body = ListView.separated(
            controller: _scroll,
            physics: const AlwaysScrollableScrollPhysics(),
            padding: widget.padding,
            itemCount: count,
            separatorBuilder: (_, _) => SizedBox(height: widget.separator),
            itemBuilder: (context, index) {
              if (hasHeader && index == 0) return widget.header!;
              final i = index - (hasHeader ? 1 : 0);
              if (i < c.items.length) return widget.itemBuilder(context, c.items[i]);
              if (c.error != null) {
                return TextButton.icon(onPressed: c.loadMore, icon: const Icon(Icons.refresh), label: const Text('Load more'));
              }
              return const Padding(
                padding: EdgeInsets.all(16),
                child: Center(child: SizedBox(width: 24, height: 24, child: CircularProgressIndicator(strokeWidth: 2))),
              );
            },
          );
        }

        return RefreshIndicator(onRefresh: c.refresh, child: body);
      },
    );
  }
}
