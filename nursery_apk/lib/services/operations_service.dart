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
  Future<Map<String, dynamic>> lowStock() async =>
      (await _api.get('/stock/low-stock')).map;
  Future<void> reorderStock(List<int> ids) =>
      _api.post('/stock/low-stock/items/reorder', data: {'ordered_ids': ids});

  Future<Map<String, dynamic>> addStockItem(
    String item,
    String? quantity,
  ) async => (await _api.post(
    '/stock/low-stock/items',
    data: {'item': item, 'quantity': quantity},
  )).map;

  Future<Map<String, dynamic>> removeStockItem(int id) async =>
      (await _api.delete('/stock/low-stock/items/$id')).map;

  Future<Map<String, dynamic>> saveStockMessage(String message) async =>
      (await _api.put(
        '/stock/low-stock/message',
        data: {'message': message},
      )).map;

  Future<String> sendStockList() async =>
      (await _api.post('/stock/low-stock/send')).message;

  Future<String> resendStockList(int listId) async =>
      (await _api.post('/stock/low-stock/history/$listId/resend')).message;

  Future<List<Map<String, dynamic>>> catalog() async =>
      (await _api.get('/stock/catalog')).items;

  Future<void> saveCatalogItem(Map<String, dynamic> data, {int? id}) async {
    id == null
        ? await _api.post('/stock/catalog', data: data)
        : await _api.put('/stock/catalog/$id', data: data);
  }

  Future<void> deleteCatalogItem(int id) => _api.delete('/stock/catalog/$id');

  // ---------- Compliance forms (the website's own create / edit forms) ----------
  Future<Map<String, dynamic>> complianceForm(
    String resource, {
    int? id,
    String? endpoint,
  }) async => (await _api.get(
    endpoint == null ? '/compliance/$resource/form' : '$endpoint/form',
    query: {'id': id},
  )).map;

  /// Creates ([id] null, unless [singleton]) or updates a record. Files go as multipart.
  Future<Map<String, dynamic>> saveCompliance(
    String resource,
    Map<String, dynamic> data, {
    int? id,
    bool singleton = false,
    Map<String, List<File>> files = const {},
    String? endpoint,
  }) async {
    final isUpdate = id != null || singleton;
    final base = endpoint ?? '/compliance/$resource';
    final path = id == null ? base : '$base/$id';
    String fileKey(String key) {
      final multiple = key.endsWith('[]');
      final parts = (multiple ? key.substring(0, key.length - 2) : key).split(
        '.',
      );
      return parts.first +
          parts.skip(1).map((p) => '[$p]').join() +
          (multiple ? '[]' : '');
    }

    final uploads = {
      for (final entry in files.entries) fileKey(entry.key): entry.value,
    };
    final result = files.values.any((f) => f.isNotEmpty)
        ? await _api.multipart(
            path,
            fields: data,
            files: uploads,
            isUpdate: isUpdate,
          )
        : (isUpdate
              ? await _api.put(path, data: data)
              : await _api.post(path, data: data));
    return result.map;
  }

  Future<void> deleteCompliance(String resource, int id) =>
      _api.delete('/compliance/$resource/$id');

  Future<void> reviewPolicy(
    int id, {
    required String reviewedAt,
    required String nextReviewAt,
  }) => _api.post(
    '/compliance/policies/$id/review',
    data: {'reviewed_at': reviewedAt, 'next_review_at': nextReviewAt},
  );

  Future<List<Map<String, dynamic>>> policyHistory(int id) async =>
      (await _api.get('/compliance/policies/$id/history')).items;

  // ---------- Compliance lists ----------
  Future<Paginated<Map<String, dynamic>>> compliance(
    String resource, {
    int page = 1,
  }) async {
    final result = await _api.get(
      '/compliance/$resource',
      query: {'page': page, 'per_page': 25},
    );
    return Paginated.fromData(result.map, (m) => m);
  }

  // ---------- Finance (owner) ----------
  Future<Map<String, dynamic>> financeSummary() async =>
      asMap((await _api.get('/finance/summary')).data);
  Future<Map<String, dynamic>> invoice(int id) async =>
      (await _api.get('/finance/invoices/$id')).map;

  Future<Paginated<Map<String, dynamic>>> payments({int page = 1}) async {
    final result = await _api.get(
      '/finance/payments',
      query: {'page': page, 'per_page': 25},
    );
    return Paginated.fromData(result.map, (m) => m);
  }

  // ---------- Exports ----------
  Future<Map<String, dynamic>> report(
    String key,
    Map<String, dynamic> query,
  ) async => (await _api.get('/reports/$key', query: query)).map;
  Future<List<Map<String, dynamic>>> exports() async =>
      (await _api.get('/exports')).items;

  /// Downloads an export to the app's documents folder and returns the file path.
  Future<String> downloadExport(
    String key, {
    int? id,
    Map<String, dynamic>? query,
    String? fileName,
  }) async {
    final dir = await getApplicationDocumentsDirectory();
    final name = (fileName ?? (key.contains('.') ? key : '$key.pdf'))
        .replaceAll(RegExp(r'[^\w.\- ]'), '_');
    final path =
        '${dir.path}${Platform.pathSeparator}${id != null ? '$id-' : ''}$name';
    return _api.download(
      id == null ? '/exports/$key' : '/exports/$key/$id',
      path,
      query: query,
    );
  }
}
