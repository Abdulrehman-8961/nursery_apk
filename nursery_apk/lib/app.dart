import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'core/config/app_config.dart';
import 'core/theme/app_theme.dart';
import 'providers/auth_provider.dart';
import 'screens/auth/blocked_screen.dart';
import 'screens/auth/login_screen.dart';
import 'screens/home/home_shell.dart';
import 'screens/splash_screen.dart';

final GlobalKey<NavigatorState> rootNavigatorKey = GlobalKey<NavigatorState>();

class NurseryApp extends StatelessWidget {
  const NurseryApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: AppConfig.appName,
      navigatorKey: rootNavigatorKey,
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      home: const _AuthGate(),
    );
  }
}

/// Chooses the root screen from the session state. When the state changes
/// (login, logout, token expired, account blocked) any pushed screens are closed.
class _AuthGate extends StatefulWidget {
  const _AuthGate();

  @override
  State<_AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<_AuthGate> {
  AuthStatus? _last;
  int? _lastUser;

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final status = auth.status;
    if (_last != null && (_last != status || _lastUser != auth.user?.id)) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        rootNavigatorKey.currentState?.popUntil((route) => route.isFirst);
      });
    }
    _last = status;
    _lastUser = auth.user?.id;

    return AnimatedSwitcher(
      duration: const Duration(milliseconds: 250),
      child: switch (status) {
        AuthStatus.unknown => const SplashScreen(key: ValueKey('splash')),
        AuthStatus.unauthenticated => const LoginScreen(key: ValueKey('login')),
        AuthStatus.blocked => const BlockedScreen(key: ValueKey('blocked')),
        AuthStatus.authenticated => HomeShell(
          key: ValueKey('home-${auth.user?.id}'),
        ),
      },
    );
  }
}
