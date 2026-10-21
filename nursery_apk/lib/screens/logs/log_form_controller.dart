import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/log_module.dart';
import '../../models/log_record.dart';
import '../../services/nursery_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../settings/settings_screens.dart';

/// Form state for one daily-log record, shared by the full-screen form and the quick-action sheet.
class LogFormController {
  LogFormController({required this.module, this.record, Map<String, dynamic> initialValues = const {}}) {
    values.addAll(record?.values ?? {});
    values.addAll(initialValues);

    if (record == null) {
      final now = DateTime.now();
      for (final f in module.fields) {
        if (f.defaultValue != null) values[f.key] ??= f.defaultValue;
        if (f.key == 'date') values['date'] ??= Fmt.apiDate(now);
        if ((f.key == 'time' || f.key == 'start_time') && module.key != 'medicine-reminders') {
          values[f.key] ??= Fmt.apiTime(TimeOfDay.fromDateTime(now));
        }
      }
    }

    for (final f in module.formFields) {
      final isText = f.type == LogFieldType.string || f.type == LogFieldType.number || f.type == LogFieldType.stringList;
      if (!isText || f.input == 'hidden' || f.options.isNotEmpty || const {'radio', 'checkboxes', 'reactions'}.contains(f.input)) {
        continue;
      }
      final v = values[f.key];
      text[f.key] = TextEditingController(text: v == null ? '' : (v is List ? v.join(', ') : v.toString()));
    }
    if (module.measurements.isNotEmpty) {
      final raw = text['value']?.text ?? '';
      final unit = asString(values['unit']);
      final compound = unit == 'ft/in' || unit == 'lbs/oz';
      final parts = RegExp(r'\d+(?:\.\d+)?').allMatches(raw).map((m) => m[0]!).toList();
      if (parts.isNotEmpty) {
        final main = parts.first.split('.');
        measurementParts[0] = int.parse(main.first);
        final fraction = (compound ? parts.skip(1).firstOrNull ?? '0' : (main.length > 1 ? main[1] : '0')).split('.');
        if (compound) {
          measurementParts[1] = int.parse(fraction.first);
          measurementParts[2] = fraction.length > 1 ? int.parse(fraction[1][0]) : 0;
        } else {
          final digits = fraction.first.padRight(2, '0');
          measurementParts[1] = int.parse(digits[0]);
          measurementParts[2] = int.parse(digits[1]);
        }
      }
      if (record == null) syncMeasurement();
    }
  }

  final LogModule module;
  final LogRecord? record;
  final Map<String, dynamic> values = {};
  final Map<String, TextEditingController> text = {};
  final Set<String> removeImages = {};
  List<File> images = [];
  List<File> file = [];
  final Map<String, String> labelTitles = {};
  final Map<String, Color> labelColors = {};
  List<String>? roomChoices;
  bool showExtraNote = false;
  Map<int, String> childNames = {};
  final List<int> measurementParts = [0, 0, 0];

  void syncMeasurement({bool reset = false}) {
    final unit = asString(values['unit']) ?? '';
    if (reset) {
      final minimums = module.measurementMinimums[unit] ?? [];
      for (var i = 0; i < 3; i++) {
        measurementParts[i] = i < minimums.length ? minimums[i] : 0;
      }
    }
    final [main, mid, decimal] = measurementParts;
    text['value']?.text = switch (unit) {
      'c' || 'f' => '$main.$mid',
      'ft/in' => '$main ft $mid.$decimal in',
      'lbs/oz' => '$main lbs $mid oz',
      _ => '$main.$mid$decimal ${unit == 'inch' && module.key == 'heights' ? 'in' : unit}',
    };
  }

