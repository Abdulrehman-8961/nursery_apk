import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:nursery_apk/core/sync/data_sync.dart';
import 'package:nursery_apk/core/utils/formatters.dart';
import 'package:nursery_apk/models/log_record.dart';
import 'package:nursery_apk/screens/children/child_dashboard_sheet.dart';
import 'package:nursery_apk/services/nursery_service.dart';

class _NurseryService implements NurseryService {
  int? requestedChild;
  String? requestedDate;

  @override
  Future<List<LogRecord>> childDayLogs(int childId, {String? date}) async {
    requestedChild = childId;
    requestedDate = date;
    return [
      const LogRecord(
        id: 1,
        module: 'solids',
        moduleLabel: 'Meal',
        title: 'Lunch recorded for Ada',
      ),
    ];
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  testWidgets(
    'child panel uses enabled actions and loads today for the selected child',
    (tester) async {
      tester.view.physicalSize = const Size(390, 844);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      final service = _NurseryService();
      String? selectedModule;
      await tester.pumpWidget(
        MultiProvider(
          providers: [
            Provider<NurseryService>.value(value: service),
            ChangeNotifierProvider(create: (_) => DataSync()),
          ],
          child: MaterialApp(
            home: Scaffold(
              body: ChildDashboardSheet(
                child: const {
                  'id': 42,
                  'name': 'Ada',
                  'room': {'name': 'Baby room'},
                  'is_signed_in': true,
                },
                actions: const [
                  {'module': 'solids', 'label': 'Solid'},
                  {'module': 'photos', 'label': 'Photo'},
                ],
                onQuick: (module, label) async {
                  selectedModule = module;
                  if (module == 'solids') {
                    return {'id': 42, 'name': 'Ada', 'room': {'name': 'Baby room'}, 'status_label': 'Meal Due', 'is_signed_in': true,
                      'last_action': {'time_label': '09:35'}};
                  }
                  return null;
                },
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Record for Ada'), findsOneWidget);
      expect(find.text('Medication'), findsNothing);
      await tester.tap(find.text('Meal'));
      await tester.pumpAndSettle();
      expect(selectedModule, 'solids');
      expect(find.text('Meal Due · Last update 09:35'), findsOneWidget);
      await tester.tap(find.text('More'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Photo'));
      await tester.pumpAndSettle();
      expect(selectedModule, 'photos');
      await tester.tap(find.text('Today'));
      await tester.pumpAndSettle();
      expect(service.requestedChild, 42);
      expect(service.requestedDate, Fmt.apiDate(DateTime.now()));
      expect(find.text('Lunch recorded for Ada'), findsOneWidget);
      await tester.tap(find.text('Details'));
      await tester.pumpAndSettle();
      expect(find.text('Child details'), findsOneWidget);
      expect(tester.takeException(), isNull);
      await tester.pumpWidget(const SizedBox());
    },
  );
}
