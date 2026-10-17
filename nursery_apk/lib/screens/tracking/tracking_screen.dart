import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../providers/lookup_provider.dart';
import '../../services/operations_service.dart';
import '../../services/records_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';
import '../logs/log_detail_screen.dart';
import 'review_form_screen.dart';

/// One of the website's Tracking pages: termly-tracking, termly-reminders, 27-month-check
/// or learning-evidence, from GET /tracking/{page}.
class TrackingScreen extends StatefulWidget {
  const TrackingScreen({super.key, required this.page});

  final String page;

  static const titles = {
    'termly-tracking': 'Termly Tracking',
    'termly-reminders': 'Termly Reminders',
    '27-month-check': '27 Month Check',
    'learning-evidence': 'Learning Evidence',
  };

  static const subtitles = {
    'termly-tracking': 'Evidence and termly progress reviews for each child.',
    'termly-reminders': 'Funding codes, booking periods and the 27 month check window.',
    '27-month-check': 'Parent-inclusive review for the 27 to 35 month window.',
    'learning-evidence': 'Recent observations, milestones and documents.',
  };

  @override
  State<TrackingScreen> createState() => _TrackingScreenState();
}

class _TrackingScreenState extends State<TrackingScreen> with LiveRefresh<TrackingScreen> {
  Map<String, dynamic>? _data;
  ApiException? _error;
  bool _loading = true;
  String _filter = 'all';

  String get _reviewType => widget.page == '27-month-check' ? '27_month' : 'termly';
  bool get _hasReviews => widget.page == 'termly-tracking' || widget.page == '27-month-check';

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
      final data = await context.read<RecordsService>().trackingPage(widget.page);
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

