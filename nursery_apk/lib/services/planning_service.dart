import 'dart:io';
import 'package:path_provider/path_provider.dart';

import '../core/api/api_client.dart';
import '../core/utils/json.dart';
import '../models/planning.dart';

/// Daily schedule, weekly plan, calendar, lesson plans and risk assessment.
class PlanningService {
  PlanningService(this._api);

  final ApiClient _api;

  Future<List<Map<String, dynamic>>> categories(int planId) async =>
      (await _api.get(
        '/schedule/weekly/categories',
        query: {'weekly_plan_id': planId},
      )).items;
  Future<void> saveCategory(
    int planId,
    String title,
    bool active, {
    int? id,
  }) async {
    final data = {
      'weekly_plan_id': planId,
      'title': title,
      'is_active': active,
    };
    if (id == null) {
      await _api.post('/schedule/weekly/categories', data: data);
    } else {
      await _api.put('/schedule/weekly/categories/$id', data: data);
    }
  }

  Future<void> deleteCategory(int id) =>
      _api.delete('/schedule/weekly/categories/$id');
  Future<void> reorderCategories(int planId, List<int> ids) => _api.post(
    '/schedule/weekly/categories/reorder',
    data: {'weekly_plan_id': planId, 'ids': ids},
  );
  Future<String> shareWeekly(int planId) async =>
      asString((await _api.post('/schedule/weekly/$planId/share')).map['url'])!;
  Future<void> saveCourse(
    int planId,
    Map<String, dynamic> data, {
    int? id,
  }) async {
    if (id == null) {
      await _api.post('/lesson-plans/$planId/courses', data: data);
    } else {
      await _api.put('/lesson-plans/$planId/courses/$id', data: data);
    }
  }

  Future<void> deleteCourse(int planId, int id) =>
      _api.delete('/lesson-plans/$planId/courses/$id');
  Future<void> reorderPlans(List<int> ids) =>
      _api.post('/lesson-plans/reorder', data: {'ordered_ids': ids});
  Future<void> reorderCourses(int planId, List<int> ids) => _api.post(
    '/lesson-plans/$planId/courses/reorder',
    data: {'ordered_ids': ids},
  );
  Future<String> attachment(int planId, int index, String name) async {
    final dir = await getTemporaryDirectory();
    final safe = name.replaceAll(RegExp(r'[^\w.\- ]'), '_');
    return _api.download(
      '/lesson-plans/$planId/attachments/$index',
      '${dir.path}${Platform.pathSeparator}$planId-$index-$safe',
    );
  }

  // ---------- Daily schedule ----------
  Future<List<ScheduleSlot>> dailySchedule(String date) async {
    final result = await _api.get('/schedule/daily', query: {'date': date});
    return asMapList(result.map['slots']).map(ScheduleSlot.fromJson).toList();
  }

  Future<void> saveSlot(Map<String, dynamic> data, {int? id}) async {
    if (id == null) {
      await _api.post('/schedule/daily/slots', data: data);
    } else {
      await _api.put('/schedule/daily/slots/$id', data: data..remove('date'));
    }
  }

  Future<void> deleteSlot(int id) => _api.delete('/schedule/daily/slots/$id');

  // ---------- Weekly plan ----------
  Future<WeeklyPlan> weeklyPlan(String weekStart) async => WeeklyPlan.fromJson(
    (await _api.get('/schedule/weekly', query: {'week_start': weekStart})).map,
  );

  Future<WeeklyPlan> saveWeeklyCell(
    int planId,
    int day,
    int categoryId,
    Map<String, dynamic> cell,
  ) async {
    final result = await _api.put(
      '/schedule/weekly',
      data: {
        'weekly_plan_id': planId,
        'cells': {
          '$day': {'$categoryId': cell},
        },
      },
    );
    return WeeklyPlan.fromJson(result.map);
  }

  // ---------- Calendar ----------
  Future<List<CalendarEvent>> calendar(String month) async => (await _api.get(
    '/calendar',
    query: {'month': month},
  )).items.map(CalendarEvent.fromJson).toList();

  Future<void> saveEvent(Map<String, dynamic> data, {int? id}) async {
    id == null
        ? await _api.post('/calendar', data: data)
        : await _api.put('/calendar/$id', data: data);
  }

  Future<void> toggleEvent(int id) => _api.patch('/calendar/$id/complete');

  Future<void> deleteEvent(int id) => _api.delete('/calendar/$id');

  // ---------- Lesson plans (curriculum folders) ----------
  Future<List<LessonPlan>> lessonPlans() async =>
      (await _api.get('/lesson-plans')).items.map(LessonPlan.fromJson).toList();

  Future<LessonPlan> lessonPlan(int id) async =>
      LessonPlan.fromJson((await _api.get('/lesson-plans/$id')).map);

  Future<LessonPlan> saveLessonPlan(
    Map<String, dynamic> data, {
    int? id,
    List<File> files = const [],
  }) async {
    final ApiResult result;
    if (files.isNotEmpty) {
      result = await _api.multipart(
        id == null ? '/lesson-plans' : '/lesson-plans/$id',
        fields: data,
        files: {'curriculum_files[]': files},
        isUpdate: id != null,
      );
    } else {
      result = id == null
          ? await _api.post('/lesson-plans', data: data)
          : await _api.put('/lesson-plans/$id', data: data);
    }
    return LessonPlan.fromJson(result.map);
  }

  Future<void> deleteLessonPlan(int id) => _api.delete('/lesson-plans/$id');

  // ---------- Risk assessment ----------
  Future<Map<String, dynamic>> riskAssessment(String date) async =>
      (await _api.get('/risk-assessment', query: {'date': date})).map;

  Future<Map<String, dynamic>> tickWeekly(Map<String, dynamic> data) async =>
      (await _api.post('/risk-assessment/weekly', data: data)).map;

  Future<Map<String, dynamic>> tickDaily(Map<String, dynamic> data) async =>
      (await _api.post('/risk-assessment/daily', data: data)).map;
}
