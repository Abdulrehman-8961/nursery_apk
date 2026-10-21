import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../providers/lookup_provider.dart';
import '../../services/records_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';

/// Shared loader for the settings screens: loads once, shows loading / error states.
abstract class _LoadingState<T extends StatefulWidget> extends State<T> {
  Map<String, dynamic>? data;
  Object? loadError;

  Future<Map<String, dynamic>> fetch();

  @override
  void initState() {
    super.initState();
    load();
  }

  Future<void> load() async {
    setState(() => loadError = null);
    try {
      final result = await fetch();
      if (mounted) setState(() => data = result);
    } catch (e) {
      if (mounted) setState(() => loadError = e);
    }
  }

  Widget body(BuildContext context, Map<String, dynamic> data);

  Widget content(BuildContext context) =>
      data == null ? (loadError != null ? ErrorView(error: loadError!, onRetry: load) : const LoadingView()) : body(context, data!);
}

/// The website's "Customize Home": which quick actions each room shows on the dashboard.
class CustomizeHomeScreen extends StatefulWidget {
  const CustomizeHomeScreen({super.key});

  @override
  State<CustomizeHomeScreen> createState() => _CustomizeHomeScreenState();
}

class _CustomizeHomeScreenState extends _LoadingState<CustomizeHomeScreen> {
  int? _roomId;
  final Set<String> _enabled = {};
  bool _copy = false;
  bool _saving = false;

  @override
  Future<Map<String, dynamic>> fetch() => context.read<RecordsService>().homeActions();

  void _selectRoom(Map<String, dynamic> data, int? roomId) {
    final room = asMapList(data['rooms']).where((r) => asInt(r['id']) == roomId).firstOrNull;
    _roomId = roomId;
    _enabled
      ..clear()
      ..addAll((room?['enabled'] as List? ?? const []).map((e) => '$e'));
  }

  Future<void> _save() async {
    final roomId = _roomId;
    if (roomId == null) return;
    setState(() => _saving = true);
    try {
      final result = await context.read<RecordsService>().saveHomeActions(roomId, _enabled.toList(), copyToAllRooms: _copy);
      if (!mounted) return;
      setState(() => data = result);
      context.read<LookupProvider>().clear();
      showMessage(context, _copy ? 'Saved and copied to all rooms' : 'Customize Home saved');
    } on ApiException catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Customize Home')),
    body: content(context),
    bottomNavigationBar: data == null
        ? null
        : SafeArea(
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: FilledButton.icon(
                onPressed: _saving || _roomId == null ? null : _save,
                icon: const Icon(Icons.check),
                label: Text(_saving ? 'Saving…' : 'Save'),
              ),
            ),
          ),
  );

  @override
  Widget body(BuildContext context, Map<String, dynamic> data) {
    final rooms = asMapList(data['rooms']);
    if (_roomId == null && rooms.isNotEmpty) _selectRoom(data, asInt(rooms.first['id']));
    final actions = asMapList(data['actions']);
    return ListView(
      padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
      children: [
        const Text(
          'Choose the quick actions shown on the dashboard for each room. This is your own setting, as on the website.',
          style: TextStyle(color: AppColors.muted, fontSize: 12.5),
        ),
        const SizedBox(height: 10),
        if (rooms.isEmpty) const InlineEmpty('Add a room first.'),
        if (rooms.isNotEmpty)
          DropdownButtonFormField<int>(
            initialValue: _roomId,
            decoration: const InputDecoration(labelText: 'Room'),
            items: rooms.map((r) => DropdownMenuItem(value: asInt(r['id']), child: Text(asString(r['name']) ?? ''))).toList(),
            onChanged: (id) => setState(() => _selectRoom(data, id)),
          ),
        const SizedBox(height: 8),
        Row(
          children: [
            Text('${_enabled.length} of ${actions.length} shown', style: const TextStyle(fontWeight: FontWeight.w700)),
            const Spacer(),
            TextButton(onPressed: () => setState(() => _enabled.addAll(actions.map((a) => '${a['key']}'))), child: const Text('All')),
            TextButton(onPressed: () => setState(_enabled.clear), child: const Text('None')),
          ],
        ),
        AppCard(
          padding: const EdgeInsets.symmetric(vertical: 4),
          child: Column(
            children: [
              for (final a in actions)
                CheckboxListTile(
                  dense: true,
                  title: Text(asString(a['label']) ?? ''),
                  value: _enabled.contains(a['key']),
                  onChanged: (v) => setState(() => v == true ? _enabled.add('${a['key']}') : _enabled.remove(a['key'])),
                ),
            ],
          ),
        ),
        SwitchListTile(
          contentPadding: EdgeInsets.zero,
          title: const Text('Copy to all my rooms'),
          value: _copy,
          onChanged: (v) => setState(() => _copy = v),
        ),
      ],
    );
  }
}

