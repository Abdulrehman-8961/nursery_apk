import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Keeps the API bearer token in the Android Keystore-backed secure storage.
/// When "Stay signed in" is off the token lives in memory only, so the next app
/// start shows the login screen again.
class TokenStorage {
  TokenStorage({FlutterSecureStorage? storage}) : _storage = storage ?? const FlutterSecureStorage();

  static const _tokenKey = 'auth_token';

  final FlutterSecureStorage _storage;
  String? _cached;

  Future<String?> read() async {
    _cached ??= await _storage.read(key: _tokenKey);
    return _cached;
  }

  Future<void> save(String token, {bool persist = true}) async {
    _cached = token;
    if (persist) {
      await _storage.write(key: _tokenKey, value: token);
    } else {
      await _storage.delete(key: _tokenKey);
    }
  }

  Future<void> clear() async {
    _cached = null;
    await _storage.delete(key: _tokenKey);
  }
}
