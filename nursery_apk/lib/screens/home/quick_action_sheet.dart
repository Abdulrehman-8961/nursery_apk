import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../core/utils/formatters.dart';
import '../../models/log_module.dart';
import '../../services/nursery_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../logs/log_form_controller.dart';

/// Opens the quick-record sheet for a dashboard action. [children] are the dashboard's
/// child rows (with `is_signed_in`). Returns true when a record was saved.
Future<bool> showQuickActionSheet(
  BuildContext context, {
  required LogModule module,
  required String label,
  required List<Map<String, dynamic>> children,
  Map<String, dynamic> preset = const {},
  int? roomId,
}) async {
  final saved = await showDialog<bool>(
    context: context,
    useSafeArea: true,
    builder: (dialog) => Theme(
      data: Theme.of(dialog).copyWith(
        textTheme: Theme.of(dialog).textTheme.apply(fontFamily: 'DashboardBody'),
        textButtonTheme: TextButtonThemeData(
          style: Theme.of(dialog).textButtonTheme.style?.copyWith(
            textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: 'DashboardBody', fontWeight: FontWeight.w700)),
          ),
        ),
        outlinedButtonTheme: OutlinedButtonThemeData(
          style: Theme.of(dialog).outlinedButtonTheme.style?.copyWith(
            textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: 'DashboardBody', fontWeight: FontWeight.w700, fontSize: 16)),
          ),
        ),
        filledButtonTheme: FilledButtonThemeData(
          style: Theme.of(dialog).filledButtonTheme.style?.copyWith(
            textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: 'DashboardBody', fontWeight: FontWeight.w700, fontSize: 16)),
          ),
        ),
        inputDecorationTheme: const InputDecorationTheme(
          border: OutlineInputBorder(
            borderRadius: BorderRadius.all(Radius.circular(4)),
            borderSide: BorderSide(color: Color(0xFFCED4DA)),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.all(Radius.circular(4)),
            borderSide: BorderSide(color: Color(0xFFCED4DA)),
          ),
          contentPadding: EdgeInsets.symmetric(horizontal: 8, vertical: 8),
          isDense: true,
        ),
      ),
      child: Dialog(
        insetPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 16),
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(7)),
        clipBehavior: Clip.antiAlias,
        child: SizedBox(
          width: 500,
          child: _QuickActionSheet(module: module, label: label, children: children, preset: preset, roomId: roomId),
        ),
      ),
    ),
  );
  return saved ?? false;
}

class _QuickActionSheet extends StatefulWidget {
  const _QuickActionSheet({required this.module, required this.label, required this.children, required this.preset, this.roomId});

  final LogModule module;
  final String label;
  final List<Map<String, dynamic>> children;
  final Map<String, dynamic> preset;
  final int? roomId;

  @override
  State<_QuickActionSheet> createState() => _QuickActionSheetState();
}

class _QuickActionSheetState extends State<_QuickActionSheet> {
  late final LogFormController _form = LogFormController(
    module: widget.module,
    initialValues: {...widget.preset, 'room_id': ?widget.roomId},
  );
  bool _saving = false;
  bool _loadingLabels = false;
  ApiException? _error;

  bool get _isAttendance => widget.module.key == 'attendance';
  bool get _isSignIn => _isAttendance && widget.preset['type'] == 'sign_in';
  bool get _isSleep => widget.module.key == 'sleeps';
  int get _sleepingCount => widget.children.where((c) => _form.childIds.contains(asInt(c['id'])) && asBool(c['is_sleeping'])).length;
  bool get _mixedSleep => _isSleep && _sleepingCount > 0 && _sleepingCount < _form.childIds.length;
  bool get _stopSleep => _isSleep && _form.childIds.isNotEmpty && _sleepingCount == _form.childIds.length;

  /// Attendance follows the register state; other Laravel modals list every child in the room.
  List<Map<String, dynamic>> get _eligible {
    if (!_isAttendance) return widget.children;
    return widget.children.where((c) => asBool(c['is_signed_in']) != _isSignIn).toList();
  }

  @override
  void initState() {
    super.initState();
    _form.childNames = {
      for (final c in widget.children)
        if (asInt(c['id']) != null) asInt(c['id'])!: asString(c['name']) ?? 'Child',
    };
    if (_isSignIn) {
      _form.childIds = _eligible.map((c) => asInt(c['id'])).whereType<int>().toList();
    }
    _loadLabels();
    _form.syncSummary();
    _syncSleepSelection();
  }

