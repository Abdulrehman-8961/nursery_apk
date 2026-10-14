import 'package:flutter/material.dart';

import '../core/api/api_exception.dart';

class LoadingView extends StatelessWidget {
  const LoadingView({super.key, this.message});

  final String? message;

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const CircularProgressIndicator(),
          if (message != null) ...[const SizedBox(height: 16), Text(message!, style: Theme.of(context).textTheme.bodyMedium)],
        ],
      ),
    ),
  );
}

class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, this.onRetry});

  final Object error;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final isNetwork = error is ApiException && (error as ApiException).isNetwork;
    return _Message(
      icon: isNetwork ? Icons.wifi_off_rounded : Icons.error_outline_rounded,
      color: Theme.of(context).colorScheme.error,
      title: isNetwork ? 'Connection problem' : 'Something went wrong',
      message: error.toString(),
      action: onRetry == null
          ? null
          : FilledButton.tonalIcon(onPressed: onRetry, icon: const Icon(Icons.refresh), label: const Text('Try again')),
    );
  }
}

class EmptyView extends StatelessWidget {
  const EmptyView({super.key, required this.message, this.icon = Icons.inbox_outlined, this.action});

  final String message;
  final IconData icon;
  final Widget? action;

  @override
  Widget build(BuildContext context) => _Message(icon: icon, color: Theme.of(context).colorScheme.primary, title: message, action: action);
}

class _Message extends StatelessWidget {
  const _Message({required this.icon, required this.color, required this.title, this.message, this.action});

  final IconData icon;
  final Color color;
  final String title;
  final String? message;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    final text = Theme.of(context).textTheme;
    // Scrollable so it also works inside RefreshIndicator.
    return LayoutBuilder(
      builder: (context, constraints) => SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: constraints.maxHeight),
          child: Center(
            child: Padding(
              padding: const EdgeInsets.all(32),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  CircleAvatar(
                    radius: 36,
                    backgroundColor: color.withValues(alpha: 0.12),
                    child: Icon(icon, size: 36, color: color),
                  ),
                  const SizedBox(height: 16),
                  Text(title, style: text.titleMedium, textAlign: TextAlign.center),
                  if (message != null) ...[const SizedBox(height: 8), Text(message!, style: text.bodyMedium, textAlign: TextAlign.center)],
                  if (action != null) ...[const SizedBox(height: 20), action!],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
