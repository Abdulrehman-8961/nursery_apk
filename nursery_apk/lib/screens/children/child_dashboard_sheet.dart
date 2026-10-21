import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:cached_network_image/cached_network_image.dart';

import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/log_module.dart';
import '../../models/log_record.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../widgets/async_view.dart';
import '../logs/log_detail_screen.dart';

/// The dashboard's child-specific Actions / Today / Details panel.
class ChildDashboardSheet extends StatefulWidget {
  const ChildDashboardSheet({super.key, required this.child, required this.actions, required this.onQuick});

  final Map<String, dynamic> child;
  final List<Map<String, dynamic>> actions;
  final Future<Map<String, dynamic>?> Function(String module, String label) onQuick;

  @override
  State<ChildDashboardSheet> createState() => _ChildDashboardSheetState();
}

class _ChildDashboardSheetState extends State<ChildDashboardSheet> {
  final _today = GlobalKey<AsyncViewState<List<LogRecord>>>();
  bool _showMore = false;
  late Map<String, dynamic> _child = widget.child;

  int get _childId => asInt(_child['id'])!;
  String get _name => asString(_child['name']) ?? 'Child';

  String? get _age {
    final birth = asDate(_child['date_of_birth']);
    if (birth == null) return null;
    final now = DateTime.now();
    final months = (now.year - birth.year) * 12 + now.month - birth.month - (now.day < birth.day ? 1 : 0);
    return months < 12 ? '$months months' : '${months ~/ 12}y ${months % 12}m';
  }

  static const _primary = [
    ('solids', 'Meal'),
    ('sleeps', 'Sleep'),
    ('diapers', 'Nappy'),
    ('potties', 'Toileting'),
    ('medicines', 'Medication'),
    ('incident-reports', 'Incident'),
    ('behaviors', 'Behaviour'),
    ('nursings', 'Nursing'),
    ('pumpings', 'Pumping'),
    ('baths', 'Bath'),
    ('lessons', 'Lesson'),
    ('needs', 'Need'),
  ];

  Future<void> _record(String module, String label) async {
    final updated = await widget.onQuick(module, label);
    if (!mounted || updated == null) return;
    setState(() => _child = updated);
    _today.currentState?.reload();
  }

