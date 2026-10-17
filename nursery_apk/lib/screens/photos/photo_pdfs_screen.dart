import 'dart:io';

import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../services/records_service.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/ref_widgets.dart';
import '../../widgets/state_views.dart';

/// The website's Photo PDFs: add named photos (your drafts), turn them into one PDF, and
/// download or delete PDFs from the nursery's history.
class PhotoPdfsScreen extends StatefulWidget {
  const PhotoPdfsScreen({super.key});

  @override
  State<PhotoPdfsScreen> createState() => _PhotoPdfsScreenState();
}

class _PhotoPdfsScreenState extends State<PhotoPdfsScreen> {
  Map<String, dynamic>? _data;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final data = await context.read<RecordsService>().photoPdfs();
      if (mounted) {
        setState(() {
          _data = data;
          _error = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  Future<void> _add() async {
    final added = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => const _AddPhotoSheet(),
    );
    if (added != null && mounted) setState(() => _data = added);
  }

  Future<void> _generate() async {
    final service = context.read<RecordsService>();
    final result = await runWithProgress(context, service.generatePhotoPdf, success: 'PDF created and saved to history');
    if (result == null || !mounted) return;
    setState(() => _data = result);
    final id = asInt(result['history_id']);
    final created = asMapList(result['history']).where((h) => asInt(h['id']) == id).firstOrNull;
    if (created != null) _download(created);
  }

  Future<void> _download(Map<String, dynamic> item) async {
    final service = context.read<RecordsService>();
    final path = await runWithProgress(
      context,
      () => service.downloadPhotoPdf(asInt(item['id'])!, asString(item['file_name']) ?? 'photos.pdf'),
    );
    if (path != null) await OpenFilex.open(path);
  }

  Future<void> _delete(Future<Map<String, dynamic>> Function() action, String title) async {
    if (!await confirm(context, title: title)) return;
    if (!mounted) return;
    final result = await runWithProgress(context, action);
    if (result != null && mounted) setState(() => _data = result);
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<RecordsService>();
    final drafts = asMapList(_data?['drafts']);
    final history = asMapList(_data?['history']);
    return Scaffold(
      appBar: AppBar(title: const Text('Photo PDFs')),
      floatingActionButton: _data == null
          ? null
          : FloatingActionButton.extended(onPressed: _add, icon: const Icon(Icons.add_a_photo_outlined), label: const Text('Add photo')),
      body: _data == null
          ? (_error != null ? ErrorView(error: _error!, onRetry: _load) : const LoadingView())
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.fromLTRB(12, 10, 12, 100),
                children: [
                  const Text(
                    'Add photos with a name, then create one PDF from them. Your photos are cleared once the PDF is made.',
                    style: TextStyle(color: AppColors.muted, fontSize: 12.5),
                  ),
                  SectionTitle('Your photos', trailing: CountBadge('${drafts.length}')),
                  if (drafts.isEmpty) const InlineEmpty('No photos yet', secondary: 'Use "Add photo" to start a PDF.'),
                  if (drafts.isNotEmpty)
                    GridView.count(
                      crossAxisCount: 3,
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      mainAxisSpacing: 8,
                      crossAxisSpacing: 8,
                      childAspectRatio: 0.78,
                      children: [
                        for (final d in drafts)
                          AppCard(
                            padding: EdgeInsets.zero,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                Expanded(
                                  child: Stack(
                                    fit: StackFit.expand,
                                    children: [
                                      ClipRRect(
                                        borderRadius: const BorderRadius.vertical(top: Radius.circular(12)),
                                        child: asString(d['image_url']) == null
                                            ? const ColoredBox(color: AppColors.border)
                                            : Image.network(asString(d['image_url'])!, fit: BoxFit.cover, cacheWidth: 360),
                                      ),
                                      Positioned(
                                        top: 2,
                                        right: 2,
                                        child: IconButton.filledTonal(
                                          visualDensity: VisualDensity.compact,
                                          tooltip: 'Remove',
                                          icon: const Icon(Icons.close, size: 16),
                                          onPressed: () => _delete(() => service.deletePhotoPdfDraft(asInt(d['id'])!), 'Remove this photo?'),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Padding(
                                  padding: const EdgeInsets.all(6),
                                  child: Text(
                                    asString(d['name']) ?? '',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12),
                                  ),
                                ),
                              ],
                            ),
                          ),
                      ],
                    ),
                  const SizedBox(height: 10),
                  FilledButton.icon(
                    onPressed: drafts.isEmpty ? null : _generate,
                    icon: const Icon(Icons.picture_as_pdf_outlined),
                    label: Text(drafts.isEmpty ? 'Add photos to create a PDF' : 'Create PDF from ${drafts.length} photo${drafts.length == 1 ? '' : 's'}'),
                  ),
                  SectionTitle('History', caption: '${history.length} PDFs'),
                  if (history.isEmpty) const InlineEmpty('No PDFs created yet.'),
                  for (final h in history)
                    AppCard(
                      margin: const EdgeInsets.only(bottom: 8),
                      onTap: () => _download(h),
                      child: Row(
                        children: [
                          const ToneIcon(Icons.picture_as_pdf_outlined, tone: Tone.red, size: 36),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(asString(h['file_name']) ?? 'PDF', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700)),
                                Text(
                                  [
                                    if (asInt(h['photo_count']) != null) '${h['photo_count']} photos',
                                    if (asDate(h['created_at']) != null) Fmt.dateTime(asDate(h['created_at'])),
                                    if (asString(h['created_by']) != null) 'by ${h['created_by']}',
                                  ].join(' · '),
                                  style: const TextStyle(color: AppColors.muted, fontSize: 12),
                                ),
                              ],
                            ),
                          ),
                          IconButton(
                            tooltip: 'Delete',
                            icon: const Icon(Icons.delete_outline),
                            onPressed: () => _delete(() => service.deletePhotoPdf(asInt(h['id'])!), 'Delete this PDF?'),
                          ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
    );
  }
}

class _AddPhotoSheet extends StatefulWidget {
  const _AddPhotoSheet();

  @override
  State<_AddPhotoSheet> createState() => _AddPhotoSheetState();
}

class _AddPhotoSheetState extends State<_AddPhotoSheet> {
  final _name = TextEditingController();
  List<File> _image = [];
  bool _saving = false;
  ApiException? _error;

  @override
  void dispose() {
    _name.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_image.isEmpty) {
      setState(() => _error = ApiException('Upload an image.', statusCode: 422, errors: const {
        'photo_image': ['Upload an image.'],
      }));
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final result = await context.read<RecordsService>().addPhotoPdfDraft(_name.text.trim(), _image.first);
      if (mounted) Navigator.pop(context, result);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, MediaQuery.of(context).viewInsets.bottom + 16),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Add photo', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 12),
            TextField(
              controller: _name,
              textCapitalization: TextCapitalization.words,
              decoration: InputDecoration(
                labelText: 'Name *',
                helperText: 'Letters and spaces, up to 20 letters',
                errorText: _error?.fieldError('photo_name'),
              ),
            ),
            const SizedBox(height: 12),
            ImagePickerField(label: 'Photo *', single: true, files: _image, onChanged: (f) => setState(() => _image = f)),
            if (_error?.fieldError('photo_image') != null)
              Text(_error!.fieldError('photo_image')!, style: TextStyle(color: Theme.of(context).colorScheme.error, fontSize: 12)),
            const SizedBox(height: 16),
            FilledButton(onPressed: _saving ? null : _save, child: Text(_saving ? 'Saving…' : 'Add photo')),
          ],
        ),
      ),
    );
  }
}
