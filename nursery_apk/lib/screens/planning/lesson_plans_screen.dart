import 'dart:io';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:open_filex/open_filex.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/json.dart';
import '../../models/planning.dart';
import '../../models/room.dart';
import '../../providers/lookup_provider.dart';
import '../../services/planning_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/state_views.dart';

/// Curriculum folders (lesson plans): list, detail, add, edit, delete.
class LessonPlansScreen extends StatefulWidget {
  const LessonPlansScreen({super.key});

  @override
  State<LessonPlansScreen> createState() => _LessonPlansScreenState();
}

class _LessonPlansScreenState extends State<LessonPlansScreen> {
  final _view = GlobalKey<AsyncViewState<List<LessonPlan>>>();

  Future<void> _open(Widget screen) async {
    final changed = await Navigator.of(
      context,
    ).push<bool>(MaterialPageRoute(builder: (_) => screen));
    if (changed == true) _view.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<PlanningService>();
    return Scaffold(
      appBar: AppBar(title: const Text('Curriculum folders')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _open(const LessonPlanFormScreen()),
        icon: const Icon(Icons.create_new_folder_outlined),
        label: const Text('New folder'),
      ),
      body: AsyncView<List<LessonPlan>>(
        key: _view,
        load: service.lessonPlans,
        builder: (context, plans, _) => plans.isEmpty
            ? const EmptyView(
                message: 'No curriculum folders yet',
                icon: Icons.folder_special_outlined,
              )
            : ReorderableListView.builder(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
                itemCount: plans.length,
                onReorderItem: (oldIndex, newIndex) async {
                  final ids = plans.map((p) => p.id).toList();
                  ids.insert(newIndex, ids.removeAt(oldIndex));
                  await runWithProgress(
                    context,
                    () => service.reorderPlans(ids).then((_) => true),
                  );
                  _view.currentState?.reload();
                },
                itemBuilder: (context, i) {
                  final p = plans[i];
                  return Card(
                    key: ValueKey(p.id),
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      leading: const CircleAvatar(
                        child: Icon(Icons.folder_outlined),
                      ),
                      title: Text(p.name),
                      subtitle: Text(
                        [
                          if (p.learningFramework != null) p.learningFramework!,
                          '${p.courses.length} subfolders',
                          '${p.files.length} files',
                        ].join(' · '),
                      ),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => _open(LessonPlanDetailScreen(planId: p.id)),
                    ),
                  );
                },
              ),
      ),
    );
  }
}

class LessonPlanDetailScreen extends StatefulWidget {
  const LessonPlanDetailScreen({super.key, required this.planId});

  final int planId;

  @override
  State<LessonPlanDetailScreen> createState() => _LessonPlanDetailScreenState();
}

class _LessonPlanDetailScreenState extends State<LessonPlanDetailScreen> {
  final _view = GlobalKey<AsyncViewState<LessonPlan>>();
  LessonPlan? _plan;
  bool _changed = false;

