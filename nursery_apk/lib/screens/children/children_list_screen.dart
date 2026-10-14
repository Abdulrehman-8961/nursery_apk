import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../models/child.dart';
import '../../models/room.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/paged_list_controller.dart';
import '../../services/nursery_service.dart';
import '../../widgets/common.dart';
import '../../widgets/paged_list_view.dart';
import '../../widgets/ref_widgets.dart';
import 'child_detail_screen.dart';
import 'child_form_screen.dart';

class ChildrenListScreen extends StatefulWidget {
  const ChildrenListScreen({super.key});

  @override
  State<ChildrenListScreen> createState() => _ChildrenListScreenState();
}

class _ChildrenListScreenState extends State<ChildrenListScreen> with LiveRefresh<ChildrenListScreen> {
  late final PagedListController<ChildSummary> _list;
  final _search = TextEditingController();
  Timer? _debounce;
  int? _roomId;
  List<Room> _rooms = [];

  /// Today's sign-in state per child (from the dashboard data).
  Map<int, String> _status = {};

  @override
  void initState() {
    super.initState();
    _list = PagedListController(_loader())..refresh();
    context
        .read<LookupProvider>()
        .rooms()
        .then((r) {
          if (mounted) setState(() => _rooms = r);
        })
        .catchError((Object _) => null); // Room filter stays empty if rooms cannot load.
    _loadStatus();
  }

  /// The list itself refreshes through PagedListView; this keeps the status pills current.
  @override
  Future<void> liveReload() => _loadStatus();

  Future<void> _loadStatus() async {
    markLoading();
    try {
      final home = await context.read<NurseryService>().home();
      if (!mounted) return;
      setState(
        () => _status = {
          for (final c in asMapList(home['children']))
            asInt(c['id']) ?? 0: asBool(c['is_sleeping']) ? 'Sleeping' : (asBool(c['is_signed_in']) ? 'Present' : 'Absent'),
        },
      );
    } catch (_) {
      // Status pills are optional; the list still works without them.
    }
  }

  PageLoader<ChildSummary> _loader() {
    final service = context.read<NurseryService>();
    final search = _search.text.trim();
    final roomId = _roomId;
    return (page) => service.children(page: page, search: search, roomId: roomId);
  }

  Future<void> _refresh() async {
    await Future.wait([_list.refresh(), _loadStatus()]);
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    _list.dispose();
    super.dispose();
  }

  void _onSearch(String _) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () => _list.reset(_loader()));
  }

  Future<void> _open(ChildSummary child) async {
    final changed = await Navigator.of(context).push<bool>(MaterialPageRoute(builder: (_) => ChildDetailScreen(childId: child.id)));
    if (changed == true) _refresh();
  }

  Future<void> _add() async {
    final saved = await Navigator.of(context).push<bool>(MaterialPageRoute(builder: (_) => const ChildFormScreen()));
    if (saved == true) {
      if (mounted) context.read<LookupProvider>().invalidate(children: true);
      _refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _list,
      builder: (context, _) => RefPage(
        title: 'Children',
        headerTitle: 'Child profiles',
        headerSubtitle: 'Manage children enrolled in nursery.',
        loading: _list.isLoading,
        onRefresh: _refresh,
        fab: FloatingActionButton.extended(onPressed: _add, icon: const Icon(Icons.add), label: const Text('Child')),
        body: PagedListView<ChildSummary>(
          controller: _list,
          padding: const EdgeInsets.fromLTRB(14, 6, 14, 100),
          separator: 10,
          emptyIcon: Icons.child_care,
          emptyMessage: 'No children found.',
          header: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              SectionTitle(
                'Enrolled children',
                caption: '${_list.total} profiles and room assignments.',
                padding: const EdgeInsets.fromLTRB(2, 4, 2, 8),
              ),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _search,
                      onChanged: _onSearch,
                      decoration: const InputDecoration(hintText: 'Search child...', prefixIcon: Icon(Icons.search), isDense: true),
                    ),
                  ),
                  const SizedBox(width: 8),
                  PopupMenuButton<int>(
                    tooltip: 'Filter by room',
                    icon: Icon(Icons.filter_list, color: _roomId == null ? AppColors.muted : AppColors.primary),
                    onSelected: (id) {
                      setState(() => _roomId = id == -1 ? null : id);
                      _list.reset(_loader());
                    },
                    itemBuilder: (_) => [
                      const PopupMenuItem(value: -1, child: Text('All rooms')),
                      ..._rooms.map((r) => CheckedPopupMenuItem(value: r.id, checked: r.id == _roomId, child: Text(r.name))),
                    ],
                  ),
                ],
              ),
            ],
          ),
          itemBuilder: (context, child) {
            final status = _status[child.id];
            return AppCard(
              onTap: () => _open(child),
              child: Row(
                children: [
                  PersonAvatar(name: child.name, url: child.photoUrl, radius: 24),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(child.name, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                        const SizedBox(height: 2),
                        Text(child.roomName ?? 'No room', style: const TextStyle(color: AppColors.muted)),
                        const SizedBox(height: 6),
                        Wrap(
                          spacing: 6,
                          children: [
                            if (status != null)
                              StatusPill(
                                status,
                                tone: status == 'Present' ? Tone.green : (status == 'Sleeping' ? Tone.purple : Tone.slate),
                              ),
                            if (child.medicalAlerts.isNotEmpty) const StatusPill('Medical alert', tone: Tone.red),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const Icon(Icons.chevron_right),
                ],
              ),
            );
          },
        ),
      ),
    );
  }
}
