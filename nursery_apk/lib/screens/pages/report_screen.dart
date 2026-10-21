import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../navigation/app_navigator.dart';
import '../../navigation/menu_catalog.dart';
import '../../services/operations_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';

/// One website report: choose a date range and download it as PDF / CSV, or open the records.
class ReportScreen extends StatefulWidget {
  const ReportScreen({super.key, required this.reportKey, this.title});

  final String reportKey;
  final String? title;

  @override
  State<ReportScreen> createState() => _ReportScreenState();
}

class _ReportScreenState extends State<ReportScreen> {
  static const _info = <String, (String, String, TargetType?, String?)>{
    'attendance': (
      'Attendance Reports',
      'Sign in / sign out records for the selected dates.',
      TargetType.native,
      'attendance',
    ),
    'child-logs': (
      'Child Reports',
      'Every daily log recorded for children in the date range.',
      TargetType.native,
      'log_modules',
    ),
    'staff-activity': (
      'Staff Reports',
      'What each staff member recorded and when.',
      TargetType.native,
      'staff',
    ),
    'incidents': (
      'Incident Reports',
      'Incident evidence with filters and exports.',
      TargetType.logs,
      'incident-reports',
    ),
    'medical-events': (
      'Medical Events',
      'Medication, vaccines, temperatures, health and doctor visits.',
      TargetType.logs,
      'medicines',
    ),
    'sleep': (
      'Sleep Reports',
      'Sleep start, end and duration per child.',
      TargetType.logs,
      'sleeps',
    ),
    'meals-intake': (
      'Meals & Intake',
      'Bottles, solids, cups, nursing and pumping records.',
      TargetType.logs,
      'bottles',
    ),
    'risk-compliance': (
      'Risk Compliance Report',
      'Daily and weekly risk assessment completion.',
      TargetType.native,
      'risk_assessment',
    ),
    'parent-communication': (
      'Parent Communication',
      'Messages and diary updates shared with parents.',
      TargetType.logs,
      'messages',
    ),
  };

  late DateTime _from = DateTime.now().subtract(const Duration(days: 7));
  DateTime _to = DateTime.now();
  List<String> _formats = [];
  bool _loading = true;
  Map<String, dynamic>? _report;
  final Map<String, dynamic> _filters = {};
  final Map<String, TextEditingController> _search = {};
  int _page = 1;
  bool _loadingReport = false;
  int _reportRequest = 0;

  Map<String, dynamic> get _query => {
    'from': Fmt.apiDate(_from),
    'to': Fmt.apiDate(_to),
    ..._filters,
    for (final entry in _search.entries) entry.key: entry.value.text.trim(),
  };

  Future<void> _loadReport({int page = 1}) async {
    final request = ++_reportRequest;
    setState(() => _loadingReport = true);
    try {
      final data = await context.read<OperationsService>().report(
        widget.reportKey,
        {..._query, 'page': page},
      );
      if (mounted && request == _reportRequest) {
        setState(() {
          _report = data;
          _page = page;
        });
      }
    } on ApiException catch (e) {
      if (mounted && request == _reportRequest) showError(context, e);
    } finally {
      if (mounted && request == _reportRequest) {
        setState(() => _loadingReport = false);
      }
    }
  }

  @override
  void dispose() {
    for (final c in _search.values) {
      c.dispose();
    }
    super.dispose();
  }

  @override
  void initState() {
    super.initState();
    _loadFormats();
    _loadReport();
  }

