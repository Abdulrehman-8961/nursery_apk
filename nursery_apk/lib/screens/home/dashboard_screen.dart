import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/log_module.dart';
import '../../navigation/app_navigator.dart';
import '../../navigation/menu_catalog.dart';
import '../../providers/auth_provider.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';
import '../children/child_detail_screen.dart';
import '../logs/log_detail_screen.dart';
import '../menu/menu_screen.dart';
import '../profile/profile_sheet.dart';
import 'quick_action_sheet.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> with LiveRefresh<DashboardScreen> {
  DateTime _date = DateTime.now();
  int? _roomId;
  Map<String, dynamic>? _data;
  int _openReminders = 0;
  bool _loading = true;
  ApiException? _error;
  bool _showQuickActions = true;
  int _request = 0;

  /// True while the dashboard shows the current day (it then rolls over at midnight).
  bool _followsToday = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  /// Any write in the app (quick action, log, attendance, child edit...) or a change
  /// on the website shows up here without pulling to refresh.
  @override
  Future<void> liveReload() {
    // Left open past midnight while showing "today": move on to the new day.
    final now = DateTime.now();
    if (_followsToday && !DateUtils.isSameDay(_date, now)) _date = now;
    return _load(silent: true);
  }

  Future<void> _load({bool silent = false}) async {
    markLoading();
    final request = ++_request;
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    final service = context.read<NurseryService>();
    try {
      final results = await Future.wait([
        service.home(date: Fmt.apiDate(_date), roomId: _roomId),
        service.logCount('medicine-reminders').catchError((Object _) => _openReminders),
      ]);
      // A newer load (other date / room) started meanwhile.
      if (!mounted || request != _request) return;
      setState(() {
        _data = results[0] as Map<String, dynamic>;
        _openReminders = results[1] as int;
        _error = null;
      });
    } on ApiException catch (e) {
      if (!mounted || request != _request) return;
      // A quiet refresh that fails keeps the dashboard as it is.
      if (silent && _data != null) return;
      if (reportBlocked(context, e)) return;
      setState(() => _error = e);
    } finally {
      if (mounted && request == _request && _loading) setState(() => _loading = false);
    }
  }

  void _setDate(DateTime date) {
    setState(() {
      _date = date;
      _followsToday = DateUtils.isSameDay(date, DateTime.now());
    });
    _load();
  }

  void _shiftDate(int days) => _setDate(_date.add(Duration(days: days)));

  Future<void> _quickAction(Map<String, dynamic> action) async {
    final moduleKey = asString(action['module']);
    if (moduleKey == null) return;
    final module = await context.read<LookupProvider>().module(moduleKey);
    if (!mounted) return;
    if (module == null) {
      showMessage(context, '${action['label']} is not available for this account.');
      return;
    }
    final preset = asMap(action['preset']);
    final saved = await showQuickActionSheet(
      context,
      module: module,
      label: asString(action['label']) ?? module.label,
      children: asMapList(_data?['children']),
      preset: {if (preset['sign_type'] != null) 'type': preset['sign_type']},
      roomId: _roomId,
    );
    if (saved) _load();
  }

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Dashboard'),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: GestureDetector(
              onTap: () => showProfileSheet(context),
              child: PersonAvatar(name: user?.name ?? '', url: user?.profileImageUrl, radius: 17),
            ),
          ),
        ],
      ),
      body: _data == null
          ? (_error != null ? ErrorView(error: _error!, onRetry: _load) : const LoadingView())
          : RefreshIndicator(onRefresh: _load, child: _body(_data!, user?.name ?? '')),
    );
  }

  Widget _body(Map<String, dynamic> data, String userName) {
    final counts = asMap(data['counts']);
    final rooms = asMapList(data['rooms']);
    final reminders = asMapList(data['reminder_items']);
    final actions = asMapList(data['quick_actions']);
    int count(String key) => asInt(counts[key]) ?? 0;
    final roomName = _roomId == null
        ? 'All rooms'
        : (asString(rooms.firstWhere((r) => asInt(r['id']) == _roomId, orElse: () => {})['name']) ?? 'Room');
    final hour = DateTime.now().hour;
    final greeting = hour < 12 ? 'Good morning' : (hour < 17 ? 'Good afternoon' : 'Good evening');

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
      children: [
        RefLoadingBar(loading: _loading),
        const SizedBox(height: 4),
        Text('$greeting, ${userName.split(' ').first}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
        Text(
          '${rooms.length} rooms overview for ${DateFormat('EEEE, d MMM yyyy').format(_date)}',
          style: const TextStyle(color: AppColors.muted, fontSize: 12.5),
        ),
        const SizedBox(height: 12),
        AppCard(
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: DropdownButtonHideUnderline(
            child: DropdownButton<int?>(
              value: _roomId,
              isExpanded: true,
              items: [
                const DropdownMenuItem<int?>(
                  value: null,
                  child: Text('All rooms', style: TextStyle(fontWeight: FontWeight.w600)),
                ),
                ...rooms.map((r) => DropdownMenuItem<int?>(value: asInt(r['id']), child: Text(asString(r['name']) ?? ''))),
              ],
              onChanged: (id) {
                setState(() => _roomId = id);
                _load();
              },
            ),
          ),
        ),
        const SizedBox(height: 10),
        AppCard(
          padding: const EdgeInsets.symmetric(horizontal: 4),
          child: Row(
            children: [
              IconButton(onPressed: () => _shiftDate(-1), icon: const Icon(Icons.chevron_left)),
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
                      DateFormat('d MMM yyyy').format(_date),
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                  ),
                ),
              ),
              IconButton(onPressed: () => _shiftDate(1), icon: const Icon(Icons.chevron_right)),
            ],
          ),
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _Stat(
                value: count('present'),
                label: 'Present of ${count('children')}',
                icon: Icons.groups_outlined,
                tone: Tone.green,
                onTap: () => AppNavigator.open(context, TargetType.native, 'attendance'),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _Stat(
                value: count('rooms'),
                label: 'Rooms',
                icon: Icons.meeting_room_outlined,
                tone: Tone.blue,
                onTap: () => AppNavigator.open(context, TargetType.native, 'rooms'),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _Stat(value: reminders.length, label: 'Alerts', icon: Icons.notifications_outlined, tone: Tone.amber),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _Stat(
                value: count('sleeping'),
                label: 'Sleeping',
                icon: Icons.bedtime_outlined,
                tone: Tone.purple,
                onTap: () => AppNavigator.open(context, TargetType.logs, 'sleeps', title: 'Sleep'),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        _Stat(
          value: count('logs_today'),
          label: 'Activity today',
          icon: Icons.format_list_bulleted,
          tone: Tone.pink,
          onTap: () => AppNavigator.open(context, TargetType.native, 'log_modules'),
        ),
        const SizedBox(height: 12),
        _QuickActionsCard(
          actions: actions,
          expanded: _showQuickActions,
          onToggle: () => setState(() => _showQuickActions = !_showQuickActions),
          onTap: _quickAction,
        ),
        const SizedBox(height: 12),
        _ChildrenCard(roomName: roomName, children: asMapList(data['children']), onChanged: _load),
        const SizedBox(height: 12),
        _FeedCard(roomName: roomName, items: asMapList(data['feed_items']), onChanged: _load),
        const SizedBox(height: 12),
        _AlertsCard(items: reminders),
        const SizedBox(height: 12),
        _WeeklyPlanCard(date: _date, entries: asMapList(data['weekly_plan_entries'])),
        const SizedBox(height: 12),
        _ComplianceCard(present: count('present'), logsToday: count('logs_today'), reminders: _openReminders),
      ],
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.value, required this.label, required this.icon, required this.tone, this.onTap});

  final int value;
  final String label;
  final IconData icon;
  final Tone tone;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => AppCard(
    onTap: onTap,
    padding: const EdgeInsets.all(12),
    child: Row(
      children: [
        ToneIcon(icon, tone: tone, size: 34),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TweenAnimationBuilder<double>(
                tween: Tween(begin: 0, end: value.toDouble()),
                duration: const Duration(milliseconds: 600),
                builder: (_, v, _) => Text('${v.round()}', style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, height: 1.1)),
              ),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}

class _QuickActionsCard extends StatelessWidget {
  const _QuickActionsCard({required this.actions, required this.expanded, required this.onToggle, required this.onTap});

  final List<Map<String, dynamic>> actions;
  final bool expanded;
  final VoidCallback onToggle;
  final ValueChanged<Map<String, dynamic>> onTap;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              const Expanded(
                child: Text('Quick actions', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
              ),
              IconButton(
                tooltip: expanded ? 'Hide quick actions' : 'Show quick actions',
                onPressed: onToggle,
                icon: AnimatedRotation(
                  turns: expanded ? 0 : 0.5,
                  duration: const Duration(milliseconds: 200),
                  child: const Icon(Icons.keyboard_arrow_up),
                ),
              ),
            ],
          ),
          AnimatedSize(
            duration: const Duration(milliseconds: 250),
            curve: Curves.easeOutCubic,
            alignment: Alignment.topCenter,
            child: !expanded
                ? const SizedBox(width: double.infinity)
                : GridView.count(
                    crossAxisCount: 3,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    mainAxisSpacing: 8,
                    crossAxisSpacing: 8,
                    childAspectRatio: 1.32,
                    children: actions.map((a) {
                      final module = asString(a['module']) ?? '';
                      final key = asString(a['key']) ?? module;
                      final tone = Tone.forModule(key == 'sign-out' || key == 'sign-in' ? 'attendance' : module);
                      return Material(
                        color: tone.bg,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                          side: BorderSide(color: tone.fg.withValues(alpha: 0.12)),
                        ),
                        child: InkWell(
                          borderRadius: BorderRadius.circular(10),
                          onTap: () => onTap(a),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(_actionIcon(key, module), color: tone.fg, size: 22),
                              const SizedBox(height: 6),
                              Text(
                                asString(a['label']) ?? '',
                                textAlign: TextAlign.center,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 11.5),
                              ),
                            ],
                          ),
                        ),
                      );
                    }).toList(),
                  ),
          ),
        ],
      ),
    );
  }

  static IconData _actionIcon(String key, String module) => switch (key) {
    'sign-in' => Icons.login,
    'sign-out' => Icons.logout,
    'message' => Icons.chat_bubble_outline,
    'medicine_reminder' => Icons.notifications_none,
    'photo' => Icons.add_photo_alternate_outlined,
    _ => moduleIcon(module),
  };
}