/// The website's "Customize Labels": the choices offered in log forms, per room.
class CustomizeLabelsScreen extends StatefulWidget {
  const CustomizeLabelsScreen({super.key, this.roomId, this.action});

  final int? roomId;
  final String? action;

  @override
  State<CustomizeLabelsScreen> createState() => _CustomizeLabelsScreenState();
}

class _CustomizeLabelsScreenState extends _LoadingState<CustomizeLabelsScreen> {
  late int? _roomId = widget.roomId;
  late String? _action = widget.action;
  final _title = TextEditingController();
  final List<Map<String, TextEditingController>> _rows = [];
  bool _allRooms = false;
  bool _saving = false;
  ApiException? _error;

  @override
  Future<Map<String, dynamic>> fetch() async {
    final result = await context.read<RecordsService>().labels(roomId: _roomId, action: _action);
    _apply(result);
    return result;
  }

  void _apply(Map<String, dynamic> result) {
    _roomId = asInt(result['room_id']);
    _action = asString(result['action']);
    _title.text = asString(result['title']) ?? '';
    for (final r in _rows) {
      for (final c in r.values) {
        c.dispose();
      }
    }
    _rows
      ..clear()
      ..addAll(asMapList(result['labels']).map(_row));
  }

  Map<String, TextEditingController> _row([Map<String, dynamic>? label]) => {
    'title': TextEditingController(text: asString(label?['title'])),
    'message': TextEditingController(text: asString(label?['message'])),
    'color': TextEditingController(text: asString(label?['color'])),
  };

  @override
  void dispose() {
    _title.dispose();
    for (final r in _rows) {
      for (final c in r.values) {
        c.dispose();
      }
    }
    super.dispose();
  }

  Future<void> _switch({int? roomId, String? action}) async {
    _roomId = roomId ?? _roomId;
    _action = action ?? _action;
    setState(() => data = null);
    await load();
  }

