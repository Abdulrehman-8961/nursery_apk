import 'dart:io';

import 'package:path_provider/path_provider.dart';

import '../core/api/api_client.dart';
import '../core/utils/json.dart';

/// Website features added for parity: weekly meal menu + child menu plans, Tracking
/// (termly tracking, reminders, 27 month check, learning evidence, progress reviews) and
/// Staff records (DBS, training, references, contracts, key children, employment forms).
class RecordsService {
  RecordsService(this._api);

  final ApiClient _api;

  // ---------- Meal menu ----------
  Future<Map<String, dynamic>> mealMenu(String weekStart) async => (await _api.get('/meal-menu', query: {'week_start': weekStart})).map;

  Future<Map<String, dynamic>> saveMealMenu(Map<String, dynamic> data) async => (await _api.put('/meal-menu', data: data)).map;

  Future<Map<String, dynamic>> deleteMealMenu(int id) async => (await _api.delete('/meal-menu/$id')).map;

  Future<Map<String, dynamic>> childMenuPlans(int childId) async => (await _api.get('/children/$childId/menu-plans')).map;

  Future<void> saveChildMenuPlan(Map<String, dynamic> data, {required int childId, int? id}) async {
    id == null ? await _api.post('/children/$childId/menu-plans', data: data) : await _api.put('/menu-plans/$id', data: data);
  }

  Future<void> deleteChildMenuPlan(int id) => _api.delete('/menu-plans/$id');

  // ---------- Tracking ----------
  Future<Map<String, dynamic>> trackingPage(String page) async => (await _api.get('/tracking/$page')).map;

  Future<Map<String, dynamic>> reviewForm() async => (await _api.get('/tracking/reviews/form')).map;

  Future<List<Map<String, dynamic>>> reviews({required String type, int? childId}) async =>
      (await _api.get('/tracking/reviews', query: {'type': type, 'child_id': childId})).items;

  Future<Map<String, dynamic>> review(int id) async => (await _api.get('/tracking/reviews/$id')).map;

  Future<Map<String, dynamic>> saveReview(Map<String, dynamic> data, {int? id}) async =>
      (id == null ? await _api.post('/tracking/reviews', data: data) : await _api.put('/tracking/reviews/$id', data: data)).map;

  Future<void> deleteReview(int id) => _api.delete('/tracking/reviews/$id');

  // ---------- Website pages (Ofsted Ready, outing pages) ----------
  Future<Map<String, dynamic>> webPage(String page) async => (await _api.get('/web-pages/$page')).map;

  // ---------- Settings ----------
  Future<Map<String, dynamic>> homeActions() async => (await _api.get('/settings/home-actions')).map;

  Future<Map<String, dynamic>> saveHomeActions(int roomId, List<String> enabled, {bool copyToAllRooms = false}) async =>
      (await _api.put('/settings/home-actions', data: {'room_id': roomId, 'enabled': enabled, 'copy_to_all_rooms': copyToAllRooms})).map;

  Future<Map<String, dynamic>> labels({int? roomId, String? action}) async =>
      (await _api.get('/settings/labels', query: {'room_id': roomId, 'action': action})).map;

  Future<Map<String, dynamic>> saveLabels(Map<String, dynamic> data) async => (await _api.put('/settings/labels', data: data)).map;

  Future<Map<String, dynamic>> printPack({int? roomId, required String date, required List<String> include}) async =>
      (await _api.get('/settings/print-pack', query: {'room_id': roomId, 'date': date, 'include[]': include})).map;

  /// Saves the print pack PDF to the app's documents folder and returns its path.
  Future<String> downloadPrintPack({int? roomId, required String date, required List<String> include}) async {
    final dir = await getApplicationDocumentsDirectory();
    return _api.download(
      '/settings/print-pack/pdf',
      '${dir.path}${Platform.pathSeparator}print-pack-$date.pdf',
      query: {'room_id': roomId, 'date': date, 'include[]': include},
    );
  }

  Future<Map<String, dynamic>> billing() async => (await _api.get('/settings/billing')).map;

  // ---------- Photo PDFs ----------
  Future<Map<String, dynamic>> photoPdfs() async => (await _api.get('/photo-pdfs')).map;

  Future<Map<String, dynamic>> addPhotoPdfDraft(String name, File image) async =>
      (await _api.multipart('/photo-pdfs/drafts', fields: {'photo_name': name}, files: {'photo_image': [image]})).map;

  Future<Map<String, dynamic>> deletePhotoPdfDraft(int id) async => (await _api.delete('/photo-pdfs/drafts/$id')).map;

  Future<Map<String, dynamic>> generatePhotoPdf() async => (await _api.post('/photo-pdfs/generate')).map;

  Future<Map<String, dynamic>> deletePhotoPdf(int id) async => (await _api.delete('/photo-pdfs/history/$id')).map;

  /// Saves a generated photo PDF to the app's documents folder and returns its path.
  Future<String> downloadPhotoPdf(int id, String fileName) async {
    final dir = await getApplicationDocumentsDirectory();
    return _api.download('/photo-pdfs/history/$id/download', '${dir.path}${Platform.pathSeparator}$fileName');
  }

  // ---------- Daily schedule sharing ----------
  Future<String> scheduleShareLink(String date) async => asString((await _api.post('/schedule/daily/share', data: {'date': date})).map['url'])!;

  // ---------- Staff records ----------
  Future<Map<String, dynamic>> staffRecords(String section, {int? roomId}) async =>
      (await _api.get('/staff-records/$section', query: {'room_id': roomId})).map;

  Future<Map<String, dynamic>> staffContract(int staffId) async => (await _api.get('/staff/$staffId/contract')).map;

  Future<Map<String, dynamic>> saveStaffContract(int staffId, Map<String, dynamic> data) async =>
      (await _api.put('/staff/$staffId/contract', data: data)).map;

  Future<Map<String, dynamic>> staffReferences(int staffId) async => (await _api.get('/staff/$staffId/references')).map;

  Future<Map<String, dynamic>> saveStaffReference(int staffId, int number, Map<String, dynamic> data) async =>
      asMap((await _api.put('/staff/$staffId/references/$number', data: data)).data);
}
