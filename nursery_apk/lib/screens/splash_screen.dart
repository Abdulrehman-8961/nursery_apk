import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/config/app_config.dart';
import '../providers/auth_provider.dart';

/// Shown while the saved token is checked (auto-login). Offers a retry when offline.
class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => context.read<AuthProvider>().restore());
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final scheme = Theme.of(context).colorScheme;
    final error = auth.startupError;

    return Scaffold(
      backgroundColor: scheme.primary,
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(32),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                CircleAvatar(
                  radius: 48,
                  backgroundColor: scheme.onPrimary,
                  child: Icon(Icons.child_friendly_rounded, size: 52, color: scheme.primary),
                ),
                const SizedBox(height: 20),
                Text(
                  AppConfig.appName,
                  style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: scheme.onPrimary, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 6),
                Text('Nursery management', style: TextStyle(color: scheme.onPrimary.withValues(alpha: 0.85))),
                const SizedBox(height: 40),
                if (error == null)
                  CircularProgressIndicator(color: scheme.onPrimary)
                else ...[
                  Text(
                    error.message,
                    textAlign: TextAlign.center,
                    style: TextStyle(color: scheme.onPrimary),
                  ),
                  const SizedBox(height: 16),
                  FilledButton.tonalIcon(
                    onPressed: () => context.read<AuthProvider>().restore(),
                    icon: const Icon(Icons.refresh),
                    label: const Text('Try again'),
                  ),
                  TextButton(
                    onPressed: () => context.read<AuthProvider>().forceLogout(),
                    child: Text('Sign in with another account', style: TextStyle(color: scheme.onPrimary)),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}
