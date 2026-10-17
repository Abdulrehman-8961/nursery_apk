import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../services/operations_service.dart';
import '../../services/records_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';

enum _Kind { text, multiline, number, date, flag, choice }

class _Field {
  const _Field(this.key, this.label, [this.kind = _Kind.text, this.options = const {}]);

  final String key;
  final String label;
  final _Kind kind;
  final Map<String, String> options;
}

/// Renders a list of fields grouped under headings and keeps their values.
class _FieldValues {
  final Map<String, TextEditingController> text = {};
  final Map<String, dynamic> other = {};

  void load(List<(String, List<_Field>)> groups, Map<String, dynamic> data) {
    for (final (_, fields) in groups) {
      for (final f in fields) {
        switch (f.kind) {
          case _Kind.text || _Kind.multiline || _Kind.number:
            text.putIfAbsent(f.key, TextEditingController.new).text = data[f.key] == null ? '' : '${data[f.key]}';
          case _Kind.flag:
            other[f.key] = asBool(data[f.key]);
          case _Kind.date || _Kind.choice:
            other[f.key] = asString(data[f.key]);
        }
      }
    }
  }

  Map<String, dynamic> toJson() => {
    for (final e in text.entries) e.key: e.value.text.trim().isEmpty ? null : e.value.text.trim(),
    ...other,
  };

  void dispose() {
    for (final c in text.values) {
      c.dispose();
    }
  }
}

List<Widget> _buildGroups(
  BuildContext context,
  List<(String, List<_Field>)> groups,
  _FieldValues values,
  ApiException? error,
  VoidCallback refresh,
) => [
  for (final (heading, fields) in groups)
    AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(heading, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
          const SizedBox(height: 10),
          for (final f in fields)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: switch (f.kind) {
                _Kind.flag => CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  controlAffinity: ListTileControlAffinity.leading,
                  title: Text(f.label, style: const TextStyle(fontSize: 13.5)),
                  subtitle: error?.fieldError(f.key) == null
                      ? null
                      : Text(error!.fieldError(f.key)!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                  value: asBool(values.other[f.key]),
                  onChanged: (v) {
                    values.other[f.key] = v ?? false;
                    refresh();
                  },
                ),
                _Kind.date => DateField(
                  label: f.label,
                  value: asString(values.other[f.key]),
                  onChanged: (v) {
                    values.other[f.key] = v;
                    refresh();
                  },
                ),
                _Kind.choice => DropdownButtonFormField<String?>(
                  initialValue: f.options.containsKey(values.other[f.key]) ? values.other[f.key] as String : null,
                  isExpanded: true,
                  decoration: InputDecoration(labelText: f.label, errorText: error?.fieldError(f.key)),
                  items: [
                    const DropdownMenuItem<String?>(value: null, child: Text('Not set')),
                    ...f.options.entries.map((o) => DropdownMenuItem<String?>(value: o.key, child: Text(o.value))),
                  ],
                  onChanged: (v) {
                    values.other[f.key] = v;
                    refresh();
                  },
                ),
                _ => TextField(
                  controller: values.text.putIfAbsent(f.key, TextEditingController.new),
                  keyboardType: f.kind == _Kind.number ? const TextInputType.numberWithOptions(decimal: true) : null,
                  minLines: f.kind == _Kind.multiline ? 2 : 1,
                  maxLines: f.kind == _Kind.multiline ? 6 : 1,
                  decoration: InputDecoration(labelText: f.label, errorText: error?.fieldError(f.key)),
                ),
              },
            ),
        ],
      ),
    ),
];

Widget _statusChips(String status, ValueChanged<String> onChanged) => Wrap(
  spacing: 8,
  children: [
    for (final (value, label) in const [('draft', 'Draft'), ('completed', 'Completed')])
      ChoiceChip(label: Text(label), selected: status == value, showCheckmark: false, onSelected: (_) => onChanged(value)),
  ],
);

