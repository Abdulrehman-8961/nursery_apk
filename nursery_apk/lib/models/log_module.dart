import 'package:flutter/material.dart';

import '../core/utils/json.dart';

/// Field types sent by GET /logs/modules.
enum LogFieldType { integer, date, time, boolean, number, string, stringList, images, file }

class LogField {
  const LogField({required this.key, required this.type, this.options = const [], this.required = false});

  final String key;
  final LogFieldType type;
  final List<String> options;

  /// The server rejects the record without it (shown with " *" and checked before saving).
  final bool required;

  bool get isMultiline => const {'note', 'extra_note', 'notes', 'private_notes', 'description', 'body'}.contains(key);

  factory LogField.fromJson(Map<String, dynamic> json) => LogField(
    key: asString(json['key']) ?? '',
    type: switch (json['type']) {
      'integer' => LogFieldType.integer,
      'date' => LogFieldType.date,
      'time' => LogFieldType.time,
      'boolean' => LogFieldType.boolean,
      'number' => LogFieldType.number,
      'string[]' => LogFieldType.stringList,
      'image[]' => LogFieldType.images,
      'file' => LogFieldType.file,
      _ => LogFieldType.string,
    },
    options: (json['options'] as List? ?? const []).map((e) => e.toString()).toList(),
    required: asBool(json['required']),
  );
}

class LogModule {
  const LogModule({
    required this.key,
    required this.label,
    required this.group,
    required this.fields,
    this.requiresChildren = true,
    this.supportsImages = false,
    this.supportsFile = false,
  });

  final String key;
  final String label;
  final String group;
  final List<LogField> fields;
  final bool requiresChildren;
  final bool supportsImages;
  final bool supportsFile;

  /// Fields the form renders itself (room_id is chosen with the children picker).
  List<LogField> get formFields => fields.where((f) => f.key != 'room_id').toList();

  IconData get icon => moduleIcon(key);

  factory LogModule.fromJson(Map<String, dynamic> json) => LogModule(
    key: asString(json['key']) ?? '',
    label: asString(json['label']) ?? '',
    group: asString(json['group']) ?? 'Logs',
    fields: asMapList(json['fields']).map(LogField.fromJson).toList(),
    requiresChildren: json['requires_children'] == null ? true : asBool(json['requires_children']),
    supportsImages: asBool(json['supports_images']),
    supportsFile: asBool(json['supports_file']),
  );
}

IconData moduleIcon(String key) => switch (key) {
  'attendance' => Icons.how_to_reg_outlined,
  'bottles' => Icons.baby_changing_station_outlined,
  'diapers' => Icons.child_care_outlined,
  'sleeps' => Icons.bedtime_outlined,
  'activities' => Icons.toys_outlined,
  'solids' => Icons.restaurant_outlined,
  'cups' => Icons.local_drink_outlined,
  'potties' => Icons.wc_outlined,
  'healths' => Icons.health_and_safety_outlined,
  'temperatures' => Icons.thermostat_outlined,
  'medicines' => Icons.medication_outlined,
  'medicine-reminders' => Icons.alarm_outlined,
  'vaccines' => Icons.vaccines_outlined,
  'doctor-visits' => Icons.local_hospital_outlined,
  'heights' => Icons.height,
  'weights' => Icons.monitor_weight_outlined,
  'head-sizes' => Icons.face_outlined,
  'teethings' => Icons.sentiment_satisfied_alt_outlined,
  'moods' => Icons.mood_outlined,
  'milestones' => Icons.emoji_events_outlined,
  'observations' => Icons.visibility_outlined,
  'lessons' => Icons.school_outlined,
  'behaviors' => Icons.psychology_outlined,
  'diaries' => Icons.menu_book_outlined,
  'messages' => Icons.chat_bubble_outline,
  'photos' => Icons.photo_camera_outlined,
  'documents' => Icons.description_outlined,
  'incident-reports' => Icons.report_problem_outlined,
  'needs' => Icons.checklist_outlined,
  'name-to-faces' => Icons.groups_outlined,
  'nursings' => Icons.favorite_border,
  'pumpings' => Icons.water_drop_outlined,
  'baths' => Icons.bathtub_outlined,
  _ => Icons.note_alt_outlined,
};
