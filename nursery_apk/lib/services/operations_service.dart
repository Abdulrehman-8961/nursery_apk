import 'dart:io';

import 'package:path_provider/path_provider.dart';

import '../core/api/api_client.dart';
import '../core/api/paginated.dart';
import '../core/utils/json.dart';

/// Low stock, compliance records, finance and exports.
class OperationsService {
  OperationsService(this._api);

  final ApiClient _api;

  // ---------- Low stock ----------
  Future<Map<String, dynamic>> lowStock() async => (await _api.get('/stock/low-stock')).map;

  Future<Map<String, dynamic>> addStockItem(String item, String? quantity) async =>
      (await _api.post('/stock/low-stock/items', data: {'item': item, 'quantity': quantity})).map;

  Future<Map<String, dynamic>> removeStockItem(int id) async => (await _api.delete('/stock/low-stock/items/$id')).map;

  Future<Map<String, dynamic>> saveStockMessage(String message) async =>
      (await _api.put('/stock/low-stock/message', data: {'message': message})).map;

  Future<String> sendStockList() async => (await _api.post('/stock/low-stock/send')).message;

  Future<String> resendStockList(int listId) async => (await _api.post('/stock/low-stock/history/$listId/resend')).message;

  Future<List<Map<String, dynamic>>> catalog() async => (await _api.get('/stock/catalog')).items;

  Future<void> saveCatalogItem(Map<String, dynamic> data, {int? id}) async {
    id == null ? await _api.post('/stock/catalog', data: data) : await _api.put('/stock/catalog/$id', data: data);
  }

  Future<void> deleteCatalogItem(int id) => _api.delete('/stock/catalog/$id');

  // ---------- Compliance (read-only) ----------
  Future<Paginated<Map<String, dynamic>>> compliance(String resource, {int page = 1}) async {
    final result = await _api.get('/compliance/$resource', query: {'page': page, 'per_page': 25});
    return Paginated.fromData(result.map, (m) => m);
  }

  // ---------- Finance (owner) ----------
  Future<Map<String, dynamic>> financeSummary() async => asMap((await _api.get('/finance/summary')).data);

  Future<Paginated<Map<String, dynamic>>> payments({int page = 1}) async {
    final result = await _api.get('/finance/payments', query: {'page': page, 'per_page': 25});
    return Paginated.fromData(result.map, (m) => m);
  }

  // ---------- Exports ----------
  Future<List<Map<String, dynamic>>> exports() async => (await _api.get('/exports')).items;

  /// Downloads an export to the app's documents folder and returns the file path.
  Future<String> downloadExport(String key, {int? id, Map<String, dynamic>? query}) async {
    final dir = await getApplicationDocumentsDirectory();
    final name = key.contains('.') ? key : '$key.pdf';
    final path = '${dir.path}${Platform.pathSeparator}${id != null ? '$id-' : ''}$name';
    return _api.download(id == null ? '/exports/$key' : '/exports/$key/$id', path, query: query);
  }
}