  Future<void> _save() async {
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final result = await context.read<RecordsService>().saveLabels({
        'room_id': _roomId,
        'action': _action,
        'title': _title.text.trim(),
        'apply_all_rooms': _allRooms,
        'labels': [
          for (final r in _rows)
            {'title': r['title']!.text.trim(), 'message': r['message']!.text.trim(), 'color': r['color']!.text.trim()},
        ],
      });
      if (!mounted) return;
      _apply(result);
      setState(() => data = result);
      context.read<LookupProvider>().clear();
      showMessage(context, 'Labels saved');
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Customize Labels')),
    body: content(context),
    bottomNavigationBar: data == null
        ? null
        : SafeArea(
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  FormErrorBanner(error: _error),
                  FilledButton.icon(onPressed: _saving ? null : _save, icon: const Icon(Icons.check), label: Text(_saving ? 'Saving…' : 'Save labels')),
                ],
              ),
            ),
          ),
  );

  @override
  Widget body(BuildContext context, Map<String, dynamic> data) {
    final kind = asString(data['kind']) ?? 'plain';
    return ListView(
      padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
      children: [
        Row(
          children: [
            Expanded(
              child: DropdownButtonFormField<int>(
                initialValue: _roomId,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Room'),
                items: asMapList(data['rooms']).map((r) => DropdownMenuItem(value: asInt(r['id']), child: Text(asString(r['name']) ?? ''))).toList(),
                onChanged: (id) => _switch(roomId: id),
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: DropdownButtonFormField<String>(
                initialValue: _action,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Log type'),
                items: asMapList(data['actions']).map((a) => DropdownMenuItem(value: asString(a['key']), child: Text(asString(a['label']) ?? ''))).toList(),
                onChanged: (a) => _switch(action: a),
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        TextField(controller: _title, decoration: const InputDecoration(labelText: 'Title shown in the form')),
        SectionTitle('Choices', caption: kind == 'message' ? 'Use <name> for the child\'s name in the message.' : null),
        for (var i = 0; i < _rows.length; i++)
          AppCard(
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.fromLTRB(12, 8, 4, 8),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    children: [
                      TextField(controller: _rows[i]['title'], decoration: const InputDecoration(labelText: 'Label', isDense: true)),
                      if (kind == 'message') ...[
                        const SizedBox(height: 8),
                        TextField(controller: _rows[i]['message'], decoration: const InputDecoration(labelText: 'Message', isDense: true)),
                      ],
                      if (kind == 'color') ...[
                        const SizedBox(height: 8),
                        TextField(controller: _rows[i]['color'], decoration: const InputDecoration(labelText: 'Colour (e.g. #22c55e)', isDense: true)),
                      ],
                    ],
                  ),
                ),
                IconButton(
                  tooltip: 'Remove',
                  icon: const Icon(Icons.delete_outline),
                  onPressed: () => setState(() => _rows.removeAt(i)),
                ),
              ],
            ),
          ),
        OutlinedButton.icon(onPressed: () => setState(() => _rows.add(_row())), icon: const Icon(Icons.add), label: const Text('Add choice')),
        SwitchListTile(
          contentPadding: EdgeInsets.zero,
          title: const Text('Apply to all rooms'),
          value: _allRooms,
          onChanged: (v) => setState(() => _allRooms = v),
        ),
      ],
    );
  }
}

/// The website's "Print templates": choose sections, room and date, then view or save a PDF.
class PrintPackScreen extends StatefulWidget {
  const PrintPackScreen({super.key});

  @override
  State<PrintPackScreen> createState() => _PrintPackScreenState();
}

class _PrintPackScreenState extends _LoadingState<PrintPackScreen> {
  int? _roomId;
  String _date = Fmt.apiDate(DateTime.now());
  Set<String>? _include;

  @override
  Future<Map<String, dynamic>> fetch() async {
    final result = await context.read<RecordsService>().printPack(roomId: _roomId, date: _date, include: _include?.toList() ?? const []);
    _include ??= (result['included'] as List? ?? const []).map((e) => '$e').toSet();
    return result;
  }