  Future<void> _openRecord(LogRecord record) async {
    final module = await context.read<LookupProvider>().module(record.module);
    if (module == null || !mounted) return;
    await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => LogDetailScreen(module: module, recordId: record.id),
      ),
    );
    if (mounted) _today.currentState?.reload();
  }

  static const _ink = Color(0xFF17233B);
  static const _muted = Color(0xFF68758A);
  Widget _photoInitial() => Text(
    _name.isEmpty ? 'C' : _name[0].toUpperCase(),
    style: const TextStyle(fontSize: 36, fontWeight: FontWeight.w600, color: Color(0xFF0F8B65)),
  );
  static const _icons = <String, IconData>{
    'solids': IconData(0xf2e7, fontFamily: 'DashboardIcons'),
    'sleeps': IconData(0xf186, fontFamily: 'DashboardIcons'),
    'diapers': IconData(0xf77c, fontFamily: 'DashboardIcons'),
    'potties': IconData(0xf7d8, fontFamily: 'DashboardIcons'),
    'medicines': IconData(0xf46b, fontFamily: 'DashboardIcons'),
    'incident-reports': IconData(0xf071, fontFamily: 'DashboardIcons'),
    'behaviors': IconData(0xf118, fontFamily: 'DashboardIcons'),
    'nursings': IconData(0xf21e, fontFamily: 'DashboardIcons'),
    'pumpings': IconData(0xe4c5, fontFamily: 'DashboardIcons'),
    'baths': IconData(0xf2cd, fontFamily: 'DashboardIcons'),
    'lessons': IconData(0xf518, fontFamily: 'DashboardIcons'),
    'needs': IconData(0xf4be, fontFamily: 'DashboardIcons'),
    'more': IconData(0xf141, fontFamily: 'DashboardIcons'),
  };

  String get _status => asString(_child['status_label']) ?? (asBool(_child['is_signed_in']) ? 'Present' : 'Absent');
  String get _lastTime => asString(asMap(_child['last_action'])['time_label']) ?? '—';

  Widget _statusLine() => Padding(
    padding: const EdgeInsets.only(top: 12, bottom: 12),
    child: Text('$_status · Last update $_lastTime', style: const TextStyle(fontSize: 11, color: Color(0xFF087765))),
  );

  Widget _heading(String title, String subtitle) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(
        title,
        style: const TextStyle(fontSize: 17, height: 1.2, fontWeight: FontWeight.w500, color: _ink),
      ),
      const SizedBox(height: 4),
      Text(subtitle, style: const TextStyle(fontSize: 12, height: 1.5, color: Color(0xFF6B778C))),
      const SizedBox(height: 12),
    ],
  );

  @override
  Widget build(BuildContext context) {
    final child = _child;
    final room = asString(asMap(child['room'])['name']) ?? '—';
    final photo = asString(child['photo_url']);
    final absent = _status == 'Absent';
    return Container(
      padding: EdgeInsets.zero,
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border.all(color: const Color(0xFFDFE6EB)),
        borderRadius: BorderRadius.circular(10),
        boxShadow: const [BoxShadow(color: Color(0x1F1D2D3A), offset: Offset(-6, 6), blurRadius: 24)],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: Material(
          color: Colors.white,
          child: DefaultTextStyle(
            style: const TextStyle(fontFamily: 'Roboto', fontFamilyFallback: ['Segoe UI', 'Arial'], fontSize: 12, color: _ink),
            child: DefaultTabController(
              length: 3,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Stack(
                    children: [
                      Padding(
                        padding: const EdgeInsets.fromLTRB(22, 22, 22, 13),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            SizedBox(
                              width: double.infinity,
                              height: 102,
                              child: Stack(
                                children: [
                                  ClipRRect(
                                    borderRadius: BorderRadius.circular(10),
                                    child: Container(
                                      width: 112,
                                      height: 102,
                                      color: const Color(0xFFEEF2F3),
                                      alignment: Alignment.center,
                                      child: photo == null
                                          ? _photoInitial()
                                          : CachedNetworkImage(
                                              imageUrl: photo,
                                              width: 112,
                                              height: 102,
                                              fit: BoxFit.cover,
                                              errorWidget: (_, _, _) => Center(child: _photoInitial()),
                                            ),
                                    ),
                                  ),
                                  Positioned(
                                    top: 32,
                                    left: 124,
                                    child: Container(
                                      constraints: const BoxConstraints(minWidth: 72),
                                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                                      decoration: BoxDecoration(
                                        color: absent ? const Color(0xFFFFF1EA) : const Color(0xFFE7F9F0),
                                        borderRadius: BorderRadius.circular(8),
                                        border: Border.all(color: absent ? const Color(0xFFFFE1D5) : const Color(0xFFD9F2E7)),
                                      ),
                                      child: Text(
                                        _status,
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w600,
                                          color: absent ? const Color(0xFFDF5F45) : const Color(0xFF078D61),
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 10),
                            Text(_name, style: const TextStyle(fontSize: 19, height: 1.2, fontWeight: FontWeight.w500)),
                            const SizedBox(height: 5),
                            Text('Age ${_age ?? '—'} | $room', style: const TextStyle(fontSize: 12, height: 1.35, color: _muted)),
                          ],
                        ),
                      ),
                      Positioned(
                        top: 13,
                        right: 13,
                        child: SizedBox(
                          width: 30,
                          height: 30,
                          child: IconButton(
                            padding: EdgeInsets.zero,
                            tooltip: 'Close',
                            onPressed: () => Navigator.pop(context),
                            icon: const Icon(Icons.close, size: 16, color: Color(0xFF24334A)),
                          ),
                        ),
                      ),
                    ],
                  ),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: TabBar(
                      labelColor: const Color(0xFF12213B),
                      unselectedLabelColor: const Color(0xFF5C6A7D),
                      labelStyle: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                      unselectedLabelStyle: const TextStyle(fontSize: 14),
                      indicatorColor: const Color(0xFF0A6D62),
                      indicatorWeight: 3,
                      indicatorSize: TabBarIndicatorSize.tab,
                      dividerColor: const Color(0xFFE7EBEF),
                      labelPadding: const EdgeInsets.symmetric(horizontal: 2),
                      tabs: const [
                        Tab(height: 42, text: 'Actions'),
                        Tab(height: 42, text: 'Today'),
                        Tab(height: 42, text: 'Details'),
                      ],
                    ),
                  ),
                  Expanded(
                    child: TabBarView(
                      children: [
                        _actions(),
                        AsyncView<List<LogRecord>>(
                          key: _today,
                          load: () => context.read<NurseryService>().childDayLogs(_childId, date: Fmt.apiDate(DateTime.now())),
                          builder: (context, records, _) => ListView(
                            padding: const EdgeInsets.fromLTRB(18, 14, 18, 0),
                            physics: const AlwaysScrollableScrollPhysics(),
                            children: [
                              _heading("Today's records", 'Latest updates for the selected child.'),
                              if (records.isEmpty) const Text('No records today.', style: TextStyle(color: _muted)),
                              for (final record in records)
                                InkWell(
                                  onTap: () => _openRecord(record),
                                  child: Container(
                                    constraints: const BoxConstraints(minHeight: 48),
                                    decoration: const BoxDecoration(
                                      border: Border(bottom: BorderSide(color: Color(0xFFEEF1F4))),
                                    ),
                                    child: Row(
                                      children: [
                                        Container(
                                          width: 27,
                                          height: 27,
                                          decoration: const BoxDecoration(color: Color(0xFF12946E), shape: BoxShape.circle),
                                          child: Icon(_icons[record.module] ?? moduleIcon(record.module), size: 12, color: Colors.white),
                                        ),
                                        const SizedBox(width: 6),
                                        SizedBox(
                                          width: 48,
                                          child: Text(Fmt.time(record.time), style: const TextStyle(fontSize: 11, color: _muted)),
                                        ),
                                        const SizedBox(width: 6),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                record.title,
                                                style: const TextStyle(fontSize: 12, color: Color(0xFF2B3548), fontWeight: FontWeight.w700),
                                              ),
                                              Text(
                                                record.userName ?? record.moduleLabel,
                                                style: const TextStyle(fontSize: 11, color: _muted),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              _statusLine(),
                            ],
                          ),
                        ),
                        ListView(
                          padding: const EdgeInsets.fromLTRB(18, 14, 18, 0),
                          children: [
                            _heading('Child details', 'Basic information for the selected child.'),
                            for (final (label, value) in [
                              ('Name', _name),
                              ('Age', _age ?? '—'),
                              ('Room', room),
                              ('Attendance', _status),
                              ('Last update', '${asString(asMap(child['last_action'])['label']) ?? 'No update'} · $_lastTime'),
                            ])
                              Container(
                                padding: const EdgeInsets.only(bottom: 8),
                                margin: const EdgeInsets.only(bottom: 8),
                                decoration: const BoxDecoration(
                                  border: Border(bottom: BorderSide(color: Color(0xFFEEF1F4))),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(label, style: const TextStyle(fontSize: 12, color: _muted)),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Text(
                                        value,
                                        textAlign: TextAlign.right,
                                        style: const TextStyle(fontSize: 12, color: Color(0xFF2B3548), fontWeight: FontWeight.w700),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            _statusLine(),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _actions() {
    final available = widget.actions.map((a) => asString(a['module'])).toSet();
    final primary = _primary.where((a) => available.contains(a.$1)).toList();
    final extra = widget.actions.where((a) => a['module'] != 'attendance' && !_primary.any((p) => p.$1 == a['module']));
    return ListView(
      padding: const EdgeInsets.fromLTRB(18, 14, 18, 0),
      children: [
        _heading('Record for $_name', "Choose an action to add today's record."),
        GridView(
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 3,
            mainAxisExtent: 74,
            crossAxisSpacing: 7,
            mainAxisSpacing: 7,
          ),
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          children: [
            for (final (module, label) in primary) _tile(module, label),
            if (_showMore)
              for (final action in extra) _tile(asString(action['module'])!, asString(action['label']) ?? ''),
            if (extra.isNotEmpty)
              Material(
                color: const Color(0xFFFBFCFD),
                borderRadius: BorderRadius.circular(7),
                child: InkWell(
                  borderRadius: BorderRadius.circular(7),
                  onTap: () => setState(() => _showMore = !_showMore),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(_showMore ? Icons.expand_less : _icons['more'], size: 26, color: const Color(0xFF3C667D)),
                      const SizedBox(height: 5),
                      Text(_showMore ? 'Less' : 'More', style: const TextStyle(fontSize: 13, color: Color(0xFF2B3548))),
                    ],
                  ),
                ),
              ),
          ],
        ),
        _statusLine(),
      ],
    );
  }

  Widget _tile(String module, String label) {
    final tone = switch (module) {
      'solids' || 'needs' => const Tone(Color(0xFFFFF7EC), Color(0xFFF18313)),
      'sleeps' || 'behaviors' => const Tone(Color(0xFFF5EFFE), Color(0xFF782BD1)),
      'diapers' || 'potties' || 'baths' => const Tone(Color(0xFFEAF9F6), Color(0xFF179ED5)),
      'medicines' || 'incident-reports' => const Tone(Color(0xFFFFF0F3), Color(0xFFE21E38)),
      'nursings' || 'pumpings' => const Tone(Color(0xFFFFF1F8), Color(0xFFD24C8A)),
      _ => const Tone(Color(0xFFEFF6FD), Color(0xFF1379D6)),
    };
    return Material(
      color: tone.bg,
      borderRadius: BorderRadius.circular(7),
      child: InkWell(
        borderRadius: BorderRadius.circular(7),
        onTap: () => _record(module, label),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(_icons[module] ?? moduleIcon(module), color: tone.fg, size: 26),
            const SizedBox(height: 5),
            Text(
              label,
              textAlign: TextAlign.center,
              style: const TextStyle(color: Color(0xFF2B3548), fontSize: 13, fontWeight: FontWeight.w400),
            ),
          ],
        ),
      ),
    );
  }
}
