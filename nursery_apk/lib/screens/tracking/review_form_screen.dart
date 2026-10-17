import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/child.dart';
import '../../providers/lookup_provider.dart';
import '../../services/records_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';

/// The website's progress review form: a termly assessment (8 areas, Beginning /
/// Developing / Secure) or a 27 month check (6 sections with parent voice). Drafts can be
/// saved at any time; Completed / Shared needs everything filled in, as on the website.
/// Pops `true` when something was saved or deleted.
class ReviewFormScreen extends StatefulWidget {
  const ReviewFormScreen({super.key, required this.type, this.childId, this.reviewId});

  /// `termly` or `27_month`.
  final String type;
  final int? childId;
  final int? reviewId;

  @override
  State<ReviewFormScreen> createState() => _ReviewFormScreenState();
}

class _ReviewFormScreenState extends State<ReviewFormScreen> {
  Map<String, dynamic>? _form;
  List<ChildSummary> _children = [];
  Object? _loadError;
  bool _saving = false;
  ApiException? _error;

  late String _type = widget.type;
  int? _childId;
  int? _keyPersonId;
  String _status = 'draft';
  String? _reviewDate = Fmt.apiDate(DateTime.now());
  String? _nextReviewDue;
  String? _providedOn;
  final Map<String, String?> _assessment = {};
  final Map<String, TextEditingController> _text = {};

  TextEditingController _c(String key) => _text.putIfAbsent(key, TextEditingController.new);

  bool get _isTermly => _type == 'termly';

  @override
  void initState() {
    super.initState();
    _childId = widget.childId;
    _load();
  }

  @override
  void dispose() {
    for (final c in _text.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loadError = null);
    try {
      final service = context.read<RecordsService>();
      final results = await Future.wait([
        service.reviewForm(),
        context.read<LookupProvider>().children(),
        if (widget.reviewId != null) service.review(widget.reviewId!),
      ]);
      if (!mounted) return;
      final form = results[0] as Map<String, dynamic>;
      _c('term').text = asString(form['default_term']) ?? '';
      if (results.length > 2) _fill(results[2] as Map<String, dynamic>);
      setState(() {
        _form = form;
        _children = results[1] as List<ChildSummary>;
      });
    } catch (e) {
      if (mounted) setState(() => _loadError = e);
    }
  }

  void _fill(Map<String, dynamic> r) {
    _type = asString(r['review_type']) ?? _type;
    _childId = asInt(asMap(r['child'])['id']) ?? _childId;
    _keyPersonId = asInt(r['key_person_id']);
    _status = asString(r['status']) ?? 'draft';
    _reviewDate = asString(r['review_date']);
    _nextReviewDue = asString(r['next_review_due']);
    _providedOn = asString(r['provided_to_parent_on']);
    _c('term').text = asString(r['term']) ?? '';
    for (final key in ['summary', 'strengths', 'development_needs', 'parent_comments']) {
      _c(key).text = asString(r[key]) ?? '';
    }
    asMap(r['assessment_data']).forEach((area, values) {
      asMap(values).forEach((criterion, value) {
        if (criterion == 'notes') {
          _c('a.$area.notes').text = asString(value) ?? '';
        } else {
          _assessment['$area.$criterion'] = asString(value);
        }
      });
    });
    asMap(r['review_data']).forEach((section, values) {
      asMap(values).forEach((field, value) => _c('r.$section.$field').text = asString(value) ?? '');
    });
  }

