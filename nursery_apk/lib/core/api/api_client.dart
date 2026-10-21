import 'dart:io';

import 'package:dio/dio.dart';

import '../config/app_config.dart';
import '../storage/token_storage.dart';
import 'api_exception.dart';

/// A successful envelope: `{ success: true, message, data, errors: null }`.
class ApiResult {
  const ApiResult(this.data, this.message);

  final dynamic data;
  final String message;

  Map<String, dynamic> get map => data is Map
      ? Map<String, dynamic>.from(data as Map)
      : <String, dynamic>{};

  List<Map<String, dynamic>> get items => (map['items'] as List? ?? const [])
      .whereType<Map>()
      .map((e) => Map<String, dynamic>.from(e))
      .toList();
}

/// Thin wrapper around Dio that adds the bearer token, unwraps the
/// `{success, message, data, errors}` envelope and turns failures into [ApiException].
class ApiClient {
  ApiClient(this._tokens) {
    _dio = Dio(
      BaseOptions(
        baseUrl: AppConfig.apiBaseUrl,
        connectTimeout: AppConfig.connectTimeout,
        receiveTimeout: AppConfig.receiveTimeout,
        headers: {'Accept': 'application/json'},
        listFormat: ListFormat.multiCompatible,
      ),
    );

    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _tokens.read();
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
      ),
    );
  }

  final TokenStorage _tokens;
  late final Dio _dio;

  /// Called when the server rejects the token (401) so the app can return to login.
  void Function()? onUnauthorized;

  /// Called after every successful write so open screens can refresh (see DataSync).
  void Function(String path)? onMutation;

  Future<ApiResult> get(String path, {Map<String, dynamic>? query}) =>
      _send(() => _dio.get(path, queryParameters: _clean(query)));

  Future<ApiResult> post(String path, {Object? data}) =>
      _send(() => _dio.post(path, data: data), writePath: path);

  Future<ApiResult> put(String path, {Object? data}) =>
      _send(() => _dio.put(path, data: data), writePath: path);

  Future<ApiResult> patch(String path, {Object? data}) =>
      _send(() => _dio.patch(path, data: data), writePath: path);

  Future<ApiResult> delete(String path, {Object? data}) =>
      _send(() => _dio.delete(path, data: data), writePath: path);

  /// Multipart request. PHP cannot read multipart bodies on PUT, so updates are
  /// sent as POST with `_method=PUT` (Laravel method spoofing).
  Future<ApiResult> multipart(
    String path, {
    required Map<String, dynamic> fields,
    Map<String, List<File>> files = const {},
    bool isUpdate = false,
  }) async {
    final form = FormData(camelCaseContentDisposition: false);

    void addField(String key, dynamic value) {
      if (value == null ||
          (value is List && value.isEmpty) ||
          (value is Map && value.isEmpty)) {
        form.fields.add(MapEntry(key, ''));
        return;
      }
      if (value is List) {
        for (var index = 0; index < value.length; index++) {
          final v = value[index];
          if (v is Map) {
            v.forEach((k, inner) => addField('$key[$index][$k]', inner));
          } else {
            addField('$key[]', v);
          }
        }
      } else if (value is Map) {
        value.forEach((k, inner) => addField('$key[$k]', inner));
      } else if (value is bool) {
        form.fields.add(MapEntry(key, value ? '1' : '0'));
      } else {
        form.fields.add(MapEntry(key, value.toString()));
      }
    }

    fields.forEach(addField);
    if (isUpdate) form.fields.add(const MapEntry('_method', 'PUT'));

    // Keys ending in [] (e.g. images[]) carry several files; others a single file.
    for (final entry in files.entries) {
      for (final file in entry.value) {
        form.files.add(
          MapEntry(
            entry.key,
            await MultipartFile.fromFile(
              file.path,
              filename: file.uri.pathSegments.last,
            ),
          ),
        );
      }
    }

    return _send(() => _dio.post(path, data: form), writePath: path);
  }

  /// Downloads a file (exports, documents) with the bearer token to [savePath].
  Future<String> download(
    String path,
    String savePath, {
    Map<String, dynamic>? query,
  }) async {
    try {
      await _dio.download(path, savePath, queryParameters: _clean(query));
      return savePath;
    } on DioException catch (e) {
      throw _toException(e);
    }
  }

  Future<ApiResult> _send(
    Future<Response<dynamic>> Function() call, {
    String? writePath,
  }) async {
    try {
      final response = await call();
      final body = response.data;
      if (body is Map && body['success'] == false) {
        throw _fromBody(Map<String, dynamic>.from(body), response.statusCode);
      }
      // Login, logout and device-token calls don't change nursery data.
      if (writePath != null &&
          !writePath.startsWith('/auth/') &&
          !writePath.startsWith('/devices')) {
        onMutation?.call(writePath);
      }
      if (body is Map) {
        return ApiResult(body['data'], (body['message'] ?? '').toString());
      }
      return ApiResult(body, '');
    } on DioException catch (e) {
      throw _toException(e);
    }
  }

  ApiException _toException(DioException e) {
    final status = e.response?.statusCode;
    final body = e.response?.data;

    if (status == 401) onUnauthorized?.call();

    if (body is Map) {
      return _fromBody(Map<String, dynamic>.from(body), status);
    }

    return switch (e.type) {
      DioExceptionType.connectionTimeout ||
      DioExceptionType.receiveTimeout ||
      DioExceptionType.sendTimeout => ApiException(
        'The server took too long to respond. Please try again.',
      ),
      DioExceptionType.connectionError => ApiException(
        'Cannot reach the server. Check your internet connection.',
      ),
      _ => ApiException(
        status != null
            ? 'Request failed ($status).'
            : 'Something went wrong. Please try again.',
        statusCode: status,
      ),
    };
  }

  ApiException _fromBody(Map<String, dynamic> body, int? status) {
    final errors = <String, List<String>>{};
    final rawErrors = body['errors'];
    if (rawErrors is Map) {
      rawErrors.forEach((key, value) {
        errors[key.toString()] = value is List
            ? value.map((v) => v.toString()).toList()
            : [value.toString()];
      });
    }
    final data = body['data'];
    return ApiException(
      (body['message'] ?? 'Something went wrong.').toString(),
      statusCode: status,
      code: data is Map ? data['code']?.toString() : null,
      errors: errors,
    );
  }

  Map<String, dynamic>? _clean(Map<String, dynamic>? query) {
    if (query == null) return null;
    return Map.of(query)
      ..removeWhere((_, v) => v == null || (v is String && v.isEmpty));
  }
}
