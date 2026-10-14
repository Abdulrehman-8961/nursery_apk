import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../navigation/app_navigator.dart';
import '../../services/nursery_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';

/// Website page summary (GET /pages/{page}): live stats for the nursery and links
/// to the related app screens.
class InfoPageScreen extends StatefulWidget {
  const InfoPageScreen({super.key, required this.page, this.label});

  final String page;
  final String? label;

  @override
  State<InfoPageScreen> createState() => _InfoPageScreenState();
}

class _InfoPageScreenState extends State<InfoPageScreen> with LiveRefresh<InfoPageScreen> {
  Map<String, dynamic>? _data;
  ApiException? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  Future<void> liveReload() => _load(silent: true);

  Future<void> _load({bool silent = false}) async {
    markLoading();
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final data = await context.read<NurseryService>().page(widget.page, label: widget.label);
      if (mounted) setState(() => _data = data);
    } on ApiException catch (e) {
      if (!mounted) return;
      if (silent && _data != null) return;
      reportBlocked(context, e);
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final d = _data ?? const <String, dynamic>{};
    final title = asString(d['title']) ?? widget.label ?? 'Details';
    final stats = asMapList(d['stats']);
    final items = asMapList(d['items']);
    final actions = asMapList(d['actions']);

    return RefPage(
      title: title,
      headerTitle: title,
      headerSubtitle: asString(d['subtitle']),
      loading: _loading,
      onRefresh: _load,
      children: [
        if (_error != null && _data == null)
          SizedBox(
            height: 360,
            child: ErrorView(error: _error!, onRetry: _load),
          ),
        if (stats.isNotEmpty) ...[
          const SizedBox(height: 4),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 2.1,
            children: [for (var i = 0; i < stats.length; i++) _StatCard(stat: stats[i], tone: _tones[i % _tones.length])],
          ),
        ],
        if (items.isNotEmpty) ...[
          SectionTitle(asString(d['items_title']) ?? 'Details'),
          AppCard(
            padding: EdgeInsets.zero,
            child: Column(
              children: [
                for (var i = 0; i < items.length; i++) ...[if (i > 0) const Divider(indent: 64), _LinkTile(item: items[i])],
              ],
            ),
          ),
        ],
        if (actions.isNotEmpty) ...[
          SectionTitle(asString(d['actions_title']) ?? 'Related pages'),
          AppCard(
            padding: EdgeInsets.zero,
            child: Column(
              children: [
                for (var i = 0; i < actions.length; i++) ...[if (i > 0) const Divider(indent: 64), _LinkTile(item: actions[i])],
              ],
            ),
          ),
        ],
        if (!_loading && _error == null && stats.isEmpty && items.isEmpty) ...[
          const SizedBox(height: 12),
          const InlineEmpty('No details found for this page.'),
        ],
      ],
    );
  }

  static const _tones = [Tone.green, Tone.blue, Tone.amber, Tone.purple];
}

class _StatCard extends StatelessWidget {
  const _StatCard({required this.stat, required this.tone});

  final Map<String, dynamic> stat;
  final Tone tone;

  @override
  Widget build(BuildContext context) => AppCard(
    padding: const EdgeInsets.all(12),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Text(
          '${stat['value'] ?? '-'}',
          style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: tone.fg),
        ),
        Text(asString(stat['label']) ?? '', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
        if (asString(stat['hint']) != null)
          Text(
            asString(stat['hint'])!,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontSize: 11, color: AppColors.muted),
          ),
      ],
    ),
  );
}

class _LinkTile extends StatelessWidget {
  const _LinkTile({required this.item});

  final Map<String, dynamic> item;

  @override
  Widget build(BuildContext context) {
    final targetType = asString(item['target_type']);
    final target = asString(item['target']);
    final title = asString(item['title']) ?? asString(item['label']) ?? '';
    final linked = targetType != null && target != null;
    return ListTile(
      leading: ToneIcon(_iconFor(asString(item['icon'])), size: 36),
      title: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
      subtitle: Text(asString(item['subtitle']) ?? asString(item['description']) ?? ''),
      trailing: linked ? const Icon(Icons.chevron_right) : null,
      onTap: linked ? () => AppNavigator.openLink(context, targetType, target, title: title) : null,
    );
  }

  static IconData _iconFor(String? key) => switch (key) {
    'attendance' => Icons.how_to_reg_outlined,
    'children' => Icons.child_care_outlined,
    'staff' => Icons.badge_outlined,
    'observations' => Icons.visibility_outlined,
    'photo' => Icons.photo_outlined,
    'documents' => Icons.description_outlined,
    'health' || 'medical-events' || 'medicine' || 'vaccine' => Icons.medical_services_outlined,
    'risk-assessment' || 'health-safety' || 'compliance' => Icons.fact_check_outlined,
    'incident-report' => Icons.report_problem_outlined,
    'finance' => Icons.payments_outlined,
    'stock' => Icons.inventory_2_outlined,
    'message' => Icons.chat_bubble_outline,
    'sleep' => Icons.bedtime_outlined,
    'rooms' => Icons.meeting_room_outlined,
    'settings' => Icons.settings_outlined,
    'lesson-plans' || 'curriculum' => Icons.school_outlined,
    'tracking' => Icons.trending_up,
    'outings' => Icons.directions_walk,
    'ofsted-ready' => Icons.star_outline,
    'bottle' || 'solid' || 'cup' || 'nursing' || 'meals-intake' => Icons.restaurant_outlined,
    'reports' => Icons.bar_chart,
    _ => Icons.info_outline,
  };
}