  Map<String, dynamic> _payload() {
    final form = _form!;
    final assessment = <String, dynamic>{};
    for (final area in asMapList(form['termly_areas'])) {
      final key = asString(area['key'])!;
      assessment[key] = {
        for (final c in asMapList(area['criteria'])) asString(c['key'])!: _assessment['$key.${c['key']}'],
        'notes': _c('a.$key.notes').text.trim(),
      };
    }
    final review = <String, dynamic>{
      for (final s in asMapList(form['twenty_seven_sections']))
        asString(s['key'])!: {
          'practitioner': _c('r.${s['key']}.practitioner').text.trim(),
          'parent_voice': _c('r.${s['key']}.parent_voice').text.trim(),
        },
      'metadata': {
        for (final f in ['parent_carer_name', 'setting_actions', 'parent_actions']) f: _c('r.metadata.$f').text.trim(),
      },
    };
    String? t(String key) => _c(key).text.trim().isEmpty ? null : _c(key).text.trim();
    return {
      'child_id': _childId,
      'review_type': _type,
      'term': _isTermly ? t('term') : null,
      'key_person_id': _keyPersonId,
      'review_date': _reviewDate,
      'next_review_due': _nextReviewDue,
      'provided_to_parent_on': _providedOn,
      'status': _status,
      'assessment_data': _isTermly ? assessment : null,
      'review_data': _isTermly ? null : review,
      'summary': t('summary'),
      'strengths': t('strengths'),
      'development_needs': t('development_needs'),
      'parent_comments': t('parent_comments'),
    };
  }

  Future<void> _save() async {
    if (_childId == null || _reviewDate == null) {
      setState(() => _error = ApiException('Choose a child and a review date.', statusCode: 422));
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      await context.read<RecordsService>().saveReview(_payload(), id: widget.reviewId);
      if (!mounted) return;
      showMessage(context, _status == 'draft' ? 'Review draft saved' : 'Progress review completed');
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _delete() async {
    if (!await confirm(context, title: 'Delete this review?')) return;
    if (!mounted) return;
    final service = context.read<RecordsService>();
    final done = await runWithProgress(context, () => service.deleteReview(widget.reviewId!).then((_) => true), success: 'Review removed');
    if (done == true && mounted) Navigator.of(context).pop(true);
  }

  @override
  Widget build(BuildContext context) {
    final title = _isTermly ? 'Termly progress review' : '27 month check';
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.reviewId == null ? title : 'Edit $title'),
        actions: [if (widget.reviewId != null) IconButton(tooltip: 'Delete', onPressed: _delete, icon: const Icon(Icons.delete_outline))],
      ),
      body: _form == null
          ? (_loadError != null ? ErrorView(error: _loadError!, onRetry: _load) : const LoadingView())
          : ListView(padding: const EdgeInsets.fromLTRB(12, 10, 12, 24), children: _fields(_form!)),
      bottomNavigationBar: _form == null
          ? null
          : SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(12),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    FormErrorBanner(error: _error),
                    FilledButton.icon(
                      onPressed: _saving ? null : _save,
                      icon: const Icon(Icons.check),
                      label: Text(_saving ? 'Saving…' : (_status == 'draft' ? 'Save draft' : 'Save review')),
                    ),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _area(String label, {String? hint, required List<Widget> children}) => AppCard(
    margin: const EdgeInsets.only(bottom: 10),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(label, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
        if (hint != null) Text(hint, style: const TextStyle(color: AppColors.muted, fontSize: 12)),
        const SizedBox(height: 8),
        ...children,
      ],
    ),
  );