Future<void> _downloadPdf(BuildContext context, String key, int id) async {
  final ops = context.read<OperationsService>();
  final path = await runWithProgress(context, () => ops.downloadExport(key, id: id));
  if (path != null) await OpenFilex.open(path);
}

/// The website's employment agreement for one staff member (owner only).
class StaffContractScreen extends StatefulWidget {
  const StaffContractScreen({super.key, required this.staffId});

  final int staffId;

  @override
  State<StaffContractScreen> createState() => _StaffContractScreenState();
}

class _StaffContractScreenState extends State<StaffContractScreen> {
  static const _groups = <(String, List<_Field>)>[
    ('Employee', [
      _Field('job_title', 'Job title'),
      _Field('employment_start_date', 'Employment start date', _Kind.date),
      _Field('employee_address', 'Employee address', _Kind.multiline),
      _Field('mobile_number', 'Mobile number'),
      _Field('emergency_contact_name', 'Emergency contact name'),
      _Field('emergency_contact_number', 'Emergency contact number'),
      _Field('national_insurance_number', 'National Insurance number'),
      _Field('dbs_number', 'DBS number'),
    ]),
    ('Pay', [
      _Field('total_hours_per_week', 'Total hours per week', _Kind.number),
      _Field('payment_per_hour', 'Payment per hour (£)', _Kind.number),
      _Field('weekly_total', 'Weekly total (£)', _Kind.number),
      _Field('monthly_wage', 'Monthly wage (£)', _Kind.number),
    ]),
    ('Bank details', [
      _Field('bank_account_holder', 'Account holder name'),
      _Field('bank_address', 'Bank account address', _Kind.multiline),
      _Field('bank_account_number', 'Account number'),
      _Field('bank_sort_code', 'Sort code'),
    ]),
    ('Terms', [
      _Field('payment_consent', 'Consent to monthly wage payment', _Kind.flag),
      _Field('holiday_terms_accepted', 'Holiday terms accepted', _Kind.flag),
      _Field('key_worker_terms_accepted', 'Responsibilities and employment terms accepted', _Kind.flag),
      _Field('own_child_clause_applies', 'Own child clause applies', _Kind.flag),
      _Field('custom_terms', 'Additional terms', _Kind.multiline),
    ]),
    ('Signatures', [
      _Field('employee_signature', 'Employee signature (typed name)'),
      _Field('employee_signed_on', 'Employee signed on', _Kind.date),
      _Field('employer_name', 'Employer / childminder name'),
      _Field('employer_signature', 'Employer signature (typed name)'),
      _Field('employer_signed_on', 'Employer signed on', _Kind.date),
    ]),
  ];

