import 'package:flutter/material.dart';

import '../core/api/api_exception.dart';
import '../core/sync/live_refresh.dart';
import 'feedback.dart';
import 'state_views.dart';

/// Loads one value and renders it, with loading/error states and pull-to-refresh.
/// It stays live: the value reloads quietly after changes (see [LiveRefresh]).
/// [builder] must return a scrollable widget (ListView etc.).
class AsyncView<T> extends StatefulWidget {
  const AsyncView({super.key, required this.load, required this.builder});

  final Future<T> Function() load;
  final Widget Function(BuildContext context, T data, Future<void> Function() reload) builder;

  @override
  State<AsyncView<T>> createState() => AsyncViewState<T>();
}

class AsyncViewState<T> extends State<AsyncView<T>> with LiveRefresh<AsyncView<T>> {
  T? _data;
  Object? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    reload();
  }

  @override
  Future<void> liveReload() => _fetch(silent: true);

  Future<void> reload() => _fetch(silent: false);

  Future<void> _fetch({required bool silent}) async {
    markLoading();
    if (!silent) {
      setState(() {
        _loading = _data == null;
        _error = null;
      });
    }
    try {
      final data = await widget.load();
      if (!mounted) return;
      setState(() {
        _data = data;
        _error = null;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      // A quiet refresh that fails keeps showing the last good data.
      if (silent && _data != null) return;
      reportBlocked(context, e);
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const LoadingView();
    if (_data == null) {
      return RefreshIndicator(
        onRefresh: reload,
        child: ErrorView(error: _error ?? 'No data', onRetry: reload),
      );
    }
    return RefreshIndicator(onRefresh: reload, child: widget.builder(context, _data as T, reload));
  }
}