  Future<void> _openReview({required int childId, int? reviewId}) async {
    final saved = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => ReviewFormScreen(type: _reviewType, childId: childId, reviewId: reviewId)),
    );
    if (saved == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    final title = TrackingScreen.titles[widget.page] ?? 'Tracking';
    return RefPage(
      title: title,
      headerTitle: title,
      headerSubtitle: TrackingScreen.subtitles[widget.page],
      loading: _loading,
      onRefresh: _load,
      actions: [
        if (_hasReviews)
          IconButton(
            tooltip: 'Review history',
            icon: const Icon(Icons.history),
            onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ReviewHistoryScreen(type: _reviewType))),
          ),
      ],
      children: [
        if (_error != null && _data == null) SizedBox(height: 360, child: ErrorView(error: _error!, onRetry: _load)),
        if (_data != null) ...switch (widget.page) {
          'learning-evidence' => _evidence(),
          _ => _rows(),
        },
      ],
    );
  }

  Widget _stats(List<(String, String)> items) => Wrap(
    spacing: 8,
    runSpacing: 8,
    children: [
      for (final (label, value) in items)
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10), border: Border.all(color: AppColors.border)),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(value, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17)),
              Text(label, style: const TextStyle(color: AppColors.muted, fontSize: 11.5)),
            ],
          ),
        ),
    ],
  );

  List<Widget> _rows() {
    final stats = asMap(_data!['stats']);
    String s(String key) => '${asInt(stats[key]) ?? 0}';
    final statItems = switch (widget.page) {
      'termly-tracking' => [
        ('Children', s('children')),
        ('With evidence', s('with_evidence')),
        ('Needs evidence', s('needs_evidence')),
        ('Portfolio items', s('portfolio_items')),
        ('Completed reviews', s('completed_reviews')),
        ('Drafts', s('drafts')),
      ],
      'termly-reminders' => [
        ('Children', s('children')),
        ('Funding missing', s('funding_missing')),
        ('Reconfirm due', s('reconfirm_due')),
        ('27 month window', s('review_window')),
      ],
      _ => [('Children', s('children')), ('Review window', s('review_window')), ('Overdue', s('overdue')), ('DOB missing', s('dob_missing'))],
    };
    final rows = asMapList(_data!['rows']).where((r) {
      final needs = _needsAction(r);
      return _filter == 'all' || (_filter == 'action' ? needs : !needs);
    }).toList();

    return [
      _stats(statItems),
      const SizedBox(height: 12),
      Wrap(
        spacing: 8,
        children: [
          for (final (value, label) in const [('all', 'All'), ('action', 'Needs action'), ('done', 'Up to date')])
            ChoiceChip(
              label: Text(label),
              selected: _filter == value,
              showCheckmark: false,
              onSelected: (_) => setState(() => _filter = value),
            ),
        ],
      ),
      const SizedBox(height: 10),
      if (rows.isEmpty) const InlineEmpty('Nothing to show here.'),
      for (final row in rows) _rowCard(row),
    ];
  }

  bool _needsAction(Map<String, dynamic> r) => switch (widget.page) {
    'termly-tracking' => !asBool(r['is_complete']),
    _ => asBool(r['needs_review']),
  };

  Tone _tone(Map<String, dynamic> r) {
    final tone = asString(r['tone']);
    if (tone != null) {
      return switch (tone) {
        'green' => Tone.green,
        'red' => Tone.red,
        'amber' => Tone.amber,
        'blue' => Tone.blue,
        _ => Tone.slate,
      };
    }
    return _needsAction(r) ? Tone.amber : Tone.green;
  }

  Widget _rowCard(Map<String, dynamic> row) {
    final child = asMap(row['child']);
    final childId = asInt(child['id']);
    final latest = asMap(row['latest_review']);
    final latestId = asInt(latest['id']);
    final isDraft = asString(latest['status']) == 'draft';
    final completion = asMap(row['completion']);
    final lines = <String>[
      if (widget.page == 'termly-tracking') ...[
        'Observations: ${asInt(row['observations']) ?? 0} · Portfolio: ${asInt(row['portfolio']) ?? 0}',
        if (asString(row['term']) != null) 'Term: ${row['term']}',
      ],
      if (widget.page == '27-month-check') asInt(row['age_months']) == null ? 'Date of birth missing' : 'Age: ${row['age_months']} months',
      if (widget.page == 'termly-reminders') asString(row['detail']) ?? '',
    ];

    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              PersonAvatar(name: asString(child['name']) ?? '', radius: 20),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(asString(child['name']) ?? '', style: const TextStyle(fontWeight: FontWeight.w800)),
                    Text(asString(asMap(child['room'])['name']) ?? 'No room', style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                  ],
                ),
              ),
              Flexible(child: StatusPill(asString(row['status']) ?? '', tone: _tone(row))),
            ],
          ),
          const SizedBox(height: 6),
          for (final line in lines.where((l) => l.isNotEmpty)) Text(line, style: const TextStyle(fontSize: 12.5)),
          if (widget.page == 'termly-tracking') ...[
            const SizedBox(height: 6),
            ClipRRect(
              borderRadius: BorderRadius.circular(4),
              child: LinearProgressIndicator(
                value: (asInt(completion['percent']) ?? 0) / 100,
                minHeight: 6,
                backgroundColor: AppColors.border,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              'Assessment ${asInt(completion['completed']) ?? 0}/${asInt(completion['total']) ?? 16}',
              style: const TextStyle(color: AppColors.muted, fontSize: 11.5),
            ),
          ],
          if (_hasReviews && childId != null)
            Align(
              alignment: Alignment.centerRight,
              child: Wrap(
                spacing: 4,
                children: [
                  if (latestId != null && !isDraft)
                    TextButton.icon(
                      onPressed: () => _openReview(childId: childId, reviewId: latestId),
                      icon: const Icon(Icons.visibility_outlined, size: 18),
                      label: const Text('View review'),
                    ),
                  TextButton.icon(
                    onPressed: () => _openReview(childId: childId, reviewId: isDraft ? latestId : null),
                    icon: Icon(isDraft ? Icons.edit_outlined : Icons.add, size: 18),
                    label: Text(isDraft ? 'Continue draft' : 'New review'),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  List<Widget> _evidence() {
    final stats = asMap(_data!['stats']);
    return [
      _stats([
        ('Children', '${asInt(stats['children']) ?? 0}'),
        ('Observations', '${asInt(stats['observations']) ?? 0}'),
        ('Milestones', '${asInt(stats['milestones']) ?? 0}'),
        ('Documents', '${asInt(stats['documents']) ?? 0}'),
      ]),
      for (final (key, label, icon) in const [
        ('observations', 'Recent observations', Icons.visibility_outlined),
        ('milestones', 'Recent milestones', Icons.emoji_events_outlined),
        ('documents', 'Recent documents', Icons.description_outlined),
      ]) ...[
        SectionTitle(label, caption: '${asMapList(_data![key]).length} latest'),
        if (asMapList(_data![key]).isEmpty) const InlineEmpty('Nothing recorded yet.'),
        for (final item in asMapList(_data![key]))
          AppCard(
            margin: const EdgeInsets.only(bottom: 8),
            onTap: () => _openEvidence(item),
            child: Row(
              children: [
                ToneIcon(icon, tone: Tone.forModule(key), size: 34),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(asString(item['title']) ?? '', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700)),
                      Text(
                        [
                          asMapList(item['children']).map((c) => c['name']).join(', '),
                          if (asDate(item['recorded_at']) != null) DateFormat('d MMM yyyy').format(asDate(item['recorded_at'])!),
                          if (asBool(item['in_portfolio'])) 'Portfolio',
                        ].where((s) => s.isNotEmpty).join(' · '),
                        style: const TextStyle(color: AppColors.muted, fontSize: 12),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
      ],
    ];
  }

  Future<void> _openEvidence(Map<String, dynamic> item) async {
    final module = await context.read<LookupProvider>().module(asString(item['module']) ?? '');
    final id = asInt(item['id']);
    if (module == null || id == null || !mounted) return;
    await Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => LogDetailScreen(module: module, recordId: id)));
  }
}

/// All termly or 27 month reviews, newest first, with PDF download.
class ReviewHistoryScreen extends StatefulWidget {
  const ReviewHistoryScreen({super.key, required this.type});

  final String type;

  @override
  State<ReviewHistoryScreen> createState() => _ReviewHistoryScreenState();
}

class _ReviewHistoryScreenState extends State<ReviewHistoryScreen> {
  late Future<List<Map<String, dynamic>>> _future = _fetch();

  Future<List<Map<String, dynamic>>> _fetch() => context.read<RecordsService>().reviews(type: widget.type);

  void _reload() => setState(() => _future = _fetch());

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.type == '27_month' ? '27 month reviews' : 'Termly reviews')),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: _future,
        builder: (context, snap) {
          if (snap.hasError) return ErrorView(error: snap.error!, onRetry: _reload);
          if (!snap.hasData) return const LoadingView();
          final reviews = snap.data!;
          if (reviews.isEmpty) return const EmptyView(message: 'No reviews yet', icon: Icons.fact_check_outlined);
          return ListView.builder(
            padding: const EdgeInsets.all(12),
            itemCount: reviews.length,
            itemBuilder: (context, i) => _ReviewTile(review: reviews[i], type: widget.type, onChanged: _reload),
          );
        },
      ),
    );
  }
}

