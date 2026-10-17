import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../models/planning.dart';
import '../../services/planning_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/month_calendar.dart';
import '../../widgets/ref_widgets.dart';

/// The website calendar: the nursery's own reminders plus the automatic items (funding
/// expiry, reviews, staff documents, policy reviews, fire drills, outings...).
class CalendarScreen extends StatefulWidget {
  const CalendarScreen({super.key, this.initialDay});

  /// Opens on this day's month with the day selected (from the dashboard calendar).
  final DateTime? initialDay;

  @override
  State<CalendarScreen> createState() => _CalendarScreenState();
}

class _CalendarScreenState extends State<CalendarScreen> {
  final _view = GlobalKey<AsyncViewState<List<CalendarEvent>>>();
  late DateTime _month = DateTime((widget.initialDay ?? DateTime.now()).year, (widget.initialDay ?? DateTime.now()).month);
  late DateTime? _day = widget.initialDay;

  String get _monthKey => '${_month.year}-${_month.month.toString().padLeft(2, '0')}';

  void _setMonth(DateTime month) {
    setState(() {
      _month = month;
      _day = null;
    });
    _view.currentState?.reload();
  }

  Future<void> _edit([CalendarEvent? event]) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _EventForm(event: event, month: _month, day: _day),
    );
    if (saved == true) _view.currentState?.reload();
  }

  /// Automatic items come from other website records, so they can only be viewed here.
  void _showAutomatic(CalendarEvent e) {
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      builder: (context) => Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(e.title, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 6),
            Text('${Fmt.date(e.startsOn)} · ${Fmt.humanize(e.category)} · ${Fmt.humanize(e.priority)} priority'),
            if ((e.description ?? '').isNotEmpty) ...[const SizedBox(height: 12), Text(e.description!)],
            const SizedBox(height: 16),
            const Text(
              'This is an automatic reminder created from your nursery records. Update the related record to change it.',
              style: TextStyle(color: AppColors.muted, fontSize: 12.5),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<PlanningService>();
    return Scaffold(
      appBar: AppBar(title: const Text('Calendar')),
      floatingActionButton: FloatingActionButton.extended(onPressed: _edit, icon: const Icon(Icons.add), label: const Text('Reminder')),
      body: AsyncView<List<CalendarEvent>>(
        key: _view,
        load: () => service.calendar(_monthKey),
        builder: (context, events, reload) {
          final shown = _day == null ? events : events.where((e) => e.coversDay(_day!)).toList();
          return ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 96),
            children: [
              AppCard(
                padding: const EdgeInsets.fromLTRB(6, 4, 6, 8),
                child: MonthCalendar(
                  month: _month,
                  events: events,
                  selected: _day,
                  onMonthChanged: _setMonth,
                  onSelect: (d) {
                    if (d.month != _month.month) {
                      _setMonth(DateTime(d.year, d.month));
                      return;
                    }
                    setState(() => _day = _day != null && DateUtils.isSameDay(_day, d) ? null : d);
                  },
                ),
              ),
              SectionTitle(
                _day == null ? 'This month' : DateFormat('EEEE, d MMM').format(_day!),
                caption: '${shown.length} ${shown.length == 1 ? 'item' : 'items'}',
                trailing: _day == null ? null : TextButton(onPressed: () => setState(() => _day = null), child: const Text('Whole month')),
              ),
              if (shown.isEmpty)
                InlineEmpty(_day == null ? 'Nothing on the calendar this month' : 'Nothing on the calendar for this day')
              else
                AppCard(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                  child: Column(
                    children: [
                      for (var i = 0; i < shown.length; i++) ...[
                        if (i > 0) const Divider(height: 1),
                        CalendarEventTile(
                          event: shown[i],
                          onTap: () => shown[i].isAutomatic ? _showAutomatic(shown[i]) : _edit(shown[i]),
                          onToggle: () async {
                            final done = await runWithProgress(context, () => service.toggleEvent(shown[i].id!).then((_) => true));
                            if (done == true) reload();
                          },
                          onLongPress: shown[i].isAutomatic
                              ? null
                              : () async {
                                  final e = shown[i];
                                  final ok = await confirm(context, title: 'Delete "${e.title}"?');
                                  if (!ok || !context.mounted) return;
                                  final done = await runWithProgress(context, () => service.deleteEvent(e.id!).then((_) => true));
                                  if (done == true) reload();
                                },
                        ),
                      ],
                    ],
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}

class _EventForm extends StatefulWidget {
  const _EventForm({this.event, required this.month, this.day});

  final CalendarEvent? event;
  final DateTime month;
  final DateTime? day;

  @override
  State<_EventForm> createState() => _EventFormState();
}

class _EventFormState extends State<_EventForm> {
  static const _categories = ['general', 'compliance', 'funding', 'child_review', 'fire_safety', 'outing'];

  late final _title = TextEditingController(text: widget.event?.title);
  late final _description = TextEditingController(text: widget.event?.description);
  late String? _startsOn = Fmt.apiDate(widget.event?.startsOn ?? widget.day ?? DateTime.now());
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
                  final done = await runWithProgress(context, () => service.deleteEvent(widget.event!.id!).then((_) => true));
                  if (done == true && context.mounted) Navigator.pop(context, true);
                },
              ),
          ],
        ),
      ),
    );
  }
}
