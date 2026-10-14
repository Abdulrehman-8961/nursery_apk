import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/log_record.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/paged_list_controller.dart';
import '../../services/nursery_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/paged_list_view.dart';
import '../../widgets/ref_widgets.dart';
import '../home/quick_action_sheet.dart';
import '../logs/log_detail_screen.dart';

/// Children's sign in / sign out register for a day.
class AttendanceScreen extends StatefulWidget {
  const AttendanceScreen({super.key});

  @override
  State<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends State<AttendanceScreen> {
  DateTime _date = DateTime.now();
  late final PagedListController<LogRecord> _list = PagedListController<LogRecord>(_loader())..refresh();

  bool get _isToday => Fmt.apiDate(_date) == Fmt.apiDate(DateTime.now());
  String get _dayLabel => _isToday ? 'Today' : DateFormat('EEE, d MMM yyyy').format(_date);

  PageLoader<LogRecord> _loader() {
    final service = context.read<NurseryService>();
    final date = Fmt.apiDate(_date);
    return (page) => service.logs('attendance', page: page, date: date);
  }

  void _setDate(DateTime date) {
    setState(() => _date = date);
    _list.reset(_loader());
  }

  @override
  void dispose() {
    _list.dispose();
    super.dispose();
  }

  Future<void> _record() async {
    final action = await showModalBottomSheet<String>(
      context: context,
      builder: (sheet) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 20, 20, 12),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('Record attendance', style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: () => Navigator.pop(sheet, 'sign_in'),
                icon: const Icon(Icons.login),
                label: const Text('Sign In'),
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: () => Navigator.pop(sheet, 'sign_out'),
                icon: const Icon(Icons.logout),
                label: const Text('Sign Out'),
              ),
            ],
          ),
        ),
      ),
    );
    if (action == null || !mounted) return;

    final service = context.read<NurseryService>();
    final lookups = context.read<LookupProvider>();
    final data = await runWithProgress(context, () async => (await lookups.module('attendance'), await service.home()));
    if (data == null || data.$1 == null || !mounted) return;

    final saved = await showQuickActionSheet(
      context,
      module: data.$1!,
      label: action == 'sign_in' ? 'Sign In' : 'Sign Out',
      children: asMapList(data.$2['children']),
      preset: {'type': action},
    );
    if (saved) _list.refresh();
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _list,
      builder: (context, _) => RefPage(
        title: 'Attendance',
        headerTitle: 'Attendance',
        headerSubtitle: 'Attendance records for $_dayLabel.',
        loading: _list.isLoading,
        onRefresh: _list.refresh,
        fab: FloatingActionButton.extended(onPressed: _record, icon: const Icon(Icons.add), label: const Text('Record')),
        body: PagedListView<LogRecord>(
          controller: _list,
          padding: const EdgeInsets.fromLTRB(14, 6, 14, 100),
          emptyIcon: Icons.how_to_reg_outlined,
          emptyMessage: 'No attendance records for $_dayLabel.',
          header: _DateFilter(
            label: _dayLabel,
            onPrev: () => _setDate(_date.subtract(const Duration(days: 1))),
            onNext: () => _setDate(_date.add(const Duration(days: 1))),
            onChoose: () async {
              final picked = await showDatePicker(
                context: context,
                initialDate: _date,
                firstDate: DateTime(2020),
                lastDate: DateTime.now().add(const Duration(days: 365)),
              );
              if (picked != null) _setDate(picked);
            },
            onToday: _isToday ? null : () => _setDate(DateTime.now()),
          ),
          itemBuilder: (context, r) {
            final isIn = r.values['type'] == 'sign_in';
            return AppCard(
              onTap: () async {
                final module = await context.read<LookupProvider>().module('attendance');
                if (module == null || !context.mounted) return;
                final changed = await Navigator.of(context).push<bool>(
                  MaterialPageRoute(
                    builder: (_) => LogDetailScreen(module: module, recordId: r.id),
                  ),
                );
                if (changed == true) _list.refresh();
              },
              child: Row(
                children: [
                  if (r.children.length == 1)
                    PersonAvatar(name: r.childNames, url: asString(r.children.first['photo_url']), radius: 20)
                  else
                    ToneIcon(isIn ? Icons.login : Icons.logout, tone: isIn ? Tone.green : Tone.orange),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(r.childNames.isEmpty ? 'Attendance' : r.childNames, style: const TextStyle(fontWeight: FontWeight.w800)),
                        Text(
                          [
                            Fmt.time(r.time),
                            r.roomName,
                            if (r.userName != null) 'by ${r.userName}',
                            asString(r.values['note']),
                          ].whereType<String>().join(' · '),
                          style: const TextStyle(color: AppColors.muted, fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                  StatusPill(isIn ? 'Signed in' : 'Signed out', tone: isIn ? Tone.green : Tone.orange),
                ],
              ),
            );
          },
        ),
      ),
    );
  }
}

class _DateFilter extends StatelessWidget {
  const _DateFilter({required this.label, required this.onPrev, required this.onNext, required this.onChoose, this.onToday});

  final String label;
  final VoidCallback onPrev;
  final VoidCallback onNext;
  final VoidCallback onChoose;
  final VoidCallback? onToday;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      SectionTitle('Date filter', caption: 'Showing attendance for $label.', padding: const EdgeInsets.fromLTRB(2, 4, 2, 8)),
      AppCard(
        padding: const EdgeInsets.symmetric(horizontal: 4),
        child: Row(
          children: [
            IconButton(onPressed: onPrev, icon: const Icon(Icons.chevron_left)),
            Expanded(
              child: Text(
                label,
                textAlign: TextAlign.center,
                style: const TextStyle(fontWeight: FontWeight.w800),
              ),
            ),
            IconButton(onPressed: onNext, icon: const Icon(Icons.chevron_right)),
          ],
        ),
      ),
      const SizedBox(height: 10),
      Row(
        children: [
          Expanded(
            child: OutlinedButton.icon(
              onPressed: onChoose,
              icon: const Icon(Icons.calendar_month_outlined, size: 18),
              label: const Text('Choose date'),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: OutlinedButton.icon(onPressed: onToday, icon: const Icon(Icons.today_outlined, size: 18), label: const Text('Today')),
          ),
        ],
      ),
      const SizedBox(height: 4),
    ],
  );
}
