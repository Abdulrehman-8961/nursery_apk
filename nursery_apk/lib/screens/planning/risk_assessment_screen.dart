import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../services/planning_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/state_views.dart';
import '../../providers/auth_provider.dart';
import '../compliance/compliance_screen.dart';

/// Risk checks: daily ticks for the chosen date and the Mon–Fri weekly grid.
class RiskAssessmentScreen extends StatefulWidget {
  const RiskAssessmentScreen({super.key});

  @override
  State<RiskAssessmentScreen> createState() => _RiskAssessmentScreenState();
}

class _RiskAssessmentScreenState extends State<RiskAssessmentScreen> {
  static const _days = ['mon', 'tue', 'wed', 'thu', 'fri'];
  final _view = GlobalKey<AsyncViewState<Map<String, dynamic>>>();
  DateTime _date = DateTime.now();
  Map<String, dynamic>? _override;

  /// Daily ticks answer with the selected day's data, so it is shown directly.
  /// Weekly ticks answer for the week start, so the selected day is reloaded instead.
  Future<void> _run(
    Future<Map<String, dynamic>> Function() action, {
    bool reload = false,
  }) async {
    try {
      final data = await action();
      if (!mounted) return;
      if (reload) {
        _view.currentState?.reload();
      } else {
        setState(() => _override = data);
      }
    } on ApiException catch (e) {
      if (mounted) showError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<PlanningService>();
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Risk assessment'),
          actions: [
            PopupMenuButton<String>(
              onSelected: (value) async {
                await Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => ComplianceListScreen(
                      resource: value,
                      title: value == 'risk-items'
                          ? 'Risk assessment items'
                          : 'Compliance risk assessments',
                      icon: Icons.fact_check_outlined,
                    ),
                  ),
                );
                _override = null;
                _view.currentState?.reload();
              },
              itemBuilder: (_) => [
                const PopupMenuItem(
                  value: 'risk-assessments',
                  child: Text('Compliance assessments'),
                ),
                if (context.read<AuthProvider>().isOwner)
                  const PopupMenuItem(
                    value: 'risk-items',
                    child: Text('Manage checklist items'),
                  ),
              ],
            ),
            TextButton.icon(
              icon: const Icon(Icons.today),
              label: Text(Fmt.date(_date)),
              onPressed: () async {
                final picked = await showDatePicker(
                  context: context,
                  initialDate: _date,
                  firstDate: DateTime(2020),
                  lastDate: DateTime.now(),
                );
                if (picked != null) {
                  setState(() {
                    _date = picked;
                    _override = null;
                  });
                  _view.currentState?.reload();
                }
              },
            ),
          ],
          bottom: const TabBar(
            tabs: [
              Tab(text: 'Daily check'),
              Tab(text: 'Weekly grid'),
            ],
          ),
        ),
        body: AsyncView<Map<String, dynamic>>(
          key: _view,
          load: () async {
            final data = await service.riskAssessment(Fmt.apiDate(_date));
            _override = null;
            return data;
          },
          builder: (context, loaded, _) {
            final data = _override ?? loaded;
            final items = asMapList(data['items']);
            final weekStart =
                asString(data['week_start']) ?? Fmt.apiDate(_date);
            final todayEntries = <int, Map<String, dynamic>>{};
            for (final log in asMapList(data['daily_logs'])) {
              for (final entry in asMapList(log['entries'])) {
                final itemId = asInt(asMap(entry['item'])['id']);
                if (itemId != null) todayEntries[itemId] = entry;
              }
            }
            if (items.isEmpty) {
              return const EmptyView(
                message:
                    'No risk assessment items. Owners can add them using Manage checklist items.',
                icon: Icons.fact_check_outlined,
              );
            }
            final summary = asMap(data['summary']);
            return TabBarView(
              children: [
                ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(16),
                  children: [
                    SectionHeader(
                      '${todayEntries.values.where((e) => asBool(e['ticked'])).length} of ${items.length} checked today',
                    ),
                    ...items.map((item) {
                      final id = asInt(item['id'])!;
                      final entry = todayEntries[id];
                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: CheckboxListTile(
                          value: asBool(entry?['ticked']),
                          title: Text(asString(item['title']) ?? ''),
                          subtitle: Text(
                            [
                              asString(item['area']),
                              asString(entry?['note']),
                            ].whereType<String>().join(' · '),
                          ),
                          onChanged: (v) => _run(
                            () => service.tickDaily({
                              'item_id': id,
                              'assessed_on': Fmt.apiDate(_date),
                              'ticked': v ?? false,
                            }),
                          ),
                        ),
                      );
                    }),
                  ],
                ),
                ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(16),
                  children: [
                    SectionHeader(
                      'Week of ${Fmt.date(DateTime.tryParse(weekStart))} · ${asInt(summary['weekly_completed_items']) ?? 0} complete',
                    ),
                    ...items.map((item) {
                      final id = asInt(item['id'])!;
                      final weekly = asMap(item['weekly']);
                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: Padding(
                          padding: const EdgeInsets.all(12),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                asString(item['title']) ?? '',
                                style: const TextStyle(
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              if (asString(item['area']) != null)
                                Text(
                                  asString(item['area'])!,
                                  style: Theme.of(context).textTheme.bodySmall,
                                ),
                              const SizedBox(height: 8),
                              Wrap(
                                spacing: 6,
                                children: _days
                                    .map(
                                      (day) => FilterChip(
                                        label: Text(Fmt.humanize(day)),
                                        selected: asBool(weekly[day]),
                                        onSelected: (v) => _run(
                                          () => service.tickWeekly({
                                            'item_id': id,
                                            'week_start_date': weekStart,
                                            'day': day,
                                            'checked': v,
                                          }),
                                          reload: true,
                                        ),
                                      ),
                                    )
                                    .toList(),
                              ),
                            ],
                          ),
                        ),
                      );
                    }),
                  ],
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}
