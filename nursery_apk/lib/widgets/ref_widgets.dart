import 'package:flutter/material.dart';

import '../core/theme/app_theme.dart';

/// White rounded card with the soft shadow used throughout the reference app.
class AppCard extends StatelessWidget {
  const AppCard({super.key, required this.child, this.padding = const EdgeInsets.all(14), this.onTap, this.margin, this.color});

  final Widget child;
  final EdgeInsets padding;
  final EdgeInsets? margin;
  final VoidCallback? onTap;
  final Color? color;

  /// The card's background, also used by sliver cards (see `DecoratedSliver`) that must
  /// look the same but build their rows lazily.
  static BoxDecoration decoration([Color? color]) => BoxDecoration(
    color: color ?? Colors.white,
    borderRadius: BorderRadius.circular(14),
    boxShadow: const [BoxShadow(color: Color(0x14000000), blurRadius: 10, offset: Offset(0, 3))],
  );

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: margin,
      decoration: decoration(color),
      child: Material(
        type: MaterialType.transparency,
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: onTap,
          child: Padding(padding: padding, child: child),
        ),
      ),
    );
  }
}

/// Large title card at the top of list pages ("Child profiles / Manage children ...").
class PageHeaderCard extends StatelessWidget {
  const PageHeaderCard({super.key, required this.title, this.subtitle, this.trailing});

  final String title;
  final String? subtitle;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.fromLTRB(16, 18, 16, 18),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: AppColors.ink),
                ),
                if (subtitle != null) ...[
                  const SizedBox(height: 6),
                  Text(subtitle!, style: const TextStyle(color: AppColors.muted, fontSize: 13)),
                ],
              ],
            ),
          ),
          ?trailing,
        ],
      ),
    );
  }
}

/// Two-colour (teal / orange) loading strip shown under page headers while data loads.
class RefLoadingBar extends StatelessWidget {
  const RefLoadingBar({super.key, required this.loading});

  final bool loading;

  @override
  Widget build(BuildContext context) {
    // The indeterminate bar animates every frame, even when transparent, so it is only
    // built while loading. Otherwise the screen would redraw 60 times a second and
    // scrolling would stutter. The 3 px space stays so nothing jumps.
    if (!loading) return const SizedBox(height: 3);
    return ClipRRect(
      borderRadius: BorderRadius.circular(4),
      child: const LinearProgressIndicator(minHeight: 3, color: AppColors.primary, backgroundColor: AppColors.accentOrange),
    );
  }
}

/// Bold section title with a muted caption ("Enrolled children / 4 profiles ...").
class SectionTitle extends StatelessWidget {
  const SectionTitle(this.title, {super.key, this.caption, this.trailing, this.padding = const EdgeInsets.fromLTRB(2, 14, 2, 8)});

  final String title;
  final String? caption;
  final Widget? trailing;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) => Padding(
    padding: padding,
    child: Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.ink),
              ),
              if (caption != null)
                Padding(
                  padding: const EdgeInsets.only(top: 2),
                  child: Text(caption!, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
                ),
            ],
          ),
        ),
        ?trailing,
      ],
    ),
  );
}

/// Rounded pastel square holding an icon.
class ToneIcon extends StatelessWidget {
  const ToneIcon(this.icon, {super.key, this.tone = Tone.teal, this.size = 38});

  final IconData icon;
  final Tone tone;
  final double size;

  @override
  Widget build(BuildContext context) => Container(
    width: size,
    height: size,
    decoration: BoxDecoration(color: tone.bg, borderRadius: BorderRadius.circular(size * 0.28)),
    child: Icon(icon, color: tone.fg, size: size * 0.5),
  );
}

/// Small grey/teal pill ("Absent", "Present", "0 updates").
class StatusPill extends StatelessWidget {
  const StatusPill(this.label, {super.key, this.tone = Tone.slate});

  final String label;
  final Tone tone;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
    decoration: BoxDecoration(
      color: tone.bg,
      borderRadius: BorderRadius.circular(8),
      border: Border.all(color: tone.fg.withValues(alpha: 0.18)),
    ),
    child: Text(
      label,
      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: tone.fg),
    ),
  );
}

/// Soft tinted box with centred bold message (empty states inside cards).
class InlineEmpty extends StatelessWidget {
  const InlineEmpty(this.message, {super.key, this.secondary});

  final String message;
  final String? secondary;

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 12),
    decoration: BoxDecoration(
      color: const Color(0xFFFFF8F5),
      borderRadius: BorderRadius.circular(12),
      border: Border.all(color: const Color(0xFFF7E6DE)),
    ),
    child: Column(
      children: [
        Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(fontWeight: FontWeight.w800, color: AppColors.primaryDark),
        ),
        if (secondary != null)
          Text(
            secondary!,
            textAlign: TextAlign.center,
            style: const TextStyle(fontWeight: FontWeight.w800, color: AppColors.primaryDark),
          ),
      ],
    ),
  );
}

/// Standard list page: white app bar with back + refresh, header card, loading strip, content.
class RefPage extends StatelessWidget {
  const RefPage({
    super.key,
    required this.title,
    required this.headerTitle,
    this.headerSubtitle,
    this.loading = false,
    this.onRefresh,
    this.children = const [],
    this.fab,
    this.actions = const [],
    this.body,
  });

  final String title;
  final String headerTitle;
  final String? headerSubtitle;
  final bool loading;
  final Future<void> Function()? onRefresh;
  final List<Widget> children;
  final Widget? fab;
  final List<Widget> actions;

  /// Use instead of [children] when the page needs its own scrollable (e.g. paginated list).
  final Widget? body;

  @override
  Widget build(BuildContext context) {
    final header = [
      PageHeaderCard(title: headerTitle, subtitle: headerSubtitle),
      const SizedBox(height: 14),
      RefLoadingBar(loading: loading),
    ];
    return Scaffold(
      appBar: AppBar(
        title: Text(title, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
        actions: [
          ...actions,
          if (onRefresh != null) IconButton(tooltip: 'Refresh', icon: const Icon(Icons.refresh), onPressed: onRefresh),
        ],
      ),
      floatingActionButton: fab,
      body: body != null
          ? Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(14, 14, 14, 0),
                  child: Column(children: header),
                ),
                Expanded(child: body!),
              ],
            )
          : RefreshIndicator(
              onRefresh: onRefresh ?? () async {},
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(14, 14, 14, 100),
                children: [...header, ...children],
              ),
            ),
    );
  }
}

/// Teal rounded "chip" counter shown next to card titles.
class CountBadge extends StatelessWidget {
  const CountBadge(this.text, {super.key, this.tone = Tone.teal});

  final String text;
  final Tone tone;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
    decoration: BoxDecoration(
      color: tone.bg,
      borderRadius: BorderRadius.circular(8),
      border: Border.all(color: tone.fg.withValues(alpha: 0.2)),
    ),
    child: Text(
      text,
      style: TextStyle(fontWeight: FontWeight.w800, fontSize: 12, color: tone.fg),
    ),
  );
}
