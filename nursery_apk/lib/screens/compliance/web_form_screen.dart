import 'dart:io';

import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../services/operations_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';

/// One of the website's compliance / outing forms, drawn from the description the API
/// returns (GET /compliance/{resource}/form): policies, safeguarding concerns, fire drills,
/// fire risk assessments, fire plan, evacuation maps, accident / incident forms, outings.
/// The website's validation messages show above the Save button. Pops `true` after a change.
class WebFormScreen extends StatefulWidget {
  const WebFormScreen({super.key, required this.resource, this.id, this.title});

  final String resource;

  /// Record to edit; null creates a new one (or opens a singleton such as the fire plan).
  final int? id;
  final String? title;

  @override
  State<WebFormScreen> createState() => _WebFormScreenState();
}

class _WebFormScreenState extends State<WebFormScreen> {
  Map<String, dynamic>? _schema;
  Object? _loadError;
  final Map<String, dynamic> _values = {};
  final Map<String, TextEditingController> _text = {};
  final Map<String, List<File>> _files = {};
  bool _saving = false;
  bool _changed = false;
  ApiException? _error;

  List<Map<String, dynamic>> get _fields => asMapList(_schema?['fields']);
  bool get _singleton => asBool(_schema?['singleton']);
  bool get _isNew => widget.id == null && !_singleton;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final c in _text.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loadError = null);
    try {
      final schema = await context.read<OperationsService>().complianceForm(widget.resource, id: widget.id);
      if (!mounted) return;
      _values
        ..clear()
        ..addAll(asMap(schema['values']));
      for (final c in _text.values) {
        c.dispose();
      }
      _text.clear();
      setState(() => _schema = schema);
    } catch (e) {
      if (mounted) setState(() => _loadError = e);
    }
  }

  /// Text controller for a path such as `title`, `card_details.transport` or `items.3.risk`.
  TextEditingController _controller(String path, Object? initial) =>
      _text.putIfAbsent(path, () => TextEditingController(text: initial == null ? '' : '$initial'));

  Map<String, dynamic> _payload() {
    String? text(String path) {
      final value = _text[path]?.text.trim();
      return value == null || value.isEmpty ? null : value;
    }

    dynamic valueOf(Map<String, dynamic> field, String path, Object? current) => switch (asString(field['type'])) {
      'text' || 'multiline' => _text.containsKey(path) ? text(path) : current,
      'number' => _text.containsKey(path) ? num.tryParse(text(path) ?? '') : current,
      _ => current,
    };

    final data = <String, dynamic>{};
    for (final field in _fields) {
      final key = asString(field['key'])!;
      switch (asString(field['type'])) {
        case 'file':
          continue;
        case 'group':
          final group = asMap(_values[key]);
          data[key] = {
            for (final sub in asMapList(field['fields']))
              asString(sub['key'])!: valueOf(sub, '$key.${sub['key']}', group[sub['key']]),
          };
        case 'items':
          final rows = asMapList(_values[key]);
          data[key] = [
            for (var i = 0; i < rows.length; i++)
              {
                for (final sub in asMapList(field['fields']))
                  asString(sub['key'])!: valueOf(sub, '$key.$i.${sub['key']}', rows[i][sub['key']]),
              },
          ];
        default:
          data[key] = valueOf(field, key, _values[key]);
      }
    }
    return data;
  }

  Future<void> _save() async {
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      await context.read<OperationsService>().saveCompliance(
        widget.resource,
        _payload(),
        id: widget.id,
        singleton: _singleton,
        files: _files,
      );
      if (!mounted) return;
      _changed = true;
      showMessage(context, '${_schema?['title'] ?? 'Record'} saved');
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _delete() async {
    if (!await confirm(context, title: 'Delete this ${(asString(_schema?['title']) ?? 'record').toLowerCase()}?')) return;
    if (!mounted) return;
    final ops = context.read<OperationsService>();
    final done = await runWithProgress(context, () => ops.deleteCompliance(widget.resource, widget.id!).then((_) => true), success: 'Deleted');
    if (done == true && mounted) Navigator.of(context).pop(true);
  }

  Future<void> _pdf(String key) async {
    final ops = context.read<OperationsService>();
    final path = await runWithProgress(context, () => ops.downloadExport(key, id: widget.id));
    if (path != null) await OpenFilex.open(path);
  }

  /// Policies: "Reviewed, no changes" keeps the version and moves the review dates.
  Future<void> _reviewPolicy() async {
    String? reviewed = Fmt.apiDate(DateTime.now());
    String? next = Fmt.apiDate(DateTime.now().add(const Duration(days: 365)));
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialog) => AlertDialog(
          title: const Text('Mark as reviewed'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Text('The policy text and version stay the same.'),
              const SizedBox(height: 12),
              DateField(label: 'Reviewed on', value: reviewed, allowClear: false, onChanged: (v) => setDialog(() => reviewed = v)),
              const SizedBox(height: 10),
              DateField(label: 'Next review', value: next, allowClear: false, onChanged: (v) => setDialog(() => next = v)),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancel')),
            FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Save review')),
          ],
        ),
      ),
    );
    if (ok != true || !mounted) return;
    final ops = context.read<OperationsService>();
    final done = await runWithProgress(
      context,
      () => ops.reviewPolicy(widget.id!, reviewedAt: reviewed!, nextReviewAt: next!).then((_) => true),
      success: 'Policy reviewed',
    );
    if (done == true) {
      _changed = true;
      _load();
    }
  }

  Future<void> _policyHistory() async {
    final ops = context.read<OperationsService>();
    final versions = await runWithProgress(context, () => ops.policyHistory(widget.id!));
    if (versions == null || !mounted) return;
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (context) => DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.7,
        builder: (context, scroll) => ListView(
          controller: scroll,
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
          children: [
            Text('Version history', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 8),
            if (versions.isEmpty) const InlineEmpty('No earlier versions yet.'),
            for (final v in versions)
              ExpansionTile(
                tilePadding: EdgeInsets.zero,
                title: Text('Version ${v['version']}', style: const TextStyle(fontWeight: FontWeight.w800)),
                subtitle: Text(
                  [
                    if (asDate(v['created_at']) != null) 'Changed ${Fmt.date(asDate(v['created_at']))}',
                    if (asString(v['change_summary']) != null) '${v['change_summary']}',
                  ].join(' · '),
                ),
                children: [Text(asString(v['content_text']) ?? '', style: const TextStyle(fontSize: 13))],
              ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final schema = _schema;
    final title = asString(schema?['title']) ?? widget.title ?? 'Form';
    final pdf = asString(schema?['pdf']);
    final hasRecord = widget.id != null || (_singleton && schema != null);
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) Navigator.of(context).pop(_changed);
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(_isNew ? 'New ${title.toLowerCase()}' : title),
          actions: [
            if (schema != null && hasRecord && pdf != null)
              IconButton(tooltip: 'Download PDF', icon: const Icon(Icons.picture_as_pdf_outlined), onPressed: () => _pdf(pdf)),
            if (schema != null && widget.id != null)
              PopupMenuButton<String>(
                onSelected: (v) => switch (v) {
                  'delete' => _delete(),
                  'review' => _reviewPolicy(),
                  'history' => _policyHistory(),
                  _ => _pdf(v),
                },
                itemBuilder: (_) => [
                  for (final extra in asMapList(schema['extra_pdfs']))
                    PopupMenuItem(value: asString(extra['key']), child: Text(asString(extra['label']) ?? 'PDF')),
                  if (widget.resource == 'policies') ...[
                    const PopupMenuItem(value: 'review', child: Text('Mark as reviewed (no changes)')),
                    const PopupMenuItem(value: 'history', child: Text('Version history')),
                  ],
                  if (asBool(schema['can_delete'])) const PopupMenuItem(value: 'delete', child: Text('Delete')),
                ],
              ),
          ],
        ),
        body: schema == null
            ? (_loadError != null ? ErrorView(error: _loadError!, onRetry: _load) : const LoadingView())
            : ListView(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
                children: [
                  if (asString(schema['help']) != null)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: Text(asString(schema['help'])!, style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
                    ),
                  if (asBool(schema['owner_only']))
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: Text('Only the nursery owner can save changes here.', style: TextStyle(color: Tone.amber.fg, fontSize: 12.5)),
                    ),
                  ..._buildFields(),
                ],
              ),
        bottomNavigationBar: schema == null
            ? null
            : SafeArea(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      FormErrorBanner(error: _error),
                      FilledButton.icon(
                        onPressed: _saving ? null : _save,
                        icon: const Icon(Icons.check),
                        label: Text(_saving ? 'Saving…' : 'Save'),
                      ),
                    ],
                  ),
                ),
              ),
      ),
    );
  }

  List<Widget> _buildFields() {
    final plain = <Widget>[];
    final sections = <Widget>[];
    for (final field in _fields) {
      final type = asString(field['type']);
      if (type == 'group' || type == 'items') {
        sections.add(type == 'group' ? _group(field) : _items(field));
      } else {
        plain.add(Padding(padding: const EdgeInsets.only(bottom: 12), child: _field(field, asString(field['key'])!, _values, asString(field['key'])!)));
      }
    }
    return [
      AppCard(margin: const EdgeInsets.only(bottom: 10), child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: plain)),
      ...sections,
    ];
  }

  String _label(Map<String, dynamic> field) => asBool(field['required']) ? '${field['label']} *' : '${field['label']}';

  /// One input. [store] holds the value under [key]; [path] is the text-controller / error key.
  Widget _field(Map<String, dynamic> field, String key, Map<String, dynamic> store, String path) {
    final error = _error?.fieldError(path);
    final options = asMap(field['options']);
    void set(Object? value) => setState(() => store[key] = value);

    switch (asString(field['type'])) {
      case 'multiline':
        return TextField(
          controller: _controller(path, store[key]),
          minLines: asInt(field['lines']) ?? 2,
          maxLines: (asInt(field['lines']) ?? 2) + 6,
          textCapitalization: TextCapitalization.sentences,
          decoration: InputDecoration(labelText: _label(field), alignLabelWithHint: true, errorText: error),
        );
      case 'number':
        return TextField(
          controller: _controller(path, store[key]),
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: InputDecoration(labelText: _label(field), errorText: error),
        );
      case 'date':
        return _withError(DateField(label: _label(field), value: asString(store[key]), onChanged: set), error);
      case 'time':
        return _withError(TimeField(label: _label(field), value: asString(store[key]), onChanged: set), error);
      case 'datetime':
        final value = asString(store[key]);
        final date = value == null || value.length < 10 ? null : value.substring(0, 10);
        final time = value != null && value.length >= 16 ? value.substring(11, 16) : null;
        void update(String? d, String? t) => set(d == null ? null : '$d ${t ?? '00:00'}');
        return _withError(
          Row(
            children: [
              Expanded(flex: 3, child: DateField(label: _label(field), value: date, onChanged: (d) => update(d, time))),
              const SizedBox(width: 8),
              Expanded(flex: 2, child: TimeField(label: 'Time', value: time, onChanged: (t) => update(date ?? Fmt.apiDate(DateTime.now()), t))),
            ],
          ),
          error,
        );
      case 'bool':
        return SwitchListTile(
          contentPadding: EdgeInsets.zero,
          title: Text('${field['label']}'),
          subtitle: error == null ? null : Text(error, style: TextStyle(color: Theme.of(context).colorScheme.error)),
          value: asBool(store[key]),
          onChanged: set,
        );
      case 'choice' || 'child' || 'staff':
        final isId = asString(field['type']) != 'choice' || options.keys.every((k) => int.tryParse(k) != null);
        final current = store[key]?.toString();
        return DropdownButtonFormField<String?>(
          initialValue: options.containsKey(current) ? current : null,
          isExpanded: true,
          decoration: InputDecoration(labelText: _label(field), errorText: error),
          items: [
            if (!asBool(field['required'])) const DropdownMenuItem<String?>(value: null, child: Text('Not set')),
            ...options.entries.map((o) => DropdownMenuItem<String?>(value: o.key, child: Text('${o.value}'))),
          ],
          onChanged: (v) => set(v == null ? null : (isId ? int.tryParse(v) ?? v : v)),
        );
      case 'children':
        return MultiSelectField<int>(
          label: _label(field),
          icon: Icons.child_care_outlined,
          errorText: error,
          options: options.entries.map((o) => PickOption(int.parse(o.key), '${o.value}')).toList(),
          selected: (store[key] as List? ?? const []).map((e) => asInt(e)).whereType<int>().toList(),
          onChanged: set,
        );
      case 'file':
        return _withError(
          FilePickerField(
            label: _label(field),
            files: _files[key] ?? const [],
            onChanged: (files) => setState(() => _files[key] = files),
          ),
          error,
        );
      default:
        return TextField(
          controller: _controller(path, store[key]),
          decoration: InputDecoration(labelText: _label(field), errorText: error),
        );
    }
  }

  Widget _withError(Widget child, String? error) => error == null
      ? child
      : Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            child,
            Padding(
              padding: const EdgeInsets.only(top: 4, left: 12),
              child: Text(error, style: TextStyle(color: Theme.of(context).colorScheme.error, fontSize: 12)),
            ),
          ],
        );

  /// Fixed sub fields saved together (outing checklist / card, evacuation map details).
  Widget _group(Map<String, dynamic> field) {
    final key = asString(field['key'])!;
    final group = Map<String, dynamic>.from(asMap(_values[key]));
    _values[key] = group;
    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text('${field['label']}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
          const SizedBox(height: 8),
          for (final sub in asMapList(field['fields']))
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: _field(sub, asString(sub['key'])!, group, '$key.${sub['key']}'),
            ),
        ],
      ),
    );
  }

  /// Repeating rows (fire risk assessment hazards) that can be added and removed.
  Widget _items(Map<String, dynamic> field) {
    final key = asString(field['key'])!;
    final rows = asMapList(_values[key]).map(Map<String, dynamic>.from).toList();
    _values[key] = rows;
    final itemLabel = asString(field['item_label']) ?? 'Item';
    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(child: Text(_label(field), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15))),
              CountBadge('${rows.length}'),
            ],
          ),
          if (_error?.fieldError(key) != null)
            Text(_error!.fieldError(key)!, style: TextStyle(color: Theme.of(context).colorScheme.error, fontSize: 12)),
          const SizedBox(height: 6),
          for (var i = 0; i < rows.length; i++)
            Theme(
              data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
              child: ExpansionTile(
                key: ValueKey('$key-$i-${rows.length}'),
                tilePadding: EdgeInsets.zero,
                title: Text(
                  _text['$key.$i.hazard']?.text.isNotEmpty == true
                      ? _text['$key.$i.hazard']!.text
                      : (asString(rows[i].values.firstOrNull) ?? '$itemLabel ${i + 1}'),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                trailing: IconButton(
                  tooltip: 'Remove',
                  icon: const Icon(Icons.delete_outline),
                  onPressed: () => setState(() {
                    _syncItemText(key, rows, field);
                    rows.removeAt(i);
                    _text.removeWhere((path, c) => path.startsWith('$key.'));
                  }),
                ),
                children: [
                  for (final sub in asMapList(field['fields']))
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: _field(sub, asString(sub['key'])!, rows[i], '$key.$i.${sub['key']}'),
                    ),
                ],
              ),
            ),
          OutlinedButton.icon(
            onPressed: () => setState(() {
              _syncItemText(key, rows, field);
              rows.add({});
            }),
            icon: const Icon(Icons.add),
            label: Text('Add ${itemLabel.toLowerCase()}'),
          ),
        ],
      ),
    );
  }

  /// Copies typed text back into the rows before the list changes shape.
  void _syncItemText(String key, List<Map<String, dynamic>> rows, Map<String, dynamic> field) {
    for (var i = 0; i < rows.length; i++) {
      for (final sub in asMapList(field['fields'])) {
        final c = _text['$key.$i.${sub['key']}'];
        if (c != null) rows[i][asString(sub['key'])!] = c.text;
      }
    }
  }
}
