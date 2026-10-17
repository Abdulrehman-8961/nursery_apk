// On-device scroll benchmark for the dashboard (run in profile mode, see test_driver/perf_driver.dart).
//
//   adb reverse tcp:8077 tcp:8077
//   flutter drive --profile --driver=test_driver/perf_driver.dart --target=integration_test/scroll_perf_test.dart \
//     --dart-define=API_BASE_URL=http://127.0.0.1:8077/api/v1 --dart-define=PERF_TOKEN=<sanctum token of a test account>
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:nursery_apk/main.dart' as app;

const _token = String.fromEnvironment('PERF_TOKEN');

Future<void> _waitFor(WidgetTester tester, Finder finder, {Duration timeout = const Duration(seconds: 40)}) async {
  final end = DateTime.now().add(timeout);
  while (finder.evaluate().isEmpty) {
    if (DateTime.now().isAfter(end)) throw TestFailure('Timed out waiting for $finder');
    await tester.pump(const Duration(milliseconds: 200));
  }
}

/// Scrolls the dashboard to the bottom and back with realistic flings.
Future<void> _flingThrough(WidgetTester tester) async {
  final list = find.byType(Scrollable).first;
  for (var i = 0; i < 6; i++) {
    await tester.fling(list, const Offset(0, -700), 2600);
    await tester.pumpAndSettle();
  }
  for (var i = 0; i < 6; i++) {
    await tester.fling(list, const Offset(0, 700), 2600);
    await tester.pumpAndSettle();
  }
}

void main() {
  final binding = IntegrationTestWidgetsFlutterBinding.ensureInitialized();
  binding.framePolicy = LiveTestWidgetsFlutterBindingFramePolicy.fullyLive;

  testWidgets('dashboard scrolling', (tester) async {
    expect(_token, isNotEmpty, reason: 'pass --dart-define=PERF_TOKEN=...');
    await const FlutterSecureStorage().write(key: 'auth_token', value: _token);

    app.main();
    await _waitFor(tester, find.textContaining('Children Today'));
    // Let the avatars download and decode before measuring.
    await tester.pump(const Duration(seconds: 6));

    await binding.watchPerformance(() => _flingThrough(tester), reportKey: 'dashboard_first_rows');

    final showAll = find.textContaining('Show all');
    await tester.scrollUntilVisible(showAll, 400, scrollable: find.byType(Scrollable).first);
    await tester.tap(showAll);
    await tester.pump(const Duration(seconds: 6));
    await tester.scrollUntilVisible(find.textContaining('Children Today'), -600, scrollable: find.byType(Scrollable).first);
    await tester.pumpAndSettle();

    await binding.watchPerformance(() => _flingThrough(tester), reportKey: 'dashboard_all_children');
  });
}