  Future<void> _loadFormats() async {
    setState(() => _loading = true);
    try {
      final exports = await context.read<OperationsService>().exports();
      final prefix = 'reports.${widget.reportKey}.';
      if (mounted) {
        setState(
          () => _formats = exports
              .map((e) => asString(e['key']) ?? '')
              .where((k) => k.startsWith(prefix))
              .map((k) => k.substring(prefix.length))
              .toList(),
        );
      }
    } on ApiException catch (e) {
      if (mounted) showError(context, e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _download(String format) async {
    final ops = context.read<OperationsService>();
    final path = await runWithProgress(
      context,
      () => ops.downloadExport(
        'reports.${widget.reportKey}.$format',
        query: _query,
      ),
    );
    if (path == null) return;
    final result = await OpenFilex.open(path);
    if (result.type != ResultType.done && mounted) {
      showMessage(context, 'Saved to $path');
    }
  }

  @override
  Widget build(BuildContext context) {
    final info = _info[widget.reportKey];
    final title = widget.title ?? info?.$1 ?? 'Report';
    return RefPage(
      title: title,
      headerTitle: title,
      headerSubtitle: info?.$2,
      loading: _loading,
      onRefresh: () async {
        await _loadFormats();
        if (mounted) await _loadReport();
      },
      children: [
        const SectionTitle(
          'Date range',
          caption: 'The report covers these dates.',
        ),
        AppCard(
          child: Row(
            children: [
              const ToneIcon(Icons.date_range, tone: Tone.teal),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  '${Fmt.date(_from)}  –  ${Fmt.date(_to)}',
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              TextButton(
                onPressed: () async {
                  final range = await showDateRangePicker(
                    context: context,
                    firstDate: DateTime(2020),
                    lastDate: DateTime.now().add(const Duration(days: 365)),
                    initialDateRange: DateTimeRange(start: _from, end: _to),
                  );
                  if (range != null) {
                    setState(() => (_from = range.start, _to = range.end));
                    _loadReport();
                  }
                },
                child: const Text('Change'),
              ),
            ],
          ),
        ),
        const SectionTitle('Filters'),
        for (final field in asMapList(_report?['filters']))
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: field['type'] == 'choice'
                ? DropdownButtonFormField<String>(
                    initialValue: _filters[field['key']]?.toString() ?? '',
                    isExpanded: true,
                    decoration: InputDecoration(labelText: '${field['label']}'),
                    items: [
                      for (final option in asMap(field['options']).entries)
                        DropdownMenuItem(
                          value: option.key,
                          child: Text('${option.value}'),
                        ),
                    ],
                    onChanged: (value) =>
                        setState(() => _filters['${field['key']}'] = value),
                  )
                : TextField(
                    controller: _search.putIfAbsent(
                      '${field['key']}',
                      () => TextEditingController(),
                    ),
                    decoration: InputDecoration(labelText: '${field['label']}'),
                  ),
          ),
        FilledButton.icon(
          onPressed: _loadingReport ? null : () => _loadReport(),
          icon: const Icon(Icons.filter_alt_outlined),
          label: const Text('Apply filters'),
        ),
        const SectionTitle('Results'),
        if (_loadingReport) const LinearProgressIndicator(),
        for (final table in asMapList(_report?['tables']))
          AppCard(
            margin: const EdgeInsets.only(bottom: 12),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: DataTable(
                dataRowMinHeight: 40,
                dataRowMaxHeight: 120,
                columns: [
                  for (final column in table['columns'] as List)
                    DataColumn(label: Text('$column')),
                ],
                rows: [
                  for (final row in table['rows'] as List)
                    DataRow(
                      cells: [
                        for (final cell in row as List)
                          DataCell(
                            SizedBox(
                              width: 180,
                              child: Text(
                                '$cell',
                                maxLines: 5,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ),
                      ],
                    ),
                ],
              ),
            ),
          ),
        if (!_loadingReport &&
            asMapList(
              _report?['tables'],
            ).every((t) => (t['rows'] as List).isEmpty))
          const InlineEmpty('No results for these filters.'),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Expanded(
              child: TextButton(
                onPressed: !_loadingReport && _page > 1
                    ? () => _loadReport(page: _page - 1)
                    : null,
                child: const Text('Previous'),
              ),
            ),
            Expanded(
              child: Text(
                'Page $_page of ${_report?['last_page'] ?? 1}',
                textAlign: TextAlign.center,
              ),
            ),
            Expanded(
              child: TextButton(
                onPressed:
                    !_loadingReport &&
                        _page < (asInt(_report?['last_page']) ?? 1)
                    ? () => _loadReport(page: _page + 1)
                    : null,
                child: const Text('Next'),
              ),
            ),
          ],
        ),
        const SectionTitle('Download'),
        if (!_loading && _formats.isEmpty)
          const InlineEmpty('This report has no downloads for your account.'),
        for (final format in _formats) ...[
          AppCard(
            onTap: () => _download(format),
            child: Row(
              children: [
                ToneIcon(
                  format == 'pdf'
                      ? Icons.picture_as_pdf_outlined
                      : Icons.table_chart_outlined,
                  tone: format == 'pdf' ? Tone.red : Tone.green,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'Download ${format.toUpperCase()}',
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                ),
                const Icon(Icons.download_outlined, color: AppColors.primary),
              ],
            ),
          ),
          const SizedBox(height: 10),
        ],
        if (info?.$3 != null) ...[
          const SectionTitle('Records'),
          AppCard(
            onTap: () =>
                AppNavigator.open(context, info!.$3!, info.$4!, title: title),
            child: const Row(
              children: [
                ToneIcon(Icons.list_alt, tone: Tone.blue),
                SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'Open records in the app',
                    style: TextStyle(fontWeight: FontWeight.w800),
                  ),
                ),
                Icon(Icons.chevron_right),
              ],
            ),
          ),
        ],
      ],
    );
  }
}
