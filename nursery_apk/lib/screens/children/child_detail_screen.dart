import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/theme/app_theme.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../models/child.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../services/operations_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../logs/log_form_screen.dart';
import 'child_day_logs_screen.dart';
import 'child_form_screen.dart';

/// Child profile. Pops `true` when the child was edited or deleted.
class ChildDetailScreen extends StatefulWidget {
  const ChildDetailScreen({super.key, required this.childId});

  final int childId;

  @override
  State<ChildDetailScreen> createState() => _ChildDetailScreenState();
}

class _ChildDetailScreenState extends State<ChildDetailScreen> {
  final _view = GlobalKey<AsyncViewState<ChildDetail>>();
  ChildDetail? _child;

  /// Today's register state (null while unknown): decides which of Sign in / Sign out is offered.
  bool? _signedIn;
  bool _changed = false;

  Future<void> _edit() async {
    if (_child == null) return;
    final saved = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => ChildFormScreen(child: _child)),
    );
    if (saved == true) {
      _changed = true;
      if (mounted) context.read<LookupProvider>().invalidate(children: true);
      _view.currentState?.reload();
    }
  }

  Future<void> _delete() async {
    final ok = await confirm(
      context,
      title: 'Delete ${_child?.summary.name ?? 'child'}?',
      message: 'The child and their records will be removed.',
    );
    if (!ok || !mounted) return;
    final service = context.read<NurseryService>();
    final lookups = context.read<LookupProvider>();
    final done = await runWithProgress(
      context,
      () => service.deleteChild(widget.childId).then((_) => true),
      success: 'Child deleted',
    );
    if (done == true && mounted) {
      lookups.invalidate(children: true);
      Navigator.of(context).pop(true);
    }
  }

  /// Whether the child is signed in today, from the dashboard register. Null if it cannot load.
  Future<bool?> _loadSignedIn(NurseryService service) async {
    try {
      final home = await service.home();
      for (final c in asMapList(home['children'])) {
        if (asInt(c['id']) == widget.childId) return asBool(c['is_signed_in']);
      }
    } catch (_) {
      // Both buttons stay available; the server still rejects a repeated sign in / out.
    }
    return null;
  }

  Future<void> _quickLog(
    String moduleKey, {
    Map<String, dynamic> extra = const {},
  }) async {
    final module = await context.read<LookupProvider>().module(moduleKey);
    if (module == null || !mounted) return;
    await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => LogFormScreen(
          module: module,
          initialValues: {
            'child_ids': [widget.childId],
            'room_id': _child?.summary.roomId,
            ...extra,
          },
        ),
      ),
    );
  }

  /// Today's logs of every type for this child (the day can be changed there).
  void _openLogs() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => ChildDayLogsScreen(
          childId: widget.childId,
          childName: _child?.summary.name ?? 'Child',
          roomId: _child?.summary.roomId,
        ),
      ),
    );
  }

  Future<void> _downloadPdf(String key) async {
    final ops = context.read<OperationsService>();
    final path = await runWithProgress(
      context,
      () => ops.downloadExport(key, id: widget.childId),
    );
    if (path != null) await OpenFilex.open(path);
  }

  Future<void> _openFile(RequiredFile file) async {
    if (file.id == null) {
      showMessage(context, file.url ?? 'File not available');
      return;
    }
    final service = context.read<NurseryService>();
    final path = await runWithProgress(
      context,
      () => service.downloadRequiredFile(file.id!, file.name),
    );
    if (path != null) await OpenFilex.open(path);
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<NurseryService>();
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) Navigator.of(context).pop(_changed);
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(_child?.summary.name ?? 'Child'),
          actions: [
            IconButton(
              tooltip: 'Edit',
              icon: const Icon(Icons.edit_outlined),
              onPressed: _edit,
            ),
            PopupMenuButton<String>(
              onSelected: (v) => switch (v) {
                'pdf' => _downloadPdf('child-profile.pdf'),
                'today' => _downloadPdf('child-today-logs.pdf'),
                'delete' => _delete(),
                _ => null,
              },
              itemBuilder: (_) => const [
                PopupMenuItem(value: 'pdf', child: Text('Profile PDF')),
                PopupMenuItem(value: 'today', child: Text("Today's logs PDF")),
                PopupMenuItem(value: 'delete', child: Text('Delete child')),
              ],
            ),
          ],
        ),
        body: AsyncView<ChildDetail>(
          key: _view,
          load: () async {
            final results = await Future.wait<Object?>([
              service.child(widget.childId),
              _loadSignedIn(service),
            ]);
            final child = results[0] as ChildDetail;
            if (mounted) {
              setState(() {
                _child = child;
                _signedIn = results[1] as bool?;
              });
            }
            return child;
          },
          builder: (context, child, _) => _ChildBody(
            child: child,
            signedIn: _signedIn,
            onQuickLog: _quickLog,
            onOpenLogs: _openLogs,
            onOpenFile: _openFile,
          ),
        ),
      ),
    );
  }
}

