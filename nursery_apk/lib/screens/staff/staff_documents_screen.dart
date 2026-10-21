import 'dart:io';
import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';
import '../../core/utils/json.dart';
import '../../services/staff_service.dart';
import '../../services/operations_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';

class StaffDocumentsScreen extends StatefulWidget {
  const StaffDocumentsScreen({super.key, required this.staffId});
  final int staffId;
  @override
  State<StaffDocumentsScreen> createState() => _StaffDocumentsScreenState();
}

class _StaffDocumentsScreenState extends State<StaffDocumentsScreen> {
  final _view = GlobalKey<AsyncViewState<Map<String, dynamic>>>();

  Future<void> _add(Map<String, dynamic> categories) async {
    final title = TextEditingController();
    String? category = categories.keys.firstOrNull, date, expiry;
    List<File> files = [];
    final fields = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (dialog) => StatefulBuilder(
        builder: (dialog, setDialog) => AlertDialog(
          title: const Text('Upload staff document'),
          content: SizedBox(
            width: 420,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  DropdownButtonFormField<String>(
                    initialValue: category,
                    isExpanded: true,
                    items: [
                      for (final e in categories.entries)
                        DropdownMenuItem(
                          value: e.key,
                          child: Text('${e.value}'),
                        ),
                    ],
                    onChanged: (v) => setDialog(() => category = v),
                    decoration: const InputDecoration(labelText: 'Category'),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: title,
                    decoration: const InputDecoration(labelText: 'Title *'),
                  ),
                  const SizedBox(height: 12),
                  DateField(
                    label: 'Document date',
                    value: date,
                    onChanged: (v) => setDialog(() => date = v),
                  ),
                  const SizedBox(height: 12),
                  DateField(
                    label: 'Expires on',
                    value: expiry,
                    onChanged: (v) => setDialog(() => expiry = v),
                  ),
                  FilePickerField(
                    label: 'Document *',
                    files: files,
                    onChanged: (v) => setDialog(() => files = v),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialog),
              child: const Text('Cancel'),
            ),
            FilledButton(
              onPressed: () {
                if (title.text.trim().isEmpty ||
                    files.isEmpty ||
                    category == null) {
                  showMessage(dialog, 'Enter a title and choose a document.');
                  return;
                }
                Navigator.pop(dialog, {
                  'category': category,
                  'title': title.text.trim(),
                  'document_date': date,
                  'expires_at': expiry,
                });
              },
              child: const Text('Upload'),
            ),
          ],
        ),
      ),
    );
    title.dispose();
    if (fields == null || !mounted) return;
    final service = context.read<StaffService>();
    final done = await runWithProgress(
      context,
      () => service
          .uploadDocument(widget.staffId, fields, files.single)
          .then((_) => true),
    );
    if (done == true) _view.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Staff documents')),
    body: AsyncView<Map<String, dynamic>>(
      key: _view,
      load: () => context.read<StaffService>().documents(widget.staffId),
      builder: (context, data, _) => ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (asBool(data['can_manage']))
            FilledButton.icon(
              onPressed: () => _add(asMap(data['categories'])),
              icon: const Icon(Icons.upload_file),
              label: const Text('Upload document'),
            ),
          if (asMapList(data['documents']).isEmpty)
            const Padding(
              padding: EdgeInsets.all(24),
              child: Text('No documents yet.'),
            ),
          for (final document in asMapList(data['documents']))
            Card(
              child: ListTile(
                title: Text(asString(document['title']) ?? 'Document'),
                subtitle: Text(
                  [
                    data['categories'][document['category']],
                    document['original_name'],
                    if (document['expires_at'] != null)
                      'Expires ${document['expires_at']}',
                  ].whereType<String>().join(' · '),
                ),
                onTap: () async {
                  final ops = context.read<OperationsService>();
                  final path = await runWithProgress(
                    context,
                    () => ops.downloadExport(
                      'staff-document',
                      id: asInt(document['id']),
                      fileName: asString(document['original_name']),
                    ),
                  );
                  if (path != null) await OpenFilex.open(path);
                },
                trailing: asBool(data['can_manage'])
                    ? IconButton(
                        icon: const Icon(Icons.delete_outline),
                        onPressed: () async {
                          if (!await confirm(
                                context,
                                title: 'Delete this document?',
                              ) ||
                              !context.mounted) {
                            return;
                          }
                          final service = context.read<StaffService>();
                          final done = await runWithProgress(
                            context,
                            () => service
                                .deleteDocument(asInt(document['id'])!)
                                .then((_) => true),
                          );
                          if (done == true) _view.currentState?.reload();
                        },
                      )
                    : const Icon(Icons.open_in_new),
              ),
            ),
        ],
      ),
    ),
  );
}
