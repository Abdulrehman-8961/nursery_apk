import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/child.dart';
import '../../providers/lookup_provider.dart';
import '../../services/operations_service.dart';
import '../../services/records_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';

const _days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
const _meals = ['breakfast', 'morning_snack', 'lunch', 'afternoon_snack', 'tea'];

/// The website's "Menu (Meals & Intake)": the nursery's weekly menu and each child's own
/// menu plans (Monday–Friday, five meals a day).
class MealMenuScreen extends StatelessWidget {
  const MealMenuScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Menu (Meals & Intake)'),
          bottom: const TabBar(
            tabs: [
              Tab(text: 'Weekly menu'),
              Tab(text: 'Child plans'),
            ],
          ),
        ),
        body: const TabBarView(children: [_WeeklyMenuTab(), _ChildPlansTab()]),
      ),
    );
  }
}

/// Text controllers for a Monday–Friday x 5 meals grid.
class _MealGridControllers {
  _MealGridControllers([Map<String, dynamic>? meals]) {
    for (final day in _days) {
      for (final meal in _meals) {
        _c['$day.$meal'] = TextEditingController(text: asString(asMap(asMap(meals)[day])[meal]) ?? '');
      }
    }
  }

  final Map<String, TextEditingController> _c = {};

  TextEditingController of(String day, String meal) => _c['$day.$meal']!;

  void load(Map<String, dynamic>? meals) {
    for (final day in _days) {
      for (final meal in _meals) {
        of(day, meal).text = asString(asMap(asMap(meals)[day])[meal]) ?? '';
      }
    }
  }

  Map<String, Map<String, String>> toJson() => {
    for (final day in _days) day: {for (final meal in _meals) meal: of(day, meal).text.trim()},
  };

  int filledFor(String day) => _meals.where((m) => of(day, m).text.trim().isNotEmpty).length;

  void dispose() {
    for (final c in _c.values) {
      c.dispose();
    }
  }
}

/// One expandable card per weekday with its five meals.
class _MealGrid extends StatelessWidget {
  const _MealGrid({required this.controllers, this.initiallyExpanded});

  final _MealGridControllers controllers;
  final String? initiallyExpanded;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        for (final day in _days)
          AppCard(
            margin: const EdgeInsets.only(bottom: 8),
            padding: EdgeInsets.zero,
            child: Theme(
              data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
              child: ExpansionTile(
                initiallyExpanded: day == initiallyExpanded,
                leading: ToneIcon(Icons.restaurant_menu, tone: Tone.orange, size: 34),
                title: Text(day, style: const TextStyle(fontWeight: FontWeight.w800)),
                subtitle: Text(
                  '${controllers.filledFor(day)} of ${_meals.length} meals planned',
                  style: const TextStyle(color: AppColors.muted, fontSize: 12),
                ),
                childrenPadding: const EdgeInsets.fromLTRB(14, 0, 14, 12),
                children: [
                  for (final meal in _meals)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: TextField(
                        controller: controllers.of(day, meal),
                        minLines: 1,
                        maxLines: 3,
                        textCapitalization: TextCapitalization.sentences,
                        decoration: InputDecoration(labelText: Fmt.humanize(meal), isDense: true),
                      ),
                    ),
                ],
              ),
            ),
          ),
      ],
    );
  }
}

class _WeeklyMenuTab extends StatefulWidget {
  const _WeeklyMenuTab();

  @override
  State<_WeeklyMenuTab> createState() => _WeeklyMenuTabState();
}

class _WeeklyMenuTabState extends State<_WeeklyMenuTab> with LiveRefresh<_WeeklyMenuTab> {
  DateTime _week = _monday(DateTime.now());
  Map<String, dynamic>? _data;
  ApiException? _error;
  bool _loading = true;
  bool _saving = false;
  bool _dirty = false;
  final _title = TextEditingController();
  final _notes = TextEditingController();
  final _grid = _MealGridControllers();