  Future<void> _course([Map<String, dynamic>? course]) async {
    final title = TextEditingController(text: asString(course?['title']));
    final description = TextEditingController(
      text: asString(course?['description']),
    );
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(course == null ? 'New subfolder' : 'Edit subfolder'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: title,
                decoration: const InputDecoration(labelText: 'Title *'),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: description,
                minLines: 2,
                maxLines: 5,
                decoration: const InputDecoration(labelText: 'Description'),
              ),
            ],
          ),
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
    );
    final data = {
      'title': title.text.trim(),
      'description': description.text.trim(),
    };
    title.dispose();
    description.dispose();
    if (ok != true || !mounted) return;
    final service = context.read<PlanningService>();
    final done = await runWithProgress(
      context,
      () => service
          .saveCourse(widget.planId, data, id: asInt(course?['id']))
          .then((_) => true),
    );
    if (done == true) {
      _changed = true;
      _view.currentState?.reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<PlanningService>();
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) Navigator.of(context).pop(_changed);
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(_plan?.name ?? 'Folder'),
          leading: IconButton(
            icon: const Icon(Icons.arrow_back),
            onPressed: () => Navigator.of(context).pop(_changed),
          ),
          actions: [
            IconButton(
              icon: const Icon(Icons.edit_outlined),
              onPressed: _plan == null
                  ? null
                  : () async {
                      final saved = await Navigator.of(context).push<bool>(
                        MaterialPageRoute(
                          builder: (_) => LessonPlanFormScreen(plan: _plan),
                        ),
                      );
                      if (saved == true) {
                        _changed = true;
                        _view.currentState?.reload();
                      }
                    },
            ),
            IconButton(
              icon: const Icon(Icons.delete_outline),
              onPressed: () async {
                final ok = await confirm(
                  context,
                  title: 'Delete this folder?',
                  message: 'Its files and subfolders will be removed.',
                );
                if (!ok || !context.mounted) return;
                final done = await runWithProgress(
                  context,
                  () =>
                      service.deleteLessonPlan(widget.planId).then((_) => true),
                  success: 'Folder deleted',
                );
                if (done == true && context.mounted) {
                  Navigator.of(context).pop(true);
                }
              },
            ),
          ],
        ),
        body: AsyncView<LessonPlan>(
          key: _view,
          load: () async {
            final plan = await service.lessonPlan(widget.planId);
            if (mounted) setState(() => _plan = plan);
            return plan;
          },
          builder: (context, p, _) => ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                children: [
                  Text(p.name, style: Theme.of(context).textTheme.titleLarge),
                  if (p.description != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 8),
                      child: Text(p.description!),
                    ),
                  const Divider(height: 24),
                  InfoRow('Framework', p.learningFramework),
                  InfoRow('Learning areas', p.learningAreas.join(', ')),
                  InfoRow('Rooms', p.rooms.map((r) => r['name']).join(', ')),
                ],
              ),
              OutlinedButton.icon(
                onPressed: _course,
                icon: const Icon(Icons.create_new_folder_outlined),
                label: const Text('New subfolder'),
              ),
              if (p.courses.isNotEmpty) ...[
                const SectionHeader('Subfolders'),
                ReorderableListView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  itemCount: p.courses.length,
                  onReorderItem: (oldIndex, newIndex) async {
                    final ids = p.courses.map((c) => asInt(c['id'])!).toList();
                    ids.insert(newIndex, ids.removeAt(oldIndex));
                    final done = await runWithProgress(
                      context,
                      () => service.reorderCourses(p.id, ids).then((_) => true),
                    );
                    if (done == true) {
                      _changed = true;
                      _view.currentState?.reload();
                    }
                  },
                  itemBuilder: (context, i) {
                    final c = p.courses[i];
                    return Card(
                      key: ValueKey(c['id']),
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        leading: const Icon(Icons.subdirectory_arrow_right),
                        title: Text(asString(c['title']) ?? ''),
                        subtitle: asString(c['description']) == null
                            ? null
                            : Text(asString(c['description'])!),
                        onTap: () => _course(c),
                        trailing: IconButton(
                          icon: const Icon(Icons.delete_outline),
                          onPressed: () async {
                            if (!await confirm(
                                  context,
                                  title: 'Delete this subfolder?',
                                ) ||
                                !context.mounted) {
                              return;
                            }
                            final done = await runWithProgress(
                              context,
                              () => service
                                  .deleteCourse(p.id, asInt(c['id'])!)
                                  .then((_) => true),
                            );
                            if (done == true) {
                              _changed = true;
                              _view.currentState?.reload();
                            }
                          },
                        ),
                      ),
                    );
                  },
                ),
              ],
              if (p.files.isNotEmpty) ...[
                const SectionHeader('Files'),
                ...p.files.asMap().entries.map((entry) {
                  final f = entry.value;
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      leading: const Icon(Icons.insert_drive_file_outlined),
                      title: Text(
                        asString(f['original_name']) ??
                            asString(f['name']) ??
                            asString(f['path'])?.split('/').last ??
                            'File',
                      ),
                      subtitle: asString(f['url']) == null
                          ? null
                          : Text(
                              asString(f['url'])!,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                      trailing: const Icon(Icons.download_outlined),
                      onTap: () async {
                        final name =
                            asString(f['original_name']) ??
                            asString(f['name']) ??
                            asString(f['path'])?.split('/').last ??
                            'attachment';
                        final path = await runWithProgress(
                          context,
                          () => service.attachment(p.id, entry.key, name),
                        );
                        if (path != null) await OpenFilex.open(path);
                      },
                    ),
                  );
                }),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class LessonPlanFormScreen extends StatefulWidget {
  const LessonPlanFormScreen({super.key, this.plan});

  final LessonPlan? plan;

  @override
  State<LessonPlanFormScreen> createState() => _LessonPlanFormScreenState();
}

