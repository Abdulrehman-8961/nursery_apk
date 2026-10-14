import 'package:flutter/foundation.dart';

import '../core/api/api_exception.dart';
import '../core/api/paginated.dart';

typedef PageLoader<T> = Future<Paginated<T>> Function(int page);

/// State for any paginated list: first load, pull-to-refresh, infinite scroll, errors.
class PagedListController<T> extends ChangeNotifier {
  PagedListController(this._loader);

  PageLoader<T> _loader;

  final List<T> items = [];
  bool isLoading = false;
  bool isLoadingMore = false;
  ApiException? error;
  int _page = 0;
  int _generation = 0;
  bool _hasMore = true;
  int total = 0;

  bool get hasMore => _hasMore;
  bool get isEmpty => items.isEmpty && !isLoading && error == null;

  /// Swap the loader (e.g. new filters) and reload.
  Future<void> reset(PageLoader<T> loader) {
    _loader = loader;
    return refresh();
  }

  /// When the latest (full or silent) refresh started.
  DateTime lastRefreshAt = DateTime.fromMillisecondsSinceEpoch(0);

  Future<void> refresh() async {
    final gen = ++_generation;
    lastRefreshAt = DateTime.now();
    _page = 0;
    _hasMore = true;
    error = null;
    isLoading = true;
    notifyListeners();
    try {
      final first = await _loader(1);
      if (gen != _generation) return;
      items
        ..clear()
        ..addAll(first.items);
      _page = 1;
      _hasMore = first.hasMore;
      total = first.total;
    } on ApiException catch (e) {
      if (gen == _generation) error = e;
    } finally {
      if (gen == _generation) {
        isLoading = false;
        notifyListeners();
      }
    }
  }

  /// Background refresh: re-fetches the pages already shown (up to 4) and swaps
  /// them in at once, so the list doesn't flash or lose its scroll position.
  /// On failure the current items stay.
  Future<void> refreshSilently() async {
    if (isLoading || isLoadingMore) return;
    final gen = ++_generation;
    final pages = _page.clamp(1, 4);
    final fresh = <T>[];
    Paginated<T>? last;
    for (var p = 1; p <= pages; p++) {
      last = await _loader(p);
      if (gen != _generation) return;
      fresh.addAll(last.items);
      if (!last.hasMore) break;
    }
    items
      ..clear()
      ..addAll(fresh);
    _page = last!.currentPage;
    _hasMore = last.hasMore;
    total = last.total;
    error = null;
    notifyListeners();
  }

  Future<void> loadMore() async {
    if (isLoading || isLoadingMore || !_hasMore || error != null) return;
    final gen = _generation;
    isLoadingMore = true;
    notifyListeners();
    try {
      final next = await _loader(_page + 1);
      if (gen != _generation) return;
      items.addAll(next.items);
      _page = next.currentPage;
      _hasMore = next.hasMore;
    } on ApiException catch (e) {
      error = e;
    } finally {
      isLoadingMore = false;
      notifyListeners();
    }
  }

  bool _disposed = false;

  @override
  void notifyListeners() {
    if (!_disposed) super.notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }

  void removeWhere(bool Function(T) test) {
    items.removeWhere(test);
    notifyListeners();
  }
}
