import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../models/log_module.dart';
import '../../services/nursery_service.dart';
import '../../widgets/common.dart';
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
  final saved = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (_) => _QuickActionSheet(module: module, label: label, children: children, preset: preset, roomId: roomId),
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
  bool _showAll = false;
  bool _saving = false;
  ApiException? _error;

  bool get _isAttendance => widget.module.key == 'attendance';
  bool get _isSignIn => _isAttendance && widget.preset['type'] == 'sign_in';

  /// Sign in lists children who are out; everything else lists children who are in.
  List<Map<String, dynamic>> get _eligible {
    if (_showAll) return widget.children;
    return widget.children.where((c) => asBool(c['is_signed_in']) != _isSignIn).toList();
  }

  @override
  void initState() {
    super.initState();
    if (_isSignIn) _form.childIds = _eligible.map((c) => asInt(c['id'])).whereType<int>().toList();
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
      await context.read<NurseryService>().saveLog(
        widget.module.key,
        _form.payload(),
        images: _form.images,
        file: _form.file.isEmpty ? null : _form.file.first,
      );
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
  });

  @override
  Widget build(BuildContext context) {
    final eligible = _eligible;
    final count = _form.childIds.length;
    final title = _isAttendance ? widget.label : 'Add ${widget.label}';

    return ConstrainedBox(
      constraints: BoxConstraints(maxHeight: MediaQuery.of(context).size.height * 0.9),
      child: Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 18, 8, 6),
              child: Row(
                children: [
                  Expanded(
                    child: Text(title, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                  ),
                  IconButton(onPressed: () => Navigator.pop(context), icon: const Icon(Icons.close)),
                ],
              ),
            ),
            Flexible(
              child: ListView(
                shrinkWrap: true,
                padding: const EdgeInsets.fromLTRB(20, 4, 20, 12),
                children: [
                  if (widget.module.requiresChildren || widget.children.isNotEmpty) ...[
                    if (eligible.isEmpty)
                      InlineEmpty(_isSignIn ? 'All children are already signed in.' : 'No signed-in children found.')
                    else
                      _ChildChips(children: eligible, selected: _form.childIds, onToggle: _toggle),
                    if (!_isAttendance)
                      Align(
                        alignment: Alignment.centerLeft,
                        child: TextButton(
                          onPressed: () => setState(() => _showAll = !_showAll),
                          child: Text(_showAll ? 'Show signed-in children only' : 'Show all children'),
                        ),
                      ),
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
                  ] else
                    LogFieldsEditor(form: _form, error: _error, combineDateTime: true, onChanged: () => setState(() {})),
                ],
              ),
            ),
            SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 4, 20, 16),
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
                  onPressed: _saving || count == 0 ? null : _save,
                  icon: _saving ? const _Spinner() : const Icon(Icons.save_outlined, size: 18),
                  label: Text('${widget.label} ($count)'),
                ),
              ),
            ],
          )
        : FilledButton.icon(
            onPressed: _saving ? null : _save,
            icon: _saving ? const _Spinner() : const Icon(Icons.save_outlined, size: 18),
            label: const Text('Save record'),
          );
  }
}

class _Spinner extends StatelessWidget {
  const _Spinner();

  @override
  Widget build(BuildContext context) =>
      const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white));
}

/// Two-column grid of selectable child chips (avatar, name, checkbox).
class _ChildChips extends StatelessWidget {
  const _ChildChips({required this.children, required this.selected, required this.onToggle});

  final List<Map<String, dynamic>> children;
  final List<int> selected;
  final ValueChanged<int> onToggle;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final width = (constraints.maxWidth - 10) / 2;
        return Wrap(
          spacing: 10,
          runSpacing: 10,
          children: children.map((c) {
            final id = asInt(c['id']) ?? 0;
            final isSelected = selected.contains(id);
            final name = asString(c['name']) ?? '';
            return SizedBox(
              width: width,
              child: Material(
                color: isSelected ? Tone.teal.bg : Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                  side: BorderSide(color: isSelected ? AppColors.primary.withValues(alpha: 0.4) : AppColors.border),
                ),
                child: InkWell(
                  borderRadius: BorderRadius.circular(10),
                  onTap: () => onToggle(id),
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(8, 8, 2, 8),
                    child: Row(
                      children: [
                        PersonAvatar(name: name, url: asString(c['photo_url']), radius: 15),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            name,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
                          ),
                        ),
                        Checkbox(value: isSelected, visualDensity: VisualDensity.compact, onChanged: (_) => onToggle(id)),
                      ],
                    ),
                  ),
                ),
              ),
            );
          }).toList(),
        );
      },
    );
  }
}
