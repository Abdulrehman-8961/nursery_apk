import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/log_module.dart';
import '../../models/log_record.dart';
import '../../widgets/form_fields.dart';

/// Form state for one daily-log record, shared by the full-screen form and the quick-action sheet.
class LogFormController {
  LogFormController({required this.module, this.record, Map<String, dynamic> initialValues = const {}}) {
    values.addAll(record?.values ?? {});
    values.addAll(initialValues);

    if (record == null) {
      final now = DateTime.now();
      for (final f in module.fields) {
        if (f.key == 'date') values['date'] ??= Fmt.apiDate(now);
        if (f.key == 'time' || f.key == 'start_time') values[f.key] ??= Fmt.apiTime(TimeOfDay.fromDateTime(now));
      }
    }

    for (final f in module.formFields) {
      final isText = f.type == LogFieldType.string || f.type == LogFieldType.number || f.type == LogFieldType.stringList;
      if (!isText || f.options.isNotEmpty) continue;
      final v = values[f.key];
      text[f.key] = TextEditingController(text: v == null ? '' : (v is List ? v.join(', ') : v.toString()));
    }
  }

  final LogModule module;
  final LogRecord? record;
  final Map<String, dynamic> values = {};
  final Map<String, TextEditingController> text = {};
  final Set<String> removeImages = {};
  List<File> images = [];
  List<File> file = [];

  /// Key of the main time field (`time` or `start_time`), if the module has one.
  String? get timeKey {
    for (final key in ['time', 'start_time']) {
      if (module.fields.any((f) => f.key == key)) return key;
    }
    return null;
  }

  bool get hasDate => module.fields.any((f) => f.key == 'date');

  List<int> get childIds => asIntList(values['child_ids']);
  set childIds(List<int> ids) => values['child_ids'] = ids;

  void dispose() {
    for (final c in text.values) {
      c.dispose();
    }
  }

  /// Checks what the server would reject before sending: children and required fields.
  /// Returns null when the form can be saved.
  ApiException? validate() {
    final errors = <String, List<String>>{};
    if (module.requiresChildren && childIds.isEmpty) errors['child_ids'] = ['Select at least one child.'];

    for (final f in module.formFields.where((f) => f.required)) {
      final empty = switch (f.type) {
        LogFieldType.images => images.isEmpty && (record?.images.isEmpty ?? true),
        LogFieldType.file => file.isEmpty && record?.fileName == null,
        _ when text.containsKey(f.key) => text[f.key]!.text.trim().isEmpty,
        _ => values[f.key] == null || values[f.key].toString().trim().isEmpty,
      };
      if (empty) errors[f.key] = ['${Fmt.humanize(f.key)} is required.'];
    }

    if (errors.isEmpty) return null;
    return ApiException(
      errors.length == 1 ? errors.values.first.first : 'Please fill in the required fields.',
      statusCode: 422,
      errors: errors,
    );
  }

  Map<String, dynamic> payload() {
    final data = <String, dynamic>{'child_ids': childIds};
    if (values['room_id'] != null) data['room_id'] = values['room_id'];

    for (final f in module.formFields) {
      switch (f.type) {
        case LogFieldType.images:
        case LogFieldType.file:
        case LogFieldType.integer:
          break;
        case LogFieldType.stringList:
          final raw = text[f.key]?.text ?? '';
          data[f.key] = raw.split(',').map((s) => s.trim()).where((s) => s.isNotEmpty).toList();
        case LogFieldType.string:
        case LogFieldType.number:
          if (text.containsKey(f.key)) {
            final t = text[f.key]!.text.trim();
            data[f.key] = t.isEmpty ? null : t;
          } else {
            data[f.key] = values[f.key];
          }
        case LogFieldType.boolean:
          data[f.key] = asBool(values[f.key]);
        default:
          data[f.key] = values[f.key];
      }
    }
    if (removeImages.isNotEmpty) data['remove_images'] = removeImages.toList();
    return data;
  }
}

/// Renders a module's fields. With [combineDateTime] the date + time fields become one
/// "Time" picker (as in the reference quick-action sheets).
class LogFieldsEditor extends StatelessWidget {
  const LogFieldsEditor({super.key, required this.form, required this.onChanged, this.error, this.combineDateTime = false});

  final LogFormController form;
  final VoidCallback onChanged;
  final ApiException? error;
  final bool combineDateTime;