  Map<String, dynamic>? _data;
  Object? _loadError;
  final _values = _FieldValues();
  final Map<String, TextEditingController> _hours = {};
  String _status = 'draft';
  bool _saving = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _values.dispose();
    for (final c in _hours.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final data = await context.read<RecordsService>().staffContract(widget.staffId);
      _apply(data);
    } catch (e) {
      if (mounted) setState(() => _loadError = e);
    }
  }

  void _apply(Map<String, dynamic> data) {
    if (!mounted) return;
    final contract = asMap(data['contract']);
    _values.load(_groups, contract);
    asMap(data['working_days']).forEach((day, _) {
      _hours.putIfAbsent(day, TextEditingController.new).text = asString(asMap(contract['working_hours'])[day]) ?? '';
    });
    setState(() {
      _data = data;
      _status = asString(contract['status']) ?? 'draft';
    });
  }

  Future<void> _save() async {
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final data = await context.read<RecordsService>().saveStaffContract(widget.staffId, {
        ..._values.toJson(),
        'status': _status,
        'working_hours': {for (final e in _hours.entries) e.key: e.value.text.trim()},
      });
      _apply(data);
      if (mounted) showMessage(context, _status == 'completed' ? 'Employment agreement completed' : 'Employment agreement draft saved');
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final staff = asMap(_data?['staff']);
    final days = asMap(_data?['working_days']);
    return Scaffold(
      appBar: AppBar(
        title: Text(_data == null ? 'Employment agreement' : 'Contract · ${staff['name']}'),
        actions: [
          IconButton(
            tooltip: 'Download PDF',
            icon: const Icon(Icons.picture_as_pdf_outlined),
            onPressed: () => _downloadPdf(context, 'staff-contract.pdf', widget.staffId),
          ),
        ],
      ),
      body: _data == null
          ? (_loadError != null ? ErrorView(error: _loadError!, onRetry: _load) : const LoadingView())
          : ListView(
              padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
              children: [
                AppCard(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Status', style: TextStyle(fontWeight: FontWeight.w800)),
                      const SizedBox(height: 6),
                      _statusChips(_status, (v) => setState(() => _status = v)),
                      if (_status == 'completed')
                        Padding(
                          padding: const EdgeInsets.only(top: 6),
                          child: Text(
                            'Completing needs every employee, pay, bank and signature field, working hours and the three confirmations.',
                            style: TextStyle(color: Tone.amber.fg, fontSize: 12),
                          ),
                        ),
                    ],
                  ),
                ),
                ..._buildGroups(context, _groups.sublist(0, 2), _values, _error, () => setState(() {})),
                AppCard(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('Working hours', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                      if (_error?.fieldError('working_hours.monday') != null)
                        Text(_error!.fieldError('working_hours.monday')!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                      const SizedBox(height: 10),
                      for (final e in days.entries)
                        Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: TextField(
                            controller: _hours.putIfAbsent(e.key, TextEditingController.new),
                            decoration: InputDecoration(labelText: '${e.value}', hintText: 'e.g. 8:00 – 16:00', isDense: true),
                          ),
                        ),
                    ],
                  ),
                ),
                ..._buildGroups(context, _groups.sublist(2), _values, _error, () => setState(() {})),
              ],
            ),
      bottomNavigationBar: _data == null ? null : _SaveBar(error: _error, saving: _saving, onSave: _save, label: 'Save agreement'),
    );
  }
}

/// The website's two references for one staff member (owner only).
class StaffReferencesScreen extends StatefulWidget {
  const StaffReferencesScreen({super.key, required this.staffId});

  final int staffId;

  @override
  State<StaffReferencesScreen> createState() => _StaffReferencesScreenState();
}

class _StaffReferencesScreenState extends State<StaffReferencesScreen> {
  Map<String, dynamic>? _data;
  Object? _loadError;
  int _number = 1;
  final _values = {1: _FieldValues(), 2: _FieldValues()};
  final _status = {1: 'draft', 2: 'draft'};
  bool _saving = false;
  ApiException? _error;

  List<(String, List<_Field>)> _groups(Map<String, dynamic> data) {
    Map<String, String> opts(String key) => asMap(data[key]).map((k, v) => MapEntry(k, '$v'));
    return [
      ('Referee', [
        const _Field('candidate_position', 'Position applied for'),
        const _Field('referee_name', 'Referee name'),
        const _Field('referee_job_organisation', 'Referee job title / organisation'),
        const _Field('relationship_to_candidate', 'Relationship to candidate'),
        const _Field('referee_email', 'Referee email'),
        const _Field('referee_phone', 'Referee telephone'),
        const _Field('known_duration', 'How long known'),
      ]),
      ('Reference', [
        const _Field('reliability_attendance', 'Reliability and attendance', _Kind.multiline),
        const _Field('professionalism_attitude', 'Professionalism and attitude', _Kind.multiline),
        const _Field('children_colleagues', 'With children and colleagues', _Kind.multiline),
        const _Field('suitability_role', 'Suitability for the role', _Kind.multiline),
        _Field('safeguarding_concern', 'Any safeguarding concern?', _Kind.choice, opts('safeguarding_options')),
        const _Field('safeguarding_details', 'Safeguarding details', _Kind.multiline),
        _Field('recommendation', 'Would you recommend?', _Kind.choice, opts('recommendations')),
        const _Field('referee_signature', 'Referee signature (typed name)'),
        const _Field('referee_signed_on', 'Referee signed on', _Kind.date),
      ]),
      ('Office use', [
        const _Field('received', 'Reference received', _Kind.flag),
        const _Field('checked_by', 'Checked by'),
        const _Field('checked_on', 'Checked on', _Kind.date),
        _Field('outcome', 'Outcome', _Kind.choice, opts('outcomes')),
        const _Field('office_notes', 'Office notes', _Kind.multiline),
      ]),
    ];
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final v in _values.values) {
      v.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    try {
      _apply(await context.read<RecordsService>().staffReferences(widget.staffId));
    } catch (e) {
      if (mounted) setState(() => _loadError = e);
    }
  }

