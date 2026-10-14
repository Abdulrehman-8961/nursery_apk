import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/utils/formatters.dart';
import '../../models/log_module.dart';
import '../../models/log_record.dart';
import '../../services/nursery_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import 'log_form_screen.dart';

/// Pops `true` when the record was changed or deleted.
class LogDetailScreen extends StatefulWidget {
  const LogDetailScreen({super.key, required this.module, required this.recordId});

  final LogModule module;
  final int recordId;

  @override
  State<LogDetailScreen> createState() => _LogDetailScreenState();
}

class _LogDetailScreenState extends State<LogDetailScreen> {
  final _view = GlobalKey<AsyncViewState<LogRecord>>();
  bool _changed = false;
  LogRecord? _record;

  Future<void> _edit() async {
    if (_record == null) return;
    final saved = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => LogFormScreen(module: widget.module, record: _record),
      ),
    );
    if (saved == true) {
      _changed = true;
      _view.currentState?.reload();
    }
  }

  Future<void> _delete() async {
    final ok = await confirm(context, title: 'Delete this ${widget.module.label.toLowerCase()} record?', message: 'This cannot be undone.');
    if (!ok || !mounted) return;
    final service = context.read<NurseryService>();
    final done = await runWithProgress(
      context,
      () => service.deleteLog(widget.module.key, widget.recordId).then((_) => true),
      success: 'Record deleted',
    );
    if (done == true && mounted) Navigator.of(context).pop(true);
  }

  Future<void> _closeIncident() async {
    final service = context.read<NurseryService>();
    final result = await runWithProgress(context, () => service.closeIncident(widget.recordId), success: 'Incident closed');
    if (result != null) {
      _changed = true;
      _view.currentState?.reload();
    }
  }

  Future<void> _stopSleep(LogRecord record) async {
    final service = context.read<NurseryService>();
    final ids = (record.values['child_ids'] as List? ?? const []).map((e) => (e as num).toInt()).toList();
    final result = await runWithProgress(context, () => service.stopSleep(ids));
    if (result != null && mounted) {
      showMessage(context, result.isEmpty ? 'Sleep stopped' : result);
      _changed = true;
      _view.currentState?.reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<NurseryService>();
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) Navigator.of(context).pop(_changed);
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(widget.module.label),
          actions: [
            IconButton(tooltip: 'Edit', icon: const Icon(Icons.edit_outlined), onPressed: _edit),
            IconButton(tooltip: 'Delete', icon: const Icon(Icons.delete_outline), onPressed: _delete),
          ],
        ),
        body: AsyncView<LogRecord>(
          key: _view,
          load: () async => _record = await service.log(widget.module.key, widget.recordId),
          builder: (context, record, _) {
            final isOpenSleep = widget.module.key == 'sleeps' && record.values['end_time'] == null;
            final isOpenIncident = widget.module.key == 'incident-reports' && record.attributes['status'] != 'closed';
            return ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(16),
              children: [
                InfoCard(
                  children: [
                    Row(
                      children: [
                        CircleAvatar(radius: 24, child: Icon(widget.module.icon)),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                record.childNames.isEmpty ? record.moduleLabel : record.childNames,
                                style: Theme.of(context).textTheme.titleMedium,
                              ),
                              Text(Fmt.dateTime(record.time), style: Theme.of(context).textTheme.bodySmall),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const Divider(height: 24),
                    InfoRow('Room', record.roomName, icon: Icons.meeting_room_outlined),
                    InfoRow('Recorded by', record.userName, icon: Icons.person_outline),
                    if (record.attributes['status'] != null)
                      InfoRow('Status', Fmt.humanize('${record.attributes['status']}'), icon: Icons.flag_outlined),
                  ],
                ),
                const SizedBox(height: 12),
                InfoCard(
                  children: [
                    for (final field in widget.module.formFields)
                      if (!{LogFieldType.images, LogFieldType.file}.contains(field.type))
                        InfoRow(Fmt.humanize(field.key), _display(record.values[field.key])),
                  ],
                ),
                if (record.images.isNotEmpty) ...[
                  const SectionHeader('Photos'),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: record.images.where((i) => i.url != null).map((i) => NetworkThumb(url: i.url!, size: 100)).toList(),
                  ),
                ],
                if (record.fileUrl != null) ...[
                  const SectionHeader('File'),
                  Card(
                    child: ListTile(
                      leading: const Icon(Icons.attach_file),
                      title: Text(record.fileName ?? 'Attachment'),
                      subtitle: Text(record.fileUrl!),
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                if (isOpenSleep)
                  FilledButton.icon(
                    onPressed: () => _stopSleep(record),
                    icon: const Icon(Icons.alarm_on),
                    label: const Text('Stop sleeping now'),
                  ),
                if (isOpenIncident)
                  FilledButton.tonalIcon(onPressed: _closeIncident, icon: const Icon(Icons.task_alt), label: const Text('Close incident')),
              ],
            );
          },
        ),
      ),
    );
  }

  String? _display(dynamic value) {
    if (value == null) return null;
    if (value is bool) return value ? 'Yes' : 'No';
    if (value is List) return value.isEmpty ? null : value.join(', ');
    return value.toString();
  }
}
