import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/utils/formatters.dart';
import '../../models/log_module.dart';
import '../../models/log_record.dart';
import '../../providers/paged_list_controller.dart';
import '../../services/nursery_service.dart';
import '../../widgets/common.dart';
import '../../widgets/paged_list_view.dart';
import '../../widgets/ref_widgets.dart';
import '../../core/theme/app_theme.dart';
import 'log_detail_screen.dart';
import 'log_form_screen.dart';

/// Records of one module, optionally filtered by date and/or child.
class LogListScreen extends StatefulWidget {
  const LogListScreen({super.key, required this.module, this.childId, this.childName});

  final LogModule module;
  final int? childId;
  final String? childName;

  @override
  State<LogListScreen> createState() => _LogListScreenState();
}

class _LogListScreenState extends State<LogListScreen> {
  late final PagedListController<LogRecord> _list;
  DateTime? _date;

  @override
  void initState() {
    super.initState();
    _list = PagedListController(_loader())..refresh();
  }

  PageLoader<LogRecord> _loader() {
    final service = context.read<NurseryService>();
    return (page) => service.logs(widget.module.key, page: page, date: _date == null ? null : Fmt.apiDate(_date!), childId: widget.childId);
  }

  @override
  void dispose() {
    _list.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _date ?? DateTime.now(),
      firstDate: DateTime(2020),
      lastDate: DateTime.now().add(const Duration(days: 365)),
    );
    if (picked != null) {
      setState(() => _date = picked);
      _list.reset(_loader());
    }
  }

  Future<void> _add() async {
    final saved = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => LogFormScreen(
          module: widget.module,
          initialValues: {
            if (widget.childId != null) 'child_ids': [widget.childId],
          },
        ),
      ),
    );
    if (saved == true) _list.refresh();
  }

  @override
  Widget build(BuildContext context) {
    final tone = Tone.forModule(widget.module.key);
    final title = widget.childName == null ? widget.module.label : '${widget.module.label} · ${widget.childName}';
    return ListenableBuilder(
      listenable: _list,
      builder: (context, _) => RefPage(
        title: title,
        headerTitle: widget.module.label,
        headerSubtitle:
            'View and add ${widget.module.label.toLowerCase()} records${widget.childName == null ? '' : ' for ${widget.childName}'}.',
        loading: _list.isLoading,
        onRefresh: _list.refresh,
        fab: FloatingActionButton.extended(onPressed: _add, icon: const Icon(Icons.add), label: const Text('Add')),
        body: PagedListView<LogRecord>(
          controller: _list,
          padding: const EdgeInsets.fromLTRB(14, 6, 14, 100),
          emptyIcon: widget.module.icon,
          emptyMessage: 'No ${widget.module.label.toLowerCase()} records yet',
          header: SectionTitle(
            'Records',
            caption: _date == null ? 'All dates · ${_list.total} records' : 'Showing ${Fmt.date(_date)}',
            padding: const EdgeInsets.fromLTRB(2, 4, 2, 4),
            trailing: _date == null
                ? TextButton.icon(
                    onPressed: _pickDate,
                    icon: const Icon(Icons.filter_alt_outlined, size: 18),
                    label: const Text('Date filter'),
                  )
                : InputChip(
                    label: Text(Fmt.date(_date)),
                    onPressed: _pickDate,
                    onDeleted: () {
                      setState(() => _date = null);
                      _list.reset(_loader());
                    },
                  ),
          ),
          itemBuilder: (context, record) => AppCard(
            onTap: () async {
              final changed = await Navigator.of(context).push<bool>(
                MaterialPageRoute(
                  builder: (_) => LogDetailScreen(module: widget.module, recordId: record.id),
                ),
              );
              if (changed == true) _list.refresh();
            },
            child: Row(
              children: [
                if (record.images.isNotEmpty && record.images.first.url != null)
                  NetworkThumb(url: record.images.first.url!, size: 44)
                else
                  ToneIcon(widget.module.icon, tone: tone),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        record.childNames.isEmpty ? record.moduleLabel : record.childNames,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontWeight: FontWeight.w800),
                      ),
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
                Text(
                  Fmt.dateTime(record.time),
                  textAlign: TextAlign.end,
                  style: const TextStyle(color: AppColors.muted, fontSize: 11.5),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// Up to three filled-in values of a record ("Type: wet · Quantity: 2"), or who recorded it.
String logRecordSummary(LogRecord record) {
  const skip = {'room_id', 'child_ids', 'date', 'time', 'start_time', 'end_time'};
  final parts = record.values.entries
      .where((e) => !skip.contains(e.key) && e.value != null && e.value != false && !const {'', '0', '0.00'}.contains(e.value.toString()))
      .take(3)
      .map((e) => e.value == true ? Fmt.humanize(e.key) : '${Fmt.humanize(e.key)}: ${_readable(e.value)}');
  final text = parts.join(' · ');
  return text.isEmpty ? (record.userName == null ? '' : 'By ${record.userName}') : text;
}

/// "sign_in" -> "Sign in"; lists joined with commas; free text unchanged.
String _readable(Object? value) {
  if (value is List) return value.map(_readable).join(', ');
  final text = value.toString();
  return RegExp(r'^[a-z]+(_[a-z]+)+$').hasMatch(text) ? Fmt.humanize(text) : text;
}