  void syncSummary() {
    if (!text.containsKey('note')) return;
    final names = childIds.map((id) => childNames[id]).whereType<String>().join(', ');
    if (module.measurements.isNotEmpty) {
      if (module.key == 'temperatures') {
        text['note']!.text = "Temperature: ${text['value']?.text ?? ''} ${asString(values['unit'])?.toUpperCase() ?? ''}";
        return;
      }
      final label = const {'heights': 'height', 'weights': 'weight', 'head-sizes': 'head size'}[module.key];
      text['note']!.text = '${names.isEmpty ? 'No child selected -' : names} $label: ${text['value']?.text ?? ''}';
      return;
    }
    if (module.key != 'baths') return;
    final items = selectedValues('items').map((v) => labelTitles[v] ?? Fmt.humanize(v)).join(', ');
    text['note']!.text = '${names.isEmpty ? 'No child selected' : names}: Bath${items.isEmpty ? '' : ' ($items)'}';
  }

  List<String> choices(LogField field) => field.key == module.labelField ? (roomChoices ?? field.options) : field.options;

  String choiceLabel(LogField field, String value) {
    if (field.key == module.labelField && labelTitles.containsKey(value)) {
      return labelTitles[value]!;
    }
    return const {
          'bm': 'BM',
          'bm_wet': 'BM + Wet',
          'c': 'C',
          'f': 'F',
          'am_snack': 'AM Snack',
          'pm_snack': 'PM Snack',
          'once': 'One time',
          'hourly': 'Every hour',
          'every_3_hours': 'Every 3 hours',
        }[value] ??
        (const {'unit', 'quantity_unit', 'volume', 'name'}.contains(field.key) ? value : Fmt.humanize(value));
  }

  List<String> selectedValues(String key) {
    final value = values[key];
    if (value is List) return value.map((v) => v.toString()).toList();
    return (value?.toString() ?? '').split(',').map((v) => v.trim()).where((v) => v.isNotEmpty).toList();
  }

  void selectValues(LogField field, List<String> selected) {
    values[field.key] = field.type == LogFieldType.stringList ? selected : selected.join(',');
  }

  Future<void> loadLabels(NurseryService service) async {
    final action = module.labelAction;
    final key = module.labelField;
    if (action == null || key == null) return;
    final data = await service.logLabels(action, roomId: asInt(values['room_id']));
    labelTitles.clear();
    labelColors.clear();
    for (final row in data['labels'] as List? ?? []) {
      final title = row is Map ? asString(row['title']) ?? '' : row.toString();
      final value = title.toLowerCase().replaceAll(RegExp('[^a-z0-9]+'), '_').replaceAll(RegExp('^_+|_+\$'), '');
      labelTitles[value] = title;
      final color = row is Map ? asString(row['color']) : null;
      if (color != null && RegExp(r'^#[0-9a-fA-F]{6}$').hasMatch(color)) {
        labelColors[value] = Color(0xFF000000 | int.parse(color.substring(1), radix: 16));
      }
    }
    roomChoices = labelTitles.keys.toList();
    final field = module.fields.firstWhere((f) => f.key == key);
    if (record == null && field.input != 'checkboxes' && roomChoices!.isNotEmpty && !roomChoices!.contains(values[key])) {
      values[key] = roomChoices!.first;
    }
    syncSummary();
  }

  /// Key of the main time field (`time` or `start_time`), if the module has one.
  String? get timeKey {
    for (final key in ['time', 'start_time']) {
      if (module.fields.any((f) => f.key == key && f.input != 'hidden')) return key;
    }
    return null;
  }

  bool get hasDate => module.fields.any((f) => f.key == 'date' && f.input != 'hidden');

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
    if (module.requiresChildren && childIds.isEmpty) {
      errors['child_ids'] = ['Select at least one child.'];
    }