class _ReviewTile extends StatelessWidget {
  const _ReviewTile({required this.review, required this.type, required this.onChanged});

  final Map<String, dynamic> review;
  final String type;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) {
    final child = asMap(review['child']);
    final status = asString(review['status']) ?? 'draft';
    final date = asDate(review['review_date']);
    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      onTap: () async {
        final saved = await Navigator.of(context).push<bool>(
          MaterialPageRoute(builder: (_) => ReviewFormScreen(type: type, childId: asInt(child['id']), reviewId: asInt(review['id']))),
        );
        if (saved == true) onChanged();
      },
      child: Row(
        children: [
          const ToneIcon(Icons.fact_check_outlined, tone: Tone.pink, size: 38),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(asString(child['name']) ?? '', style: const TextStyle(fontWeight: FontWeight.w800)),
                Text(
                  [
                    if (asString(review['term']) != null) review['term'],
                    if (date != null) DateFormat('d MMM yyyy').format(date),
                    if (asString(asMap(review['reviewer'])['name']) != null) 'by ${asMap(review['reviewer'])['name']}',
                  ].join(' · '),
                  style: const TextStyle(color: AppColors.muted, fontSize: 12),
                ),
              ],
            ),
          ),
          StatusPill(asString(review['status_label']) ?? status, tone: status == 'draft' ? Tone.amber : Tone.green),
          IconButton(
            tooltip: 'Download PDF',
            icon: const Icon(Icons.picture_as_pdf_outlined),
            onPressed: () async {
              final ops = context.read<OperationsService>();
              final path = await runWithProgress(context, () => ops.downloadExport('progress-review.pdf', id: asInt(review['id'])));
              if (path != null) await OpenFilex.open(path);
            },
          ),
        ],
      ),
    );
  }
}
