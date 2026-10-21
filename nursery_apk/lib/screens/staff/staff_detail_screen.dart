import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/utils/formatters.dart';
import '../../models/staff.dart';
import '../../providers/auth_provider.dart';
import '../../providers/lookup_provider.dart';
import '../../services/staff_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import 'staff_form_screen.dart';
import 'staff_documents_screen.dart';

/// Pops `true` if the staff member was edited or removed.
class StaffDetailScreen extends StatefulWidget {
  const StaffDetailScreen({super.key, required this.staffId});

  final int staffId;

  @override
  State<StaffDetailScreen> createState() => _StaffDetailScreenState();
}

class _StaffDetailScreenState extends State<StaffDetailScreen> {
  final _view = GlobalKey<AsyncViewState<StaffMember>>();
  StaffMember? _staff;
  bool _changed = false;

  @override
  Widget build(BuildContext context) {
    final canManage = context.watch<AuthProvider>().permissions.manageStaff;
    final service = context.read<StaffService>();
    final editable = canManage && _staff != null && !_staff!.isOwner;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) Navigator.of(context).pop(_changed);
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(_staff?.name ?? 'Staff'),
          actions: [
            if (editable)
              IconButton(
                tooltip: 'Edit',
                icon: const Icon(Icons.edit_outlined),
                onPressed: () async {
                  final saved = await Navigator.of(context).push<bool>(
                    MaterialPageRoute(
                      builder: (_) => StaffFormScreen(staff: _staff),
                    ),
                  );
                  if (saved == true) {
                    _changed = true;
                    _view.currentState?.reload();
                  }
                },
              ),
            if (editable)
              IconButton(
                tooltip: 'Remove',
                icon: const Icon(Icons.person_remove_outlined),
                onPressed: () async {
                  final ok = await confirm(
                    context,
                    title: 'Remove ${_staff!.name}?',
                    message: 'They will no longer be able to sign in.',
                    confirmLabel: 'Remove',
                  );
                  if (!ok || !context.mounted) return;
                  final lookups = context.read<LookupProvider>();
                  final done = await runWithProgress(
                    context,
                    () => service.remove(widget.staffId).then((_) => true),
                    success: 'Staff member removed',
                  );
                  if (done == true && context.mounted) {
                    lookups.invalidate(staff: true);
                    Navigator.of(context).pop(true);
                  }
                },
              ),
          ],
        ),
        body: AsyncView<StaffMember>(
          key: _view,
          load: () async {
            final s = await service.show(widget.staffId);
            if (mounted) setState(() => _staff = s);
            return s;
          },
          builder: (context, s, _) {
            String? d(String key) => s.details[key]?.toString();
            return ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(16),
              children: [
                Center(
                  child: PersonAvatar(
                    name: s.name,
                    url: s.profileImageUrl,
                    radius: 44,
                  ),
                ),
                const SizedBox(height: 12),
                Center(
                  child: Text(
                    s.name,
                    style: Theme.of(context).textTheme.headlineSmall,
                  ),
                ),
                Center(
                  child: Text(
                    s.isOwner ? 'Nursery owner' : (d('job_title') ?? 'Staff'),
                  ),
                ),
                const SectionHeader('Contact'),
                if (!s.isOwner &&
                    (canManage ||
                        context.read<AuthProvider>().user?.id ==
                            widget.staffId))
                  ListTile(
                    leading: const Icon(Icons.folder_outlined),
                    title: const Text('Documents'),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) =>
                            StaffDocumentsScreen(staffId: widget.staffId),
                      ),
                    ),
                  ),
                InfoCard(
                  children: [
                    InfoRow('Email', s.email, icon: Icons.email_outlined),
                    InfoRow('Phone', d('phone'), icon: Icons.phone_outlined),
                    InfoRow(
                      'Rooms',
                      s.rooms.map((r) => r.name).join(', '),
                      icon: Icons.meeting_room_outlined,
                    ),
                  ],
                ),
                if (s.details.isNotEmpty || s.dbsExpiryDate != null) ...[
                  const SectionHeader('Employment'),
                  InfoCard(
                    children: [
                      InfoRow('Start date', d('start_date')),
                      InfoRow('Employment', d('employment_type')),
                      InfoRow('Qualification', d('qualification')),
                      InfoRow('DBS number', d('dbs_number')),
                      InfoRow(
                        'DBS expiry',
                        s.dbsExpiryDate == null
                            ? null
                            : Fmt.date(DateTime.tryParse(s.dbsExpiryDate!)),
                      ),
                      InfoRow(
                        'Training expiry',
                        s.trainingExpiryDate == null
                            ? null
                            : Fmt.date(
                                DateTime.tryParse(s.trainingExpiryDate!),
                              ),
                      ),
                      InfoRow(
                        'First aid expiry',
                        d('paediatric_first_aid_expiry'),
                      ),
                      InfoRow(
                        'Emergency contact',
                        [
                          d('emergency_contact_name'),
                          d('emergency_contact_phone'),
                        ].whereType<String>().join(' · '),
                      ),
                    ],
                  ),
                ],
              ],
            );
          },
        ),
      ),
    );
  }
}