  @override
  Widget build(BuildContext context) {
    final timeKey = form.timeKey;
    final skip = <String>{
      if (combineDateTime) ...{'date', ?timeKey},
    };
    final fields = form.module.formFields.where((f) => !skip.contains(f.key)).toList();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (combineDateTime && (form.hasDate || timeKey != null)) ...[
          _DateTimeField(
            form: form,
            timeKey: timeKey,
            onChanged: onChanged,
            errorText: error?.fieldError('date') ?? (timeKey == null ? null : error?.fieldError(timeKey)),
          ),
          const SizedBox(height: 12),
        ],
        for (final f in fields) ...[_withError(context, f, _field(context, f)), const SizedBox(height: 12)],
      ],
    );
  }

  /// Text and dropdown fields show their error themselves; the others get it underneath.
  Widget _withError(BuildContext context, LogField field, Widget child) {
    final err = error?.fieldError(field.key) ?? error?.fieldError('${field.key}.0');
    final showsOwnError = const {LogFieldType.string, LogFieldType.number, LogFieldType.stringList}.contains(field.type);
    if (err == null || showsOwnError) return child;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        child,
        Padding(
          padding: const EdgeInsets.fromLTRB(12, 4, 12, 0),
          child: Text(err, style: TextStyle(color: Theme.of(context).colorScheme.error, fontSize: 12)),
        ),
      ],
    );
  }

  Widget _field(BuildContext context, LogField field) {
    final label = field.required ? '${Fmt.humanize(field.key)} *' : Fmt.humanize(field.key);
    final err = error?.fieldError(field.key);
    final values = form.values;

    switch (field.type) {
      case LogFieldType.date:
        return DateField(
          label: label,
          value: asString(values[field.key]),
          onChanged: (v) {
            values[field.key] = v;
            onChanged();
          },
        );
      case LogFieldType.time:
        return TimeField(
          label: label,
          value: asString(values[field.key]),
          onChanged: (v) {
            values[field.key] = v;
            onChanged();
          },
        );
      case LogFieldType.boolean:
        return SwitchListTile(
          contentPadding: const EdgeInsets.symmetric(horizontal: 4),
          title: Text(label, style: const TextStyle(fontWeight: FontWeight.w600)),
          value: asBool(values[field.key]),
          onChanged: (v) {
            values[field.key] = v;
            onChanged();
          },
        );
      case LogFieldType.images:
        return ImagePickerField(
          files: form.images,
          onChanged: (files) {
            form.images = files;
            onChanged();
          },
          existing: {for (final img in form.record?.images ?? <LogImage>[]) img.path: img.url},
          removed: form.removeImages,
          onToggleRemove: (path) {
            form.removeImages.contains(path) ? form.removeImages.remove(path) : form.removeImages.add(path);
            onChanged();
          },
        );
      case LogFieldType.file:
        return FilePickerField(
          files: form.file,
          label: 'Attachment',
          existingName: form.record?.fileName,
          onChanged: (files) {
            form.file = files;
            onChanged();
          },
        );
      case LogFieldType.integer:
        return const SizedBox.shrink();
      case LogFieldType.string:
      case LogFieldType.number:
      case LogFieldType.stringList:
        if (field.options.isNotEmpty) {
          final current = asString(values[field.key]);
          // A value saved on the website may not be one of the suggestions; keep it selectable.
          final choices = [...field.options, if (current != null && !field.options.contains(current)) current];
          return DropdownButtonFormField<String?>(
            initialValue: current,
            decoration: InputDecoration(labelText: label, errorText: err),
            items: [
              const DropdownMenuItem<String?>(value: null, child: Text('—')),
              ...choices.map((o) => DropdownMenuItem<String?>(value: o, child: Text(Fmt.humanize(o)))),
            ],
            onChanged: (v) {
              values[field.key] = v;
              onChanged();
            },
          );
        }
        final isNumber = field.type == LogFieldType.number;
        return TextField(
          controller: form.text[field.key],
          minLines: field.isMultiline ? 3 : 1,
          maxLines: field.isMultiline ? 6 : 1,
          keyboardType: isNumber ? const TextInputType.numberWithOptions(decimal: true) : TextInputType.text,
          inputFormatters: isNumber ? [FilteringTextInputFormatter.allow(RegExp(r'[0-9.]'))] : null,
          textCapitalization: TextCapitalization.sentences,
          decoration: InputDecoration(
            labelText: label,
            alignLabelWithHint: field.isMultiline,
            errorText: err,
            helperText: field.type == LogFieldType.stringList ? 'Separate items with commas' : null,
          ),
        );
    }
  }
}

/// "Time  2026-10-13 13:10" field that edits both the date and the time value.
class _DateTimeField extends StatelessWidget {
  const _DateTimeField({required this.form, required this.timeKey, required this.onChanged, this.errorText});

  final LogFormController form;
  final String? timeKey;
  final VoidCallback onChanged;
  final String? errorText;

  @override
  Widget build(BuildContext context) {
    final date = asString(form.values['date']) ?? Fmt.apiDate(DateTime.now());
    final time = timeKey == null ? null : asString(form.values[timeKey]);
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () async {
        final pickedDate = form.hasDate
            ? await showDatePicker(
                context: context,
                initialDate: DateTime.tryParse(date) ?? DateTime.now(),
                firstDate: DateTime(2020),
                lastDate: DateTime.now().add(const Duration(days: 365)),
              )
            : null;
        if (form.hasDate && pickedDate == null) return;
        if (!context.mounted) return;
        final pickedTime = timeKey == null
            ? null
            : await showTimePicker(context: context, initialTime: Fmt.parseTime(time) ?? TimeOfDay.now());
        if (pickedDate != null) form.values['date'] = Fmt.apiDate(pickedDate);
        if (pickedTime != null) form.values[timeKey!] = Fmt.apiTime(pickedTime);
        onChanged();
      },
      child: InputDecorator(
        decoration: InputDecoration(labelText: 'Time', suffixIcon: const Icon(Icons.schedule), errorText: errorText),
        child: Text([if (form.hasDate) date, ?time].join(' '), style: const TextStyle(fontSize: 15)),
      ),
    );
  }
}
