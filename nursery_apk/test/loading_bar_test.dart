import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:nursery_apk/widgets/ref_widgets.dart';

void main() {
  testWidgets('an idle loading bar schedules no frames (keeps scrolling smooth)', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: Scaffold(body: RefLoadingBar(loading: false))));
    await tester.pump(const Duration(seconds: 1));

    expect(tester.binding.hasScheduledFrame, isFalse);
    expect(find.byType(LinearProgressIndicator), findsNothing);
  });

  testWidgets('the loading bar animates while loading', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: Scaffold(body: RefLoadingBar(loading: true))));
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.byType(LinearProgressIndicator), findsOneWidget);
    expect(tester.binding.hasScheduledFrame, isTrue);
  });
}
