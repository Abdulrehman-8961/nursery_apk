import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/utils/formatters.dart';
import '../../models/planning.dart';
import '../../services/planning_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/state_views.dart';

/// Weekly plan: one tab per weekday, a card per category; tap a card to edit it.
class WeeklyPlanScreen extends StatefulWidget {
  const WeeklyPlanScreen({super.key});

  @override
  State<WeeklyPlanScreen> createState() => _WeeklyPlanScreenState();
}

class _WeeklyPlanScreenState extends State<WeeklyPlanScreen> {
  static const _days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
  final _view = GlobalKey<AsyncViewState<WeeklyPlan>>();
  late DateTime _weekStart = _monday(DateTime.now());

  static DateTime _monday(DateTime d) => DateTime(d.year, d.month, d.day).subtract(Duration(days: d.weekday - 1));

  void _shift(int weeks) {
    setState(() => _weekStart = _weekStart.add(Duration(days: 7 * weeks)));
    _view.currentState?.reload();
  }

  Future<void> _editCell(WeeklyPlan plan, int day, WeeklyPlanCategory category) async {
    final cell = plan.cell(day, category.id);
    final controller = TextEditingController(text: cell?.content);
    final content = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('${_days[day - 1]} · ${category.title}'),
        content: TextField(
          controller: controller,
          minLines: 3,
          maxLines: 8,
          autofocus: true,
          decoration: const InputDecoration(hintText: 'Plan for this slot'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(context, controller.text), child: const Text('Save')),
        ],
      ),
    );
    controller.dispose();
    if (content == null || !mounted) return;

    final service = context.read<PlanningService>();
    final result = await runWithProgress(
      context,
      () => service.saveWeeklyCell(plan.id, day, category.id, {
        'content': content.trim(),
        'learning_areas': cell?.learningAreas ?? <String>[],
        'activity': cell?.activity ?? '',
        'custom_activity': cell?.customActivity ?? '',
        'responsible_user_id': cell?.responsibleId,
      }),
      success: 'Weekly plan saved',
    );
    if (result != null) _view.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<PlanningService>();
    final today = DateTime.now().weekday;
    return DefaultTabController(
      length: _days.length,
      initialIndex: today <= 5 ? today - 1 : 0,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Weekly plan'),
          bottom: PreferredSize(
            preferredSize: const Size.fromHeight(96),
            child: Column(
              children: [
                Row(
                  children: [
                    IconButton(onPressed: () => _shift(-1), icon: const Icon(Icons.chevron_left)),
                    Expanded(child: Center(child: Text('Week of ${Fmt.date(_weekStart)}'))),
                    IconButton(onPressed: () => _shift(1), icon: const Icon(Icons.chevron_right)),
                  ],
                ),
                TabBar(tabs: _days.map((d) => Tab(text: d)).toList()),
              ],
            ),
          ),
        ),
        body: AsyncView<WeeklyPlan>(
          key: _view,
          load: () => service.weeklyPlan(Fmt.apiDate(_weekStart)),
          builder: (context, plan, _) => plan.categories.isEmpty
              ? const EmptyView(message: 'No plan categories yet. Add them on the website.', icon: Icons.calendar_view_week_outlined)
              : TabBarView(
                  children: [
                    for (var day = 1; day <= 5; day++)
                      ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.all(16),
                        children:
                            plan.categories.map((cat) {
                              final cell = plan.cell(day, cat.id);
                              final details = [
                                if (cell?.learningAreas.isNotEmpty ?? false) cell!.learningAreas.join(', '),
                                if (cell?.responsibleName != null) 'Lead: ${cell!.responsibleName}',
                              ].join(' · ');
                              return Card(
                                margin: const EdgeInsets.only(bottom: 8),
                                child: ListTile(
                                  title: Text(cat.title, style: const TextStyle(fontWeight: FontWeight.w600)),
                                  subtitle: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(cell?.content ?? cell?.customActivity ?? cell?.activity ?? 'Tap to plan'),
                                      if (details.isNotEmpty) Text(details, style: Theme.of(context).textTheme.bodySmall),
                                    ],
                                  ),
                                  trailing: const Icon(Icons.edit_outlined),
                                  onTap: () => _editCell(plan, day, cat),
                                ),
                              );
                            }).toList()..insert(
                              0,
                              Card(
                                margin: const EdgeInsets.only(bottom: 8),
                                child: Padding(
                                  padding: const EdgeInsets.all(12),
                                  child: SectionHeader(Fmt.date(plan.weekStart.add(Duration(days: day - 1))), padding: EdgeInsets.zero),
                                ),
                              ),
                            ),
                      ),
                  ],
                ),
        ),
      ),
    );
  }
}