  void _syncSleepSelection() {
    if (!_isSleep) return;
    final now = DateTime.now();
    _form.values['end_time'] = _stopSleep ? Fmt.apiTime(TimeOfDay.fromDateTime(now)) : null;
    _form.values['start_time'] = Fmt.apiTime(TimeOfDay.fromDateTime(now));
    _form.text['duration_hours']?.text = '0';
    _form.text['duration_minutes']?.text = '0';
    _form.values['duration_hours'] = '0';
    _form.values['duration_minutes'] = '0';
    if (!_stopSleep || _form.childIds.length != 1) return;
    final child = widget.children.firstWhere((c) => asInt(c['id']) == _form.childIds.single);
    final start = asString(child['active_sleep_start_time']);
    _form.values['start_time'] = start;
    final date = asString(child['active_sleep_start_date']) ?? Fmt.apiDate(now);
    final startedAt = start == null ? null : DateTime.tryParse('${date}T$start');
    if (startedAt != null) {
      final elapsed = now.difference(startedAt).inMinutes;
      final minutes = elapsed < 0 ? 0 : elapsed;
      _form.text['duration_hours']?.text = '${minutes ~/ 60}';
      _form.text['duration_minutes']?.text = '${minutes % 60}';
      _form.values['duration_hours'] = '${minutes ~/ 60}';
      _form.values['duration_minutes'] = '${minutes % 60}';
    }
    if (_form.text['note']?.text.isEmpty ?? false) {
      _form.text['note']?.text = asString(child['active_sleep_note']) ?? '';
    }
  }

  Future<void> _loadLabels() async {
    if (widget.module.labelAction == null) return;
    setState(() => _loadingLabels = true);
    try {
      await _form.loadLabels(context.read<NurseryService>());
      if (mounted) setState(() => _error = null);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loadingLabels = false);
    }
  }

  @override
  void dispose() {
    _form.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    // Missing children / required fields are shown in the sheet, which stays open.
    final invalid = _form.validate();
    if (invalid != null) {
      setState(() => _error = invalid);
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final service = context.read<NurseryService>();
      if (_stopSleep) {
        await service.stopSleep(_form.childIds, values: _form.payload());
      } else {
        await service.saveLog(widget.module.key, _form.payload(), images: _form.images, file: _form.file.isEmpty ? null : _form.file.first);
      }
      if (!mounted) return;
      showMessage(context, '${widget.label} saved');
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (!mounted) return;
      if (reportBlocked(context, e)) return;
      // Shown in the sheet above the Save button (a snackbar would be hidden behind it).
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  void _toggle(int id) => setState(() {
    final ids = _form.childIds;
    ids.contains(id) ? ids.remove(id) : ids.add(id);
    _form.childIds = ids;
    _form.syncSummary();
    _syncSleepSelection();
  });

  @override
  Widget build(BuildContext context) {
    final eligible = _eligible;
    final count = _form.childIds.length;
    final title = _isAttendance ? widget.label : widget.module.formTitle ?? widget.label;

    return ConstrainedBox(
      constraints: BoxConstraints(maxHeight: MediaQuery.of(context).size.height * 0.9),
      child: Padding(
        padding: EdgeInsets.zero,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Container(
              color: const Color(0xFF1B6F6A),
              padding: const EdgeInsets.fromLTRB(20, 18, 8, 6),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      title,
                      style: const TextStyle(fontFamily: 'DashboardTitle', fontSize: 20, fontWeight: FontWeight.w700, color: Colors.white),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(context),
                    icon: const Icon(Icons.close, color: Colors.white),
                  ),
                ],
              ),
            ),
            Flexible(
              child: ListView(
                shrinkWrap: true,
                padding: const EdgeInsets.fromLTRB(20, 20, 20, 12),
                children: [
                  if (widget.module.requiresChildren) ...[
                    if (eligible.isEmpty)
                      InlineEmpty(_isSignIn ? 'All children are already signed in.' : 'No signed-in children found.')
                    else
                      _ChildChips(children: eligible, selected: _form.childIds, onToggle: _toggle),
                    if (_error?.fieldError('child_ids') != null)
                      Text(_error!.fieldError('child_ids')!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                    const SizedBox(height: 8),
                  ],
                  if (_isAttendance) ...[
                    Center(
                      child: Text(
                        'Today at ${DateFormat('h:mm a').format(DateTime.now())}',
                        style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w800, fontSize: 16),
                      ),
                    ),
                    const SizedBox(height: 12),
                    InputDecorator(
                      decoration: const InputDecoration(),
                      child: Text(
                        '$count ${count == 1 ? 'child' : 'children'} selected: ${widget.label}',
                        style: const TextStyle(color: AppColors.muted),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _form.text['note'],
                      minLines: 3,
                      maxLines: 5,
                      decoration: const InputDecoration(hintText: 'Add Note'),
                    ),
                  ] else if (_loadingLabels)
                    const Center(
                      child: Padding(padding: EdgeInsets.all(20), child: CircularProgressIndicator()),
                    )
                  else if (widget.module.labelAction != null && _form.roomChoices == null)
                    TextButton.icon(onPressed: _loadLabels, icon: const Icon(Icons.refresh), label: const Text('Retry loading options'))
                  else
                    LogFieldsEditor(
                      form: _form,
                      error: _error,
                      combineDateTime: widget.module.key != 'medicine-reminders',
                      onChanged: () => setState(_form.syncSummary),
                    ),
                  if (_isSleep)
                    Text(
                      _mixedSleep
                          ? 'Select only sleeping children or only awake children.'
                          : count == 0
                          ? 'Select at least one child.'
                          : _stopSleep
                          ? '$count selected children are sleeping.'
                          : '$count selected children are awake.',
                    ),
                ],
              ),
            ),
            Container(
              color: const Color(0xFF1B6F6A),
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    FormErrorBanner(error: _error),
                    _buttons(count),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buttons(int count) {
    return _isAttendance
        ? Row(
            children: [
              Expanded(
                child: OutlinedButton(onPressed: () => Navigator.pop(context), child: const Text('Cancel')),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: FilledButton.icon(
                  onPressed: _saving || _loadingLabels || count == 0 ? null : _save,
                  icon: _saving ? const _Spinner() : const Icon(Icons.save_outlined, size: 18),
                  label: Text('${widget.label} ($count)'),
                ),
              ),
            ],
          )
        : Row(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              OutlinedButton(
                style: OutlinedButton.styleFrom(
                  foregroundColor: Colors.white,
                  backgroundColor: Colors.transparent,
                  side: const BorderSide(color: Colors.white),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                  minimumSize: const Size(72, 44),
                ),
                onPressed:
                    _saving ||
                        _loadingLabels ||
                        _mixedSleep ||
                        (_isSleep && count == 0) ||
                        (widget.module.labelAction != null && _form.roomChoices == null)
                    ? null
                    : _save,
                child: _saving ? const _Spinner() : Text(_isSleep ? (_stopSleep ? 'Stop Sleeping' : 'Start Sleeping') : 'Save'),
              ),
              const SizedBox(width: 8),
              FilledButton(
                style: FilledButton.styleFrom(
                  backgroundColor: Colors.white,
                  foregroundColor: const Color(0xFF17233B),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                  minimumSize: const Size(90, 44),
                ),
                onPressed: _saving ? null : () => Navigator.pop(context),
                child: const Text('Cancel'),
              ),
            ],
          );
  }
}

class _Spinner extends StatelessWidget {
  const _Spinner();

  @override
  Widget build(BuildContext context) =>
      const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white));
}

