import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/theme/app_theme.dart';
import '../../providers/auth_provider.dart';
import '../../providers/lookup_provider.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import 'profile_screen.dart';
import '../staff/staff_list_screen.dart';

/// Bottom sheet opened from the avatar / Profile tab: who is signed in, Home and Logout.
Future<void> showProfileSheet(BuildContext context, {VoidCallback? onHome}) {
  return showModalBottomSheet<void>(
    context: context,
    builder: (sheetContext) {
      final auth = sheetContext.watch<AuthProvider>();
      final user = auth.user;
      return SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 18, 12, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  const Expanded(
                    child: Text(
                      'Profile',
                      style: TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(sheetContext),
                    icon: const Icon(Icons.close),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const ToneIcon(Icons.person, tone: Tone.teal),
                title: Text(
                  user?.name ?? '',
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
                subtitle: Text(user?.email ?? ''),
                trailing: IconButton(
                  tooltip: 'Edit profile',
                  icon: const Icon(
                    Icons.edit_outlined,
                    color: AppColors.primary,
                  ),
                  onPressed: () {
                    Navigator.pop(sheetContext);
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => const ProfileScreen(),
                      ),
                    );
                  },
                ),
              ),
              const Divider(),
              if (user?.role == 'staff')
                ListTile(
                  leading: const Icon(Icons.switch_account_outlined),
                  title: const Text('Switch staff account'),
                  onTap: () {
                    Navigator.pop(sheetContext);
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) =>
                            const StaffListScreen(switchAccount: true),
                      ),
                    );
                  },
                ),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const ToneIcon(Icons.home, tone: Tone.teal),
                title: Text(
                  user?.role ?? '',
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
                subtitle: Text(
                  '${auth.nursery?.name ?? 'Dashboard'} · Dashboard and nursery overview',
                ),
              ),
              const SizedBox(height: 12),
              Padding(
                padding: const EdgeInsets.only(right: 8),
                child: Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () {
                          Navigator.pop(sheetContext);
                          onHome?.call();
                        },
                        icon: const Icon(Icons.home, size: 18),
                        label: const Text('Home'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: () {
                          Navigator.pop(sheetContext);
                          confirmLogout(context);
                        },
                        icon: const Icon(Icons.logout, size: 18),
                        label: const Text('Logout'),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      );
    },
  );
}

Future<void> confirmLogout(BuildContext context) async {
  final ok = await confirm(
    context,
    title: 'Log out?',
    message: 'You will need to sign in again.',
    confirmLabel: 'Logout',
    destructive: false,
  );
  if (!ok || !context.mounted) return;
  context.read<LookupProvider>().clear();
  await context.read<AuthProvider>().logout();
}