  void _apply(Map<String, dynamic> data) {
    if (!mounted) return;
    for (final ref in asMapList(data['references'])) {
      final n = asInt(ref['number']) ?? 1;
      _values[n]!.load(_groups(data), ref);
      _status[n] = asString(ref['status']) ?? 'draft';
    }
    setState(() => _data = data);
  }

  Future<void> _save() async {
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final data = await context.read<RecordsService>().saveStaffReference(widget.staffId, _number, {
        ..._values[_number]!.toJson(),
        'status': _status[_number],
      });
      _apply(data);
      if (mounted) showMessage(context, 'Reference $_number ${_status[_number] == 'completed' ? 'completed' : 'draft saved'}');
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final staff = asMap(_data?['staff']);
    return Scaffold(
      appBar: AppBar(
        title: Text(_data == null ? 'References' : 'References · ${staff['name']}'),
        actions: [
          IconButton(
            tooltip: 'Download PDF',
            icon: const Icon(Icons.picture_as_pdf_outlined),
            onPressed: () => _downloadPdf(context, 'staff-references.pdf', widget.staffId),
          ),
        ],
      ),
      body: _data == null
          ? (_loadError != null ? ErrorView(error: _loadError!, onRetry: _load) : const LoadingView())
          : ListView(
              padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
              children: [
                SegmentedButton<int>(
                  segments: [
                    for (final ref in asMapList(_data!['references']))
                      ButtonSegment(
                        value: asInt(ref['number']) ?? 1,
                        label: Text('Reference ${ref['number']}'),
                        icon: Icon(asString(ref['status']) == 'completed' ? Icons.check_circle : Icons.radio_button_unchecked, size: 16),
                      ),
                  ],
                  selected: {_number},
                  onSelectionChanged: (s) => setState(() {
                    _number = s.first;
                    _error = null;
                  }),
                ),
                const SizedBox(height: 10),
                AppCard(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Status', style: TextStyle(fontWeight: FontWeight.w800)),
                      const SizedBox(height: 6),
                      _statusChips(_status[_number]!, (v) => setState(() => _status[_number] = v)),
                    ],
                  ),
                ),
                ..._buildGroups(context, _groups(_data!), _values[_number]!, _error, () => setState(() {})),
              ],
            ),
      bottomNavigationBar: _data == null
          ? null
          : _SaveBar(error: _error, saving: _saving, onSave: _save, label: 'Save reference $_number'),
    );
  }
}

class _SaveBar extends StatelessWidget {
  const _SaveBar({required this.error, required this.saving, required this.onSave, required this.label});

  final ApiException? error;
  final bool saving;
  final VoidCallback onSave;
  final String label;

  @override
  Widget build(BuildContext context) => SafeArea(
    child: Padding(
      padding: const EdgeInsets.all(12),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          FormErrorBanner(error: error),
          FilledButton.icon(onPressed: saving ? null : onSave, icon: const Icon(Icons.check), label: Text(saving ? 'Saving…' : label)),
        ],
      ),
    ),
  );
}
