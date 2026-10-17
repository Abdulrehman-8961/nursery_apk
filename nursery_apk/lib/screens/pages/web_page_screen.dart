import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../navigation/app_navigator.dart';
import '../../navigation/menu_catalog.dart';
import '../../services/operations_service.dart';
import '../../services/records_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';
import '../children/child_detail_screen.dart';
import '../compliance/compliance_screen.dart';
import '../compliance/web_form_screen.dart';

/// A read-only website page (Ofsted Ready pages, outing register / cards / checklist /
/// risk assessments) from GET /web-pages/{page}: the website's stats and evidence rows,
/// each opening the matching app screen.
class WebPageScreen extends StatefulWidget {
  const WebPageScreen({super.key, required this.page, this.title});

  final String page;
  final String? title;

  @override
  State<WebPageScreen> createState() => _WebPageScreenState();
}

class _WebPageScreenState extends State<WebPageScreen> with LiveRefresh<WebPageScreen> {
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
    if (!silent) setState(() => _loading = true);
    try {
      final data = await context.read<RecordsService>().webPage(widget.page);
      if (mounted) {
        setState(() {
          _data = data;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (!mounted || (silent && _data != null)) return;
      reportBlocked(context, e);
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  /// Opens an app link from the API: {type, target, id?, create?}.
  Future<void> _open(Map<String, dynamic> link, {String? title}) async {
    final type = asString(link['type']);
    final target = asString(link['target']);
    final id = asInt(link['id']);
    if (type == null || target == null) return;
    switch (type) {
      case 'page':
        await AppNavigator.push(context, WebPageScreen(page: target, title: title));
      case 'child' when id != null:
        await AppNavigator.push(context, ChildDetailScreen(childId: id));
      case 'compliance' when id != null || asBool(link['create']):
        await AppNavigator.push(context, WebFormScreen(resource: target, id: id));
      case 'compliance':
        await AppNavigator.push(context, ComplianceListScreen(resource: target, title: title ?? target, icon: Icons.verified_user_outlined));
      case 'child_records':
        await AppNavigator.open(context, TargetType.childRecords, target, title: title);
      case 'report':
        await AppNavigator.open(context, TargetType.report, target, title: title);
      case 'logs':
        await AppNavigator.open(context, TargetType.logs, target, title: title);
      default:
        await AppNavigator.open(context, TargetType.native, target, title: title);
    }
    if (mounted) _load(silent: true);
  }

  Future<void> _pdf(Map<String, dynamic> pdf) async {
    final ops = context.read<OperationsService>();
    final path = await runWithProgress(context, () => ops.downloadExport(asString(pdf['key'])!, id: asInt(pdf['id'])));
    if (path != null) await OpenFilex.open(path);
  }

  static Tone _tone(String? tone) => switch (tone) {
    'green' => Tone.green,
    'red' => Tone.red,
    'amber' => Tone.amber,
    'blue' => Tone.blue,
    _ => Tone.slate,
  };

  @override
  Widget build(BuildContext context) {
    final data = _data;
    final title = asString(data?['title']) ?? widget.title ?? 'Page';
    final rows = asMapList(data?['rows']);
    return RefPage(
      title: title,
      headerTitle: title,
      headerSubtitle: asString(data?['subtitle']),
      loading: _loading,
      onRefresh: _load,
      children: [
        if (_error != null && data == null) SizedBox(height: 360, child: ErrorView(error: _error!, onRetry: _load)),
        if (data != null) ...[
          if (asMapList(data['stats']).isNotEmpty)
            GridView.count(
              crossAxisCount: 2,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              mainAxisSpacing: 8,
              crossAxisSpacing: 8,
              childAspectRatio: 2.3,
              children: [
                for (final s in asMapList(data['stats']))
                  AppCard(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(asString(s['value']) ?? '', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
                        Text(asString(s['label']) ?? '', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                        if (asString(s['hint']) != null)
                          Text(asString(s['hint'])!, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: AppColors.muted, fontSize: 11)),
                      ],
                    ),
                  ),
              ],
            ),
          if (asMapList(data['actions']).isNotEmpty) ...[
            const SizedBox(height: 10),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final a in asMapList(data['actions']))
                  ActionChip(
                    avatar: const Icon(Icons.arrow_forward, size: 16),
                    label: Text(asString(a['label']) ?? ''),
                    onPressed: () => _open(asMap(a['link']), title: asString(a['label'])),
                  ),
              ],
            ),
          ],
          SectionTitle(asString(data['table_title']) ?? 'Details', caption: asString(data['table_subtitle'])),
          if (rows.isEmpty) const InlineEmpty('Nothing to show yet.'),
          for (final row in rows)
            AppCard(
              margin: const EdgeInsets.only(bottom: 10),
              onTap: asMap(row['link']).isEmpty ? null : () => _open(asMap(row['link']), title: asString(row['item'])),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(child: Text(asString(row['item']) ?? '', style: const TextStyle(fontWeight: FontWeight.w800))),
                      if (asString(row['status']) != null) ...[
                        const SizedBox(width: 8),
                        Flexible(child: StatusPill(asString(row['status'])!, tone: _tone(asString(row['tone'])))),
                      ],
                    ],
                  ),
                  if (asString(row['detail']) != null && asString(row['detail'])!.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 4),
                      child: Text(asString(row['detail'])!, style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
                    ),
                  if (asMap(row['pdf']).isNotEmpty || asMap(row['link']).isNotEmpty)
                    Align(
                      alignment: Alignment.centerRight,
                      child: Wrap(
                        spacing: 4,
                        children: [
                          if (asMap(row['pdf']).isNotEmpty)
                            TextButton.icon(
                              onPressed: () => _pdf(asMap(row['pdf'])),
                              icon: const Icon(Icons.picture_as_pdf_outlined, size: 18),
                              label: Text(asString(asMap(row['pdf'])['label']) ?? 'PDF'),
                            ),
                          if (asMap(row['link']).isNotEmpty)
                            TextButton.icon(
                              onPressed: () => _open(asMap(row['link']), title: asString(row['item'])),
                              icon: const Icon(Icons.arrow_forward, size: 18),
                              label: Text(asString(row['action']) ?? 'Open'),
                            ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
        ],
      ],
    );
  }
}
