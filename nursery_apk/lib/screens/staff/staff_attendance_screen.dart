import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/utils/formatters.dart';
import '../../models/room.dart';
import '../../models/staff.dart';
import '../../providers/auth_provider.dart';
import '../../providers/lookup_provider.dart';
import '../../services/staff_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/state_views.dart';

typedef _AttendanceData = ({List<AttendanceSession> sessions, List<int> signedIn});

/// Staff sign in / out (AM/PM sessions). Staff record themselves; owners can record anyone.
class StaffAttendanceScreen extends StatefulWidget {
  const StaffAttendanceScreen({super.key});

  @override
  State<StaffAttendanceScreen> createState() => _StaffAttendanceScreenState();
}

class _StaffAttendanceScreenState extends State<StaffAttendanceScreen> {
  final _view = GlobalKey<AsyncViewState<_AttendanceData>>();
  DateTime _date = DateTime.now();

  bool get _isToday => Fmt.apiDate(_date) == Fmt.apiDate(DateTime.now());

  Future<void> _record(bool signIn) async {
    final auth = context.read<AuthProvider>();
    final lookups = context.read<LookupProvider>();
    final rooms = await lookups.rooms();
    final staff = auth.isOwner ? (await lookups.staff()).where((s) => !s.isOwner).toList() : <StaffMember>[];
    if (!mounted) return;

    final result = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      showDragHandle: true,
      isScrollControlled: true,
      builder: (_) => _RecordSheet(signIn: signIn, rooms: rooms, staff: staff, isOwner: auth.isOwner),
    );
    if (result == null || !mounted) return;

    final service = context.read<StaffService>();
    final message = await runWithProgress(
      context,
      () => service.recordAttendance(
        roomId: result['room_id'] as int,
        period: result['period'] as String,
        action: signIn ? 'check_in' : 'check_out',
        staffUserId: result['staff_user_id'] as int?,
      ),
    );
    if (message != null && mounted) {
      showMessage(context, message);
      _view.currentState?.reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<StaffService>();
    return Scaffold(
      appBar: AppBar(
        title: const Text('Staff sign in / out'),
        actions: [
          IconButton(
            icon: const Icon(Icons.calendar_month_outlined),
            onPressed: () async {
              final picked = await showDatePicker(
                context: context,
                initialDate: _date,
                firstDate: DateTime(2020),
                lastDate: DateTime.now(),
              );
              if (picked != null) {
                setState(() => _date = picked);
                _view.currentState?.reload();
              }
            },
          ),
        ],
      ),
      bottomNavigationBar: !_isToday
          ? null
          : SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(onPressed: () => _record(true), icon: const Icon(Icons.login), label: const Text('Sign in')),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton.tonalIcon(
                        onPressed: () => _record(false),
                        icon: const Icon(Icons.logout),
                        label: const Text('Sign out'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
      body: AsyncView<_AttendanceData>(
        key: _view,
        load: () => service.attendance(Fmt.apiDate(_date)),
        builder: (context, data, _) => data.sessions.isEmpty
            ? EmptyView(message: 'No sign-ins on ${Fmt.date(_date)}', icon: Icons.fingerprint)
            : ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(16),
                children: [
                  SectionHeader('${Fmt.date(_date)} · ${data.signedIn.length} signed in now'),
                  ...data.sessions.map(
                    (s) => Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        leading: PersonAvatar(name: s.staffName ?? '?'),
                        title: Text(s.staffName ?? 'Staff #${s.staffUserId}'),
                        subtitle: Text(
                          [
                            (s.period ?? '').toUpperCase(),
                            if (s.roomName != null) s.roomName!,
                            'In ${Fmt.time(s.checkedInAt)}',
                            if (s.checkedOutAt != null) 'Out ${Fmt.time(s.checkedOutAt)}',
                          ].join(' · '),
                        ),
                        trailing: s.isOpen
                            ? const Chip(
                                label: Text('In'),
                                avatar: Icon(Icons.circle, size: 10, color: Colors.green),
                              )
                            : const Chip(label: Text('Out')),
                      ),
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}

class _RecordSheet extends StatefulWidget {
  const _RecordSheet({required this.signIn, required this.rooms, required this.staff, required this.isOwner});

  final bool signIn;
  final List<Room> rooms;
  final List<StaffMember> staff;
  final bool isOwner;

  @override
  State<_RecordSheet> createState() => _RecordSheetState();
}

class _RecordSheetState extends State<_RecordSheet> {
  int? _roomId;
  int? _staffId;
  String _period = DateTime.now().hour < 12 ? 'am' : 'pm';

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, MediaQuery.of(context).viewInsets.bottom + 16),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(widget.signIn ? 'Sign in' : 'Sign out', style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 16),
          if (widget.isOwner) ...[
            DropdownButtonFormField<int>(
              initialValue: _staffId,
              isExpanded: true,
              decoration: const InputDecoration(labelText: 'Staff member', prefixIcon: Icon(Icons.badge_outlined)),
              items: widget.staff.map((s) => DropdownMenuItem(value: s.id, child: Text(s.name))).toList(),
              onChanged: (v) => setState(() => _staffId = v),
            ),
            const SizedBox(height: 12),
          ],
          DropdownButtonFormField<int>(
            initialValue: _roomId,
            isExpanded: true,
            decoration: const InputDecoration(labelText: 'Room', prefixIcon: Icon(Icons.meeting_room_outlined)),
            items: widget.rooms.map((r) => DropdownMenuItem(value: r.id, child: Text(r.name))).toList(),
            onChanged: (v) => setState(() => _roomId = v),
          ),
          const SizedBox(height: 12),
          SegmentedButton<String>(
            segments: const [
              ButtonSegment(value: 'am', label: Text('AM')),
              ButtonSegment(value: 'pm', label: Text('PM')),
            ],
            selected: {_period},
            onSelectionChanged: (s) => setState(() => _period = s.first),
          ),
          const SizedBox(height: 16),
          FilledButton(
            onPressed: _roomId == null || (widget.isOwner && _staffId == null)
                ? null
                : () => Navigator.pop(context, {'room_id': _roomId, 'period': _period, 'staff_user_id': _staffId}),
            child: Text(widget.signIn ? 'Sign in' : 'Sign out'),
          ),
        ],
      ),
    );
  }
}
