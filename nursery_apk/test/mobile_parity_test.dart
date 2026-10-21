import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:nursery_apk/screens/compliance/web_form_screen.dart';
import 'package:nursery_apk/screens/pages/report_screen.dart';
import 'package:nursery_apk/services/operations_service.dart';
import 'dart:io';

class _Operations implements OperationsService {
  Map<String, dynamic>? saved;
  Map<String, dynamic>? reportQuery;
  Map<String, dynamic>? exportQuery;

  @override
  Future<Map<String, dynamic>> complianceForm(
    String resource, {
    int? id,
    String? endpoint,
  }) async => {
    'title': 'Child profile',
    'values': {
      'name': 'Ada',
      'getting_to_know': {
        'sleep': {'routine': 'After lunch', 'stored_only': 'Preserved'},
      },
      'allergies': [
        {'name': 'Peanuts'},
        {'name': 'Milk'},
      ],
    },
    'fields': [
      {'key': 'name', 'label': 'Name', 'type': 'text'},
      {
        'key': 'getting_to_know',
        'label': 'Getting to know',
        'type': 'group',
        'fields': [
          {
            'key': 'sleep',
            'label': 'Sleep routine',
            'type': 'group',
            'fields': [
              {'key': 'routine', 'label': 'Nap routine', 'type': 'text'},
            ],
          },
        ],
      },
      {
        'key': 'allergies',
        'label': 'Allergies',
        'type': 'items',
        'fields': [
          {'key': 'name', 'label': 'Allergy', 'type': 'text'},
        ],
      },
    ],
  };

  @override
  Future<Map<String, dynamic>> saveCompliance(
    String resource,
    Map<String, dynamic> data, {
    int? id,
    bool singleton = false,
    Map<String, List<File>> files = const {},
    String? endpoint,
  }) async {
    saved = data;
    return {'id': id ?? 1};
  }

  @override
  Future<List<Map<String, dynamic>>> exports() async => [
    {'key': 'reports.attendance.csv'},
  ];

  @override
  Future<Map<String, dynamic>> report(
    String key,
    Map<String, dynamic> query,
  ) async {
    reportQuery = query;
    return {
      'filters': [
        {
          'key': 'child_id',
          'label': 'Child',
          'type': 'choice',
          'options': {'': 'All children', '42': 'Ada'},
        },
      ],
      'tables': [
        {
          'columns': ['Child', 'Type'],
          'rows': [
            ['Ada', 'Sign in'],
          ],
        },
      ],
      'page': query['page'],
      'last_page': 2,
    };
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

void main() {
  testWidgets(
    'nested child forms preserve untouched data and reindex removed rows',
    (tester) async {
      final service = _Operations();
      await tester.pumpWidget(
        Provider<OperationsService>.value(
          value: service,
          child: MaterialApp(
            home: Builder(
              builder: (context) => Scaffold(
                body: TextButton(
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => const WebFormScreen(
                        resource: 'children',
                        endpoint: '/children',
                        id: 1,
                      ),
                    ),
                  ),
                  child: const Text('Edit child'),
                ),
              ),
            ),
          ),
        ),
      );
      await tester.tap(find.text('Edit child'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Sleep routine'));
      await tester.pumpAndSettle();
      await tester.enterText(
        find.widgetWithText(TextField, 'Nap routine'),
        '12:30',
      );
      await tester.ensureVisible(find.byTooltip('Remove').first);
      await tester.pumpAndSettle();
      await tester.tap(find.byTooltip('Remove').first);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Save'));
      await tester.pumpAndSettle();
      expect(service.saved?['getting_to_know'], {
        'sleep': {'routine': '12:30', 'stored_only': 'Preserved'},
      });
      expect(service.saved?['allergies'], [
        {'name': 'Milk'},
      ]);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets(
    'report filters are applied to results and pagination on a phone',
    (tester) async {
      tester.view.physicalSize = const Size(390, 844);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      final service = _Operations();
      await tester.pumpWidget(
        Provider<OperationsService>.value(
          value: service,
          child: const MaterialApp(home: ReportScreen(reportKey: 'attendance')),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byType(DropdownButtonFormField<String>));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Ada').last);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Apply filters'));
      await tester.pumpAndSettle();
      expect(service.reportQuery?['child_id'], '42');
      await tester.ensureVisible(find.text('Next'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Next'));
      await tester.pumpAndSettle();
      expect(service.reportQuery?['page'], 2);
      expect(service.reportQuery?['child_id'], '42');
      expect(tester.takeException(), isNull);
    },
  );
}
