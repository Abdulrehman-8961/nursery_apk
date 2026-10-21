import 'dart:io';

import '../core/api/api_client.dart';
import '../core/config/app_config.dart';
import '../core/storage/token_storage.dart';
import '../core/utils/json.dart';
import '../models/user.dart';

class SessionData {
  const SessionData({
    required this.user,
    this.nursery,
    required this.permissions,
  });

  final AppUser user;
  final Nursery? nursery;
  final Permissions permissions;

  factory SessionData.fromJson(Map<String, dynamic> json) => SessionData(
    user: AppUser.fromJson(asMap(json['user'])),
    nursery: json['nursery'] is Map
        ? Nursery.fromJson(asMap(json['nursery']))
        : null,
    permissions: Permissions(asMap(json['permissions'])),
  );
}

class AuthService {
  AuthService(this._api, this._tokens);

  final ApiClient _api;
  final TokenStorage _tokens;

  Future<bool> hasToken() async => (await _tokens.read())?.isNotEmpty ?? false;

  Future<SessionData> login(
    String email,
    String password, {
    bool remember = true,
  }) async {
    final result = await _api.post(
      '/auth/login',
      data: {
        'email': email.trim(),
        'password': password,
        'device_name': AppConfig.deviceName,
      },
    );
    await _tokens.save(result.map['token'] as String, persist: remember);
    return SessionData.fromJson(result.map);
  }

  Future<SessionData> register(Map<String, dynamic> data) async {
    final result = await _api.post(
      '/auth/register',
      data: {...data, 'device_name': AppConfig.deviceName},
    );
    await _tokens.save(result.map['token'] as String);
    return SessionData.fromJson(result.map);
  }

  Future<String> forgotPassword(String email) async => (await _api.post(
    '/auth/forgot-password',
    data: {'email': email.trim()},
  )).message;

  Future<SessionData> me() async =>
      SessionData.fromJson((await _api.get('/auth/me')).map);
  Future<SessionData> switchStaff(int id, String password) async {
    final result = await _api.post(
      '/auth/switch-staff/$id',
      data: {'password': password},
    );
    await _tokens.save(result.map['token'] as String);
    return SessionData.fromJson(result.map);
  }

  Future<String> resendVerification() async =>
      (await _api.post('/auth/email/resend')).message;

  Future<void> logout() async {
    try {
      await _api.post('/auth/logout');
    } finally {
      await _tokens.clear();
    }
  }

  Future<void> clearLocal() => _tokens.clear();

  Future<AppUser> updateProfile(
    Map<String, dynamic> fields, {
    File? photo,
  }) async {
    final result = photo == null
        ? await _api.put('/profile', data: fields)
        : await _api.multipart(
            '/profile',
            fields: fields,
            files: {
              'profile_image': [photo],
            },
            isUpdate: true,
          );
    return AppUser.fromJson(result.map);
  }
}
