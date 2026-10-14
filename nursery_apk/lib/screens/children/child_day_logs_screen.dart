import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../models/log_module.dart';
import '../../models/log_record.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';
import '../logs/log_detail_screen.dart';
import '../logs/log_form_screen.dart';
import '../logs/log_list_screen.dart';

/// Everything recorded for one child on one day (today by default), all log types together.
class ChildDayLogsScreen extends StatefulWidget {
  const ChildDayLogsScreen({super.key, required this.childId, required this.childName, this.roomId});

  final int childId;
  final String childName;
  final int? roomId;

  @override
  State<ChildDayLogsScreen> createState() => _ChildDayLogsScreenState();
}

class _ChildDayLogsScreenState extends State<ChildDayLogsScreen> with LiveRefresh<ChildDayLogsScreen> {
  DateTime _date = DateTime.now();
  List<LogRecord>? _logs;
  ApiException? _error;
  bool _loading = true;
  int _request = 0;

  bool get _isToday => DateUtils.isSameDay(_date, DateTime.now());

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  Future<void> liveReload() => _load(silent: true);

  Future<void> _load({bool silent = false}) async {
    markLoading();
    final request = ++_request;
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final logs = await context.read<NurseryService>().childDayLogs(widget.childId, date: Fmt.apiDate(_date));
      if (!mounted || request != _request) return;
      setState(() {
        _logs = logs;
        _error = null;
      });
    } on ApiException catch (e) {
      if (!mounted || request != _request) return;
      if (silent && _logs != null) return;
      reportBlocked(context, e);
      setState(() => _error = e);
    } finally {
      if (mounted && request == _request) setState(() => _loading = false);
    }
  }

  void _setDate(DateTime date) {
    setState(() {
      _date = date;
      _logs = null;
    });
    _load();
  }

  Future<void> _open(LogRecord record) async {
    final module = await context.read<LookupProvider>().module(record.module);
    if (module == null || !mounted) return;
    await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => LogDetailScreen(module: module, recordId: record.id),
      ),
    );
  }

  Future<void> _add() async {
    final modules = await context.read<LookupProvider>().modules();
    if (!mounted) return;
    final module = await showModalBottomSheet<LogModule>(
      context: context,
      showDragHandle: true,
      isScrollControlled: true,
      builder: (sheet) => SafeArea(
        child: ConstrainedBox(
          constraints: BoxConstraints(maxHeight: MediaQuery.of(sheet).size.height * 0.75),
          child: ListView(
            shrinkWrap: true,
            children: [
              const Padding(
                padding: EdgeInsets.fromLTRB(20, 0, 20, 8),
                child: Text('Add a log', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
              ),
              for (final m in modules)
                ListTile(
                  leading: ToneIcon(m.icon, tone: Tone.forModule(m.key), size: 34),
                  title: Text(m.label, style: const TextStyle(fontWeight: FontWeight.w700)),
                  onTap: () => Navigator.pop(sheet, m),
                ),
            ],
          ),
        ),
      ),
    );
    if (module == null || !mounted) return;
    await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => LogFormScreen(
          module: module,
          initialValues: {
            'child_ids': [widget.childId],
            'room_id': ?widget.roomId,
            'date': Fmt.apiDate(_date),
          },
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final logs = _logs;
    final dayText = _isToday ? 'today' : 'on ${DateFormat('d MMM yyyy').format(_date)}';

    return RefPage(
      title: 'Logs · ${widget.childName}',
      headerTitle: '${widget.childName}\'s logs',
      headerSubtitle: 'Everything recorded for ${widget.childName} $dayText.',
      loading: _loading,
      onRefresh: _load,
      fab: FloatingActionButton.extended(onPressed: _add, icon: const Icon(Icons.add), label: const Text('Add log')),
      children: [
        AppCard(
          padding: const EdgeInsets.symmetric(horizontal: 4),
          child: Row(
            children: [
              IconButton(onPressed: () => _setDate(_date.subtract(const Duration(days: 1))), icon: const Icon(Icons.chevron_left)),
              Expanded(
                child: InkWell(
                  onTap: () async {
                    final picked = await showDatePicker(
                      context: context,
                      initialDate: _date,
                      firstDate: DateTime(2020),
                      lastDate: DateTime.now().add(const Duration(days: 365)),
                    );
                    if (picked != null) _setDate(picked);
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    child: Text(
                      _isToday ? 'Today' : DateFormat('EEE, d MMM yyyy').format(_date),
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                  ),
                ),
              ),
              IconButton(onPressed: () => _setDate(_date.add(const Duration(days: 1))), icon: const Icon(Icons.chevron_right)),
            ],
          ),
        ),
        if (!_isToday)
          Align(
            alignment: Alignment.centerRight,
            child: TextButton(onPressed: () => _setDate(DateTime.now()), child: const Text('Back to today')),
          ),
        const SizedBox(height: 6),
        if (logs == null && _error != null)
          SizedBox(
            height: 320,
            child: ErrorView(error: _error!, onRetry: _load),
          )
        else if (logs == null)
          const SizedBox.shrink()
        else if (logs.isEmpty)
          AppCard(
            padding: const EdgeInsets.symmetric(vertical: 28, horizontal: 16),
            child: Column(
              children: [
                const ToneIcon(Icons.event_note_outlined, tone: Tone.slate, size: 52),
                const SizedBox(height: 12),
                Text(
                  'No logs recorded $dayText',
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
                ),
                const SizedBox(height: 4),
                Text(
                  'Nothing has been logged for ${widget.childName} $dayText yet.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: AppColors.muted, fontSize: 13),
                ),
              ],
            ),
          )
        else ...[
          SectionTitle(
            '${logs.length} ${logs.length == 1 ? 'log' : 'logs'}',
            caption: 'Newest first',
            padding: const EdgeInsets.fromLTRB(2, 4, 2, 8),
          ),
          for (final record in logs) ...[
            AppCard(
              onTap: () => _open(record),
              child: Row(
                children: [
                  ToneIcon(moduleIcon(record.module), tone: Tone.forModule(record.module)),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(record.moduleLabel, style: const TextStyle(fontWeight: FontWeight.w800)),
                        if (logRecordSummary(record).isNotEmpty)
                          Text(
                            logRecordSummary(record),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: AppColors.muted, fontSize: 12.5),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(Fmt.time(record.time), style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                ],
              ),
            ),
            const SizedBox(height: 8),
          ],
        ],
        const SizedBox(height: 80),
      ],
    );
  }
}