class _ChildrenCard extends StatefulWidget {
  const _ChildrenCard({required this.roomName, required this.children, required this.onChanged});

  final String roomName;
  final List<Map<String, dynamic>> children;
  final Future<void> Function() onChanged;

  @override
  State<_ChildrenCard> createState() => _ChildrenCardState();
}

class _ChildrenCardState extends State<_ChildrenCard> {
  String _filter = 'all';
  String _query = '';
  bool _grid = false;

  @override
  Widget build(BuildContext context) {
    final present = widget.children.where((c) => asBool(c['is_signed_in'])).length;
    final absent = widget.children.length - present;
    final visible = widget.children.where((c) {
      final signedIn = asBool(c['is_signed_in']);
      if (_filter == 'present' && !signedIn) return false;
      if (_filter == 'absent' && signedIn) return false;
      return (asString(c['name']) ?? '').toLowerCase().contains(_query.toLowerCase());
    }).toList();

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            'Children in ${widget.roomName} (${widget.children.length})',
            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
          ),
          const SizedBox(height: 10),
          TextField(
            onChanged: (v) => setState(() => _query = v),
            decoration: const InputDecoration(hintText: 'Search child...', prefixIcon: Icon(Icons.search), isDense: true),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              _chip('all', 'All ${widget.children.length}'),
              const SizedBox(width: 6),
              _chip('present', 'Present $present'),
              const SizedBox(width: 6),
              _chip('absent', 'Absent $absent'),
              const Spacer(),
              IconButton(
                tooltip: _grid ? 'List view' : 'Grid view',
                onPressed: () => setState(() => _grid = !_grid),
                icon: Icon(_grid ? Icons.view_list : Icons.grid_view),
              ),
            ],
          ),
          if (visible.isEmpty)
            const Padding(padding: EdgeInsets.only(top: 8), child: InlineEmpty('No children match this view.'))
          else if (_grid)
            GridView.count(
              crossAxisCount: 4,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              childAspectRatio: 0.78,
              children: visible.map((c) => _ChildBubble(child: c, onTap: () => _open(c))).toList(),
            )
          else
            for (var i = 0; i < visible.length; i++) ...[
              if (i > 0) const Divider(),
              _ChildRow(child: visible[i], onTap: () => _open(visible[i])),
            ],
        ],
      ),
    );
  }

  Future<void> _open(Map<String, dynamic> child) async {
    final id = asInt(child['id']);
    if (id == null) return;
    // Edits made there reach the dashboard through the live refresh.
    await Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ChildDetailScreen(childId: id)));
  }

  Widget _chip(String value, String label) => ChoiceChip(
    label: Text(label),
    selected: _filter == value,
    showCheckmark: false,
    visualDensity: VisualDensity.compact,
    onSelected: (_) => setState(() => _filter = value),
  );
}

