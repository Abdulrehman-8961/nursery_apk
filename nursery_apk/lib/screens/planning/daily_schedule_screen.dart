import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/formatters.dart';
import '../../models/planning.dart';
import '../../models/staff.dart';
import '../../providers/lookup_provider.dart';
import '../../services/operations_service.dart';
import '../../services/planning_service.dart';
import '../../services/records_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/state_views.dart';

class DailyScheduleScreen extends StatefulWidget {
  const DailyScheduleScreen({super.key});

  @override
  State<DailyScheduleScreen> createState() => _DailyScheduleScreenState();
}

class _DailyScheduleScreenState extends State<DailyScheduleScreen> {
  final _view = GlobalKey<AsyncViewState<List<ScheduleSlot>>>();
  DateTime _date = DateTime.now();

  void _shift(int days) {
    setState(() => _date = _date.add(Duration(days: days)));
    _view.currentState?.reload();
  }

  Future<void> _edit([ScheduleSlot? slot]) async {
    final staff = await context.read<LookupProvider>().staff();
    if (!mounted) return;
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _SlotForm(date: _date, slot: slot, staff: staff),
    );
    if (saved == true) _view.currentState?.reload();
  }

  /// The website's schedule exports for the day shown (PDF / CSV).
  Future<void> _export(String key) async {
    final ops = context.read<OperationsService>();
    final path = await runWithProgress(context, () => ops.downloadExport(key, query: {'date': Fmt.apiDate(_date)}));
    if (path != null) await OpenFilex.open(path);
  }

  /// The website's public read-only link for this day, copied to the clipboard.
  Future<void> _share() async {
    final service = context.read<RecordsService>();
    final url = await runWithProgress(context, () => service.scheduleShareLink(Fmt.apiDate(_date)));
    if (url == null || !mounted) return;
    // Copying can be refused (e.g. browser permissions); the link is still shown to copy by hand.
    var copied = true;
    try {
      await Clipboard.setData(ClipboardData(text: url));
    } catch (_) {
      copied = false;
    }
    if (!mounted) return;
    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(copied ? 'Share link copied' : 'Share link'),
        content: SelectableText(url),
        actions: [
          TextButton(
            onPressed: () => launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication),
            child: const Text('Open'),
          ),
          FilledButton(onPressed: () => Navigator.pop(context), child: const Text('Done')),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<PlanningService>();
    return Scaffold(
      appBar: AppBar(
        title: const Text('Daily schedule'),
        actions: [
          PopupMenuButton<String>(
            onSelected: (v) => v == 'share' ? _share() : _export(v),
            itemBuilder: (_) => const [
              PopupMenuItem(value: 'schedule.pdf', child: Text('Download PDF')),
              PopupMenuItem(value: 'schedule.csv', child: Text('Download CSV')),
              PopupMenuItem(value: 'share', child: Text('Copy share link')),
            ],
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(onPressed: _edit, icon: const Icon(Icons.add), label: const Text('Add slot')),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 8),
            child: Row(
              children: [
                IconButton(onPressed: () => _shift(-1), icon: const Icon(Icons.chevron_left)),
                Expanded(
                  child: TextButton.icon(
                    icon: const Icon(Icons.today),
                    label: Text(Fmt.date(_date)),
                    onPressed: () async {
                      final picked = await showDatePicker(
                        context: context,
                        initialDate: _date,
                        firstDate: DateTime(2020),
                        lastDate: DateTime(2100),
                      );
                      if (picked != null) {
                        setState(() => _date = picked);
                        _view.currentState?.reload();
                      }
                    },
                  ),
                ),
                IconButton(onPressed: () => _shift(1), icon: const Icon(Icons.chevron_right)),
              ],
            ),
          ),
          Expanded(
            child: AsyncView<List<ScheduleSlot>>(
              key: _view,
              load: () => service.dailySchedule(Fmt.apiDate(_date)),
              builder: (context, slots, reload) => slots.isEmpty
                  ? const EmptyView(message: 'Nothing scheduled for this day', icon: Icons.view_timeline_outlined)
                  : ListView.separated(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 96),
                      itemCount: slots.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 8),
                      itemBuilder: (context, i) {
                        final s = slots[i];
                        return Card(
                          child: ListTile(
                            leading: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(s.startTime, style: const TextStyle(fontWeight: FontWeight.w700)),
                                Text(s.endTime, style: Theme.of(context).textTheme.bodySmall),
                              ],
                            ),
                            title: Text(s.title),
                            subtitle: Text(
                              [if (s.notes != null) s.notes!, if (s.staff.isNotEmpty) s.staff.map((x) => x['name']).join(', ')].join('\n'),
                            ),
                            isThreeLine: s.notes != null && s.staff.isNotEmpty,
                            onTap: () => _edit(s),
                            trailing: IconButton(
                              icon: const Icon(Icons.delete_outline),
                              onPressed: () async {
                                final ok = await confirm(context, title: 'Delete "${s.title}"?');
                                if (!ok || !context.mounted) return;
                                final done = await runWithProgress(context, () => service.deleteSlot(s.id).then((_) => true));
                                if (done == true) reload();
                              },
                            ),
                          ),
                        );
                      },
                    ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SlotForm extends StatefulWidget {
  const _SlotForm({required this.date, required this.staff, this.slot});

  final DateTime date;
  final ScheduleSlot? slot;
  final List<StaffMember> staff;

  @override
  State<_SlotForm> createState() => _SlotFormState();
}

class _SlotFormState extends State<_SlotForm> {
  late final _title = TextEditingController(text: widget.slot?.title);
  late final _notes = TextEditingController(text: widget.slot?.notes);
  late String? _start = widget.slot?.startTime;
  late String? _end = widget.slot?.endTime;
  late List<int> _staffIds = widget.slot?.staffIds ?? [];
  ApiException? _error;
  bool _saving = false;

  @override
  void dispose() {
    _title.dispose();
    _notes.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_title.text.trim().isEmpty || _start == null || _end == null) {
      showMessage(context, 'Title, start and end time are required.');
      return;
    }
    setState(() => _saving = true);
    try {
      await context.read<PlanningService>().saveSlot({
        'date': Fmt.apiDate(widget.date),
        'start_time': _start,
        'end_time': _end,
        'title': _title.text.trim(),
        'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
        'staff_ids': _staffIds,
      }, id: widget.slot?.id);
      if (mounted) Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, MediaQuery.of(context).viewInsets.bottom + 16),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(widget.slot == null ? 'New slot · ${Fmt.date(widget.date)}' : 'Edit slot', style: Theme.of(context).textTheme.titleLarge),
            if (_error != null)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(_error!.message, style: TextStyle(color: Theme.of(context).colorScheme.error)),
              ),
            const SizedBox(height: 16),
            TextField(
              controller: _title,
              decoration: const InputDecoration(labelText: 'Title *'),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TimeField(label: 'Start *', value: _start, onChanged: (v) => setState(() => _start = v)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: TimeField(label: 'End *', value: _end, onChanged: (v) => setState(() => _end = v)),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _notes,
              minLines: 2,
              maxLines: 4,
              decoration: const InputDecoration(labelText: 'Notes'),
            ),
            const SizedBox(height: 12),
            MultiSelectField<int>(
              label: 'Staff',
              icon: Icons.badge_outlined,
              options: widget.staff.map((s) => PickOption(s.id, s.name)).toList(),
              selected: _staffIds,
              onChanged: (v) => setState(() => _staffIds = v),
            ),
            const SizedBox(height: 16),
            FilledButton(onPressed: _saving ? null : _save, child: Text(_saving ? 'Saving…' : 'Save')),
          ],
        ),
      ),
    );
  }
}
