import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../models/log_module.dart';
import '../../providers/lookup_provider.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';
import 'log_list_screen.dart';

/// "Children Logs": every daily-log module grouped by category.
class LogModulesScreen extends StatefulWidget {
  const LogModulesScreen({super.key});

  @override
  State<LogModulesScreen> createState() => _LogModulesScreenState();
}

class _LogModulesScreenState extends State<LogModulesScreen> {
  List<LogModule>? _modules;
  ApiException? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final modules = await context.read<LookupProvider>().modules(refresh: true);
      if (mounted) setState(() => _modules = modules);
    } on ApiException catch (e) {
      if (!mounted) return;
      reportBlocked(context, e);
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final groups = <String, List<LogModule>>{};
    for (final m in _modules ?? const <LogModule>[]) {
      groups.putIfAbsent(m.group, () => []).add(m);
    }
    return RefPage(
      title: 'Children Logs',
      headerTitle: 'Daily Logs',
      headerSubtitle: 'Daily care and learning records',
      loading: _loading,
      onRefresh: _load,
      children: [
        if (_error != null && _modules == null)
          SizedBox(
            height: 360,
            child: ErrorView(error: _error!, onRetry: _load),
          ),
        for (final entry in groups.entries) ...[
          SectionTitle(entry.key, caption: '${entry.value.length} modules'),
          GridView.count(
            crossAxisCount: 3,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 8,
            crossAxisSpacing: 8,
            childAspectRatio: 1.2,
            children: entry.value.map((m) => _ModuleTile(module: m)).toList(),
          ),
        ],
      ],
    );
  }
}

class _ModuleTile extends StatelessWidget {
  const _ModuleTile({required this.module});

  final LogModule module;

  @override
  Widget build(BuildContext context) {
    final tone = Tone.forModule(module.key);
    return Material(
      color: tone.bg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: tone.fg.withValues(alpha: 0.12)),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => LogListScreen(module: module))),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(module.icon, color: tone.fg, size: 24),
            const SizedBox(height: 6),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 4),
              child: Text(
                module.label,
                textAlign: TextAlign.center,
                maxLines: 2,
                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