/// The Laravel modal's horizontally scrollable child selector.
class _ChildChips extends StatelessWidget {
  const _ChildChips({required this.children, required this.selected, required this.onToggle});

  final List<Map<String, dynamic>> children;
  final List<int> selected;
  final ValueChanged<int> onToggle;

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
    scrollDirection: Axis.horizontal,
    padding: const EdgeInsets.only(bottom: 12),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (final child in children)
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: ConstrainedBox(
              constraints: const BoxConstraints(minWidth: 70),
              child: Semantics(
                button: true,
                selected: selected.contains(asInt(child['id'])),
                child: InkWell(
                  borderRadius: BorderRadius.circular(10),
                  onTap: () => onToggle(asInt(child['id'])!),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 52,
                        height: 52,
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: const Color(0xFFE2EDEE),
                          borderRadius: BorderRadius.circular(16),
                          border: selected.contains(asInt(child['id'])) ? Border.all(color: const Color(0xFF1B6F6A), width: 4) : null,
                        ),
                        clipBehavior: Clip.antiAlias,
                        child: asString(child['photo_url']) == null
                            ? Text(
                                (asString(child['name']) ?? 'C')[0].toUpperCase(),
                                style: const TextStyle(color: Color(0xFF145651), fontWeight: FontWeight.w700),
                              )
                            : CachedNetworkImage(
                                imageUrl: asString(child['photo_url'])!,
                                width: 52,
                                height: 52,
                                fit: BoxFit.cover,
                                memCacheWidth: (52 * MediaQuery.devicePixelRatioOf(context)).round(),
                                errorWidget: (_, _, _) => Center(
                                  child: Text(
                                    (asString(child['name']) ?? 'C')[0].toUpperCase(),
                                    style: const TextStyle(color: Color(0xFF145651), fontWeight: FontWeight.w700),
                                  ),
                                ),
                              ),
                      ),
                      const SizedBox(height: 7),
                      Text(asString(child['name']) ?? '', style: const TextStyle(fontWeight: FontWeight.w400, fontSize: 12)),
                    ],
                  ),
                ),
              ),
            ),
          ),
      ],
    ),
  );
}
