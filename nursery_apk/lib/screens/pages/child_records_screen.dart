import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../services/nursery_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';
import '../children/child_detail_screen.dart';

/// Per-child status for one record area (All About Me, Medical, Consent, Documents ...),
/// from GET /child-records/{section}.
class ChildRecordsScreen extends StatefulWidget {
  const ChildRecordsScreen({super.key, required this.section});

  final String section;

  @override
  State<ChildRecordsScreen> createState() => _ChildRecordsScreenState();
}

class _ChildRecordsScreenState extends State<ChildRecordsScreen> with LiveRefresh<ChildRecordsScreen> {
  Map<String, dynamic>? _data;
  ApiException? _error;
  bool _loading = true;
  String _filter = 'all';

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  Future<void> liveReload() => _load(silent: true);

  Future<void> _load({bool silent = false}) async {
    markLoading();
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final data = await context.read<NurseryService>().childRecords(widget.section);
      if (mounted) setState(() => _data = data);
    } on ApiException catch (e) {
      if (!mounted) return;
      if (silent && _data != null) return;
      reportBlocked(context, e);
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final meta = asMap(_data?['meta']);
    final stats = asMap(_data?['stats']);
    final rows = asMapList(_data?['rows']).where((r) {
      final review = asBool(r['needs_review']);
      return _filter == 'all' || (_filter == 'review' ? review : !review);
    }).toList();
    final title = asString(meta['title']) ?? 'Child records';

    return RefPage(
      title: title,
      headerTitle: title,
      headerSubtitle: asString(meta['subtitle']),
      loading: _loading,
      onRefresh: _load,
      children: [
        if (_error != null && _data == null)
          SizedBox(
            height: 360,
            child: ErrorView(error: _error!, onRetry: _load),
          ),
        if (_data != null) ...[
          SectionTitle('Children', caption: '${asInt(stats['total']) ?? 0} profiles · ${asInt(stats['review']) ?? 0} need review'),
          Wrap(
            spacing: 8,
            children: [
              _chip('all', 'All ${asInt(stats['total']) ?? 0}'),
              _chip('ready', 'Ready ${asInt(stats['ready']) ?? 0}'),
              _chip('review', 'Review ${asInt(stats['review']) ?? 0}'),
            ],
          ),
          const SizedBox(height: 10),
          if (rows.isEmpty) const InlineEmpty('No child records found.'),
          for (final row in rows) _RecordCard(row: row, onChanged: _load),
        ],
      ],
    );
  }

  Widget _chip(String value, String label) =>
      ChoiceChip(label: Text(label), selected: _filter == value, showCheckmark: false, onSelected: (_) => setState(() => _filter = value));
}

class _RecordCard extends StatelessWidget {
  const _RecordCard({required this.row, required this.onChanged});

  final Map<String, dynamic> row;
  final Future<void> Function() onChanged;

  @override
  Widget build(BuildContext context) {
    final child = asMap(row['child']);
    final review = asBool(row['needs_review']);
    final details = (row['details'] as List? ?? const []).map((e) => e.toString()).toList();
    final name = asString(child['name']) ?? '';
    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      onTap: () async {
        final id = asInt(child['id']);
        if (id == null) return;
        await Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ChildDetailScreen(childId: id)));
        onChanged();
      },
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          PersonAvatar(name: name, url: asString(child['photo_url']), radius: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(name, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                    ),
                    StatusPill(asString(row['status']) ?? '', tone: review ? Tone.amber : Tone.green),
                  ],
                ),
                Text(asString(asMap(child['room'])['name']) ?? 'No room', style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                const SizedBox(height: 6),
                for (final line in details) Text(line, style: const TextStyle(fontSize: 12.5, height: 1.4)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