  static DateTime _monday(DateTime d) => DateUtils.dateOnly(d).subtract(Duration(days: d.weekday - 1));

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _title.dispose();
    _notes.dispose();
    _grid.dispose();
    super.dispose();
  }

  /// A refresh never overwrites what the user is typing.
  @override
  Future<void> liveReload() => _dirty ? Future.value() : _load(silent: true);

  Future<void> _load({bool silent = false}) async {
    markLoading();
    if (!silent) setState(() => _loading = true);
    try {
      final data = await context.read<RecordsService>().mealMenu(Fmt.apiDate(_week));
      if (!mounted) return;
      final menu = asMap(data['menu']);
      _title.text = asString(menu['title']) ?? 'Menu for week of ${DateFormat('d MMM yyyy').format(_week)}';
      _notes.text = asString(menu['notes']) ?? '';
      _grid.load(asMap(menu['meals']));
      setState(() {
        _data = data;
        _error = null;
        _dirty = false;
      });
    } on ApiException catch (e) {
      if (mounted && (!silent || _data == null)) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _setWeek(DateTime week) {
    setState(() => _week = _monday(week));
    _load();
  }

  Future<void> _save() async {
    if (_title.text.trim().isEmpty) {
      setState(() => _error = ApiException('Enter a title for this week\'s menu.', statusCode: 422, errors: const {
        'title': ['Enter a title for this week\'s menu.'],
      }));
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final data = await context.read<RecordsService>().saveMealMenu({
        'title': _title.text.trim(),
        'week_start': Fmt.apiDate(_week),
        'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
        'meals': _grid.toJson(),
      });
      if (!mounted) return;
      setState(() {
        _data = data;
        _dirty = false;
      });
      showMessage(context, 'Weekly menu saved');
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _delete(int id) async {
    if (!await confirm(context, title: 'Remove this week\'s menu?')) return;
    if (!mounted) return;
    final service = context.read<RecordsService>();
    final done = await runWithProgress(context, () => service.deleteMealMenu(id), success: 'Weekly menu removed');
    if (done != null) _load();
  }

  @override
  Widget build(BuildContext context) {
    if (_data == null) {
      return _error != null ? ErrorView(error: _error!, onRetry: _load) : const LoadingView();
    }
    final menu = asMap(_data!['menu']);
    final saved = asMapList(_data!['saved_weeks']);
    final menuId = asInt(menu['id']);
    return Stack(
      children: [
        ListView(
          padding: const EdgeInsets.fromLTRB(12, 10, 12, 110),
          children: [
            RefLoadingBar(loading: _loading),
            AppCard(
              padding: const EdgeInsets.symmetric(horizontal: 4),
              child: Row(
                children: [
                  IconButton(onPressed: () => _setWeek(_week.subtract(const Duration(days: 7))), icon: const Icon(Icons.chevron_left)),
                  Expanded(
                    child: InkWell(
                      onTap: () async {
                        final picked = await showDatePicker(
                          context: context,
                          initialDate: _week,
                          firstDate: DateTime(2020),
                          lastDate: DateTime(DateTime.now().year + 2, 12, 31),
                        );
                        if (picked != null) _setWeek(picked);
                      },
                      child: Padding(
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        child: Column(
                          children: [
                            Text('Week of ${DateFormat('d MMM yyyy').format(_week)}', style: const TextStyle(fontWeight: FontWeight.w800)),
                            Text(
                              menuId == null ? 'Not planned yet' : 'Saved menu',
                              style: TextStyle(color: menuId == null ? AppColors.muted : Tone.green.fg, fontSize: 12),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  IconButton(onPressed: () => _setWeek(_week.add(const Duration(days: 7))), icon: const Icon(Icons.chevron_right)),
                ],
              ),
            ),
            if (saved.isNotEmpty) ...[
              const SectionTitle('Saved weeks'),
              SizedBox(
                height: 38,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    for (final s in saved)
                      Padding(
                        padding: const EdgeInsets.only(right: 6),
                        child: ChoiceChip(
                          label: Text(DateFormat('d MMM').format(asDate(s['week_start']) ?? _week)),
                          selected: DateUtils.isSameDay(asDate(s['week_start']), _week),
                          showCheckmark: false,
                          onSelected: (_) => _setWeek(asDate(s['week_start']) ?? _week),
                        ),
                      ),
                  ],
                ),
              ),
            ],
            const SectionTitle('Menu details'),
            TextField(
              controller: _title,
              onChanged: (_) => _dirty = true,
              decoration: InputDecoration(labelText: 'Title *', errorText: _error?.fieldError('title')),
            ),
            const SizedBox(height: 12),
            const SectionTitle('Meals'),
            Focus(
              onFocusChange: (_) => setState(() => _dirty = true),
              child: _MealGrid(controllers: _grid, initiallyExpanded: _days[(DateTime.now().weekday - 1).clamp(0, 4)]),
            ),
            const SizedBox(height: 4),
            TextField(
              controller: _notes,
              minLines: 2,
              maxLines: 5,
              onChanged: (_) => _dirty = true,
              decoration: const InputDecoration(labelText: 'Notes (allergies, swaps, specials)'),
            ),
            if (menuId != null)
              Align(
                alignment: Alignment.centerLeft,
                child: TextButton.icon(
                  onPressed: () => _delete(menuId),
                  icon: const Icon(Icons.delete_outline),
                  label: const Text('Remove this week\'s menu'),
                ),
              ),
          ],
        ),
        Positioned(
          left: 12,
          right: 12,
          bottom: 12,
          child: SafeArea(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                FormErrorBanner(error: _error),
                FilledButton.icon(
                  onPressed: _saving ? null : _save,
                  icon: _saving
                      ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                      : const Icon(Icons.check),
                  label: const Text('Save weekly menu'),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

class _ChildPlansTab extends StatefulWidget {
  const _ChildPlansTab();

  @override
  State<_ChildPlansTab> createState() => _ChildPlansTabState();
}

class _ChildPlansTabState extends State<_ChildPlansTab> with LiveRefresh<_ChildPlansTab> {
  List<ChildSummary> _children = [];
  int? _childId;
  Map<String, dynamic>? _data;
  bool _loading = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    context.read<LookupProvider>().children().then((children) {
      if (!mounted) return;
      setState(() {
        _children = children;
        _childId = children.isEmpty ? null : children.first.id;
      });
      _load();
    }).catchError((Object e) {
      if (mounted) setState(() => _error = e is ApiException ? e : null);
    });
  }

  @override
  Future<void> liveReload() => _load(silent: true);

  Future<void> _load({bool silent = false}) async {
    final childId = _childId;
    if (childId == null) return;
    markLoading();
    if (!silent) setState(() => _loading = true);
    try {
      final data = await context.read<RecordsService>().childMenuPlans(childId);
      if (mounted && childId == _childId) {
        setState(() {
          _data = data;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted && !silent) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _edit([Map<String, dynamic>? plan]) async {
    final childId = _childId;
    if (childId == null) return;
    final saved = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => _ChildPlanForm(childId: childId, plan: plan)),
    );
    if (saved == true) _load();
  }

  Future<void> _pdf(int id) async {
    final ops = context.read<OperationsService>();
    final path = await runWithProgress(context, () => ops.downloadExport('child-menu-plan.pdf', id: id));
    if (path != null) await OpenFilex.open(path);
  }

  @override
  Widget build(BuildContext context) {
    final plans = asMapList(_data?['plans']);
    return Scaffold(
      backgroundColor: Colors.transparent,
      floatingActionButton: _childId == null
          ? null
          : FloatingActionButton.extended(onPressed: () => _edit(), icon: const Icon(Icons.add), label: const Text('New plan')),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(12, 10, 12, 100),
        children: [
          RefLoadingBar(loading: _loading),
          AppCard(
            padding: const EdgeInsets.symmetric(horizontal: 12),
            child: DropdownButtonHideUnderline(
              child: DropdownButton<int>(
                value: _childId,
                isExpanded: true,
                hint: const Text('Choose a child'),
                items: _children.map((c) => DropdownMenuItem(value: c.id, child: Text(c.name))).toList(),
                onChanged: (id) {
                  setState(() {
                    _childId = id;
                    _data = null;
                  });
                  _load();
                },
              ),
            ),
          ),
          if (_error != null && _data == null) SizedBox(height: 300, child: ErrorView(error: _error!, onRetry: _load)),
          SectionTitle('Menu plans', caption: _data == null ? null : '${plans.length} ${plans.length == 1 ? 'plan' : 'plans'}'),
          if (_children.isEmpty && !_loading) const InlineEmpty('No children yet', secondary: 'Add a child to create a menu plan.'),
          if (_data != null && plans.isEmpty)
            const InlineEmpty('No menu plans for this child', secondary: 'Use "New plan" for dietary needs or a personal menu.'),
          for (final p in plans)
            AppCard(
              margin: const EdgeInsets.only(bottom: 10),
              onTap: () => _edit(p),
              child: Row(
                children: [
                  const ToneIcon(Icons.restaurant, tone: Tone.orange, size: 38),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(asString(p['title']) ?? '', style: const TextStyle(fontWeight: FontWeight.w800)),
                        Text(
                          asString(p['week_start']) == null
                              ? 'Any week'
                              : 'Week of ${DateFormat('d MMM yyyy').format(asDate(p['week_start'])!)}',
                          style: const TextStyle(color: AppColors.muted, fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    tooltip: 'Download PDF',
                    onPressed: () => _pdf(asInt(p['id'])!),
                    icon: const Icon(Icons.picture_as_pdf_outlined),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

class _ChildPlanForm extends StatefulWidget {
  const _ChildPlanForm({required this.childId, this.plan});

  final int childId;
  final Map<String, dynamic>? plan;

  @override
  State<_ChildPlanForm> createState() => _ChildPlanFormState();
}

class _ChildPlanFormState extends State<_ChildPlanForm> {
  late final _title = TextEditingController(text: asString(widget.plan?['title']));
  late final _notes = TextEditingController(text: asString(widget.plan?['notes']));
  late final _grid = _MealGridControllers(asMap(widget.plan?['meals']));
  late String? _weekStart = asString(widget.plan?['week_start']);
  bool _saving = false;
  ApiException? _error;

  int? get _id => asInt(widget.plan?['id']);

  @override
  void dispose() {
    _title.dispose();
    _notes.dispose();
    _grid.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_title.text.trim().isEmpty) {
      setState(() => _error = ApiException('Enter a title for the plan.', statusCode: 422, errors: const {
        'title': ['Enter a title for the plan.'],
      }));
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      await context.read<RecordsService>().saveChildMenuPlan({
        'title': _title.text.trim(),
        'week_start': _weekStart,
        'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
        'meals': _grid.toJson(),
      }, childId: widget.childId, id: _id);
      if (mounted) Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _delete() async {
    if (!await confirm(context, title: 'Delete this menu plan?')) return;
    if (!mounted) return;
    final service = context.read<RecordsService>();
    final done = await runWithProgress(context, () => service.deleteChildMenuPlan(_id!).then((_) => true), success: 'Menu plan removed');
    if (done != null && mounted) Navigator.of(context).pop(true);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(_id == null ? 'New menu plan' : 'Edit menu plan'),
        actions: [if (_id != null) IconButton(tooltip: 'Delete', onPressed: _delete, icon: const Icon(Icons.delete_outline))],
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
        children: [
          TextField(
            controller: _title,
            decoration: InputDecoration(labelText: 'Title *', errorText: _error?.fieldError('title')),
          ),
          const SizedBox(height: 12),
          DateField(label: 'Week starting (optional)', value: _weekStart, onChanged: (v) => setState(() => _weekStart = v)),
          const SectionTitle('Meals'),
          _MealGrid(controllers: _grid, initiallyExpanded: 'Monday'),
          TextField(
            controller: _notes,
            minLines: 2,
            maxLines: 5,
            decoration: const InputDecoration(labelText: 'Notes (allergies, dietary needs)'),
          ),
        ],
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              FormErrorBanner(error: _error),
              FilledButton.icon(
                onPressed: _saving ? null : _save,
                icon: const Icon(Icons.check),
                label: Text(_saving ? 'Saving…' : 'Save plan'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
