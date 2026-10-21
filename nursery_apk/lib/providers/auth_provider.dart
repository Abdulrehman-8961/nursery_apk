import 'package:flutter/foundation.dart';

import '../core/api/api_exception.dart';
import '../models/user.dart';
import '../services/auth_service.dart';

enum AuthStatus { unknown, unauthenticated, authenticated, blocked }

/// Session state. On start it restores the saved token (auto-login) via /auth/me.
class AuthProvider extends ChangeNotifier {
  AuthProvider(this._auth);

  final AuthService _auth;

  AuthStatus status = AuthStatus.unknown;
  SessionData? session;

  /// Why access is blocked (email_unverified, nursery_disabled, subscription_required ...).
  String? blockedCode;
  String? blockedMessage;

  AppUser? get user => session?.user;
  Nursery? get nursery => session?.nursery;
  Permissions get permissions => session?.permissions ?? const Permissions({});
  bool get isOwner => user?.isOwner ?? false;

  /// Set when auto-login could not reach the server; the splash screen offers a retry.
  ApiException? startupError;

  Future<void> restore() async {
    startupError = null;
    if (!await _auth.hasToken()) {
      _set(AuthStatus.unauthenticated);
      return;
    }
    try {
      session = await _auth.me();
      _afterSession();
    } on ApiException catch (e) {
      if (e.isUnauthenticated) {
        await _auth.clearLocal();
        _set(AuthStatus.unauthenticated);
      } else {
        // Offline or server error: keep the saved token and let the user retry.
        startupError = e;
        _set(AuthStatus.unknown);
      }
    }
  }

  Future<void> login(
    String email,
    String password, {
    bool remember = true,
  }) async {
    session = await _auth.login(email, password, remember: remember);
    _afterSession();
  }

  Future<void> register(Map<String, dynamic> data) async {
    session = await _auth.register(data);
    _afterSession();
  }

  Future<void> refresh() async {
    session = await _auth.me();
    _afterSession();
  }

  Future<void> switchStaff(int id, String password) async {
    session = await _auth.switchStaff(id, password);
    _afterSession();
  }

  void updateUser(AppUser user) {
    if (session == null) return;
    session = SessionData(
      user: user,
      nursery: session!.nursery,
      permissions: session!.permissions,
    );
    notifyListeners();
  }

  /// Called by screens when an API call says the account is blocked.
  void markBlocked(ApiException e) {
    if (!e.isAccessBlocked) return;
    blockedCode = e.code;
    blockedMessage = e.message;
    _set(AuthStatus.blocked);
  }

  Future<void> logout() async {
    try {
      await _auth.logout();
    } catch (_) {
      await _auth.clearLocal();
    }
    forceLogout();
  }

  /// Token rejected by the server (401): drop to the login screen.
  void forceLogout() {
    _auth.clearLocal();
    session = null;
    blockedCode = null;
    blockedMessage = null;
    _set(AuthStatus.unauthenticated);
  }

  void _afterSession() {
    if (session!.user.emailVerified) {
      blockedCode = null;
      blockedMessage = null;
      _set(AuthStatus.authenticated);
    } else {
      blockedCode = 'email_unverified';
      blockedMessage = 'Please verify your email address before continuing.';
      _set(AuthStatus.blocked);
    }
  }

  void _set(AuthStatus value) {
    status = value;
    notifyListeners();
  }
}
