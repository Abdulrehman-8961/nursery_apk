import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/json.dart';
import '../../models/child.dart';
import '../../models/log_module.dart';
import '../../models/log_record.dart';
import '../../models/room.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/state_views.dart';
import 'log_form_controller.dart';

/// Add / edit form for any daily-log module, built from the module's field list.
/// Pops `true` after a successful save.
class LogFormScreen extends StatefulWidget {
  const LogFormScreen({super.key, required this.module, this.record, this.initialValues = const {}});

  final LogModule module;
  final LogRecord? record;
  final Map<String, dynamic> initialValues;

  @override
  State<LogFormScreen> createState() => _LogFormScreenState();
}

class _LogFormScreenState extends State<LogFormScreen> {
  late final LogFormController _form = LogFormController(module: widget.module, record: widget.record, initialValues: widget.initialValues);
  List<ChildSummary> _children = [];
  List<Room> _rooms = [];
  bool _loading = true;
  bool _saving = false;
  Object? _loadError;
  ApiException? _error;

  bool get _isEdit => widget.record != null;

  @override
  void initState() {
    super.initState();
    _loadLookups();
  }

  Future<void> _loadLookups() async {
    final lookups = context.read<LookupProvider>();
    final service = context.read<NurseryService>();
    try {
      final results = await Future.wait([lookups.children(), lookups.rooms()]);
      if (!mounted) return;
      _form.childNames = {for (final c in results[0] as List<ChildSummary>) c.id: c.name};
      await _form.loadLabels(service);
      if (!mounted) return;
      _form.syncSummary();
      setState(() {
        _children = results[0] as List<ChildSummary>;
        _rooms = results[1] as List<Room>;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _loadError = e;
          _loading = false;
        });
      }
    }
  }

  @override
  void dispose() {
    _form.dispose();
    super.dispose();
  }

  Future<void> _save() async {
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
        id: widget.record?.id,
        images: _form.images,
        file: _form.file.isEmpty ? null : _form.file.first,
      );
      if (!mounted) return;
      showMessage(context, '${widget.module.label} saved');
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      if (reportBlocked(context, e)) return;
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text('${_isEdit ? 'Edit' : 'Add'} ${widget.module.label}')),
      body: _loading
          ? const LoadingView()
          : _loadError != null
          ? ErrorView(
              error: _loadError!,
              onRetry: () {
                setState(() {
                  _loading = true;
                  _loadError = null;
                });
                _loadLookups();
              },
            )
          : ListView(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 120),
              children: [
                MultiSelectField<int>(
                  label: widget.module.requiresChildren ? 'Children *' : 'Children',
                  icon: Icons.child_care,
                  showAvatars: true,
                  options: _children.map((c) => PickOption(c.id, c.name, subtitle: c.roomName, avatarUrl: c.photoUrl)).toList(),
                  selected: _form.childIds,
                  errorText: _error?.fieldError('child_ids') ?? _error?.fieldError('child_ids.0'),
                  onChanged: (ids) => setState(() { _form.childIds = ids; _form.syncSummary(); }),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int?>(
                  initialValue: asInt(_form.values['room_id']),
                  isExpanded: true,
                  decoration: InputDecoration(
                    labelText: 'Room',
                    prefixIcon: const Icon(Icons.meeting_room_outlined),
                    errorText: _error?.fieldError('room_id'),
                  ),
                  items: [
                    const DropdownMenuItem<int?>(value: null, child: Text('No room')),
                    ..._rooms.map((r) => DropdownMenuItem<int?>(value: r.id, child: Text(r.name))),
                  ],
                  onChanged: (v) {
                    _form.values['room_id'] = v;
                    setState(() { _loading = true; _loadError = null; });
                    _loadLookups();
                  },
                ),
                const SizedBox(height: 12),
                LogFieldsEditor(form: _form, error: _error, onChanged: () => setState(_form.syncSummary)),
              ],
            ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              FormErrorBanner(error: _error),
              FilledButton.icon(
                onPressed: _saving || _loading || _loadError != null ? null : _save,
                icon: _saving
                    ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Icon(Icons.save_outlined),
                label: const Text('Save record'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
