import 'dart:io';
import 'dart:convert';
import 'dart:ui' as ui;

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:nursery_apk/core/theme/app_theme.dart';
import 'package:nursery_apk/core/sync/data_sync.dart';
import 'package:nursery_apk/screens/children/child_dashboard_sheet.dart';
import 'package:nursery_apk/models/log_module.dart';
import 'package:nursery_apk/models/log_record.dart';
import 'package:nursery_apk/screens/home/quick_action_sheet.dart';
import 'package:nursery_apk/screens/logs/log_form_controller.dart';
import 'package:nursery_apk/services/nursery_service.dart';

class _NurseryService implements NurseryService {
  Map<String, dynamic>? saved;
  int? requestedRoom;
  bool sleepStopped = false;
  List<dynamic> labels = ['Hair wash', 'Ear cleaning', 'Cut nails', 'Tooth brushing'];

  @override
  Future<Map<String, dynamic>> logLabels(String action, {int? roomId}) async {
    requestedRoom = roomId;
    return {'labels': labels};
  }

  @override
  Future<String> stopSleep(List<int> childIds, {Map<String, dynamic> values = const {}}) async {
    sleepStopped = true;
    saved = {...values, 'child_ids': childIds};
    return 'Sleep stopped';
  }

  @override
  Future<LogRecord> saveLog(String module, Map<String, dynamic> values, {int? id, List<File> images = const [], File? file}) async {
    saved = values;
    return const LogRecord(id: 1, module: 'baths', moduleLabel: 'Bath', title: 'Bath');
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

const bath = LogModule(
  key: 'baths',
  label: 'Bath',
  group: 'Daily Care',
  labelAction: 'bath',
  labelField: 'items',
  fields: [
    LogField(key: 'date', type: LogFieldType.date),
    LogField(key: 'time', type: LogFieldType.time),
    LogField(key: 'duration_hours', type: LogFieldType.number, defaultValue: '0'),
    LogField(key: 'duration_minutes', type: LogFieldType.number, defaultValue: '0'),
    LogField(key: 'items', type: LogFieldType.stringList, input: 'checkboxes'),
    LogField(
      key: 'reaction',
      type: LogFieldType.string,
      input: 'reactions',
      options: ['happy', 'smile', 'neutral', 'sad'],
      defaultValue: 'happy',
    ),
    LogField(key: 'note', type: LogFieldType.string, input: 'summary'),
    LogField(key: 'extra_note', type: LogFieldType.string),
    LogField(key: 'images', type: LogFieldType.images),
  ],
);

Future<void> _loadCaptureFonts(WidgetTester tester) async {
  final path = Platform.environment['MODAL_CAPTURE_FONT'];
  if (path == null) return;
  await tester.runAsync(() async {
    final dir = File(path).parent.path;
    final font = FontLoader('Roboto');
    for (final name in ['roboto-regular.ttf', 'roboto-medium.ttf', 'roboto-bold.ttf']) {
      font.addFont(File('$dir/$name').readAsBytes().then(ByteData.sublistView));
    }
    await font.load();
    final icons = FontLoader('MaterialIcons')..addFont(File('$dir/materialicons-regular.otf').readAsBytes().then(ByteData.sublistView));
    await icons.load();
    final dashboard = FontLoader('DashboardIcons')..addFont(rootBundle.load('assets/fonts/fa-solid-900.ttf'));
    await dashboard.load();
    final body = FontLoader('DashboardBody');
    for (final weight in [400, 600, 700]) {
      body.addFont(rootBundle.load('assets/fonts/sora-latin-$weight-normal.ttf'));
    }
    await body.load();
    final title = FontLoader('DashboardTitle')..addFont(rootBundle.load('assets/fonts/fraunces-latin-700-normal.ttf'));
    await title.load();
    final emojiPath = Platform.environment['MODAL_CAPTURE_EMOJI'];
    if (emojiPath != null) {
      final emoji = FontLoader('Segoe UI Emoji')..addFont(File(emojiPath).readAsBytes().then(ByteData.sublistView));
      await emoji.load();
    }
  });
}

Future<void> _capture(WidgetTester tester, GlobalKey key, String name) async {
  final dir = Platform.environment['MODAL_CAPTURE_DIR'];
  if (dir == null) return;
  await tester.runAsync(() async {
    final boundary = key.currentContext!.findRenderObject()! as RenderRepaintBoundary;
    final image = await boundary.toImage(pixelRatio: 1);
    final bytes = await image.toByteData(format: ui.ImageByteFormat.png);
    await File('$dir/$name.png').writeAsBytes(bytes!.buffer.asUint8List());
    image.dispose();
  });
}

void main() {
  test('computed hidden fields retain the selected tooth label in the save payload', () {
    const module = LogModule(key: 'teethings', label: 'Teething', group: 'Health', fields: [
      LogField(key: 'tooth_key', type: LogFieldType.string, options: ['upper_right_canine']),
      LogField(key: 'tooth_label', type: LogFieldType.string, input: 'hidden'),
    ]);
    final form = LogFormController(module: module);
    form.values['tooth_key'] = 'upper_right_canine';
    form.values['tooth_label'] = 'Upper right canine';
    expect(form.payload()['tooth_label'], 'Upper right canine');
    form.dispose();
  });

  testWidgets('legacy saved values do not introduce choices missing from Laravel', (tester) async {
    const module = LogModule(key: 'moods', label: 'Mood', group: 'Learning', fields: [
      LogField(key: 'reaction', type: LogFieldType.string, input: 'reactions', options: ['happy', 'smile', 'okay', 'sad']),
    ]);
    final form = LogFormController(module: module, initialValues: {'reaction': 'good'});
    await tester.pumpWidget(MaterialApp(home: Scaffold(body: LogFieldsEditor(form: form, onChanged: () {}))));
    expect(find.text('Good'), findsNothing);
    expect(find.text('good'), findsNothing);
    expect(find.text('😊'), findsOneWidget);
    expect(find.text('☹️'), findsOneWidget);
    expect(form.payload()['reaction'], 'good');
    await tester.pumpWidget(const SizedBox());
    form.dispose();
  });

  test('room labels keep Laravel values, refresh per room, and preserve existing multi selections', () async {
    final service = _NurseryService();
    final form = LogFormController(
      module: bath,
      initialValues: {
        'room_id': 7,
        'child_ids': [42],
      },
    );
    form.childNames = {42: 'Ada'};
    await form.loadLabels(service);
    expect(service.requestedRoom, 7);
    expect(form.roomChoices, ['hair_wash', 'ear_cleaning', 'cut_nails', 'tooth_brushing']);
    form.selectValues(bath.fields[4], ['hair_wash', 'ear_cleaning']);
    form.syncSummary();
    expect(form.payload()['items'], ['hair_wash', 'ear_cleaning']);
    expect(form.payload()['note'], 'Ada: Bath (Hair wash, Ear cleaning)');
    expect(form.payload()['reaction'], 'happy');
    service.labels = ['Custom bath item'];
    form.values['room_id'] = 8;
    await form.loadLabels(service);
    expect(service.requestedRoom, 8);
    expect(form.roomChoices, ['custom_bath_item']);
    expect(form.payload()['items'], ['hair_wash', 'ear_cleaning']);
    form.dispose();
  });

  test('health multi-select keeps the existing API comma-separated representation', () {
    const health = LogModule(
      key: 'healths',
      label: 'Health',
      group: 'Health',
      fields: [LogField(key: 'type', type: LogFieldType.string, input: 'checkboxes')],
    );
    final form = LogFormController(module: health, initialValues: {'type': 'coughing,runny_nose'});
    expect(form.selectedValues('type'), ['coughing', 'runny_nose']);
    form.selectValues(health.fields.single, ['coughing', 'fever']);
    expect(form.payload()['type'], 'coughing,fever');
    form.dispose();
  });

  testWidgets('Bath shows Laravel choices and saves selected child, items and reaction', (tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await _loadCaptureFonts(tester);
    final service = _NurseryService();
    final capture = GlobalKey();
    await tester.pumpWidget(
      RepaintBoundary(
        key: capture,
        child: Provider<NurseryService>.value(
          value: service,
          child: MaterialApp(
            debugShowCheckedModeBanner: false,
            theme: AppTheme.light(),
            home: Scaffold(
              body: Builder(
                builder: (context) => TextButton(
                  onPressed: () => showQuickActionSheet(
                    context,
                    module: bath,
                    label: 'Bath',
                    roomId: 7,
                    children: const [
                      {'id': 1, 'name': 'huzaifa a', 'is_signed_in': true, 'photo_url': 'https://example.invalid/child-photo.png'},
                      {'id': 2, 'name': 'saif', 'is_signed_in': true},
                      {'id': 3, 'name': 'sejlhdfjkw Updated', 'is_signed_in': true},
                      {'id': 42, 'name': 'test test', 'is_signed_in': true},
                    ],
                    preset: const {
                      'child_ids': [42],
                    },
                  ),
                  child: const Text('Open Bath'),
                ),
              ),
            ),
          ),
        ),
      ),
    );
    await tester.tap(find.text('Open Bath'));
    await tester.pumpAndSettle();
    await tester.tapAt(tester.getCenter(find.byType(CachedNetworkImage).first));
    await tester.pumpAndSettle();
    expect(find.byType(Dialog), findsOneWidget);
    expect(find.byType(InteractiveViewer), findsNothing);
    final childSelection = find.ancestor(of: find.byType(CachedNetworkImage).first, matching: find.byType(Semantics));
    expect(tester.widgetList<Semantics>(childSelection).firstWhere((widget) => widget.properties.selected != null).properties.selected, isTrue);
    await tester.tapAt(tester.getCenter(find.byType(CachedNetworkImage).first));
    await tester.pumpAndSettle();
    for (final label in service.labels) {
      expect(find.text(label), findsOneWidget);
    }
    for (final emoji in ['😊', '🙂', '😐', '☹️']) {
      expect(find.text(emoji), findsOneWidget);
    }
    expect(find.text('Separate items with commas'), findsNothing);
    expect(find.text('Extra note'), findsNothing);
    await _capture(tester, capture, 'bath-mobile');
    await tester.tap(find.text('Hair wash'));
    await tester.tap(find.text('☹️'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(service.saved?['child_ids'], [42]);
    expect(service.saved?['items'], ['hair_wash']);
    expect(service.saved?['reaction'], 'sad');
    expect(service.saved?['note'], 'test test: Bath (Hair wash)');
    expect(find.text('Open Bath'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
  testWidgets('Sleep offers Stop Sleeping for an active sleep and uses the stop endpoint', (tester) async {
    final service = _NurseryService();
    const module = LogModule(
      key: 'sleeps',
      label: 'Sleep',
      group: 'Daily Care',
      fields: [
        LogField(key: 'date', type: LogFieldType.date),
        LogField(key: 'start_time', type: LogFieldType.time),
        LogField(key: 'end_time', type: LogFieldType.time),
        LogField(key: 'duration_hours', type: LogFieldType.number, defaultValue: '0'),
        LogField(key: 'duration_minutes', type: LogFieldType.number, defaultValue: '0'),
        LogField(key: 'note', type: LogFieldType.string),
      ],
    );
    await tester.pumpWidget(
      Provider<NurseryService>.value(
        value: service,
        child: MaterialApp(
          theme: AppTheme.light(),
          home: Scaffold(
            body: Builder(
              builder: (context) => TextButton(
                onPressed: () => showQuickActionSheet(
                  context,
                  module: module,
                  label: 'Sleep',
                  preset: const {
                    'child_ids': [42],
                  },
                  children: const [
                    {'id': 42, 'name': 'Ada', 'is_signed_in': true, 'is_sleeping': true, 'active_sleep_start_time': '08:00'},
                  ],
                ),
                child: const Text('Open Sleep'),
              ),
            ),
          ),
        ),
      ),
    );
    await tester.tap(find.text('Open Sleep'));
    await tester.pumpAndSettle();
    expect(find.text('Stop Sleeping'), findsOneWidget);
    await tester.tap(find.text('Stop Sleeping'));
    await tester.pumpAndSettle();
    expect(service.sleepStopped, isTrue);
    expect(service.saved?['child_ids'], [42]);
    expect(service.saved?['end_time'], isNotEmpty);
    expect(tester.takeException(), isNull);
  });

  final metadataPath = Platform.environment['MODAL_METADATA_PATH'];
  if (metadataPath != null) {
    final data = jsonDecode(File(metadataPath).readAsStringSync()) as Map<String, dynamic>;
    for (final raw in data['modules'] as List) {
      final module = LogModule.fromJson(Map<String, dynamic>.from(raw));
      testWidgets('${module.key}: Laravel metadata renders without overflow at 320px', (tester) async {
        tester.view.physicalSize = const Size(320, 740);
        tester.view.devicePixelRatio = 1;
        addTearDown(tester.view.resetPhysicalSize);
        addTearDown(tester.view.resetDevicePixelRatio);
        final service = _NurseryService()..labels = (data['labels'][module.labelAction]?['labels'] as List?) ?? [];
        final form = LogFormController(
          module: module,
          initialValues: {
            'room_id': 7,
            'child_ids': [42],
          },
        );
        await form.loadLabels(service);
        await tester.pumpWidget(
          Provider<NurseryService>.value(
            value: service,
            child: MaterialApp(
              theme: AppTheme.light(),
              home: Scaffold(
                body: ListView(
                  children: [LogFieldsEditor(form: form, combineDateTime: module.key != 'medicine-reminders', onChanged: () {})],
                ),
              ),
            ),
          ),
        );
        await tester.pumpAndSettle();
        await tester.drag(find.byType(Scrollable).first, const Offset(0, -600));
        await tester.pumpAndSettle();
        expect(tester.takeException(), isNull, reason: module.key);
        await tester.pumpWidget(const SizedBox());
        form.dispose();
      });
    }
  }

  testWidgets('child panel retains the desktop action order and layout at phone width', (tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await _loadCaptureFonts(tester);
    final capture = GlobalKey();
    final service = _NurseryService();
    await tester.pumpWidget(
      RepaintBoundary(
        key: capture,
        child: MultiProvider(
          providers: [
            Provider<NurseryService>.value(value: service),
            ChangeNotifierProvider(create: (_) => DataSync()),
          ],
          child: MaterialApp(
            debugShowCheckedModeBanner: false,
            theme: AppTheme.light(),
            home: Scaffold(
              body: Padding(
                padding: const EdgeInsets.fromLTRB(12, 68, 12, 12),
                child: Align(
                  alignment: Alignment.centerRight,
                  child: SizedBox(
                    width: 340,
                    height: double.infinity,
                    child: ChildDashboardSheet(
                      child: const {
                        'id': 42,
                        'name': 'sejlhdfjkw Updated',
                        'room': {'name': 'room1'},
                        'is_signed_in': true,
                        'last_action': {'label': 'Register', 'time_label': '8:52 AM'},
                      },
                      actions: [
                        for (final module in [
                          'solids',
                          'sleeps',
                          'diapers',
                          'potties',
                          'medicines',
                          'incident-reports',
                          'behaviors',
                          'nursings',
                          'pumpings',
                          'baths',
                          'needs',
                          'photos',
                        ])
                          {'module': module, 'label': module},
                      ],
                      onQuick: (module, label) async => null,
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(tester.getTopLeft(find.text('Meal')).dx, lessThan(tester.getTopLeft(find.text('Sleep')).dx));
    expect(tester.getTopLeft(find.text('Sleep')).dx, lessThan(tester.getTopLeft(find.text('Nappy')).dx));
    expect(find.text('More'), findsOneWidget);
    final panel = tester.getRect(find.byType(ChildDashboardSheet));
    expect(tester.getTopLeft(find.text('sejlhdfjkw Updated')).dx, closeTo(panel.left + 23, 1));
    final badge = find.ancestor(of: find.text('Present'), matching: find.byType(Container)).first;
    expect(tester.getTopLeft(badge).dx, closeTo(panel.left + 147, 1));
    expect(tester.takeException(), isNull);
    await _capture(tester, capture, 'child-panel-mobile');
    await tester.pumpWidget(const SizedBox());
  });
}
