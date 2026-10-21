import 'dart:io';

import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:path_provider/path_provider.dart';

import '../core/utils/formatters.dart';
import 'common.dart';

/// Read-only field that opens a date picker. Value is yyyy-MM-dd.
class DateField extends StatelessWidget {
  const DateField({super.key, required this.label, required this.value, required this.onChanged, this.allowClear = true});

  final String label;
  final String? value;
  final ValueChanged<String?> onChanged;
  final bool allowClear;

  @override
  Widget build(BuildContext context) {
    final date = Fmt.parseDate(value);
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () async {
        final picked = await showDatePicker(
          context: context,
          initialDate: date ?? DateTime.now(),
          firstDate: DateTime(2000),
          lastDate: DateTime(2100),
        );
        if (picked != null) onChanged(Fmt.apiDate(picked));
      },
      child: InputDecorator(
        decoration: InputDecoration(
          labelText: label,
          prefixIcon: const Icon(Icons.calendar_today_outlined),
          suffixIcon: allowClear && date != null ? IconButton(icon: const Icon(Icons.clear), onPressed: () => onChanged(null)) : null,
        ),
        child: Text(date == null ? '' : Fmt.date(date)),
      ),
    );
  }
}

/// Read-only field that opens a time picker. Value is HH:mm.
class TimeField extends StatelessWidget {
  const TimeField({super.key, required this.label, required this.value, required this.onChanged});

  final String label;
  final String? value;
  final ValueChanged<String?> onChanged;

  @override
  Widget build(BuildContext context) {
    final time = Fmt.parseTime(value);
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () async {
        final picked = await showTimePicker(context: context, initialTime: time ?? TimeOfDay.now());
        if (picked != null) onChanged(Fmt.apiTime(picked));
      },
      child: InputDecorator(
        decoration: InputDecoration(
          labelText: label,
          prefixIcon: const Icon(Icons.schedule_outlined),
          suffixIcon: time != null ? IconButton(icon: const Icon(Icons.clear), onPressed: () => onChanged(null)) : null,
        ),
        child: Text(time == null ? '' : Fmt.apiTime(time)),
      ),
    );
  }
}

class PickOption<T> {
  const PickOption(this.value, this.label, {this.subtitle, this.avatarUrl});

  final T value;
  final String label;
  final String? subtitle;
  final String? avatarUrl;
}

/// Field showing selected chips; tapping opens a searchable multi-select sheet.
class MultiSelectField<T> extends StatelessWidget {
  const MultiSelectField({
    super.key,
    required this.label,
    required this.options,
    required this.selected,
    required this.onChanged,
    this.errorText,
    this.showAvatars = false,
    this.icon = Icons.checklist,
  });

  final String label;
  final List<PickOption<T>> options;
  final List<T> selected;
  final ValueChanged<List<T>> onChanged;
  final String? errorText;
  final bool showAvatars;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    final chosen = options.where((o) => selected.contains(o.value)).toList();
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: () async {
        final result = await showModalBottomSheet<List<T>>(
          context: context,
          isScrollControlled: true,
          showDragHandle: true,
          builder: (_) => _MultiSelectSheet<T>(title: label, options: options, initial: selected, showAvatars: showAvatars),
        );
        if (result != null) onChanged(result);
      },
      child: InputDecorator(
        decoration: InputDecoration(labelText: label, prefixIcon: Icon(icon), errorText: errorText),
        isEmpty: chosen.isEmpty,
        child: chosen.isEmpty
            ? const SizedBox(height: 20)
            : Wrap(
                spacing: 6,
                runSpacing: 6,
                children: chosen.map((o) => Chip(label: Text(o.label), visualDensity: VisualDensity.compact)).toList(),
              ),
      ),
    );
  }
}

class _MultiSelectSheet<T> extends StatefulWidget {
  const _MultiSelectSheet({required this.title, required this.options, required this.initial, required this.showAvatars});

  final String title;
  final List<PickOption<T>> options;
  final List<T> initial;
  final bool showAvatars;

  @override
  State<_MultiSelectSheet<T>> createState() => _MultiSelectSheetState<T>();
}

