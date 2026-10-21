import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/utils/json.dart';
import '../../services/planning_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/feedback.dart';

class WeeklyPlanCategoriesScreen extends StatefulWidget {
  const WeeklyPlanCategoriesScreen({super.key, required this.planId});
  final int planId;
  @override
  State<WeeklyPlanCategoriesScreen> createState() =>
      _WeeklyPlanCategoriesScreenState();
}

class _WeeklyPlanCategoriesScreenState
    extends State<WeeklyPlanCategoriesScreen> {
  final _view = GlobalKey<AsyncViewState<List<Map<String, dynamic>>>>();
  Future<void> _edit([Map<String, dynamic>? category]) async {
    final title = TextEditingController(text: asString(category?['title']));
    bool active = category == null || asBool(category['is_active']);
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialog) => StatefulBuilder(
        builder: (dialog, update) => AlertDialog(
          title: Text(category == null ? 'New category' : 'Edit category'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: title,
                decoration: const InputDecoration(labelText: 'Title *'),
              ),
              SwitchListTile(
                title: const Text('Active'),
                value: active,
                onChanged: (v) => update(() => active = v),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialog),
              child: const Text('Cancel'),
            ),
            FilledButton(
              onPressed: () {
                if (title.text.trim().isNotEmpty) Navigator.pop(dialog, true);
              },
              child: const Text('Save'),
            ),
          ],
        ),
      ),
    );
    final name = title.text.trim();
    title.dispose();
    if (ok != true || !mounted) return;
    final service = context.read<PlanningService>();
    final done = await runWithProgress(
      context,
      () => service
          .saveCategory(widget.planId, name, active, id: asInt(category?['id']))
          .then((_) => true),
    );
    if (done == true) _view.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Weekly plan categories')),
    floatingActionButton: FloatingActionButton(
      onPressed: _edit,
      child: const Icon(Icons.add),
    ),
    body: AsyncView<List<Map<String, dynamic>>>(
      key: _view,
      load: () => context.read<PlanningService>().categories(widget.planId),
      builder: (context, rows, _) => ReorderableListView.builder(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
        itemCount: rows.length,
        onReorderItem: (oldIndex, newIndex) async {
          final ids = rows.map((e) => asInt(e['id'])!).toList();
          ids.insert(newIndex, ids.removeAt(oldIndex));
          final service = context.read<PlanningService>();
          await runWithProgress(
            context,
            () =>
                service.reorderCategories(widget.planId, ids).then((_) => true),
          );
          _view.currentState?.reload();
        },
        itemBuilder: (context, i) => Card(
          key: ValueKey(rows[i]['id']),
          child: ListTile(
            title: Text('${rows[i]['title']}'),
            subtitle: Text(
              asBool(rows[i]['is_active']) ? 'Active' : 'Inactive',
            ),
            onTap: () => _edit(rows[i]),
            trailing: IconButton(
              icon: const Icon(Icons.delete_outline),
              onPressed: () async {
                if (!await confirm(
                      context,
                      title: 'Delete this category and its plan cells?',
                    ) ||
                    !context.mounted) {
                  return;
                }
                final service = context.read<PlanningService>();
                await runWithProgress(
                  context,
                  () => service
                      .deleteCategory(asInt(rows[i]['id'])!)
                      .then((_) => true),
                );
                _view.currentState?.reload();
              },
            ),
          ),
        ),
      ),
    ),
  );
}
