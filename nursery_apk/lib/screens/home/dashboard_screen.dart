import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/log_module.dart';
import '../../models/planning.dart';
import '../../navigation/app_navigator.dart';
import '../../navigation/menu_catalog.dart';
import '../../providers/auth_provider.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../services/planning_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/month_calendar.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';
import '../children/child_dashboard_sheet.dart';
import '../logs/log_detail_screen.dart';
import '../planning/calendar_screen.dart';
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
  String? _dataSignature;
  String? _calendarSignature;
  bool _loading = true;
  final _alertsKey = GlobalKey();
  final _scroll = ScrollController();
  ApiException? _error;
  bool _showQuickActions = true;
  int _request = 0;

  Future<void> _clearLogs() async {
    String scope = 'today';
    List<int> selected = [];
    final children = asMapList(_data?['children']);
    final ok = await showDialog<bool>(context: context, builder: (dialog) => StatefulBuilder(builder: (dialog, update) => AlertDialog(
      title: const Text('Clear dashboard logs'),
      content: SizedBox(width: 420, child: SingleChildScrollView(child: Column(mainAxisSize: MainAxisSize.min, children: [
        const Text('This permanently removes the selected logs and their uploaded files. Leave the child selection empty to include all children.'),
        DropdownButtonFormField<String>(initialValue: scope, items: const [DropdownMenuItem(value: 'today', child: Text('Today')), DropdownMenuItem(value: 'all', child: Text('All dates'))], onChanged: (v) => update(() => scope = v!)),
        for (final child in children) CheckboxListTile(title: Text('${child['name']}'), value: selected.contains(asInt(child['id'])), onChanged: (v) => update(() {
          final id = asInt(child['id'])!; if (v == true) { selected.add(id); } else { selected.remove(id); }
        })),
      ]))),
      actions: [TextButton(onPressed: () => Navigator.pop(dialog), child: const Text('Cancel')),
        FilledButton(onPressed: () => Navigator.pop(dialog, true), child: const Text('Continue'))],
    )));
    if (ok != true || !mounted) return;
    if (!await confirm(context, title: 'Permanently clear these logs?', message: '${scope == 'today' ? 'Today’s' : 'All'} logs for ${selected.isEmpty ? 'all children' : '${selected.length} selected children'} will be deleted.', confirmLabel: 'Clear logs') || !mounted) return;
    final service = context.read<NurseryService>();
    final done = await runWithProgress(context, () => service.clearLogs(scope, childIds: selected.isEmpty ? null : selected).then((_) => true), success: 'Logs cleared');
    if (done == true) _load();
  }

  /// "Coming Up" calendar card: the month on show and its open (not completed) items.
  late DateTime _calendarMonth = DateTime(_date.year, _date.month);
  List<CalendarEvent> _calendarEvents = const [];
  DateTime? _calendarDay;
  int _calendarRequest = 0;

  /// True while the dashboard shows the current day (it then rolls over at midnight).
  bool _followsToday = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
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
      final data = await service.home(date: Fmt.apiDate(_date), roomId: _roomId);
      // A newer load (other date / room) started meanwhile.
      if (!mounted || request != _request) return;
      // The 20 s background refresh usually brings back the same data: skip rebuilding
      // the whole dashboard then, so scrolling is never interrupted for nothing.
      final signature = jsonEncode(data);
      if (signature == _dataSignature && _error == null) return;
      _dataSignature = signature;
      setState(() {
        _data = data;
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
    _loadCalendar();
  }

  /// The calendar loads on its own so a failure there never hides the dashboard.
  Future<void> _loadCalendar() async {
    final request = ++_calendarRequest;
    final month = _calendarMonth;
    try {
      final events = await context.read<PlanningService>().calendar('${month.year}-${month.month.toString().padLeft(2, '0')}');
      if (!mounted || request != _calendarRequest) return;
      final open = events.where((e) => !e.completed).toList();
      final signature = open.map((e) => '${e.key}|${e.title}|${e.startsOn}|${e.endsOn}|${e.priority}').join(';');
      if (signature == _calendarSignature) return;
      _calendarSignature = signature;
      setState(() => _calendarEvents = open);
    } on ApiException {
      // Keep what is shown; the next refresh tries again.
    }
  }

  void _setCalendarMonth(DateTime month) {
    setState(() {
      _calendarMonth = month;
      _calendarDay = null;
      _calendarEvents = const [];
      _calendarSignature = null;
    });
    _loadCalendar();
  }

  void _setDate(DateTime date) {
    final monthChanged = date.year != _date.year || date.month != _date.month;
    setState(() {
      _date = date;
      _followsToday = DateUtils.isSameDay(date, DateTime.now());
      // Like the website, the calendar follows the month of the chosen day.
      if (monthChanged) {
        _calendarMonth = DateTime(date.year, date.month);
        _calendarDay = null;
      }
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

  /// The website's "Child Sign In" / "Child Sign Out" buttons: same as those quick actions.
  void _signAction(String key, List<Map<String, dynamic>> actions) {
    final action = actions.where((a) => a['key'] == key).firstOrNull;
    if (action != null) {
      _quickAction(action);
    } else {
      _quickAction({
        'module': 'attendance',
        'label': key == 'sign-in' ? 'Sign In' : 'Sign Out',
        'preset': {'sign_type': key.replaceAll('-', '_')},
      });
    }
  }

  /// A child card's Photo / Meal / Sleep button, with that child already chosen.
  Future<Map<String, dynamic>?> _childQuickAction(Map<String, dynamic> child, String moduleKey, String label) async {
    final module = await context.read<LookupProvider>().module(moduleKey);
    if (!mounted) return null;
    if (module == null) {
      showMessage(context, '$label is not available for this account.');
      return null;
    }
    final saved = await showQuickActionSheet(
      context,
      module: module,
      label: label,
      children: asMapList(_data?['children']),
      preset: {
        'child_ids': [asInt(child['id'])],
      },
      roomId: asInt(child['room_id']) ?? _roomId,
    );
    if (!saved) return null;
    await _load();
    return asMapList(_data?['children']).where((c) => asInt(c['id']) == asInt(child['id'])).firstOrNull;
  }

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Dashboard'),
        actions: [
          if (context.watch<AuthProvider>().isOwner) PopupMenuButton<String>(
            onSelected: (_) => _clearLogs(), itemBuilder: (_) => const [PopupMenuItem(value: 'clear', child: Text('Clear dashboard logs'))]),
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
    final rooms = asMapList(data['rooms']);
    final alerts = asMapList(data['alerts']);
    final actions = asMapList(data['quick_actions']);
    final metrics = asMap(data['top_metrics']);
    final roomName = _roomId == null
        ? 'All rooms'
        : (asString(rooms.firstWhere((r) => asInt(r['id']) == _roomId, orElse: () => {})['name']) ?? 'Room');
    final hour = DateTime.now().hour;
    final greeting = hour < 12 ? 'Good morning' : (hour < 17 ? 'Good afternoon' : 'Good evening');

    // Slivers rather than one ListView of cards, so the long Children card can build its
    // rows lazily (see _ChildrenCard) instead of all of them in a single frame.
    return CustomScrollView(
      controller: _scroll,
      physics: const AlwaysScrollableScrollPhysics(),
      slivers: [
        SliverPadding(
          padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
          sliver: SliverMainAxisGroup(
            slivers: [
              SliverList.list(
                children: [
                  RefLoadingBar(loading: _loading),
                  const SizedBox(height: 4),
                  Text('$greeting, ${userName.split(' ').first}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
                  Text(
                    '${rooms.length} rooms overview for ${DateFormat('EEEE, d MMM yyyy').format(_date)}',
                    style: const TextStyle(color: AppColors.muted, fontSize: 12.5),
                  ),
                  const SizedBox(height: 12),
                  // Room filter for the whole dashboard (the room tabs below do the same).
                  AppCard(
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                    child: DropdownButtonHideUnderline(
                      child: DropdownButton<int?>(
                        value: rooms.any((r) => asInt(r['id']) == _roomId) ? _roomId : null,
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
                  // The website's six summary cards, in the same order.
                  _StatGrid(
                    stats: [
                      _Stat(
                        value: '${asInt(metrics['children_count']) ?? 0}',
                        label: 'Children',
                        icon: Icons.groups_outlined,
                        tone: Tone.teal,
                        onTap: () => AppNavigator.open(context, TargetType.native, 'children'),
                      ),
                      _Stat(
                        value: '${asInt(metrics['present_count']) ?? 0}',
                        label: 'Present',
                        icon: Icons.check_circle_outline,
                        tone: Tone.green,
                        onTap: () => AppNavigator.open(context, TargetType.native, 'attendance'),
                      ),
                      _Stat(
                        value: '${asInt(metrics['staff_count']) ?? 0}',
                        label: 'Staff',
                        icon: Icons.person_outline,
                        tone: Tone.blue,
                        onTap: () => AppNavigator.open(context, TargetType.native, 'staff'),
                      ),
                      _Stat(
                        value: '${asInt(metrics['rooms_count']) ?? rooms.length}',
                        label: 'Rooms',
                        icon: Icons.meeting_room_outlined,
                        tone: Tone.purple,
                        onTap: () => AppNavigator.open(context, TargetType.native, 'rooms'),
                      ),
                      _Stat(
                        value: asString(metrics['ratio_label']) ?? '-',
                        label: 'Ratio',
                        badge: asString(metrics['ratio_status']),
                        badgeTone: asString(metrics['ratio_status_tone']) == 'good' ? Tone.green : Tone.amber,
                        icon: Icons.warning_amber_rounded,
                        tone: Tone.amber,
                      ),
                      _Stat(
                        value: '${alerts.length}',
                        label: 'Alerts',
                        icon: Icons.notifications_outlined,
                        tone: Tone.red,
                        onTap: _showAlerts,
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: FilledButton.icon(
                          onPressed: () => _signAction('sign-in', actions),
                          icon: const Icon(Icons.login, size: 18),
                          label: const Text('Child Sign In'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: FilledButton.icon(
                          style: FilledButton.styleFrom(backgroundColor: AppColors.accentOrange),
                          onPressed: () => _signAction('sign-out', actions),
                          icon: const Icon(Icons.logout, size: 18),
                          label: const Text('Child Sign Out'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  _QuickActionsCard(
                    actions: actions,
                    expanded: _showQuickActions,
                    onToggle: () => setState(() => _showQuickActions = !_showQuickActions),
                    onTap: _quickAction,
                  ),
                  const SizedBox(height: 12),
                ],
              ),
              _ChildrenCard(
                roomName: roomName,
                rooms: rooms,
                roomId: _roomId,
                onRoom: (id) {
                  setState(() => _roomId = id);
                  _load();
                },
                children: asMapList(data['children']),
                actions: asMapList(data['quick_actions']),
                onQuick: _childQuickAction,
              ),
              SliverList.list(
                children: [
                  const SizedBox(height: 12),
                  _RoomsOverviewCard(
                    rooms: asMapList(data['room_overview']),
                    onRoom: (id) {
                      setState(() => _roomId = id);
                      _load();
                    },
                  ),
                  const SizedBox(height: 12),
                  _FeedCard(roomName: roomName, items: asMapList(data['feed_items']), onChanged: _load),
                  const SizedBox(height: 12),
                  _AlertsCard(key: _alertsKey, items: alerts),
                  const SizedBox(height: 12),
                  _ComingUpCard(
                    month: _calendarMonth,
                    events: _calendarEvents,
                    selected: _calendarDay,
                    onMonthChanged: _setCalendarMonth,
                    onSelect: (d) {
                      if (d.month != _calendarMonth.month) {
                        _setCalendarMonth(DateTime(d.year, d.month));
                        return;
                      }
                      setState(() => _calendarDay = _calendarDay != null && DateUtils.isSameDay(_calendarDay, d) ? null : d);
                    },
                    onOpen: (day) async {
                      await Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => CalendarScreen(initialDay: day)));
                      if (mounted) _loadCalendar();
                    },
                  ),
                  const SizedBox(height: 12),
                  _WeeklyPlanCard(date: _date, entries: asMapList(data['weekly_plan_entries'])),
                  const SizedBox(height: 12),
                  _ComplianceCard(rows: asMapList(data['compliance_rows'])),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }

  /// The Alerts tile scrolls to "Needs Attention". That card is only built once it is
  /// near the screen, so move down a screen at a time until it exists, then reveal it.
  Future<void> _showAlerts() async {
    while (_alertsKey.currentContext == null && _scroll.hasClients) {
      final position = _scroll.position;
      if (position.pixels >= position.maxScrollExtent) return;
      _scroll.jumpTo((position.pixels + position.viewportDimension).clamp(0, position.maxScrollExtent));
      await WidgetsBinding.instance.endOfFrame;
    }
    final target = _alertsKey.currentContext;
    if (target != null && target.mounted) {
      await Scrollable.ensureVisible(target, duration: const Duration(milliseconds: 400));
    }
  }
}

/// Two summary cards per row.
class _StatGrid extends StatelessWidget {
  const _StatGrid({required this.stats});

  final List<_Stat> stats;

  @override
  Widget build(BuildContext context) => Column(
    children: [
      for (var i = 0; i < stats.length; i += 2) ...[
        if (i > 0) const SizedBox(height: 10),
        Row(
          children: [
            Expanded(child: stats[i]),
            const SizedBox(width: 10),
            Expanded(child: i + 1 < stats.length ? stats[i + 1] : const SizedBox()),
          ],
        ),
      ],
    ],
  );
}

class _Stat extends StatelessWidget {
  const _Stat({
    required this.value,
    required this.label,
    required this.icon,
    required this.tone,
    this.onTap,
    this.badge,
    this.badgeTone = Tone.green,
  });

  final String value;
  final String label;
  final IconData icon;
  final Tone tone;
  final VoidCallback? onTap;

  /// Small status next to the label (the Ratio card's "Good" / "Review").
  final String? badge;
  final Tone badgeTone;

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
              Text(
                value,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, height: 1.1),
              ),
              Row(
                children: [
                  Flexible(
                    child: Text(
                      label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
                    ),
                  ),
                  if (badge != null) ...[
                    const SizedBox(width: 6),
                    Text(
                      badge!,
                      style: TextStyle(color: badgeTone.fg, fontWeight: FontWeight.w800, fontSize: 11.5),
                    ),
                  ],
                ],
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

typedef _ChildQuick = Future<Map<String, dynamic>?> Function(Map<String, dynamic> child, String module, String label);

class _ChildrenCard extends StatefulWidget {
  const _ChildrenCard({
    required this.roomName,
    required this.rooms,
    required this.roomId,
    required this.onRoom,
    required this.children,
    required this.actions,
    required this.onQuick,
  });

  final String roomName;
  final List<Map<String, dynamic>> rooms;
  final int? roomId;
  final ValueChanged<int?> onRoom;
  final List<Map<String, dynamic>> children;
  final List<Map<String, dynamic>> actions;
  final _ChildQuick onQuick;

  @override
  State<_ChildrenCard> createState() => _ChildrenCardState();
}

class _ChildrenCardState extends State<_ChildrenCard> {
  String _filter = 'all';
  String _query = '';
  bool _grid = false;
  bool _showAll = false;
  static const _initialRows = 8;

  @override
  Widget build(BuildContext context) {
    final present = widget.children.where(_isPresent).length;
    final absent = widget.children.length - present;
    final visible = widget.children.where((c) {
      final signedIn = _isPresent(c);
      if (_filter == 'present' && !signedIn) return false;
      if (_filter == 'absent' && signedIn) return false;
      final room = asString(asMap(c['room'])['name']) ?? '';
      return '${asString(c['name']) ?? ''} $room'.toLowerCase().contains(_query.toLowerCase());
    }).toList();
    final total = widget.rooms.fold<int>(0, (sum, r) => sum + (asInt(r['children_count']) ?? 0));
    // Rows are fairly heavy (photo + 4 buttons): build the first few until asked for all.
    final shown = _showAll || _query.isNotEmpty ? visible : visible.take(_initialRows).toList();

    // Same look as an AppCard, but as slivers: rows (and grid bubbles) are built one by one
    // as they scroll into view instead of all at once whenever the card comes back on screen.
    // Each part has its own transparent Material so ripples still show on the white card.
    return DecoratedSliver(
      decoration: AppCard.decoration(),
      sliver: SliverPadding(
        padding: const EdgeInsets.all(14),
        sliver: SliverMainAxisGroup(
          slivers: [
            SliverToBoxAdapter(
              child: Material(type: MaterialType.transparency, child: _header(present, absent, total)),
            ),
            if (visible.isEmpty)
              const SliverToBoxAdapter(
                child: Padding(padding: EdgeInsets.only(top: 8), child: InlineEmpty('No children match this view.')),
              )
            else if (_grid)
              SliverGrid.builder(
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(crossAxisCount: 4, childAspectRatio: 0.78),
                itemCount: visible.length,
                itemBuilder: (_, i) => Material(
                  type: MaterialType.transparency,
                  child: _ChildBubble(child: visible[i], onTap: () => _open(visible[i])),
                ),
              )
            else
              SliverList.builder(
                itemCount: shown.length,
                itemBuilder: (_, i) => Material(
                  type: MaterialType.transparency,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (i > 0) const Divider(),
                      _ChildRow(child: shown[i], onTap: () => _open(shown[i]), onQuick: widget.onQuick),
                    ],
                  ),
                ),
              ),
            SliverToBoxAdapter(
              child: Material(
                type: MaterialType.transparency,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (visible.isNotEmpty && !_grid && visible.length > shown.length)
                      OutlinedButton(onPressed: () => setState(() => _showAll = true), child: Text('Show all ${visible.length} children')),
                    const SizedBox(height: 4),
                    Align(
                      alignment: Alignment.centerRight,
                      child: TextButton.icon(
                        onPressed: () => AppNavigator.open(context, TargetType.native, 'children'),
                        icon: const Icon(Icons.arrow_forward, size: 18),
                        label: const Text('View all children'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _header(int present, int absent, int total) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text('Children Today (${widget.children.length})', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
        const SizedBox(height: 10),
        // Room tabs with child counts, like the website.
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: [
              _roomTab(null, 'All ($total)'),
              for (final r in widget.rooms) _roomTab(asInt(r['id']), '${asString(r['name']) ?? ''} (${asInt(r['children_count']) ?? 0})'),
            ],
          ),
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
      ],
    );
  }

  Widget _roomTab(int? id, String label) => Padding(
    padding: const EdgeInsets.only(right: 6),
    child: ChoiceChip(
      label: Text(label),
      selected: widget.roomId == id,
      showCheckmark: false,
      visualDensity: VisualDensity.compact,
      onSelected: (_) => widget.onRoom(id),
    ),
  );

  Future<void> _open(Map<String, dynamic> child) async {
    final id = asInt(child['id']);
    if (id == null) return;
    await showGeneralDialog<void>(
      context: context,
      barrierDismissible: true,
      barrierLabel: 'Close child panel',
      barrierColor: Colors.transparent,
      transitionDuration: const Duration(milliseconds: 250),
      transitionBuilder: (_, animation, _, panel) => SlideTransition(
        position: Tween(begin: const Offset(1, 0), end: Offset.zero).animate(CurvedAnimation(parent: animation, curve: Curves.easeOut)),
        child: panel,
      ),
      pageBuilder: (_, _, _) => SafeArea(child: Padding(
        padding: const EdgeInsets.fromLTRB(12, 56, 12, 12),
        child: Align(alignment: Alignment.centerRight, child: SizedBox(width: 340, height: double.infinity, child: ChildDashboardSheet(
        child: child,
        actions: widget.actions,
        onQuick: (module, label) => widget.onQuick(child, module, label),
      ))))),
    );
  }

  Widget _chip(String value, String label) => ChoiceChip(
    label: Text(label),
    selected: _filter == value,
    showCheckmark: false,
    visualDensity: VisualDensity.compact,
    onSelected: (_) => setState(() => _filter = value),
  );
}

bool _isPresent(Map<String, dynamic> c) => c.containsKey('is_present') ? asBool(c['is_present']) : asBool(c['is_signed_in']);

/// The website's status label: Sleeping, Medication Due, Meal Due, Present or Absent.
String _statusOf(Map<String, dynamic> c) =>
    asString(c['status_label']) ?? (asBool(c['is_sleeping']) ? 'Sleeping' : (_isPresent(c) ? 'Present' : 'Absent'));

Tone _statusTone(String status) => switch (status) {
  'Present' => Tone.green,
  'Sleeping' => Tone.purple,
  'Medication Due' => Tone.pink,
  'Meal Due' => Tone.orange,
  _ => Tone.slate,
};

class _ChildRow extends StatelessWidget {
  const _ChildRow({required this.child, required this.onTap, required this.onQuick});

  final Map<String, dynamic> child;
  final VoidCallback onTap;
  final _ChildQuick onQuick;

  @override
  Widget build(BuildContext context) {
    final name = asString(child['name']) ?? '';
    final status = _statusOf(child);
    final last = asMap(child['last_action']);
    final lastLabel = asString(last['label']);
    final lastTime = asString(last['time_label']);
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                PersonAvatar(name: name, url: asString(child['photo_url']), radius: 19),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(name, style: const TextStyle(fontWeight: FontWeight.w800)),
                      Text(
                        asString(asMap(child['room'])['name']) ?? 'No room',
                        style: const TextStyle(color: AppColors.muted, fontSize: 12),
                      ),
                    ],
                  ),
                ),
                StatusPill(status, tone: _statusTone(status)),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                const SizedBox(width: 50),
                const Icon(Icons.schedule, size: 14, color: AppColors.muted),
                const SizedBox(width: 4),
                Expanded(
                  child: Text(
                    // The clock icon stands for the website's "Last action" label.
                    '${lastLabel ?? 'No update'}${lastTime == null ? '' : ' · $lastTime'}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: AppColors.muted, fontSize: 12),
                  ),
                ),
                _QuickIcon(Icons.photo_camera_outlined, Tone.green, 'Photo', () => onQuick(child, 'photos', 'Photo')),
                _QuickIcon(Icons.restaurant, Tone.orange, 'Meal', () => onQuick(child, 'solids', 'Meal')),
                _QuickIcon(Icons.bedtime_outlined, Tone.purple, 'Sleep', () => onQuick(child, 'sleeps', 'Sleep')),
                _QuickIcon(Icons.more_horiz, Tone.slate, 'More', onTap),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _QuickIcon extends StatelessWidget {
  const _QuickIcon(this.icon, this.tone, this.tooltip, this.onTap);

  final IconData icon;
  final Tone tone;
  final String tooltip;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(left: 4),
    child: Tooltip(
      message: tooltip,
      child: Material(
        color: tone.bg,
        borderRadius: BorderRadius.circular(8),
        child: InkWell(
          borderRadius: BorderRadius.circular(8),
          onTap: onTap,
          child: SizedBox(width: 30, height: 30, child: Icon(icon, size: 17, color: tone.fg)),
        ),
      ),
    ),
  );
}

/// The website's "Rooms Overview": attendance and staffing by room.
class _RoomsOverviewCard extends StatelessWidget {
  const _RoomsOverviewCard({required this.rooms, required this.onRoom});

  final List<Map<String, dynamic>> rooms;
  final ValueChanged<int?> onRoom;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SectionTitle('Rooms Overview', caption: 'Attendance and staffing by room', padding: EdgeInsets.zero),
          const SizedBox(height: 8),
          if (rooms.isEmpty) const InlineEmpty('No rooms available.'),
          for (var i = 0; i < rooms.length; i++) ...[
            if (i > 0) const Divider(),
            InkWell(
              onTap: () => onRoom(asInt(rooms[i]['id'])),
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: 6),
                child: Row(
                  children: [
                    const ToneIcon(Icons.child_friendly_outlined, tone: Tone.teal, size: 34),
                    const SizedBox(width: 10),
                    Expanded(child: _roomText(rooms[i])),
                    const Icon(Icons.chevron_right, color: AppColors.muted),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _roomText(Map<String, dynamic> room) {
    final registered = asInt(room['registered']) ?? 0;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(asString(room['name']) ?? '', style: const TextStyle(fontWeight: FontWeight.w800)),
        Text(
          '$registered ${registered == 1 ? 'child' : 'children'} | ${asInt(room['present']) ?? 0} present | ${asInt(room['staff']) ?? 0} staff',
          style: const TextStyle(color: AppColors.muted, fontSize: 12),
        ),
        if (asBool(room['ratio_issue']))
          Padding(
            padding: const EdgeInsets.only(top: 3),
            child: Row(
              children: [
                Icon(Icons.warning_amber_rounded, size: 14, color: Tone.red.fg),
                const SizedBox(width: 4),
                Text(
                  'Ratio issue – no staff',
                  style: TextStyle(color: Tone.red.fg, fontSize: 12, fontWeight: FontWeight.w700),
                ),
              ],
            ),
          ),
      ],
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

/// The website's "Needs Attention": medication reminders, sleep checks, open incidents,
/// needs, termly / DBS / training reminders and low stock. Tap one to deal with it.
class _AlertsCard extends StatelessWidget {
  const _AlertsCard({super.key, required this.items});

  final List<Map<String, dynamic>> items;

  static Tone _tone(String? tone) => switch (tone) {
    'pink' => Tone.pink,
    'purple' => Tone.purple,
    'red' => Tone.red,
    'blue' => Tone.blue,
    'orange' => Tone.orange,
    _ => Tone.amber,
  };

  static IconData _icon(String type) => switch (type) {
    'medicine_reminder' => Icons.medication_outlined,
    'alert_sleep' => Icons.bedtime_outlined,
    'alert_incident_report' => Icons.warning_amber_rounded,
    'alert_need' => Icons.person_outline,
    _ => Icons.notifications_active_outlined,
  };

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SectionTitle(
            'Needs Attention',
            caption: 'Reminders and follow ups for the selected day',
            padding: EdgeInsets.zero,
            trailing: CountBadge('${items.length}', tone: Tone.red),
          ),
          const SizedBox(height: 10),
          if (items.isEmpty) const InlineEmpty('All clear', secondary: 'Nothing needs attention for the selected day.'),
          for (var i = 0; i < items.length; i++) ...[
            if (i > 0) const Divider(),
            InkWell(
              onTap: asMap(items[i]['target']).isEmpty ? null : () => _open(context, asMap(items[i]['target'])),
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: 8),
                child: Row(
                  children: [
                    ToneIcon(_icon(asString(items[i]['type']) ?? ''), tone: _tone(asString(items[i]['tone'])), size: 34),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(asString(items[i]['title']) ?? 'Alert', style: const TextStyle(fontWeight: FontWeight.w800)),
                          Text(asString(items[i]['meta']) ?? '', style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                        ],
                      ),
                    ),
                    if (asMap(items[i]['target']).isNotEmpty) const Icon(Icons.chevron_right, color: AppColors.muted),
                  ],
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  /// Opens the record or screen the website links the alert to.
  static Future<void> _open(BuildContext context, Map<String, dynamic> target) async {
    final type = asString(target['type']);
    final module = asString(target['module']);
    final id = asInt(target['id']);
    final screen = asString(target['target']);
    switch (type) {
      case 'log' when module != null && id != null:
        final def = await context.read<LookupProvider>().module(module);
        if (def == null || !context.mounted) return;
        await Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => LogDetailScreen(module: def, recordId: id),
          ),
        );
      case 'logs' when module != null:
        await AppNavigator.open(context, TargetType.logs, module);
      case 'native' when screen != null:
        await AppNavigator.open(context, TargetType.native, screen);
      case 'child_records' when screen != null:
        await AppNavigator.open(context, TargetType.childRecords, screen);
      case 'report' when screen != null:
        await AppNavigator.open(context, TargetType.report, screen);
    }
  }
}

/// The website dashboard's "Coming Up" calendar: a month grid of open tasks and
/// important dates; tap a day to list it, tap an item to open the full calendar.
class _ComingUpCard extends StatelessWidget {
  const _ComingUpCard({
    required this.month,
    required this.events,
    required this.selected,
    required this.onMonthChanged,
    required this.onSelect,
    required this.onOpen,
  });

  final DateTime month;
  final List<CalendarEvent> events;
  final DateTime? selected;
  final ValueChanged<DateTime> onMonthChanged;
  final ValueChanged<DateTime> onSelect;
  final ValueChanged<DateTime?> onOpen;

  @override
  Widget build(BuildContext context) {
    final today = DateUtils.dateOnly(DateTime.now());
    final List<CalendarEvent> shown = selected != null
        ? events.where((e) => e.coversDay(selected!)).toList()
        : events.where((e) => !DateUtils.dateOnly(e.endsOn ?? e.startsOn).isBefore(today)).take(5).toList();
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SectionTitle(
            'Coming Up',
            caption: 'Upcoming tasks and important dates',
            padding: EdgeInsets.zero,
            trailing: TextButton(onPressed: () => onOpen(selected), child: const Text('Open calendar')),
          ),
          const SizedBox(height: 6),
          MonthCalendar(month: month, events: events, selected: selected, onSelect: onSelect, onMonthChanged: onMonthChanged),
          const SizedBox(height: 8),
          Text(
            selected == null ? 'Next up' : DateFormat('EEEE, d MMM').format(selected!),
            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
          ),
          const SizedBox(height: 4),
          if (shown.isEmpty)
            InlineEmpty(selected == null ? 'Nothing coming up this month' : 'Nothing on the calendar for this day')
          else
            for (var i = 0; i < shown.length; i++) ...[
              if (i > 0) const Divider(height: 1),
              CalendarEventTile(event: shown[i], onTap: () => onOpen(shown[i].startsOn)),
            ],
        ],
      ),
    );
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
          SectionTitle(
            "Today's Plan",
            caption: DateFormat('EEE, d MMM').format(date),
            padding: EdgeInsets.zero,
            trailing: const Text(
              'View weekly plan',
              style: TextStyle(color: AppColors.primary, fontWeight: FontWeight.w700, fontSize: 12.5),
            ),
          ),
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

/// The website's "Today's Compliance": six checks marked Complete / Due / Open / Away.
class _ComplianceCard extends StatelessWidget {
  const _ComplianceCard({required this.rows});

  final List<Map<String, dynamic>> rows;

  static (IconData, Tone, VoidCallback?) _meta(BuildContext context, String? key) => switch (key) {
    'medication' => (
      Icons.medication_outlined,
      Tone.orange,
      () => AppNavigator.open(context, TargetType.logs, 'medicine-reminders', title: 'Medication Reminders'),
    ),
    'incidents' => (Icons.warning_amber_rounded, Tone.red, () => AppNavigator.open(context, TargetType.logs, 'incident-reports')),
    'sleep' => (Icons.bedtime_outlined, Tone.blue, () => AppNavigator.open(context, TargetType.logs, 'sleeps', title: 'Sleep')),
    'registers' => (Icons.fact_check_outlined, Tone.green, () => AppNavigator.open(context, TargetType.native, 'attendance')),
    'risk' => (Icons.checklist_rtl, Tone.green, () => AppNavigator.open(context, TargetType.native, 'risk_assessment')),
    'safeguarding' => (
      Icons.shield_outlined,
      Tone.green,
      () => AppNavigator.open(context, TargetType.compliance, 'safeguarding-concerns', title: 'Safeguarding'),
    ),
    _ => (Icons.check_circle_outline, Tone.green, null),
  };

  static Tone _statusTone(String? tone) => switch (tone) {
    'warning' => Tone.amber,
    'danger' => Tone.red,
    'neutral' => Tone.blue,
    _ => Tone.green,
  };

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SectionTitle(
            "Today's Compliance",
            padding: EdgeInsets.zero,
            trailing: TextButton(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute<void>(builder: (_) => MenuSectionScreen(section: menuSections.firstWhere((s) => s.key == 'reports'))),
              ),
              child: const Text('View report'),
            ),
          ),
          const SizedBox(height: 4),
          for (var i = 0; i < rows.length; i++) ...[if (i > 0) const Divider(height: 1), _complianceRow(context, rows[i])],
        ],
      ),
    );
  }

  Widget _complianceRow(BuildContext context, Map<String, dynamic> row) {
    final (icon, tone, onTap) = _meta(context, asString(row['key']));
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 9),
        child: Row(
          children: [
            ToneIcon(icon, tone: tone, size: 32),
            const SizedBox(width: 10),
            Expanded(
              child: Text(asString(row['label']) ?? '', style: const TextStyle(fontWeight: FontWeight.w700)),
            ),
            StatusPill(asString(row['status']) ?? '', tone: _statusTone(asString(row['tone']))),
          ],
        ),
      ),
    );
  }
}