String _statusOf(Map<String, dynamic> c) => asBool(c['is_sleeping']) ? 'Sleeping' : (asBool(c['is_signed_in']) ? 'Present' : 'Absent');

Tone _statusTone(String status) => switch (status) {
  'Present' => Tone.green,
  'Sleeping' => Tone.purple,
  _ => Tone.slate,
};

class _ChildRow extends StatelessWidget {
  const _ChildRow({required this.child, required this.onTap});

  final Map<String, dynamic> child;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final name = asString(child['name']) ?? '';
    final status = _statusOf(child);
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Row(
          children: [
            PersonAvatar(name: name, url: asString(child['photo_url']), radius: 19),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(name, style: const TextStyle(fontWeight: FontWeight.w800)),
                  Text(asString(asMap(child['room'])['name']) ?? 'No room', style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                ],
              ),
            ),
            StatusPill(status, tone: _statusTone(status)),
          ],
        ),
      ),
    );
  }
}

class _ChildBubble extends StatelessWidget {
  const _ChildBubble({required this.child, required this.onTap});

  final Map<String, dynamic> child;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final name = asString(child['name']) ?? '';
    final tone = _statusTone(_statusOf(child));
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Container(
            padding: const EdgeInsets.all(2),
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              border: Border.all(color: tone.fg, width: 2),
            ),
            child: PersonAvatar(name: name, url: asString(child['photo_url']), radius: 20),
          ),
          const SizedBox(height: 4),
          Text(
            name.split(' ').first,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700),
          ),
        ],
      ),
    );
  }
}

