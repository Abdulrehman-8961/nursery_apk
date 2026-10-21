import 'package:flutter/material.dart' show DateUtils;

import '../core/utils/json.dart';

class ScheduleSlot {
  const ScheduleSlot({
    required this.id,
    required this.startTime,
    required this.endTime,
    required this.title,
    this.notes,
    this.staff = const [],
  });

  final int id;
  final String startTime;
  final String endTime;
  final String title;
  final String? notes;
  final List<Map<String, dynamic>> staff;

  List<int> get staffIds =>
      staff.map((s) => asInt(s['id'])).whereType<int>().toList();

  factory ScheduleSlot.fromJson(Map<String, dynamic> json) => ScheduleSlot(
    id: asInt(json['id']) ?? 0,
    startTime: _hm(asString(json['start_time'])),
    endTime: _hm(asString(json['end_time'])),
    title: asString(json['title']) ?? '',
    notes: asString(json['notes']),
    staff: asMapList(json['staff']),
  );

  static String _hm(String? value) =>
      value == null ? '' : (value.length >= 5 ? value.substring(0, 5) : value);
}

class WeeklyPlanCategory {
  const WeeklyPlanCategory({required this.id, required this.title});

  final int id;
  final String title;
}

class WeeklyPlanCell {
  const WeeklyPlanCell({
    required this.dayOfWeek,
    required this.categoryId,
    this.content,
    this.learningAreas = const [],
    this.activity,
    this.customActivity,
    this.responsibleId,
    this.responsibleName,
  });

  final int dayOfWeek;
  final int categoryId;
  final String? content;
  final List<String> learningAreas;
  final String? activity;
  final String? customActivity;
  final int? responsibleId;
  final String? responsibleName;

  factory WeeklyPlanCell.fromJson(Map<String, dynamic> json) {
    final responsible = asMap(json['responsible']);
    return WeeklyPlanCell(
      dayOfWeek: asInt(json['day_of_week']) ?? 1,
      categoryId: asInt(asMap(json['category'])['id']) ?? 0,
      content: asString(json['content']),
      learningAreas: (json['learning_areas'] as List? ?? const [])
          .map((e) => e.toString())
          .toList(),
      activity: asString(json['activity']),
      customActivity: asString(json['custom_activity']),
      responsibleId: asInt(responsible['id']),
      responsibleName: asString(responsible['name']),
    );
  }
}

class WeeklyPlan {
  const WeeklyPlan({
    required this.id,
    required this.weekStart,
    this.categories = const [],
    this.cells = const [],
    this.learningAreas = const {},
    this.activities = const {},
    this.staff = const [],
  });

  final int id;
  final DateTime weekStart;
  final List<WeeklyPlanCategory> categories;
  final List<WeeklyPlanCell> cells;
  final Map<String, dynamic> learningAreas;
  final Map<String, dynamic> activities;
  final List<Map<String, dynamic>> staff;

  WeeklyPlanCell? cell(int day, int categoryId) {
    for (final c in cells) {
      if (c.dayOfWeek == day && c.categoryId == categoryId) return c;
    }
    return null;
  }

  factory WeeklyPlan.fromJson(Map<String, dynamic> json) => WeeklyPlan(
    id: asInt(json['id']) ?? 0,
    weekStart:
        DateTime.tryParse(asString(json['week_start']) ?? '') ?? DateTime.now(),
    categories: asMapList(json['categories'])
        .map(
          (c) => WeeklyPlanCategory(
            id: asInt(c['id']) ?? 0,
            title: asString(c['title']) ?? '',
          ),
        )
        .toList(),
    cells: asMapList(json['cells']).map(WeeklyPlanCell.fromJson).toList(),
    learningAreas: asMap(json['learning_area_options']),
    activities: asMap(json['activity_options']),
    staff: asMapList(json['staff_options']),
  );
}

/// One calendar item, as on the website calendar: either the nursery's own reminder
/// (`manual`, editable) or an `automatic` one (funding expiry, reviews, staff documents,
/// policy reviews, fire drills, outings...) that has no id and can't be changed here.
class CalendarEvent {
  const CalendarEvent({
    required this.id,
    required this.title,
    required this.startsOn,
    this.key,
    this.source = 'manual',
    this.endsOn,
    this.priority = 'medium',
    this.category = 'general',
    this.description,
    this.reminderDaysBefore,
    this.completed = false,
  });

  final int? id;
  final String? key;
  final String source;
  final String title;
  final DateTime startsOn;
  final DateTime? endsOn;
  final String priority;
  final String category;
  final String? description;
  final int? reminderDaysBefore;
  final bool completed;

  bool get isAutomatic => source == 'automatic' || id == null;

  /// True when the item falls on [day] (multi-day reminders cover every day they span).
  bool coversDay(DateTime day) {
    final d = DateUtils.dateOnly(day);
    final start = DateUtils.dateOnly(startsOn);
    final end = endsOn == null ? start : DateUtils.dateOnly(endsOn!);
    return !d.isBefore(start) && !d.isAfter(end.isBefore(start) ? start : end);
  }

  factory CalendarEvent.fromJson(Map<String, dynamic> json) => CalendarEvent(
    id: asInt(json['id']),
    key: asString(json['key']),
    source: asString(json['source']) ?? 'manual',
    title: asString(json['title']) ?? '',
    startsOn:
        DateTime.tryParse(asString(json['starts_on']) ?? '') ?? DateTime.now(),
    endsOn: DateTime.tryParse(asString(json['ends_on']) ?? ''),
    priority: asString(json['priority']) ?? 'medium',
    category: asString(json['category']) ?? 'general',
    description: asString(json['description']),
    reminderDaysBefore: asInt(json['reminder_days_before']),
    completed: asBool(json['completed']),
  );
}

class LessonPlan {
  const LessonPlan({
    required this.id,
    required this.name,
    this.description,
    this.learningFramework,
    this.learningAreas = const [],
    this.files = const [],
    this.rooms = const [],
    this.courses = const [],
  });

  final int id;
  final String name;
  final String? description;
  final String? learningFramework;
  final List<String> learningAreas;
  final List<Map<String, dynamic>> files;
  final List<Map<String, dynamic>> rooms;
  final List<Map<String, dynamic>> courses;

  List<int> get roomIds =>
      rooms.map((r) => asInt(r['id'])).whereType<int>().toList();

  factory LessonPlan.fromJson(Map<String, dynamic> json) => LessonPlan(
    id: asInt(json['id']) ?? 0,
    name: asString(json['name']) ?? '',
    description: asString(json['description']),
    learningFramework: asString(json['learning_framework']),
    learningAreas: (json['learning_areas'] as List? ?? const [])
        .map((e) => e.toString())
        .toList(),
    files: asMapList(json['uploaded_files']),
    rooms: asMapList(json['rooms']),
    courses: asMapList(json['courses']),
  );
}
