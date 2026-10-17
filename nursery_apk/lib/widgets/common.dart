import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

import '../core/theme/app_theme.dart';
import '../core/utils/formatters.dart';

/// Circle avatar with a network image, falling back to initials.
class PersonAvatar extends StatelessWidget {
  const PersonAvatar({super.key, required this.name, this.url, this.radius = 22, this.icon});

  final String name;
  final String? url;
  final double radius;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final fallback = CircleAvatar(
      radius: radius,
      // Soft mint with dark teal initials, as in the reference app.
      backgroundColor: Tone.teal.bg,
      foregroundColor: AppColors.primaryDark,
      child: icon != null
          ? Icon(icon, size: radius)
          : Text(
              Fmt.initials(name),
              style: TextStyle(fontSize: radius * 0.7, fontWeight: FontWeight.w600),
            ),
    );
    if (url == null || url!.isEmpty) return fallback;
    return CachedNetworkImage(
      imageUrl: url!,
      // Decode at the size shown, not the camera's full resolution (keeps lists smooth).
      memCacheWidth: (radius * 2 * MediaQuery.devicePixelRatioOf(context)).round(),
      imageBuilder: (_, image) => CircleAvatar(radius: radius, backgroundImage: image),
      placeholder: (_, _) => fallback,
      errorWidget: (_, _, _) => fallback,
    );
  }
}

class SectionHeader extends StatelessWidget {
  const SectionHeader(this.title, {super.key, this.trailing, this.padding = const EdgeInsets.fromLTRB(4, 16, 4, 8)});

  final String title;
  final Widget? trailing;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) => Padding(
    padding: padding,
    child: Row(
      children: [
        Expanded(
          child: Text(
            title,
            style: Theme.of(
              context,
            ).textTheme.titleSmall?.copyWith(color: Theme.of(context).colorScheme.primary, fontWeight: FontWeight.w700),
          ),
        ),
        ?trailing,
      ],
    ),
  );
}

/// Label / value row for detail screens. Hidden when [value] is empty.
class InfoRow extends StatelessWidget {
  const InfoRow(this.label, this.value, {super.key, this.icon});

  final String label;
  final String? value;
  final IconData? icon;

  bool get isEmpty => value == null || value!.trim().isEmpty || value == '-';

  @override
  Widget build(BuildContext context) {
    if (isEmpty) return const SizedBox.shrink();
    final text = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (icon != null) ...[Icon(icon, size: 18, color: Theme.of(context).colorScheme.outline), const SizedBox(width: 10)],
          SizedBox(
            width: 130,
            child: Text(label, style: text.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.outline)),
          ),
          Expanded(child: Text(value!, style: text.bodyMedium)),
        ],
      ),
    );
  }
}

class InfoCard extends StatelessWidget {
  const InfoCard({super.key, required this.children, this.padding = const EdgeInsets.all(16)});

  final List<Widget> children;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) {
    // A card made only of empty rows would render as a blank box.
    final allEmpty = children.isNotEmpty && children.every((c) => c is InfoRow && c.isEmpty);
    return Card(
      child: Padding(
        padding: padding,
        child: allEmpty
            ? Text('Not recorded yet.', style: TextStyle(color: Theme.of(context).colorScheme.outline))
            : Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children),
      ),
    );
  }
}

/// Small coloured count tile for dashboards.
class StatTile extends StatelessWidget {
  const StatTile({super.key, required this.label, required this.value, required this.icon, this.color, this.onTap});

  final String label;
  final String value;
  final IconData icon;
  final Color? color;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final tint = color ?? scheme.primary;
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              CircleAvatar(
                radius: 20,
                backgroundColor: tint.withValues(alpha: 0.14),
                child: Icon(icon, color: tint, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(value, style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w700)),
                    Text(label, style: Theme.of(context).textTheme.bodySmall, overflow: TextOverflow.ellipsis),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Network image thumbnail that opens full screen on tap.
class NetworkThumb extends StatelessWidget {
  const NetworkThumb({super.key, required this.url, this.size = 96});

  final String url;
  final double size;

  @override
  Widget build(BuildContext context) => GestureDetector(
    onTap: () => Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => Scaffold(
          backgroundColor: Colors.black,
          appBar: AppBar(backgroundColor: Colors.black, foregroundColor: Colors.white),
          body: Center(
            child: InteractiveViewer(child: CachedNetworkImage(imageUrl: url)),
          ),
        ),
      ),
    ),
    child: ClipRRect(
      borderRadius: BorderRadius.circular(12),
      child: CachedNetworkImage(
        imageUrl: url,
        width: size,
        height: size,
        fit: BoxFit.cover,
        // Thumbnail-sized decode; the full image opens on tap.
        memCacheWidth: (size * MediaQuery.devicePixelRatioOf(context)).round(),
        errorWidget: (_, _, _) => Container(
          width: size,
          height: size,
          color: Theme.of(context).colorScheme.surfaceContainerHighest,
          child: const Icon(Icons.broken_image_outlined),
        ),
      ),
    ),
  );
}