class _FeedCard extends StatelessWidget {
  const _FeedCard({required this.roomName, required this.items, required this.onChanged});

  final String roomName;
  final List<Map<String, dynamic>> items;
  final Future<void> Function() onChanged;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SectionTitle(
            'Activity Feed',
            caption: 'Live updates for $roomName',
            padding: EdgeInsets.zero,
            trailing: CountBadge('${items.length} updates'),
          ),
          const SizedBox(height: 10),
          if (items.isEmpty) const InlineEmpty('No activity updates yet.'),
          for (var i = 0; i < items.length; i++) ...[if (i > 0) const Divider(), _FeedRow(item: items[i], onChanged: onChanged)],
        ],
      ),
    );
  }
}

class _FeedRow extends StatelessWidget {
  const _FeedRow({required this.item, required this.onChanged});

  final Map<String, dynamic> item;
  final Future<void> Function() onChanged;

  @override
  Widget build(BuildContext context) {
    final module = asString(item['module']) ?? '';
    final children = asMapList(item['children']).map((c) => c['name']).whereType<String>().join(', ');
    final user = asString(asMap(item['user'])['name']);
    return InkWell(
      onTap: () async {
        final id = asInt(item['id']);
        final def = await context.read<LookupProvider>().module(module);
        if (id == null || def == null || !context.mounted) return;
        final changed = await Navigator.of(context).push<bool>(
          MaterialPageRoute(
            builder: (_) => LogDetailScreen(module: def, recordId: id),
          ),
        );
        if (changed == true) onChanged();
      },
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            ToneIcon(moduleIcon(module), tone: Tone.forModule(module), size: 34),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    asString(item['title']) ?? asString(item['module_label']) ?? '',
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  Text(
                    [
                      asString(item['module_label']),
                      if (children.isNotEmpty) children,
                      if (user != null) 'by $user',
                    ].whereType<String>().join(' · '),
                    style: const TextStyle(color: AppColors.muted, fontSize: 12),
                  ),
                ],
              ),
            ),
            Text(Fmt.time(asDate(item['time'])), style: const TextStyle(color: AppColors.muted, fontSize: 12)),
          ],
        ),
      ),
    );
  }
}

class _AlertsCard extends StatelessWidget {
  const _AlertsCard({required this.items});

