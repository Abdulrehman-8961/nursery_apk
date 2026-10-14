import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../providers/auth_provider.dart';
import '../../services/auth_service.dart';
import '../../widgets/feedback.dart';

/// Shown when the account can't use the app right now: unverified email,
/// disabled nursery, or an owner whose subscription needs paying on the website.
class BlockedScreen extends StatelessWidget {
  const BlockedScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final code = auth.blockedCode;
    final scheme = Theme.of(context).colorScheme;

    final (IconData icon, String title, String body) = switch (code) {
      'email_unverified' => (
        Icons.mark_email_unread_outlined,
        'Verify your email',
        'We sent a verification link to ${auth.user?.email ?? 'your email'}. Open it, then tap "I have verified".',
      ),
      'subscription_required' || 'subscription_locked' => (
        Icons.credit_card_off_outlined,
        'Subscription needed',
        '${auth.blockedMessage ?? ''}\n\nPlease sign in to the NurseryFlow website to update billing.',
      ),
      'nursery_disabled' => (Icons.block, 'Nursery paused', auth.blockedMessage ?? 'This nursery is temporarily disabled.'),
      _ => (Icons.lock_outline, 'Access not available', auth.blockedMessage ?? 'Your account cannot use the app.'),
    };

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(28),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                CircleAvatar(
                  radius: 40,
                  backgroundColor: scheme.primaryContainer,
                  child: Icon(icon, size: 40, color: scheme.primary),
                ),
                const SizedBox(height: 20),
                Text(title, style: Theme.of(context).textTheme.headlineSmall, textAlign: TextAlign.center),
                const SizedBox(height: 12),
                Text(body, textAlign: TextAlign.center),
                const SizedBox(height: 28),
                FilledButton.icon(
                  icon: const Icon(Icons.refresh),
                  label: Text(code == 'email_unverified' ? 'I have verified' : 'Check again'),
                  onPressed: () async {
                    try {
                      await auth.refresh();
                      if (context.mounted && auth.status == AuthStatus.blocked && code == 'email_unverified') {
                        showMessage(context, 'Your email is not verified yet.');
                      }
                    } on ApiException catch (e) {
                      if (context.mounted) showError(context, e);
                    }
                  },
                ),
                if (code == 'email_unverified') ...[
                  const SizedBox(height: 8),
                  OutlinedButton.icon(
                    icon: const Icon(Icons.send_outlined),
                    label: const Text('Resend email'),
                    onPressed: () async {
                      final service = context.read<AuthService>();
                      final message = await runWithProgress(context, service.resendVerification);
                      if (message != null && context.mounted) showMessage(context, message);
                    },
                  ),
                ],
                const SizedBox(height: 8),
                TextButton(onPressed: auth.logout, child: const Text('Sign out')),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