  Widget _textField(String key, String label, {int lines = 1, bool required = false}) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: TextField(
      controller: _c(key),
      minLines: lines,
      maxLines: lines == 1 ? 1 : lines + 4,
      textCapitalization: TextCapitalization.sentences,
      decoration: InputDecoration(labelText: required ? '$label *' : label, alignLabelWithHint: lines > 1),
    ),
  );

  List<Widget> _fields(Map<String, dynamic> form) {
    final statuses = asMap(form['statuses']);
    final staff = asMapList(form['staff']);
    final assessmentStatuses = asMap(form['assessment_statuses']);
    final completing = _status != 'draft';
    return [
      _area('Review details', children: [
        DropdownButtonFormField<int>(
          initialValue: _children.any((c) => c.id == _childId) ? _childId : null,
          isExpanded: true,
          decoration: const InputDecoration(labelText: 'Child *'),
          items: _children.map((c) => DropdownMenuItem(value: c.id, child: Text(c.name))).toList(),
          onChanged: widget.reviewId != null ? null : (v) => setState(() => _childId = v),
        ),
        const SizedBox(height: 10),
        if (_isTermly) _textField('term', 'Term', required: true),
        DropdownButtonFormField<int?>(
          initialValue: staff.any((s) => asInt(s['id']) == _keyPersonId) ? _keyPersonId : null,
          isExpanded: true,
          decoration: const InputDecoration(labelText: 'Key person'),
          items: [
            const DropdownMenuItem<int?>(value: null, child: Text('Not set')),
            ...staff.map((s) => DropdownMenuItem<int?>(value: asInt(s['id']), child: Text(asString(s['name']) ?? ''))),
          ],
          onChanged: (v) => setState(() => _keyPersonId = v),
        ),
        const SizedBox(height: 10),
        DateField(label: 'Review date *', value: _reviewDate, allowClear: false, onChanged: (v) => setState(() => _reviewDate = v)),
        const SizedBox(height: 10),
        DateField(label: 'Next review due', value: _nextReviewDue, onChanged: (v) => setState(() => _nextReviewDue = v)),
        const SizedBox(height: 10),
        DateField(label: 'Shared with parent on', value: _providedOn, onChanged: (v) => setState(() => _providedOn = v)),
        const SizedBox(height: 12),
        const Text('Status', style: TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 6),
        Wrap(
          spacing: 8,
          children: [
            for (final e in statuses.entries)
              ChoiceChip(
                label: Text('${e.value}'),
                selected: _status == e.key,
                showCheckmark: false,
                onSelected: (_) => setState(() => _status = e.key),
              ),
          ],
        ),
        if (completing)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(
              _isTermly
                  ? 'To complete, choose Beginning, Developing or Secure for every statement.'
                  : 'To complete, fill every practitioner section, the parent/carer name and both agreed actions.',
              style: TextStyle(color: Tone.amber.fg, fontSize: 12),
            ),
          ),
      ]),
      if (_isTermly)
        for (final area in asMapList(form['termly_areas']))
          _area('${area['number']}. ${area['label']}', children: [
            for (final c in asMapList(area['criteria'])) ...[
              Text(asString(c['label']) ?? '', style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
              const SizedBox(height: 6),
              SizedBox(
                width: double.infinity,
                child: SegmentedButton<String>(
                  emptySelectionAllowed: true,
                  showSelectedIcon: false,
                  style: const ButtonStyle(visualDensity: VisualDensity.compact),
                  segments: [
                    for (final s in assessmentStatuses.entries)
                      ButtonSegment(value: s.key, label: Text('${s.value}', style: const TextStyle(fontSize: 12))),
                  ],
                  selected: {?_assessment['${area['key']}.${c['key']}']},
                  onSelectionChanged: (sel) => setState(() => _assessment['${area['key']}.${c['key']}'] = sel.firstOrNull),
                ),
              ),
              const SizedBox(height: 10),
            ],
            _textField('a.${area['key']}.notes', 'Area notes', lines: 2),
          ])
      else ...[
        for (final s in asMapList(form['twenty_seven_sections']))
          _area('${s['number']}. ${s['label']}', hint: asString(s['hint']), children: [
            _textField('r.${s['key']}.practitioner', 'Practitioner summary', lines: 3, required: true),
            if (asBool(s['parent_voice'])) _textField('r.${s['key']}.parent_voice', 'Parent voice', lines: 2),
          ]),
        _area('Agreed actions', children: [
          _textField('r.metadata.parent_carer_name', 'Parent/carer contributor', required: true),
          _textField('r.metadata.setting_actions', 'Setting', lines: 3, required: true),
          _textField('r.metadata.parent_actions', 'Parent / Carer', lines: 3, required: true),
        ]),
      ],
      _area('Summary', children: [
        _textField('summary', 'Summary', lines: 3),
        _textField('strengths', 'Strengths', lines: 2),
        _textField('development_needs', 'Next steps / development needs', lines: 2),
        _textField('parent_comments', 'Parent comments', lines: 2),
      ]),
    ];
  }
}
