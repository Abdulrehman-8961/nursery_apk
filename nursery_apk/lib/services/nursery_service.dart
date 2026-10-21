import 'dart:io';

import 'package:path_provider/path_provider.dart';

import '../core/api/api_client.dart';
import '../core/api/paginated.dart';
import '../core/config/app_config.dart';
import '../core/utils/json.dart';
import '../models/child.dart';
import '../models/log_module.dart';
import '../models/log_record.dart';
import '../models/room.dart';

/// Dashboard, rooms, children and daily logs.
class NurseryService {
  NurseryService(this._api);

  final ApiClient _api;

  // ---------- Dashboard ----------
  Future<Map<String, dynamic>> home({String? date, int? roomId}) async =>
      (await _api.get('/home', query: {'date': date, 'room_id': roomId})).map;
  Future<void> clearLogs(String scope, {List<int>? childIds}) => _api.post('/home/logs/clear', data: {'scope': scope, 'child_ids': ?childIds});

  // ---------- Rooms ----------
  Future<List<Room>> rooms({bool includeHidden = false}) async {
    final result = await _api.get('/rooms', query: {'include_hidden': includeHidden ? 1 : null});
    return result.items.map(Room.fromJson).toList();
  }

  Future<Room> saveRoom(Map<String, dynamic> data, {int? id}) async {
    final result = id == null ? await _api.post('/rooms', data: data) : await _api.put('/rooms/$id', data: data);
    return Room.fromJson(result.map);
  }

  // ---------- Children ----------
  Future<Paginated<ChildSummary>> children({int page = 1, String? search, int? roomId, int perPage = 30}) async {
    final result = await _api.get('/children', query: {'page': page, 'per_page': perPage, 'search': search, 'room_id': roomId});
    return Paginated.fromData(result.map, ChildSummary.fromJson);
  }

  /// Every child (walks all pages); used by pickers.
  Future<List<ChildSummary>> allChildren() async {
    final all = <ChildSummary>[];
    var page = 1;
    while (true) {
      final batch = await children(page: page, perPage: 100);
      all.addAll(batch.items);
      if (!batch.hasMore) return all;
      page++;
    }
  }

  Future<ChildDetail> child(int id) async => ChildDetail.fromJson((await _api.get('/children/$id')).map);

  Future<ChildDetail> saveChild(Map<String, dynamic> data, {int? id, File? photo}) async {
    final ApiResult result;
    if (photo != null) {
      result = await _api.multipart(
        id == null ? '/children' : '/children/$id',
        fields: data,
        files: {
          'photo': [photo],
        },
        isUpdate: id != null,
      );
    } else {
      result = id == null ? await _api.post('/children', data: data) : await _api.put('/children/$id', data: data);
    }
    return ChildDetail.fromJson(result.map);
  }

  Future<void> deleteChild(int id) => _api.delete('/children/$id');

  /// Downloads a child's required document (ID, birth certificate ...) and returns the local path.
  Future<String> downloadRequiredFile(int fileId, String name) async {
    final dir = await getTemporaryDirectory();
    final safeName = name.replaceAll(RegExp(r'[^\w.\- ]'), '_');
    return _api.download('/children/required-files/$fileId/download', '${dir.path}${Platform.pathSeparator}$fileId-$safeName');
  }

  // ---------- Daily logs ----------
  Future<List<LogModule>> logModules() async => (await _api.get('/logs/modules')).items.map(LogModule.fromJson).toList();

  Future<Map<String, dynamic>> logLabels(String action, {int? roomId}) async =>
      (await _api.get('/labels/$action', query: {'room_id': roomId})).map;

  Future<Paginated<LogRecord>> logs(String module, {int page = 1, String? date, int? childId, int? roomId}) async {
    final result = await _api.get(
      '/logs/$module',
      query: {'page': page, 'per_page': AppConfig.defaultPageSize, 'date': date, 'child_id': childId, 'room_id': roomId},
    );
    return Paginated.fromData(result.map, LogRecord.fromJson);
  }

  /// Every log type recorded for one child on [date] (Y-m-d, default today), newest first.
  Future<List<LogRecord>> childDayLogs(int childId, {String? date}) async =>
      (await _api.get('/children/$childId/logs', query: {'date': date})).items.map(LogRecord.fromJson).toList();

  Future<LogRecord> log(String module, int id) async => LogRecord.fromJson((await _api.get('/logs/$module/$id')).map);

  /// [images] go to `images[]`; [file] to `file` (documents, lessons).
  Future<LogRecord> saveLog(String module, Map<String, dynamic> values, {int? id, List<File> images = const [], File? file}) async {
    final ApiResult result;
    if (images.isNotEmpty || file != null) {
      result = await _api.multipart(
        id == null ? '/logs/$module' : '/logs/$module/$id',
        fields: values,
        files: {
          if (images.isNotEmpty) 'images[]': images,
          if (file != null) 'file': [file],
        },
        isUpdate: id != null,
      );
    } else {
      result = id == null ? await _api.post('/logs/$module', data: values) : await _api.put('/logs/$module/$id', data: values);
    }
    return LogRecord.fromJson(result.map);
  }

  Future<void> deleteLog(String module, int id) => _api.delete('/logs/$module/$id');

  Future<String> stopSleep(List<int> childIds, {Map<String, dynamic> values = const {}}) async =>
      (await _api.post('/logs/sleeps/stop', data: {'child_ids': childIds,
        for (final key in ['room_id', 'date', 'end_time', 'note']) if (values[key] != null) key: values[key],
      })).message;

  Future<LogRecord> closeIncident(int id) async => LogRecord.fromJson((await _api.post('/logs/incident-reports/$id/close')).map);

  Future<Map<String, dynamic>> nurseryInfo() async => asMap((await _api.get('/nursery')).data);

  /// Website page summary: title, subtitle, live stats and related links (GET /pages/{page}).
  Future<Map<String, dynamic>> page(String key, {String? label}) async => (await _api.get('/pages/$key', query: {'label': label})).map;

  /// Per-child record status for a section such as medical or consent (GET /child-records/{section}).
  Future<Map<String, dynamic>> childRecords(String section) async => (await _api.get('/child-records/$section')).map;

  /// Total records of a module for a date (uses pagination.total of the list endpoint).
  Future<int> logCount(String module, {String? date}) async {
    final result = await _api.get('/logs/$module', query: {'date': date, 'per_page': 1});
    return asInt(asMap(result.map['pagination'])['total']) ?? 0;
  }
}