  final List<Map<String, dynamic>> items;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SectionTitle(
            'Urgent Alerts',
            caption: 'Reminders needing attention',
            padding: EdgeInsets.zero,
            trailing: CountBadge('${items.length}', tone: Tone.red),
          ),
          const SizedBox(height: 10),
          if (items.isEmpty) const InlineEmpty('No urgent alerts', secondary: 'Nothing needs immediate attention for the selected day.'),
          for (var i = 0; i < items.length; i++) ...[
            if (i > 0) const Divider(),
            InkWell(
              onTap: () => _open(context, asString(items[i]['title']) ?? ''),
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Row(
                  children: [
                    ToneIcon(_icon(asString(items[i]['title']) ?? ''), tone: Tone.amber, size: 34),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(asString(items[i]['title']) ?? '', style: const TextStyle(fontWeight: FontWeight.w800)),
                          Text(asString(items[i]['description']) ?? '', style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  static IconData _icon(String title) => switch (title) {
    'Children sleeping' => Icons.bedtime_outlined,
    'Medical alerts' => Icons.medical_information_outlined,
    'Weekly plan' => Icons.event_note_outlined,
    _ => Icons.alarm,
  };

  /// Each reminder opens the screen where it can be dealt with.
  static void _open(BuildContext context, String title) {
    switch (title) {
      case 'Low stock draft':
        AppNavigator.open(context, TargetType.native, 'low_stock');
      case 'Children sleeping':
        AppNavigator.open(context, TargetType.logs, 'sleeps', title: 'Sleep');
      case 'Medical alerts':
        AppNavigator.open(context, TargetType.childRecords, 'medical');
      case 'Weekly plan':
        AppNavigator.open(context, TargetType.native, 'weekly_plan');
    }
  }
}

class _WeeklyPlanCard extends StatelessWidget {
  const _WeeklyPlanCard({required this.date, required this.entries});

  final DateTime date;
  final List<Map<String, dynamic>> entries;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      onTap: () => AppNavigator.open(context, TargetType.native, 'weekly_plan'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SectionTitle('Weekly Plan', caption: DateFormat('EEE, d MMM').format(date), padding: EdgeInsets.zero),
          const SizedBox(height: 10),
          if (entries.isEmpty) const InlineEmpty('No weekly plan entries', secondary: 'No planning notes are available for this day.'),
          for (final e in entries)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const ToneIcon(Icons.event_note_outlined, tone: Tone.purple, size: 32),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(asString(asMap(e['category'])['title']) ?? 'Plan', style: const TextStyle(fontWeight: FontWeight.w800)),
                        Text(
                          asString(e['content']) ?? asString(e['custom_activity']) ?? asString(e['activity']) ?? 'No plan details.',
                          style: const TextStyle(color: AppColors.muted, fontSize: 12.5),
                        ),
                        if (asString(asMap(e['responsible'])['name']) != null)
                          Text('Responsible: ${asString(asMap(e['responsible'])['name'])}', style: const TextStyle(fontSize: 12)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

class _ComplianceCard extends StatelessWidget {
  const _ComplianceCard({required this.present, required this.logsToday, required this.reminders});

  final int present;
  final int logsToday;
  final int reminders;

  @override
  Widget build(BuildContext context) {
    Widget row(IconData icon, Tone tone, String title, String subtitle, VoidCallback onTap) => InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Row(
          children: [
            ToneIcon(icon, tone: tone, size: 34),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: const TextStyle(fontWeight: FontWeight.w800)),
                  Text(subtitle, style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                ],
              ),
            ),
          ],
        ),
      ),
    );

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SectionTitle(
            'Compliance',
            caption: 'Daily dashboard checks',
            padding: EdgeInsets.zero,
            trailing: TextButton(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute<void>(builder: (_) => MenuSectionScreen(section: menuSections.firstWhere((s) => s.key == 'reports'))),
              ),
              child: const Text('Reports'),
            ),
          ),
          const SizedBox(height: 6),
          row(
            Icons.fact_check_outlined,
            Tone.teal,
            'Registers',
            '$present signed in',
            () => AppNavigator.open(context, TargetType.native, 'attendance'),
          ),
          const Divider(),
          row(
            Icons.history,
            Tone.pink,
            'Activity Logs',
            '$logsToday records today',
            () => AppNavigator.open(context, TargetType.native, 'log_modules'),
          ),
          const Divider(),
          row(
            Icons.medical_services_outlined,
            Tone.amber,
            'Medication Reminders',
            '$reminders open reminders',
            () => AppNavigator.open(context, TargetType.logs, 'medicine-reminders', title: 'Medication Reminders'),
          ),
        ],
      ),
    );
  }
}
