import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/formatters.dart';
import '../../models/planning.dart';
import '../../services/planning_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/state_views.dart';

class CalendarScreen extends StatefulWidget {
  const CalendarScreen({super.key});

  @override
  State<CalendarScreen> createState() => _CalendarScreenState();
}

class _CalendarScreenState extends State<CalendarScreen> {
  final _view = GlobalKey<AsyncViewState<List<CalendarEvent>>>();
  DateTime _month = DateTime(DateTime.now().year, DateTime.now().month);

  String get _monthKey => '${_month.year}-${_month.month.toString().padLeft(2, '0')}';

  void _shift(int months) {
    setState(() => _month = DateTime(_month.year, _month.month + months));
    _view.currentState?.reload();
  }

  Future<void> _edit([CalendarEvent? event]) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _EventForm(event: event, month: _month),
    );
    if (saved == true) _view.currentState?.reload();
  }

  Color _priorityColor(String p) => switch (p) {
    'high' => Colors.red.shade600,
    'low' => Colors.blueGrey,
    _ => Colors.orange.shade700,
  };

  @override
  Widget build(BuildContext context) {
    final service = context.read<PlanningService>();
    return Scaffold(
      appBar: AppBar(title: const Text('Calendar')),
      floatingActionButton: FloatingActionButton.extended(onPressed: _edit, icon: const Icon(Icons.add), label: const Text('Reminder')),
      body: Column(
        children: [
          Row(
            children: [
              IconButton(onPressed: () => _shift(-1), icon: const Icon(Icons.chevron_left)),
              Expanded(
                child: Center(child: Text(Fmt.month(_month), style: Theme.of(context).textTheme.titleMedium)),
              ),
              IconButton(onPressed: () => _shift(1), icon: const Icon(Icons.chevron_right)),
            ],
          ),
          Expanded(
            child: AsyncView<List<CalendarEvent>>(
              key: _view,
              load: () => service.calendar(_monthKey),
              builder: (context, events, reload) => events.isEmpty
                  ? const EmptyView(message: 'No reminders this month', icon: Icons.event_available_outlined)
                  : ListView.separated(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 96),
                      itemCount: events.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 8),
                      itemBuilder: (context, i) {
                        final e = events[i];
                        return Card(
                          child: ListTile(
                            leading: Checkbox(
                              value: e.completed,
                              onChanged: (_) async {
                                final done = await runWithProgress(context, () => service.toggleEvent(e.id).then((_) => true));
                                if (done == true) reload();
                              },
                            ),
                            title: Text(e.title, style: TextStyle(decoration: e.completed ? TextDecoration.lineThrough : null)),
                            subtitle: Text(
                              [Fmt.date(e.startsOn), if (e.endsOn != null) '→ ${Fmt.date(e.endsOn)}', Fmt.humanize(e.category)].join(' · '),
                            ),
                            trailing: Icon(Icons.flag, color: _priorityColor(e.priority)),
                            onTap: () => _edit(e),
                            onLongPress: () async {
                              final ok = await confirm(context, title: 'Delete "${e.title}"?');
                              if (!ok || !context.mounted) return;
                              final done = await runWithProgress(context, () => service.deleteEvent(e.id).then((_) => true));
                              if (done == true) reload();
                            },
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

class _EventForm extends StatefulWidget {
  const _EventForm({this.event, required this.month});

  final CalendarEvent? event;
  final DateTime month;

  @override
  State<_EventForm> createState() => _EventFormState();
}

class _EventFormState extends State<_EventForm> {
  static const _categories = ['general', 'compliance', 'funding', 'child_review', 'fire_safety', 'outing'];

  late final _title = TextEditingController(text: widget.event?.title);
  late final _description = TextEditingController(text: widget.event?.description);
  late String? _startsOn = widget.event == null ? Fmt.apiDate(DateTime.now()) : Fmt.apiDate(widget.event!.startsOn);
  late String? _endsOn = widget.event?.endsOn == null ? null : Fmt.apiDate(widget.event!.endsOn!);
  late String _priority = widget.event?.priority ?? 'medium';
  late String _category = widget.event?.category ?? 'general';
  bool _saving = false;
  ApiException? _error;

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_title.text.trim().isEmpty || _startsOn == null) {
      showMessage(context, 'Title and start date are required.');
      return;
    }
    setState(() => _saving = true);
    try {
      await context.read<PlanningService>().saveEvent({
        'title': _title.text.trim(),
        'starts_on': _startsOn,
        'ends_on': _endsOn,
        'priority': _priority,
        'category': _category,
        'description': _description.text.trim().isEmpty ? null : _description.text.trim(),
      }, id: widget.event?.id);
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
            Text(widget.event == null ? 'New reminder' : 'Edit reminder', style: Theme.of(context).textTheme.titleLarge),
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
            DateField(label: 'Starts on *', value: _startsOn, allowClear: false, onChanged: (v) => setState(() => _startsOn = v)),
            const SizedBox(height: 12),
            DateField(label: 'Ends on', value: _endsOn, onChanged: (v) => setState(() => _endsOn = v)),
            const SizedBox(height: 12),
            SegmentedButton<String>(
              segments: const [
                ButtonSegment(value: 'low', label: Text('Low')),
                ButtonSegment(value: 'medium', label: Text('Medium')),
                ButtonSegment(value: 'high', label: Text('High')),
              ],
              selected: {_priority},
              onSelectionChanged: (s) => setState(() => _priority = s.first),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _category,
              decoration: const InputDecoration(labelText: 'Category'),
              items: _categories.map((c) => DropdownMenuItem(value: c, child: Text(Fmt.humanize(c)))).toList(),
              onChanged: (v) => setState(() => _category = v ?? 'general'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _description,
              minLines: 2,
              maxLines: 5,
              decoration: const InputDecoration(labelText: 'Description'),
            ),
            const SizedBox(height: 16),
            FilledButton(onPressed: _saving ? null : _save, child: Text(_saving ? 'Saving…' : 'Save')),
            if (widget.event != null)
              TextButton.icon(
                icon: const Icon(Icons.delete_outline),
                label: const Text('Delete reminder'),
                onPressed: () async {
                  final ok = await confirm(context, title: 'Delete "${widget.event!.title}"?');
                  if (!ok || !context.mounted) return;
                  final service = context.read<PlanningService>();
                  final done = await runWithProgress(context, () => service.deleteEvent(widget.event!.id).then((_) => true));
                  if (done == true && context.mounted) Navigator.pop(context, true);
                },
              ),
          ],
        ),
      ),
    );
  }
}
