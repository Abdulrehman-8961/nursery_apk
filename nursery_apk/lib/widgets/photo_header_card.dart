import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../core/theme/app_theme.dart';
import 'common.dart';
import 'ref_widgets.dart';

/// Top of a profile form: photo (tap it or Camera / Gallery to change), the live name and a subtitle.
/// Used by Edit child and My profile.
class PhotoHeaderCard extends StatelessWidget {
  const PhotoHeaderCard({
    super.key,
    required this.name,
    required this.photoUrl,
    required this.picked,
    required this.onPicked,
    this.subtitle,
    this.emptyName = 'Name',
    this.sheetTitle = 'Photo',
    this.footer,
  });

  final TextEditingController name;
  final String? subtitle;
  final String? photoUrl;
  final File? picked;

  /// Shown while the name field is empty.
  final String emptyName;
  final String sheetTitle;

  /// Optional extra line under the subtitle (e.g. a role badge).
  final Widget? footer;

  /// Null clears the newly picked photo (the saved one stays).
  final ValueChanged<File?> onPicked;

  Future<void> _pick(ImageSource source) async {
    final file = await ImagePicker().pickImage(source: source, imageQuality: 80, maxWidth: 1600);
    if (file != null) onPicked(File(file.path));
  }

  Future<void> _choose(BuildContext context) async {
    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (sheet) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 18, 20, 6),
              child: Align(
                alignment: Alignment.centerLeft,
                child: Text(sheetTitle, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800)),
              ),
            ),
            ListTile(
              leading: const ToneIcon(Icons.photo_camera_outlined, tone: Tone.teal, size: 36),
              title: const Text('Take a photo', style: TextStyle(fontWeight: FontWeight.w700)),
              onTap: () => Navigator.pop(sheet, ImageSource.camera),
            ),
            ListTile(
              leading: const ToneIcon(Icons.photo_library_outlined, tone: Tone.blue, size: 36),
              title: const Text('Choose from gallery', style: TextStyle(fontWeight: FontWeight.w700)),
              onTap: () => Navigator.pop(sheet, ImageSource.gallery),
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
    if (source != null) await _pick(source);
  }

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(16),
      child: Row(
        children: [
          GestureDetector(
            onTap: () => _choose(context),
            child: Stack(
              clipBehavior: Clip.none,
              children: [
                ListenableBuilder(
                  listenable: name,
                  builder: (_, _) => picked != null
                      ? CircleAvatar(radius: 38, backgroundImage: FileImage(picked!))
                      : PersonAvatar(name: name.text.trim().isEmpty ? '?' : name.text, url: photoUrl, radius: 38),
                ),
                Positioned(
                  right: -2,
                  bottom: -2,
                  child: Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: AppColors.primary,
                      shape: BoxShape.circle,
                      border: Border.all(color: Colors.white, width: 2),
                    ),
                    child: const Icon(Icons.photo_camera, size: 14, color: Colors.white),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                ListenableBuilder(
                  listenable: name,
                  builder: (_, _) => Text(
                    name.text.trim().isEmpty ? emptyName : name.text.trim(),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  picked != null ? 'New photo selected · saves with the form' : (subtitle ?? ''),
                  style: TextStyle(color: picked != null ? AppColors.primary : AppColors.muted, fontSize: 12.5),
                ),
                if (footer != null) ...[const SizedBox(height: 6), footer!],
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    _SmallButton(icon: Icons.photo_camera_outlined, label: 'Camera', onTap: () => _pick(ImageSource.camera)),
                    _SmallButton(icon: Icons.photo_library_outlined, label: 'Gallery', onTap: () => _pick(ImageSource.gallery)),
                    if (picked != null) _SmallButton(icon: Icons.undo, label: 'Undo', onTap: () => onPicked(null)),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SmallButton extends StatelessWidget {
  const _SmallButton({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
    color: Tone.teal.bg,
    borderRadius: BorderRadius.circular(9),
    child: InkWell(
      borderRadius: BorderRadius.circular(9),
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 16, color: AppColors.primary),
            const SizedBox(width: 5),
            Text(
              label,
              style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w700, fontSize: 12.5),
            ),
          ],
        ),
      ),
    ),
  );
}
