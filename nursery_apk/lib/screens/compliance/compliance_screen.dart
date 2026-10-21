import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:open_filex/open_filex.dart';

import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../providers/paged_list_controller.dart';
import '../../services/operations_service.dart';
import '../../widgets/common.dart';
import '../../widgets/paged_list_view.dart';
import '../../widgets/feedback.dart';
import 'web_form_screen.dart';

/// Compliance evidence: lists plus the website's own add / edit forms.
class ComplianceScreen extends StatelessWidget {
  const ComplianceScreen({super.key});

  static const resources = [
    ('policies', 'Policies', Icons.policy_outlined),
    ('risk-assessments', 'Risk assessments', Icons.fact_check_outlined),
    ('safeguarding-concerns', 'Safeguarding', Icons.shield_outlined),
    ('fire-drills', 'Fire drills', Icons.local_fire_department_outlined),
    (
      'fire-risk-assessments',
      'Fire risk assessments',
      Icons.fire_extinguisher_outlined,
    ),
    ('evacuation-maps', 'Evacuation maps', Icons.map_outlined),
    (
      'incident-forms',
      'Accident / incident forms',
      Icons.personal_injury_outlined,
    ),
    ('outings', 'Outings', Icons.directions_bus_outlined),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Compliance')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Row(
                children: [
                  Icon(
                    Icons.info_outline,
                    color: Theme.of(context).colorScheme.primary,
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Text(
                      'Add and edit records with the same forms and rules as the website.',
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 8),
          ...resources.map(
            (r) => Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: ListTile(
                leading: CircleAvatar(child: Icon(r.$3)),
                title: Text(r.$2),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => ComplianceListScreen(
                      resource: r.$1,
                      title: r.$2,
                      icon: r.$3,
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class ComplianceListScreen extends StatefulWidget {
  const ComplianceListScreen({
    super.key,
    required this.resource,
    required this.title,
    required this.icon,
  });

  final String resource;
  final String title;
  final IconData icon;

  @override
  State<ComplianceListScreen> createState() => _ComplianceListScreenState();
}

class _ComplianceListScreenState extends State<ComplianceListScreen> {
  late final PagedListController<Map<String, dynamic>> _list =
      PagedListController<Map<String, dynamic>>(
        (page) => context.read<OperationsService>().compliance(
          widget.resource,
          page: page,
        ),
      )..refresh();

  /// Resources with a website form in the app, and those the website lets you create.
  static const _editable = {
    'risk-items',
    'risk-assessments',
    'policies',
    'safeguarding-concerns',
    'fire-drills',
    'fire-risk-assessments',
    'incident-forms',
    'outings',
    'evacuation-maps',
  };
  static const _creatable = {
    'risk-items',
    'risk-assessments',
    'safeguarding-concerns',
    'fire-drills',
    'fire-risk-assessments',
    'incident-forms',
    'outings',
    'evacuation-maps',
  };

  Future<void> _openForm({int? id}) async {
    final changed = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => WebFormScreen(
          resource: widget.resource,
          id: id,
          title: widget.title,
        ),
      ),
    );
    if (changed == true) _list.refresh();
  }

  @override
  void dispose() {
    _list.dispose();
    super.dispose();
  }

  static String _title(Map<String, dynamic> r) =>
      asString(r['title']) ??
      (r['version'] != null ? 'Map version ${r['version']}' : null) ??
      (asString(r['concern_type']) == null
          ? null
          : Fmt.humanize(asString(r['concern_type'])!)) ??
      asString(r['location']) ??
      'Record #${r['id']}';

  static String _subtitle(Map<String, dynamic> r) {
    final date =
        asDate(r['drill_date']) ??
        asDate(r['outing_date']) ??
        asDate(r['assessed_on']) ??
        asDate(r['assessment_date']) ??
        asDate(r['occurred_at']) ??
        asDate(r['recorded_at']) ??
        asDate(r['review_date']) ??
        asDate(r['next_review_at']);
    return [
      if (date != null) Fmt.date(date),
      if (asString(r['status']) != null) Fmt.humanize(asString(r['status'])!),
      if (asString(r['form_status']) != null)
        Fmt.humanize(asString(r['form_status'])!),
      if (r['is_current'] == true) 'Current',
      if (asString(r['category']) != null)
        Fmt.humanize(asString(r['category'])!),
    ].join(' · ');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.title)),
      floatingActionButton: _creatable.contains(widget.resource)
          ? FloatingActionButton.extended(
              onPressed: _openForm,
              icon: const Icon(Icons.add),
              label: const Text('Add'),
            )
          : null,
      body: PagedListView<Map<String, dynamic>>(
        controller: _list,
        emptyIcon: widget.icon,
        emptyMessage: 'No ${widget.title.toLowerCase()} recorded',
        itemBuilder: (context, r) => Card(
          child: ListTile(
            leading: CircleAvatar(child: Icon(widget.icon, size: 20)),
            title: Text(_title(r)),
            subtitle: Text(
              '${widget.resource == 'evacuation-maps' ? (asBool(r['is_current']) ? 'Current · ' : 'Previous version · ') : ''}${_subtitle(r)}',
            ),
            trailing: widget.resource == 'evacuation-maps'
                ? PopupMenuButton<String>(
                    icon: const Icon(Icons.download_outlined),
                    onSelected: (key) async {
                      final ops = context.read<OperationsService>();
                      final path = await runWithProgress(
                        context,
                        () => ops.downloadExport(
                          key,
                          id: asInt(r['id']),
                          fileName: key == 'evacuation-map-file'
                              ? asString(r['original_filename']) ??
                                    asString(r['map_path'])?.split('/').last
                              : null,
                        ),
                      );
                      if (path != null) await OpenFilex.open(path);
                    },
                    itemBuilder: (_) => [
                      const PopupMenuItem(
                        value: 'evacuation-map.pdf',
                        child: Text('Download PDF'),
                      ),
                      if (asString(r['map_path']) != null)
                        const PopupMenuItem(
                          value: 'evacuation-map-file',
                          child: Text('Open original map'),
                        ),
                    ],
                  )
                : const Icon(Icons.chevron_right),
            onTap:
                _editable.contains(widget.resource) &&
                    (widget.resource != 'evacuation-maps' ||
                        asBool(r['is_current']))
                ? () => _openForm(id: asInt(r['id']))
                : () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) =>
                          _RecordDetail(title: _title(r), record: r),
                    ),
                  ),
          ),
        ),
      ),
    );
  }
}

