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
    'attendance': ('Attendance Reports', 'Sign in / sign out records for the selected dates.', TargetType.native, 'attendance'),
    'child-logs': ('Child Reports', 'Every daily log recorded for children in the date range.', TargetType.native, 'log_modules'),
    'staff-activity': ('Staff Reports', 'What each staff member recorded and when.', TargetType.native, 'staff'),
    'incidents': ('Incident Reports', 'Incident evidence with filters and exports.', TargetType.logs, 'incident-reports'),
    'medical-events': ('Medical Events', 'Medication, vaccines, temperatures, health and doctor visits.', TargetType.logs, 'medicines'),
    'sleep': ('Sleep Reports', 'Sleep start, end and duration per child.', TargetType.logs, 'sleeps'),
    'meals-intake': ('Meals & Intake', 'Bottles, solids, cups, nursing and pumping records.', TargetType.logs, 'bottles'),
    'risk-compliance': ('Risk Compliance Report', 'Daily and weekly risk assessment completion.', TargetType.native, 'risk_assessment'),
    'parent-communication': ('Parent Communication', 'Messages and diary updates shared with parents.', TargetType.logs, 'messages'),
  };

  late DateTime _from = DateTime.now().subtract(const Duration(days: 7));
  DateTime _to = DateTime.now();
  List<String> _formats = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadFormats();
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
      () => ops.downloadExport('reports.${widget.reportKey}.$format', query: {'from': Fmt.apiDate(_from), 'to': Fmt.apiDate(_to)}),
    );
    if (path == null) return;
    final result = await OpenFilex.open(path);
    if (result.type != ResultType.done && mounted) showMessage(context, 'Saved to $path');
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
      onRefresh: _loadFormats,
      children: [
        const SectionTitle('Date range', caption: 'The report covers these dates.'),
        AppCard(
          child: Row(
            children: [
              const ToneIcon(Icons.date_range, tone: Tone.teal),
              const SizedBox(width: 12),
              Expanded(
                child: Text('${Fmt.date(_from)}  –  ${Fmt.date(_to)}', style: const TextStyle(fontWeight: FontWeight.w700)),
              ),
              TextButton(
                onPressed: () async {
                  final range = await showDateRangePicker(
                    context: context,
                    firstDate: DateTime(2020),
                    lastDate: DateTime.now().add(const Duration(days: 365)),
                    initialDateRange: DateTimeRange(start: _from, end: _to),
                  );
                  if (range != null) setState(() => (_from = range.start, _to = range.end));
                },
                child: const Text('Change'),
              ),
            ],
          ),
        ),
        const SectionTitle('Download'),
        if (!_loading && _formats.isEmpty) const InlineEmpty('This report has no downloads for your account.'),
        for (final format in _formats) ...[
          AppCard(
            onTap: () => _download(format),
            child: Row(
              children: [
                ToneIcon(
                  format == 'pdf' ? Icons.picture_as_pdf_outlined : Icons.table_chart_outlined,
                  tone: format == 'pdf' ? Tone.red : Tone.green,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text('Download ${format.toUpperCase()}', style: const TextStyle(fontWeight: FontWeight.w800)),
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
            onTap: () => AppNavigator.open(context, info!.$3!, info.$4!, title: title),
            child: const Row(
              children: [
                ToneIcon(Icons.list_alt, tone: Tone.blue),
                SizedBox(width: 12),
                Expanded(
                  child: Text('Open records in the app', style: TextStyle(fontWeight: FontWeight.w800)),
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