class _LessonPlanFormScreenState extends State<LessonPlanFormScreen> {
  late final _name = TextEditingController(text: widget.plan?.name);
  late final _description = TextEditingController(
    text: widget.plan?.description,
  );
  late final _framework = TextEditingController(
    text: widget.plan?.learningFramework ?? 'EYFS',
  );
  late final _areas = TextEditingController(
    text: widget.plan?.learningAreas.join(', '),
  );
  late List<int> _roomIds = widget.plan?.roomIds ?? [];
  List<File> _files = [];
  List<Room> _rooms = [];
  bool _saving = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    context
        .read<LookupProvider>()
        .rooms()
        .then((r) {
          if (mounted) setState(() => _rooms = r);
        })
        .catchError(
          (Object _) => null,
        ); // Room list stays empty if it cannot load.
  }

  @override
  void dispose() {
    for (final c in [_name, _description, _framework, _areas]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    if (_name.text.trim().isEmpty) {
      showMessage(context, 'Name is required.');
      return;
    }
    setState(() => _saving = true);
    try {
      await context.read<PlanningService>().saveLessonPlan(
        {
          'name': _name.text.trim(),
          'description': _description.text.trim().isEmpty
              ? null
              : _description.text.trim(),
          'learning_framework': _framework.text.trim().isEmpty
              ? null
              : _framework.text.trim(),
          'learning_areas': _areas.text
              .split(',')
              .map((s) => s.trim())
              .where((s) => s.isNotEmpty)
              .toList(),
          'room_ids': _roomIds,
        },
        id: widget.plan?.id,
        files: _files,
      );
      if (!mounted) return;
      showMessage(context, 'Folder saved');
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _error = e);
      showError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(
          widget.plan == null ? 'New curriculum folder' : 'Edit folder',
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 120),
        children: [
          TextField(
            controller: _name,
            decoration: InputDecoration(
              labelText: 'Name *',
              errorText: _error?.fieldError('name'),
            ),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _description,
            minLines: 2,
            maxLines: 6,
            decoration: const InputDecoration(labelText: 'Description'),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _framework,
            decoration: const InputDecoration(labelText: 'Learning framework'),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _areas,
            decoration: const InputDecoration(
              labelText: 'Learning areas',
              helperText: 'Separate with commas',
            ),
          ),
          const SizedBox(height: 12),
          MultiSelectField<int>(
            label: 'Rooms',
            icon: Icons.meeting_room_outlined,
            options: _rooms.map((r) => PickOption(r.id, r.name)).toList(),
            selected: _roomIds,
            errorText: _error?.fieldError('room_ids'),
            onChanged: (v) => setState(() => _roomIds = v),
          ),
          const SizedBox(height: 16),
          FilePickerField(
            label: widget.plan == null ? 'Curriculum files' : 'Add files',
            multiple: true,
            files: _files,
            onChanged: (f) => setState(() => _files = f),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton(
            onPressed: _saving ? null : _save,
            child: Text(_saving ? 'Saving…' : 'Save'),
          ),
        ),
      ),
    );
  }
}
