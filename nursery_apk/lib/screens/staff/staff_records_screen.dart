import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../services/operations_service.dart';
import '../../services/records_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';
import 'staff_detail_screen.dart';
import 'staff_employment_screens.dart';

/// The website's Staff records sections: dbs-records, training-certificates, references,
/// contracts and key-children, from GET /staff-records/{section}.
class StaffRecordsScreen extends StatefulWidget {
  const StaffRecordsScreen({super.key, required this.section});

  final String section;

  static const titles = {
    'dbs-records': 'DBS Records',
    'training-certificates': 'Training Certificates',
    'references': 'References',
    'contracts': 'Contracts',
    'key-children': 'Key Children',
  };

  @override
  State<StaffRecordsScreen> createState() => _StaffRecordsScreenState();
}

class _StaffRecordsScreenState extends State<StaffRecordsScreen> with LiveRefresh<StaffRecordsScreen> {
  Map<String, dynamic>? _data;
  ApiException? _error;
  bool _loading = true;
  String _filter = 'all';
  int? _roomId;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  Future<void> liveReload() => _load(silent: true);

  Future<void> _load({bool silent = false}) async {
    markLoading();
    if (!silent) setState(() => _loading = true);
    try {
      final data = await context.read<RecordsService>().staffRecords(widget.section, roomId: _roomId);
      if (mounted) {
        setState(() {
          _data = data;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (!mounted || (silent && _data != null)) return;
      reportBlocked(context, e);
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _printKeyChildren() async {
    final roomId = _roomId;
    if (roomId == null) {
      showMessage(context, 'Choose a room to print its key children chart.');
      return;
    }
    final ops = context.read<OperationsService>();
    final path = await runWithProgress(context, () => ops.downloadExport('key-children.pdf', query: {'room_id': roomId}));
    if (path != null) await OpenFilex.open(path);
  }

  Future<void> _open(Map<String, dynamic> row) async {
    final staffId = asInt(asMap(row['staff'])['id']);
    if (staffId == null) return;
    final canManage = asBool(_data?['can_manage_staff']);
    final Widget screen = switch (widget.section) {
      'contracts' when canManage => StaffContractScreen(staffId: staffId),
      'references' when canManage => StaffReferencesScreen(staffId: staffId),
      _ => StaffDetailScreen(staffId: staffId),
    };
    await Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => screen));
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final title = asString(_data?['title']) ?? StaffRecordsScreen.titles[widget.section] ?? 'Staff records';
    final stats = asMap(_data?['stats']);
    final rooms = asMapList(_data?['rooms']);
    final rows = asMapList(_data?['rows']).where((r) {
      final review = asBool(r['needs_review']);
      return _filter == 'all' || (_filter == 'review' ? review : !review);
    }).toList();

    return RefPage(
      title: title,
      headerTitle: title,
      headerSubtitle: asString(_data?['subtitle']),
      loading: _loading,
      onRefresh: _load,
      actions: [
        if (widget.section == 'key-children')
          IconButton(tooltip: 'Print chart', icon: const Icon(Icons.print_outlined), onPressed: _printKeyChildren),
      ],
      children: [
        if (_error != null && _data == null) SizedBox(height: 360, child: ErrorView(error: _error!, onRetry: _load)),
        if (_data != null) ...[
          if (widget.section == 'key-children') ...[
            AppCard(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: DropdownButtonHideUnderline(
                child: DropdownButton<int?>(
                  value: _roomId,
                  isExpanded: true,
                  items: [
                    const DropdownMenuItem<int?>(value: null, child: Text('All rooms')),
                    ...rooms.map((r) => DropdownMenuItem<int?>(value: asInt(r['id']), child: Text(asString(r['name']) ?? ''))),
                  ],
                  onChanged: (id) {
                    setState(() => _roomId = id);
                    _load();
                  },
                ),
              ),
            ),
            const SizedBox(height: 4),
          ],
          SectionTitle('Staff', caption: '${asInt(stats['total']) ?? 0} staff · ${asInt(stats['review']) ?? 0} need review'),
          Wrap(
            spacing: 8,
            children: [
              for (final (value, label) in [
                ('all', 'All ${asInt(stats['total']) ?? 0}'),
                ('ready', 'Ready ${asInt(stats['ready']) ?? 0}'),
                ('review', 'Review ${asInt(stats['review']) ?? 0}'),
              ])
                ChoiceChip(
                  label: Text(label),
                  selected: _filter == value,
                  showCheckmark: false,
                  onSelected: (_) => setState(() => _filter = value),
                ),
            ],
          ),
          const SizedBox(height: 10),
          if (rows.isEmpty) const InlineEmpty('No staff records found.'),
          for (final row in rows) _card(row),
        ],
      ],
    );
  }

  Widget _card(Map<String, dynamic> row) {
    final staff = asMap(row['staff']);
    final name = asString(staff['name']) ?? '';
    final tone = switch (asString(row['tone'])) {
      'green' => Tone.green,
      'red' => Tone.red,
      'amber' => Tone.amber,
      'blue' => Tone.blue,
      _ => Tone.slate,
    };
    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      onTap: () => _open(row),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          PersonAvatar(name: name, url: asString(staff['profile_image_url']), radius: 22),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(child: Text(name, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15))),
                    StatusPill(asString(row['status']) ?? '', tone: tone),
                  ],
                ),
                const SizedBox(height: 4),
                for (final line in (row['details'] as List? ?? const []))
                  Text('$line', style: const TextStyle(fontSize: 12.5, height: 1.4, color: AppColors.ink)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
