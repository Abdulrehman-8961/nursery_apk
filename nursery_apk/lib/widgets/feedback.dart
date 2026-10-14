import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api/api_exception.dart';
import '../providers/auth_provider.dart';

void showMessage(BuildContext context, String message) {
  if (message.isEmpty) return;
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}

/// Shows an API error. If the account itself is blocked (unverified email,
/// disabled nursery, unpaid subscription) the app switches to the blocked screen.
void showError(BuildContext context, Object error) {
  if (error is ApiException && reportBlocked(context, error)) return;
  final scheme = Theme.of(context).colorScheme;
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(
      SnackBar(
        backgroundColor: scheme.errorContainer,
        content: Text(error.toString(), style: TextStyle(color: scheme.onErrorContainer)),
      ),
    );
}

bool reportBlocked(BuildContext context, ApiException e) {
  if (!e.isAccessBlocked) return false;
  context.read<AuthProvider>().markBlocked(e);
  return true;
}

Future<bool> confirm(
  BuildContext context, {
  required String title,
  String? message,
  String confirmLabel = 'Delete',
  bool destructive = true,
}) async {
  final scheme = Theme.of(context).colorScheme;
  final result = await showDialog<bool>(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(title),
      content: message == null ? null : Text(message),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Cancel')),
        FilledButton(
          style: destructive ? FilledButton.styleFrom(backgroundColor: scheme.error, foregroundColor: scheme.onError) : null,
          onPressed: () => Navigator.pop(context, true),
          child: Text(confirmLabel),
        ),
      ],
    ),
  );
  return result ?? false;
}

/// Runs [action] showing a blocking progress dialog; returns the result or null on error.
Future<T?> runWithProgress<T>(BuildContext context, Future<T> Function() action, {String? success}) async {
  showDialog<void>(
    context: context,
    barrierDismissible: false,
    builder: (_) => const PopScope(canPop: false, child: Center(child: CircularProgressIndicator())),
  );
  try {
    final result = await action();
    if (context.mounted) {
      Navigator.of(context, rootNavigator: true).pop();
      if (success != null) showMessage(context, success);
    }
    return result;
  } catch (e) {
    if (context.mounted) {
      Navigator.of(context, rootNavigator: true).pop();
      showError(context, e);
    }
    return null;
  }
}

/// Red box listing why a save failed, shown inside forms and bottom sheets (a snackbar
/// would be hidden behind a sheet). Shows nothing when [error] is null.
class FormErrorBanner extends StatelessWidget {
  const FormErrorBanner({super.key, required this.error});

  final ApiException? error;

  @override
  Widget build(BuildContext context) {
    final e = error;
    if (e == null) return const SizedBox.shrink();
    final scheme = Theme.of(context).colorScheme;
    final details = e.errors.values.expand((v) => v).toSet().where((m) => m != e.message).toList();
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.fromLTRB(12, 10, 12, 10),
      decoration: BoxDecoration(
        color: scheme.errorContainer.withValues(alpha: 0.6),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: scheme.error.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.error_outline, color: scheme.error, size: 20),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  e.message,
                  style: TextStyle(color: scheme.onErrorContainer, fontWeight: FontWeight.w700),
                ),
                for (final d in details) Text('• $d', style: TextStyle(color: scheme.onErrorContainer, fontSize: 12.5)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