  Future<void> _pdf() async {
    final service = context.read<RecordsService>();
    final path = await runWithProgress(context, () => service.downloadPrintPack(roomId: _roomId, date: _date, include: _include!.toList()));
    if (path != null) await OpenFilex.open(path);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('Print templates'),
      actions: [if (data != null) IconButton(tooltip: 'Save as PDF', icon: const Icon(Icons.picture_as_pdf_outlined), onPressed: _pdf)],
    ),
    body: content(context),
  );

  @override
  Widget body(BuildContext context, Map<String, dynamic> data) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
      children: [
        Row(
          children: [
            Expanded(
              child: DropdownButtonFormField<int?>(
                initialValue: _roomId,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Room'),
                items: [
                  const DropdownMenuItem<int?>(value: null, child: Text('All rooms')),
                  ...asMapList(data['rooms']).map((r) => DropdownMenuItem<int?>(value: asInt(r['id']), child: Text(asString(r['name']) ?? ''))),
                ],
                onChanged: (id) {
                  _roomId = id;
                  load();
                },
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: DateField(
                label: 'Date',
                value: _date,
                allowClear: false,
                onChanged: (v) {
                  _date = v ?? _date;
                  load();
                },
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Wrap(
          spacing: 6,
          runSpacing: 6,
          children: [
            for (final s in asMapList(data['available_sections']))
              FilterChip(
                label: Text(asString(s['label']) ?? ''),
                selected: _include?.contains(s['key']) ?? false,
                onSelected: (on) {
                  setState(() => on ? _include!.add('${s['key']}') : _include!.remove(s['key']));
                  load();
                },
              ),
          ],
        ),
        for (final section in asMapList(data['sections'])) ...[
          SectionTitle(asString(section['title']) ?? '', caption: '${(section['rows'] as List? ?? const []).length} rows'),
          AppCard(
            padding: const EdgeInsets.all(4),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: DataTable(
                headingRowHeight: 36,
                dataRowMinHeight: 32,
                dataRowMaxHeight: 64,
                columnSpacing: 16,
                columns: [for (final c in section['columns'] as List? ?? const []) DataColumn(label: Text('$c', style: const TextStyle(fontWeight: FontWeight.w800)))],
                rows: [
                  for (final row in section['rows'] as List? ?? const [])
                    DataRow(cells: [for (final cell in row as List) DataCell(ConstrainedBox(constraints: const BoxConstraints(maxWidth: 220), child: Text('$cell')))]),
                ],
              ),
            ),
          ),
        ],
      ],
    );
  }
}

/// Subscription status and payment history. Paying is done on the website's secure checkout.
class BillingScreen extends StatefulWidget {
  const BillingScreen({super.key});

  @override
  State<BillingScreen> createState() => _BillingScreenState();
}

class _BillingScreenState extends _LoadingState<BillingScreen> {
  @override
  Future<Map<String, dynamic>> fetch() => context.read<RecordsService>().billing();

  @override
  Widget build(BuildContext context) => Scaffold(appBar: AppBar(title: const Text('Billing')), body: content(context));

  @override
  Widget body(BuildContext context, Map<String, dynamic> data) {
    final active = asBool(data['active']);
    final enabled = asBool(data['enabled']);
    final periodEnd = asDate(data['current_period_end']);
    final amount = data['monthly_amount'];
    final currency = (asString(data['currency']) ?? '').toUpperCase();
    final payments = asMapList(data['payments']);
    return ListView(
      padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
      children: [
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Expanded(child: Text('Subscription', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16))),
                  StatusPill(!enabled ? 'Not required' : (active ? 'Active' : 'Payment due'), tone: !enabled || active ? Tone.green : Tone.red),
                ],
              ),
              const SizedBox(height: 8),
              if (amount != null) Text('Monthly: $currency $amount'),
              if (periodEnd != null) Text('Current period ends ${DateFormat('d MMM yyyy').format(periodEnd)}'),
              if (asBool(data['locked']))
                Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Text('The account is locked until payment is made.', style: TextStyle(color: Tone.red.fg)),
                ),
              const SizedBox(height: 12),
              FilledButton.icon(
                onPressed: () async {
                  final url = Uri.tryParse(asString(data['checkout_url']) ?? '');
                  if (url != null && !await launchUrl(url, mode: LaunchMode.externalApplication) && context.mounted) {
                    showMessage(context, 'Could not open the website.');
                  }
                },
                icon: const Icon(Icons.open_in_new),
                label: const Text('Pay or manage on the website'),
              ),
              const SizedBox(height: 4),
              const Text('Card payments use the website\'s secure checkout.', style: TextStyle(color: AppColors.muted, fontSize: 12)),
            ],
          ),
        ),
        const SectionTitle('Payment history'),
        if (payments.isEmpty) const InlineEmpty('No payments yet.'),
        for (final p in payments)
          AppCard(
            margin: const EdgeInsets.only(bottom: 8),
            child: Row(
              children: [
                const ToneIcon(Icons.receipt_long_outlined, tone: Tone.teal, size: 34),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('${(asString(p['currency']) ?? '').toUpperCase()} ${p['amount'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w800)),
                      Text(
                        [if (asDate(p['paid_at']) != null) Fmt.date(asDate(p['paid_at'])), if (asString(p['card']) != null) p['card']].join(' · '),
                        style: const TextStyle(color: AppColors.muted, fontSize: 12),
                      ),
                    ],
                  ),
                ),
                StatusPill(Fmt.humanize(asString(p['status']) ?? ''), tone: asString(p['status']) == 'paid' || asString(p['status']) == 'succeeded' ? Tone.green : Tone.amber),
              ],
            ),
          ),
      ],
    );
  }
}