class _MultiSelectSheetState<T> extends State<_MultiSelectSheet<T>> {
  late final Set<T> _selected = {...widget.initial};
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final filtered = widget.options.where((o) => o.label.toLowerCase().contains(_query.toLowerCase())).toList();
    return SafeArea(
      child: SizedBox(
        height: MediaQuery.of(context).size.height * 0.75,
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: Row(
                children: [
                  Expanded(child: Text(widget.title, style: Theme.of(context).textTheme.titleMedium)),
                  TextButton(
                    onPressed: () => setState(() {
                      final all = filtered.map((o) => o.value);
                      if (all.every(_selected.contains)) {
                        _selected.removeAll(all);
                      } else {
                        _selected.addAll(all);
                      }
                    }),
                    child: const Text('All / none'),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: TextField(
                decoration: const InputDecoration(prefixIcon: Icon(Icons.search), hintText: 'Search'),
                onChanged: (v) => setState(() => _query = v),
              ),
            ),
            Expanded(
              child: ListView.builder(
                itemCount: filtered.length,
                itemBuilder: (context, i) {
                  final o = filtered[i];
                  return CheckboxListTile(
                    value: _selected.contains(o.value),
                    title: Text(o.label),
                    subtitle: o.subtitle == null ? null : Text(o.subtitle!),
                    secondary: widget.showAvatars ? PersonAvatar(name: o.label, url: o.avatarUrl, radius: 18) : null,
                    onChanged: (v) => setState(() => v == true ? _selected.add(o.value) : _selected.remove(o.value)),
                  );
                },
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(16),
              child: FilledButton(
                onPressed: () => Navigator.pop(context, widget.options.map((o) => o.value).where(_selected.contains).toList()),
                child: Text('Done (${_selected.length})'),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Pick photos from camera/gallery; shows existing remote images with a remove toggle.
class ImagePickerField extends StatelessWidget {
  const ImagePickerField({
    super.key,
    required this.files,
    required this.onChanged,
    this.existing = const {},
    this.removed = const {},
    this.onToggleRemove,
    this.label = 'Photos',
    this.single = false,
    this.desktopStyle = false,
  });

  final List<File> files;
  final ValueChanged<List<File>> onChanged;

  /// path -> url of images already saved on the server.
  final Map<String, String?> existing;
  final Set<String> removed;
  final ValueChanged<String>? onToggleRemove;
  final String label;
  final bool single;
  final bool desktopStyle;

  Future<void> _pick(BuildContext context, ImageSource source) async {
    final picker = ImagePicker();
    if (source == ImageSource.gallery && !single) {
      final picked = await picker.pickMultiImage(imageQuality: 80, maxWidth: 2000);
      if (picked.isNotEmpty) onChanged([...files, ...picked.map((x) => File(x.path))]);
    } else {
      final picked = await picker.pickImage(source: source, imageQuality: 80, maxWidth: 2000);
      if (picked != null) onChanged(single ? [File(picked.path)] : [...files, File(picked.path)]);
    }
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (!desktopStyle) ...[Text(label, style: Theme.of(context).textTheme.labelLarge), const SizedBox(height: 8)],
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (final entry in existing.entries)
              _Thumb(
                image: entry.value == null ? null : NetworkThumb(url: entry.value!, size: 84),
                faded: removed.contains(entry.key),
                icon: removed.contains(entry.key) ? Icons.undo : Icons.close,
                onAction: onToggleRemove == null ? null : () => onToggleRemove!(entry.key),
              ),
            for (final file in files)
              _Thumb(
                image: ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: Image.file(file, width: 84, height: 84, fit: BoxFit.cover),
                ),
                icon: Icons.close,
                onAction: () => onChanged([...files]..remove(file)),
              ),
            if (desktopStyle)
              SizedBox(width: 76, height: 76, child: OutlinedButton(
                style: OutlinedButton.styleFrom(padding: EdgeInsets.zero, foregroundColor: const Color(0xFF367CFF),
                  side: const BorderSide(color: Color(0xFF367CFF), width: 2), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(7))),
                onPressed: () async {
                  final source = await showModalBottomSheet<ImageSource>(context: context, builder: (sheet) => SafeArea(child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      ListTile(leading: const Icon(Icons.photo_camera_outlined), title: const Text('Camera'), onTap: () => Navigator.pop(sheet, ImageSource.camera)),
                      ListTile(leading: const Icon(Icons.photo_library_outlined), title: const Text('Gallery'), onTap: () => Navigator.pop(sheet, ImageSource.gallery)),
                    ],
                  )));
                  if (source != null && context.mounted) await _pick(context, source);
                },
                child: const Column(mainAxisAlignment: MainAxisAlignment.center, children: [Icon(Icons.add, size: 24), SizedBox(height: 12), Text('Add Photo', style: TextStyle(fontSize: 11))]),
              ))
            else ...[
            _AddButton(
              icon: Icons.photo_camera_outlined,
              label: 'Camera',
              color: scheme.primary,
              onTap: () => _pick(context, ImageSource.camera),
            ),
            _AddButton(
              icon: Icons.photo_library_outlined,
              label: 'Gallery',
              color: scheme.primary,
              onTap: () => _pick(context, ImageSource.gallery),
            ),
            ],
          ],
        ),
      ],
    );
  }
}

