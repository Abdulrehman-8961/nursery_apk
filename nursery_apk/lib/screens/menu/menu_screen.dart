import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/theme/app_theme.dart';
import '../../navigation/app_navigator.dart';
import '../../navigation/menu_catalog.dart';
import '../../providers/auth_provider.dart';
import '../../widgets/ref_widgets.dart';
import '../auth/auth_widgets.dart';
import '../profile/profile_sheet.dart';

/// "All menus": every section of the nursery app, searchable and expandable.
class MenuScreen extends StatefulWidget {
  const MenuScreen({super.key, this.onHome});

  /// Switches the shell back to the Home tab.
  final VoidCallback? onHome;

  @override
  State<MenuScreen> createState() => _MenuScreenState();
}

class _MenuScreenState extends State<MenuScreen> {
  String _query = '';
  final Set<String> _expanded = {'children'};

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final user = auth.user;
    final isOwner = auth.isOwner;
    final sections = menuSections
        .map((s) => (s, s.visibleFor(isOwner: isOwner).where((e) => e.title.toLowerCase().contains(_query.toLowerCase())).toList()))
        .where((pair) => _query.isEmpty || pair.$2.isNotEmpty || pair.$1.title.toLowerCase().contains(_query.toLowerCase()))
        .toList();
    final menuCount = menuSections.fold<int>(0, (sum, s) => sum + s.visibleFor(isOwner: isOwner).length);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Menu', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
        leading: widget.onHome == null ? null : IconButton(icon: const Icon(Icons.arrow_back), onPressed: widget.onHome),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(12, 10, 12, 24),
        children: [
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [AppColors.heroStart, AppColors.heroEnd],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Expanded(child: BrandMark()),
                    CircleAvatar(
                      radius: 18,
                      backgroundColor: Colors.white.withValues(alpha: 0.18),
                      child: Text(
                        (user?.name.isNotEmpty ?? false) ? user!.name[0].toUpperCase() : '?',
                        style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Text(
                  user?.name ?? '',
                  style: const TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w800),
                ),
                Text(
                  user?.role ?? '',
                  style: TextStyle(color: Colors.white.withValues(alpha: 0.85), fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    _HeaderChip('${menuSections.length} sections', AppColors.chipMint),
                    const SizedBox(width: 8),
                    _HeaderChip('$menuCount menus', AppColors.chipSand),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _ShortcutTile(icon: Icons.home, label: 'Home', onTap: widget.onHome ?? () => Navigator.of(context).maybePop()),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _ShortcutTile(
                  icon: Icons.person,
                  label: 'Profile',
                  onTap: () => showProfileSheet(context, onHome: widget.onHome),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _ShortcutTile(icon: Icons.logout, label: 'Logout', onTap: () => confirmLogout(context)),
              ),
            ],
          ),
          const SizedBox(height: 12),
          AppCard(
            padding: EdgeInsets.zero,
            child: TextField(
              onChanged: (v) => setState(() => _query = v.trim()),
              decoration: const InputDecoration(
                hintText: 'Search menu...',
                prefixIcon: Icon(Icons.search),
                border: InputBorder.none,
                enabledBorder: InputBorder.none,
                focusedBorder: InputBorder.none,
              ),
            ),
          ),
          SectionTitle('All menus', trailing: CountBadge('${sections.length}')),
          if (sections.isEmpty) const InlineEmpty('No menu found.'),
          for (final (section, entries) in sections)
            _SectionTile(
              section: section,
              entries: entries,
              expanded: _query.isNotEmpty || _expanded.contains(section.key),
              onToggle: () => setState(() => _expanded.contains(section.key) ? _expanded.remove(section.key) : _expanded.add(section.key)),
            ),
        ],
      ),
    );
  }
}

class _HeaderChip extends StatelessWidget {
  const _HeaderChip(this.text, this.color);

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
    decoration: BoxDecoration(
      color: color.withValues(alpha: 0.22),
      borderRadius: BorderRadius.circular(8),
      border: Border.all(color: color.withValues(alpha: 0.5)),
    ),
    child: Text(
      text,
      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 12),
    ),
  );
}

class _ShortcutTile extends StatelessWidget {
  const _ShortcutTile({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => AppCard(
    onTap: onTap,
    padding: const EdgeInsets.symmetric(vertical: 14),
    child: Column(
      children: [
        ToneIcon(icon, tone: Tone.teal, size: 34),
        const SizedBox(height: 8),
        Text(label, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12.5)),
      ],
    ),
  );
}

class _SectionTile extends StatelessWidget {
  const _SectionTile({required this.section, required this.entries, required this.expanded, required this.onToggle});

  final MenuSection section;
  final List<MenuEntry> entries;
  final bool expanded;
  final VoidCallback onToggle;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      margin: const EdgeInsets.only(bottom: 10),
      padding: EdgeInsets.zero,
      child: Column(
        children: [
          InkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: onToggle,
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Row(
                children: [
                  ToneIcon(section.icon, tone: section.tone),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(section.title, style: const TextStyle(fontWeight: FontWeight.w800)),
                        Text('${entries.length} menus', style: const TextStyle(color: AppColors.muted, fontSize: 12)),
                      ],
                    ),
                  ),
                  AnimatedRotation(
                    turns: expanded ? 0.5 : 0,
                    duration: const Duration(milliseconds: 200),
                    child: const Icon(Icons.keyboard_arrow_down),
                  ),
                ],
              ),
            ),
          ),
          AnimatedSize(
            duration: const Duration(milliseconds: 220),
            curve: Curves.easeOutCubic,
            alignment: Alignment.topCenter,
            child: expanded ? _EntryList(entries: entries, tone: section.tone) : const SizedBox(width: double.infinity),
          ),
        ],
      ),
    );
  }
}

class _EntryList extends StatelessWidget {
  const _EntryList({required this.entries, required this.tone});

  final List<MenuEntry> entries;
  final Tone tone;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(10, 0, 10, 8),
    child: Column(
      children: [
        for (var i = 0; i < entries.length; i++) ...[
          if (i > 0) const Divider(indent: 48),
          ListTile(
            contentPadding: const EdgeInsets.symmetric(horizontal: 4),
            leading: ToneIcon(entries[i].icon, tone: tone, size: 32),
            title: Text(entries[i].title, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
            subtitle: Text(entries[i].title, style: const TextStyle(fontSize: 12)),
            trailing: const Icon(Icons.chevron_right),
            onTap: () => AppNavigator.openEntry(context, entries[i]),
          ),
        ],
      ],
    ),
  );
}

/// One section on its own page (used by "Reports" on the dashboard).
class MenuSectionScreen extends StatelessWidget {
  const MenuSectionScreen({super.key, required this.section});

  final MenuSection section;

  @override
  Widget build(BuildContext context) {
    final isOwner = context.watch<AuthProvider>().isOwner;
    final entries = section.visibleFor(isOwner: isOwner);
    return RefPage(
      title: section.title,
      headerTitle: section.title,
      headerSubtitle: '${entries.length} menus',
      children: [
        const SizedBox(height: 4),
        AppCard(
          padding: EdgeInsets.zero,
          child: _EntryList(entries: entries, tone: section.tone),
        ),
      ],
    );
  }
}