    for (final f in module.formFields.where((f) => f.required)) {
      final empty = switch (f.type) {
        LogFieldType.images => images.isEmpty && (record?.images.isEmpty ?? true),
        LogFieldType.file => file.isEmpty && record?.fileName == null,
        _ when f.type == LogFieldType.stringList || f.input == 'checkboxes' => selectedValues(f.key).isEmpty,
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
          data[f.key] = text.containsKey(f.key)
              ? text[f.key]!.text.split(',').map((s) => s.trim()).where((s) => s.isNotEmpty).toList()
              : selectedValues(f.key);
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
      if (combineDateTime) ...{'date', ?timeKey, 'end_time', 'until_time', 'duration_hours', 'duration_minutes'},
    };
    final fields = form.module.formFields.where((f) => !skip.contains(f.key)).toList();
    final notes = fields.where((f) => const {'note', 'extra_note', 'staff_only', 'private_notes'}.contains(f.key)).toList();
    fields.removeWhere((f) => notes.contains(f));
    fields.addAll(notes);
    if (form.module.measurements.isNotEmpty) {
      final unit = fields.firstWhere((f) => f.key == 'unit');
      fields.remove(unit);
      fields.insert(fields.indexWhere((f) => f.key == 'value'), unit);
    }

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
        for (final f in fields.where(
          (f) =>
              f.input != 'hidden' &&
              (f.key != 'private_notes' || asBool(form.values['staff_only'])) &&
              (f.key != 'extra_note' ||
                  form.showExtraNote ||
                  (form.text['extra_note']?.text.isNotEmpty ?? false) ||
                  !form.text.containsKey('note')),
        )) ...[
          if (f.key == 'reaction' || f.type == LogFieldType.images) const Divider(color: Color(0xFF68758A), thickness: 0.7, height: 24),
          _withError(context, f, _field(context, f)),
          if (f.key == form.module.labelField && form.module.labelAction != null)
            Align(
              alignment: Alignment.centerRight,
              child: TextButton(
                onPressed: () async {
                  await Navigator.of(context).push<void>(
                    MaterialPageRoute(
                      builder: (_) => CustomizeLabelsScreen(roomId: asInt(form.values['room_id']), action: form.module.labelAction),
                    ),
                  );
                  if (!context.mounted) return;
                  await runWithProgress(context, () => form.loadLabels(context.read<NurseryService>()));
                  onChanged();
                },
                child: const Text('Customize'),
              ),
            ),
          if (f.key == 'note' &&
              form.text.containsKey('extra_note') &&
              !form.showExtraNote &&
              (form.text['extra_note']?.text.isEmpty ?? true))
            TextButton(
              onPressed: () {
                form.showExtraNote = true;
                onChanged();
              },
              child: const Text('Add Note'),
            ),
          const SizedBox(height: 12),
        ],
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
    final title = field.label ?? Fmt.humanize(field.key);
    final label = field.required ? '$title *' : title;
    final err = error?.fieldError(field.key);
    final values = form.values;
    final options = form.choices(field);

    if (field.input == 'measurement' && form.module.measurements.containsKey(values['unit'])) {
      final unit = asString(values['unit'])!;
      final ranges = form.module.measurements[unit]!;
      final minimums = form.module.measurementMinimums[unit] ?? List.filled(ranges.length, 0);
      final labels = unit == 'c' || unit == 'f'
          ? ['', '']
          : unit == 'ft/in'
          ? ['ft', 'in', 'inch']
          : unit == 'lbs/oz'
          ? ['lbs', 'oz']
          : [unit, unit, unit];
      return Row(
        children: [
          for (var i = 0; i < ranges.length; i++) ...[
            if (i > 0) const SizedBox(width: 8),
            Expanded(
              child: DropdownButtonFormField<int>(
                key: ValueKey('$unit-$i'),
                initialValue: form.measurementParts[i] >= minimums[i] && form.measurementParts[i] <= ranges[i]
                    ? form.measurementParts[i]
                    : null,
                isExpanded: true,
                decoration: InputDecoration(labelText: labels[i].isEmpty ? null : labels[i]),
                items: [for (var n = minimums[i]; n <= ranges[i]; n++) DropdownMenuItem(value: n, child: Text('$n'))],
                onChanged: (v) {
                  if (v == null) return;
                  form.measurementParts[i] = v;
                  form.syncMeasurement();
                  onChanged();
                },
              ),
            ),
          ],
        ],
      );
    }

    if (const {'radio', 'checkboxes', 'reactions'}.contains(field.input)) {
      final multiple = field.input == 'checkboxes';
      final selected = multiple ? form.selectedValues(field.key) : [asString(values[field.key])];
      final choices = options;
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (field.key != form.module.labelField) Text(label, style: const TextStyle(fontSize: 16)),
          const SizedBox(height: 6),
          if (field.input == 'reactions')
            Wrap(
              spacing: 10,
              children: [
                for (final choice in choices)
                  Semantics(
                    label: choice,
                    selected: selected.contains(choice),
                    button: true,
                    child: InkWell(
                      borderRadius: BorderRadius.circular(12),
                      onTap: () {
                        values[field.key] = choice;
                        onChanged();
                      },
                      child: Container(
                        width: 36,
                        height: 36,
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: selected.contains(choice) ? const Color(0xFFD7EBEA) : Colors.white,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: selected.contains(choice) ? const Color(0xFF8EBDBB) : const Color(0xFFDFE3E7)),
                        ),
                        child: Text(
                          const {'happy': '😊', 'smile': '🙂', 'okay': '😐', 'neutral': '😐', 'sad': '☹️'}[choice] ?? choice,
                          style: const TextStyle(fontFamilyFallback: ['Noto Color Emoji', 'Segoe UI Emoji', 'Apple Color Emoji']),
                        ),
                      ),
                    ),
                  ),
              ],
            )
          else
            LayoutBuilder(
              builder: (context, constraints) => Wrap(
                spacing: 12,
                runSpacing: 4,
                children: [
                  for (final choice in choices)
                    SizedBox(
                      width: (constraints.maxWidth - 12) / 2,
                      child: InkWell(
                        onTap: () {
                          if (multiple) {
                            final next = form.selectedValues(field.key);
                            next.contains(choice) ? next.remove(choice) : next.add(choice);
                            form.selectValues(field, next);
                          } else {
                            values[field.key] = choice;
                            if (field.key == 'unit' && form.module.measurements.isNotEmpty) {
                              form.syncMeasurement(reset: true);
                            }
                            if (field.key == 'tooth_key') {
                              values['tooth_label'] = form.choiceLabel(field, choice);
                            }
                          }
                          onChanged();
                        },
                        child: Semantics(
                          checked: selected.contains(choice),
                          inMutuallyExclusiveGroup: !multiple,
                          child: Padding(
                            padding: const EdgeInsets.symmetric(vertical: 6),
                            child: Row(
                              children: [
                                Icon(
                                  selected.contains(choice)
                                      ? (multiple ? Icons.check_box : Icons.radio_button_checked)
                                      : (multiple ? Icons.check_box_outline_blank : Icons.radio_button_unchecked),
                                  size: 20,
                                  color: selected.contains(choice) ? const Color(0xFF1B6F6A) : const Color(0xFFB8BDC2),
                                ),
                                const SizedBox(width: 8),
                                if (form.labelColors.containsKey(choice)) ...[
                                  Container(
                                    width: 12,
                                    height: 12,
                                    decoration: BoxDecoration(color: form.labelColors[choice], shape: BoxShape.circle),
                                  ),
                                  const SizedBox(width: 6),
                                ],
                                Expanded(child: Text(form.choiceLabel(field, choice), style: const TextStyle(fontSize: 16))),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          if (err != null) Text(err, style: TextStyle(color: Theme.of(context).colorScheme.error)),
        ],
      );
    }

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
        return CheckboxListTile(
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
          desktopStyle: true,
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
        if (options.isNotEmpty) {
          final current = asString(values[field.key]);
          // Keep saved values in the payload, while offering only the Laravel choices.
          final choices = options;
          return DropdownButtonFormField<String?>(
            initialValue: options.contains(current) ? current : null,
            isExpanded: true,
            decoration: InputDecoration(labelText: label, errorText: err),
            items: [
              if (field.defaultValue == null || current == null) DropdownMenuItem<String?>(value: null, child: Text(field.placeholder)),
              ...choices.map(
                (o) => DropdownMenuItem<String?>(
                  value: o,
                  child: Text(form.choiceLabel(field, o), overflow: TextOverflow.ellipsis),
                ),
              ),
            ],
            onChanged: (v) {
              values[field.key] = v;
              if (field.key == 'tooth_key') {
                values['tooth_label'] = v == null ? null : form.choiceLabel(field, v);
              }
              onChanged();
            },
          );
        }
        final isNumber = field.type == LogFieldType.number;
        return TextField(
          controller: form.text[field.key],
          style: const TextStyle(fontSize: 14),
          readOnly: field.key == 'note' && form.module.key == 'baths',
          minLines: field.isMultiline && field.input != 'summary' ? 3 : 1,
          maxLines: field.isMultiline && field.input != 'summary' ? 6 : 1,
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
    Future<void> pickDate() async {
      final pickedDate = await showDatePicker(
        context: context,
        initialDate: DateTime.tryParse(date) ?? DateTime.now(),
        firstDate: DateTime(2020),
        lastDate: DateTime.now().add(const Duration(days: 365)),
      );
      if (pickedDate != null) form.values['date'] = Fmt.apiDate(pickedDate);
      onChanged();
    }

    Widget timeButton(String key) {
      final value = asString(form.values[key]);
      final parsed = Fmt.parseTime(value);
      final display = parsed == null ? '--:--' : DateFormat('h:mm a').format(DateTime(2000, 1, 1, parsed.hour, parsed.minute));
      return TextButton(
        style: TextButton.styleFrom(padding: EdgeInsets.zero, minimumSize: Size.zero, tapTargetSize: MaterialTapTargetSize.shrinkWrap),
        onPressed: () async {
          final picked = await showTimePicker(context: context, initialTime: parsed ?? TimeOfDay.now());
          if (picked != null) form.values[key] = Fmt.apiTime(picked);
          onChanged();
        },
        child: Text(display, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
      );
    }

    final untilKey = form.module.fields.any((f) => f.key == 'end_time')
        ? 'end_time'
        : form.module.fields.any((f) => f.key == 'until_time')
        ? 'until_time'
        : null;
    Widget durationInput(String key) {
      final field = form.module.fields.firstWhere((f) => f.key == key);
      if (field.options.isNotEmpty) {
        final current = asString(form.values[key]) ?? '0';
        return DropdownButtonFormField<String>(
          initialValue: field.options.contains(current) ? current : null,
          isExpanded: true,
          iconSize: 14,
          style: const TextStyle(fontSize: 14, color: Color(0xFF17233B)),
          decoration: const InputDecoration(contentPadding: EdgeInsets.symmetric(horizontal: 6, vertical: 6), isDense: true),
          items: [for (final value in field.options) DropdownMenuItem(value: value, child: Text(value))],
          onChanged: (v) {
            form.values[key] = v;
            onChanged();
          },
        );
      }
      return TextField(
        controller: form.text[key],
        style: const TextStyle(fontSize: 14),
        keyboardType: TextInputType.number,
        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
        decoration: const InputDecoration(contentPadding: EdgeInsets.symmetric(horizontal: 6, vertical: 6), isDense: true),
        onChanged: (_) => onChanged(),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Divider(color: Color(0xFFF0F1F2), height: 24),
        Wrap(
          spacing: 6,
          runSpacing: 10,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            if (form.hasDate)
              TextButton(
                style: TextButton.styleFrom(
                  padding: EdgeInsets.zero,
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                onPressed: pickDate,
                child: Text(
                  date == Fmt.apiDate(DateTime.now()) ? 'Today' : date,
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
                ),
              ),
            if (timeKey != null) ...[const Text('at'), timeButton(timeKey!)],
            if (untilKey != null) ...[const Text('| Until:'), timeButton(untilKey)],
            if (form.module.fields.any((f) => f.key == 'duration_hours')) ...[
              const Icon(Icons.schedule, size: 18, color: Color(0xFF1B6F6A)),
              const Text('| Duration:'),
              for (final (key, suffix) in [('duration_hours', 'h'), ('duration_minutes', 'm')]) ...[
                SizedBox(width: 48, child: durationInput(key)),
                Text(suffix),
              ],
            ],
          ],
        ),
        if (errorText != null) Text(errorText!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
        const Divider(color: Color(0xFFF0F1F2), height: 24),
      ],
    );
  }
}