class _Thumb extends StatelessWidget {
  const _Thumb({required this.image, required this.icon, this.onAction, this.faded = false});

  final Widget? image;
  final IconData icon;
  final VoidCallback? onAction;
  final bool faded;

  @override
  Widget build(BuildContext context) => SizedBox(
    width: 84,
    height: 84,
    child: Stack(
      children: [
        Positioned.fill(
          child: Opacity(opacity: faded ? 0.3 : 1, child: image ?? const Icon(Icons.image_outlined)),
        ),
        if (onAction != null)
          Positioned(
            top: 2,
            right: 2,
            child: InkWell(
              onTap: onAction,
              child: CircleAvatar(
                radius: 12,
                backgroundColor: Colors.black54,
                child: Icon(icon, size: 14, color: Colors.white),
              ),
            ),
          ),
      ],
    ),
  );
}

class _AddButton extends StatelessWidget {
  const _AddButton({required this.icon, required this.label, required this.color, required this.onTap});

  final IconData icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => InkWell(
    onTap: onTap,
    borderRadius: BorderRadius.circular(12),
    child: Container(
      width: 84,
      height: 84,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.5)),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(icon, color: color),
          const SizedBox(height: 4),
          Text(label, style: TextStyle(color: color, fontSize: 12)),
        ],
      ),
    ),
  );
}

/// Android pickers can return content:// URIs without a file path; copy those to a temp file.
Future<File> _toLocalFile(PlatformFile file) async {
  final path = file.path;
  if (path != null) return File(path);
  final dir = await getTemporaryDirectory();
  final target = File('${dir.path}${Platform.pathSeparator}${DateTime.now().millisecondsSinceEpoch}-${file.name}');
  return target.writeAsBytes(await file.readAsBytes());
}

/// Pick any document (PDF, Word, images ...).
class FilePickerField extends StatelessWidget {
  const FilePickerField({
    super.key,
    required this.files,
    required this.onChanged,
    this.label = 'File',
    this.multiple = false,
    this.existingName,
  });

  final List<File> files;
  final ValueChanged<List<File>> onChanged;
  final String label;
  final bool multiple;
  final String? existingName;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: Theme.of(context).textTheme.labelLarge),
        const SizedBox(height: 4),
        if (existingName != null && files.isEmpty)
          ListTile(
            contentPadding: EdgeInsets.zero,
            leading: const Icon(Icons.attach_file),
            title: Text(existingName!),
            subtitle: const Text('Current file'),
          ),
        for (final file in files)
          ListTile(
            contentPadding: EdgeInsets.zero,
            leading: const Icon(Icons.insert_drive_file_outlined),
            title: Text(file.uri.pathSegments.last, overflow: TextOverflow.ellipsis),
            trailing: IconButton(icon: const Icon(Icons.close), onPressed: () => onChanged([...files]..remove(file))),
          ),
        OutlinedButton.icon(
          onPressed: () async {
            final selected = multiple ? await FilePicker.pickFiles() : [?await FilePicker.pickFile()];
            if (selected.isEmpty) return;
            final picked = <File>[];
            for (final f in selected) {
              picked.add(await _toLocalFile(f));
            }
            onChanged(multiple ? [...files, ...picked] : picked.take(1).toList());
          },
          icon: const Icon(Icons.upload_file),
          label: Text(files.isEmpty ? 'Choose file' : (multiple ? 'Add more' : 'Replace file')),
        ),
      ],
    );
  }
}
