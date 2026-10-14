import 'dart:async';

import 'package:flutter/widgets.dart';
import 'package:provider/provider.dart';

import '../config/app_config.dart';
import 'data_sync.dart';

/// Keeps a screen's data live without pull-to-refresh. The screen reloads quietly:
/// - shortly after any write made in the app ([DataSync]),
/// - when the app comes back to the foreground,
/// - every [AppConfig.liveRefreshInterval] while it is the visible screen, to pick up
///   changes made on the website or other devices.
///
/// Implement [liveReload] (must not show a full-screen loader or replace the data
/// with an error) and call [markLoading] at the start of every load.
mixin LiveRefresh<T extends StatefulWidget> on State<T> {
  DataSync? _sync;
  Timer? _debounce;
  Timer? _poll;
  late final _LifecycleListener _lifecycle = _LifecycleListener(_onResume);
  DateTime _loadStartedAt = DateTime.fromMillisecondsSinceEpoch(0);
  bool _running = false;

  /// Reloads the data in place. Errors should be swallowed when data is already shown.
  Future<void> liveReload();

  /// Narrow this to skip writes that cannot affect the screen.
  bool liveAffectedBy(String path) => true;

  /// Records that a load started, so writes older than it don't trigger another.
  void markLoading() => _loadStartedAt = DateTime.now();

  /// Start of the latest load. Override when loads also start outside this mixin.
  DateTime get lastLoadStartedAt => _loadStartedAt;

  @override
  void initState() {
    super.initState();
    markLoading();
    _sync = context.read<DataSync>()..addListener(_onDataChanged);
    WidgetsBinding.instance.addObserver(_lifecycle);
    _poll = Timer.periodic(AppConfig.liveRefreshInterval, (_) {
      if (_isVisible && _lifecycle.inForeground) _run(force: true);
    });
  }

  @override
  void dispose() {
    _sync?.removeListener(_onDataChanged);
    WidgetsBinding.instance.removeObserver(_lifecycle);
    _debounce?.cancel();
    _poll?.cancel();
    super.dispose();
  }

  /// True when this screen is on top and not in a hidden tab.
  bool get _isVisible {
    if (!mounted) return false;
    final route = ModalRoute.of(context);
    return (route == null || route.isCurrent) && TickerMode.getValuesNotifier(context).value.enabled;
  }

  void _onDataChanged() {
    if (!liveAffectedBy(_sync!.lastPath)) return;
    // Several writes in a row (e.g. a batch) cause a single reload.
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () => _run());
  }

  void _onResume() {
    if (_isVisible) _run(force: true);
  }

  Future<void> _run({bool force = false}) async {
    if (!mounted || _running) return;
    // The screen already reloaded after this write (e.g. right after closing a form).
    if (!force && lastLoadStartedAt.isAfter(_sync!.changedAt)) return;
    _running = true;
    try {
      markLoading();
      await liveReload();
    } catch (_) {
      // Background refresh: keep showing the current data.
    } finally {
      _running = false;
    }
    // A write landed while this reload was in flight: fetch once more.
    if (mounted && _sync!.changedAt.isAfter(lastLoadStartedAt) && liveAffectedBy(_sync!.lastPath)) _run();
  }
}

class _LifecycleListener with WidgetsBindingObserver {
  _LifecycleListener(this.onResume);

  final VoidCallback onResume;
  bool inForeground = true;

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    final wasForeground = inForeground;
    inForeground = state == AppLifecycleState.resumed;
    if (inForeground && !wasForeground) onResume();
  }
}