class _ChildBody extends StatelessWidget {
  const _ChildBody({
    required this.child,
    required this.signedIn,
    required this.onQuickLog,
    required this.onOpenLogs,
    required this.onOpenFile,
  });

  final ChildDetail child;
  final bool? signedIn;
  final Future<void> Function(String module, {Map<String, dynamic> extra})
  onQuickLog;
  final VoidCallback onOpenLogs;
  final ValueChanged<RequiredFile> onOpenFile;

  @override
  Widget build(BuildContext context) {
    final s = child.summary;
    final p = child.profile;
    final scheme = Theme.of(context).colorScheme;
    String? str(String key) => asString(p[key]);

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      children: [
        AppCard(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              PersonAvatar(name: s.name, url: s.photoUrl, radius: 34),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      s.name,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 19,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      [
                        s.roomName ?? 'No room',
                        str('age') ??
                            (s.dateOfBirth == null
                                ? null
                                : 'Born ${Fmt.date(s.dateOfBirth)}'),
                      ].whereType<String>().join(' · '),
                      style: const TextStyle(
                        color: AppColors.muted,
                        fontSize: 13,
                      ),
                    ),
                    const SizedBox(height: 8),
                    switch (signedIn) {
                      true => const StatusPill('Present', tone: Tone.green),
                      false => const StatusPill('Absent', tone: Tone.slate),
                      null => const StatusPill(
                        'Checking status…',
                        tone: Tone.slate,
                      ),
                    },
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            // A child who is in can only be signed out, and the other way round.
            Expanded(
              child: switch (signedIn) {
                true => _ActionTile(
                  icon: Icons.logout,
                  label: 'Sign out',
                  tone: Tone.orange,
                  onTap: () =>
                      onQuickLog('attendance', extra: {'type': 'sign_out'}),
                ),
                false => _ActionTile(
                  icon: Icons.login,
                  label: 'Sign in',
                  tone: Tone.green,
                  onTap: () =>
                      onQuickLog('attendance', extra: {'type': 'sign_in'}),
                ),
                // Status still loading: no button until we know which one is valid.
                null => const _ActionTile(
                  icon: Icons.how_to_reg_outlined,
                  label: 'Attendance',
                  tone: Tone.slate,
                ),
              },
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _ActionTile(
                icon: Icons.photo_camera_outlined,
                label: 'Photo',
                tone: Tone.blue,
                onTap: () => onQuickLog('photos'),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _ActionTile(
                icon: Icons.history,
                label: 'All logs',
                tone: Tone.purple,
                onTap: onOpenLogs,
              ),
            ),
          ],
        ),
        if (s.medicalAlerts.isNotEmpty) ...[
          const SizedBox(height: 16),
          Card(
            color: scheme.errorContainer,
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(
                        Icons.medical_information,
                        color: scheme.onErrorContainer,
                      ),
                      const SizedBox(width: 8),
                      Text(
                        'Medical alerts',
                        style: TextStyle(
                          color: scheme.onErrorContainer,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  ...s.medicalAlerts.map(
                    (a) => Text(
                      '• $a',
                      style: TextStyle(color: scheme.onErrorContainer),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
        const SectionHeader('Details'),
        InfoCard(
          children: [
            InfoRow('Gender', s.gender),
            InfoRow('Age', str('age')),
            InfoRow('First language', str('first_language')),
            InfoRow('Country of birth', str('country_of_birth')),
            InfoRow(
              'Toilet trained',
              asBool(p['child_toilet_trained']) ? 'Yes' : 'No',
            ),
            InfoRow('Booking from', str('booking_period_from')),
            InfoRow('Booking to', str('booking_period_to')),
          ],
        ),
        const SectionHeader('Parent / guardian'),
        if (child.parentFormUrl != null)
          OutlinedButton.icon(
            icon: const Icon(Icons.link),
            label: const Text('Copy parent enrolment link'),
            onPressed: () async {
              await Clipboard.setData(
                ClipboardData(text: child.parentFormUrl!),
              );
              if (context.mounted) {
                showMessage(context, 'Parent enrolment link copied');
              }
            },
          ),
        InfoCard(
          children: [
            InfoRow('Name', s.parentName, icon: Icons.person_outline),
            InfoRow(
              'Relationship',
              str('parent_relationship'),
              icon: Icons.family_restroom,
            ),
            InfoRow('Email', s.parentEmail, icon: Icons.email_outlined),
            InfoRow('Phone', s.parentPhone, icon: Icons.phone_outlined),
            InfoRow(
              'Address',
              str('parent_address'),
              icon: Icons.home_outlined,
            ),
            InfoRow(
              'SMS updates',
              asBool(p['parent_receives_text_messages']) ? 'Yes' : 'No',
              icon: Icons.sms_outlined,
            ),
          ],
        ),
        const SectionHeader('Emergency & collection'),
        InfoCard(
          children: [
            InfoRow(
              'Emergency contact',
              s.emergencyContactName,
              icon: Icons.contact_emergency_outlined,
            ),
            InfoRow(
              'Emergency phone',
              s.emergencyContactPhone,
              icon: Icons.phone_outlined,
            ),
            InfoRow(
              'Collected by',
              str('collection_name'),
              icon: Icons.directions_walk,
            ),
            InfoRow(
              'Collector phone',
              str('collection_phone'),
              icon: Icons.phone_outlined,
            ),
          ],
        ),
        const SectionHeader('Health'),
        InfoCard(
          children: [
            InfoRow('Medical notes', str('medical_notes')),
            InfoRow('Immunised', asBool(p['is_immunised']) ? 'Yes' : 'No'),
            InfoRow(
              'Allergies',
              asMapList(
                p['allergies'],
              ).map((a) => a['name']).whereType<String>().join(', '),
            ),
            InfoRow(
              'Conditions',
              asMapList(
                p['medical_conditions'],
              ).map((a) => a['name']).whereType<String>().join(', '),
            ),
            InfoRow(
              'Medication',
              asMapList(
                p['medications'],
              ).map((a) => a['name']).whereType<String>().join(', '),
            ),
            for (final d in child.doctors)
              InfoRow(
                'Doctor',
                [d['name'], d['phone']].whereType<String>().join(' · '),
              ),
          ],
        ),
        if (child.requiredItems.isNotEmpty) ...[
          const SectionHeader('Documents'),
          ...child.requiredItems.map(
            (item) => Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: ExpansionTile(
                leading: Icon(
                  item.files.isEmpty
                      ? Icons.folder_off_outlined
                      : Icons.folder_outlined,
                ),
                title: Text(item.name.isEmpty ? 'Document' : item.name),
                subtitle: Text(
                  '${item.files.length} file(s)${item.isPrimary ? ' · ID' : ''}',
                ),
                children: item.files
                    .map(
                      (f) => ListTile(
                        leading: const Icon(Icons.insert_drive_file_outlined),
                        title: Text(f.name),
                        onTap: () => onOpenFile(f),
                      ),
                    )
                    .toList(),
              ),
            ),
          ),
        ],
      ],
    );
  }
}

/// Square pastel button (icon over label), as in the dashboard quick actions.
/// Without [onTap] it is shown greyed out.
class _ActionTile extends StatelessWidget {
  const _ActionTile({
    required this.icon,
    required this.label,
    required this.tone,
    this.onTap,
  });

  final IconData icon;
  final String label;
  final Tone tone;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final enabled = onTap != null;
    return Opacity(
      opacity: enabled ? 1 : 0.55,
      child: Material(
        color: tone.bg,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
          side: BorderSide(color: tone.fg.withValues(alpha: 0.14)),
        ),
        child: InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 6),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(icon, color: tone.fg, size: 24),
                const SizedBox(height: 6),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 12.5,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