class _RecordDetail extends StatelessWidget {
  const _RecordDetail({required this.title, required this.record});

  final String title;
  final Map<String, dynamic> record;

  String? _value(dynamic v) {
    if (v == null) return null;
    if (v is bool) return v ? 'Yes' : 'No';
    if (v is List) {
      return v.isEmpty
          ? null
          : v
                .map((e) => e is Map ? e.values.join(' ') : e.toString())
                .join('\n');
    }
    if (v is Map) {
      return v.isEmpty
          ? null
          : v.entries
                .map((e) => '${Fmt.humanize(e.key.toString())}: ${e.value}')
                .join('\n');
    }
    final date = v is String && RegExp(r'^\d{4}-\d{2}-\d{2}').hasMatch(v)
        ? DateTime.tryParse(v)
        : null;
    if (date != null) {
      return v.length > 10 ? Fmt.dateTime(date.toLocal()) : Fmt.date(date);
    }
    return v.toString();
  }

  @override
  Widget build(BuildContext context) {
    const hidden = {
      'id',
      'slug',
      'created_by',
      'updated_by',
      'recorded_by',
      'reported_by',
      'content',
      'map_path',
      'uploaded_by',
      'reviewed_by',
    };
    final content = asString(record['content']);
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          InfoCard(
            children: [
              for (final e in record.entries)
                if (!hidden.contains(e.key))
                  InfoRow(Fmt.humanize(e.key), _value(e.value)),
            ],
          ),
          if (content != null) ...[
            const SectionHeader('Content'),
            InfoCard(
              children: [Text(content.replaceAll(RegExp(r'<[^>]*>'), ''))],
            ),
          ],
        ],
      ),
    );
  }
}
