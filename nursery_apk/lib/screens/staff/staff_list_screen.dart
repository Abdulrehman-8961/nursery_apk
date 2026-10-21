import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/utils/formatters.dart';
import '../../models/room.dart';
import '../../models/staff.dart';
import '../../providers/auth_provider.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/paged_list_controller.dart';
import '../../services/staff_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/paged_list_view.dart';
import '../../widgets/state_views.dart';
import 'staff_detail_screen.dart';
import 'staff_form_screen.dart';

class StaffListScreen extends StatefulWidget {
  const StaffListScreen({super.key, this.switchAccount = false});
  final bool switchAccount;

  @override
  State<StaffListScreen> createState() => _StaffListScreenState();
}

class _StaffListScreenState extends State<StaffListScreen> {
  late final PagedListController<StaffMember> _list =
      PagedListController<StaffMember>(
        (page) => context.read<StaffService>().staff(page: page),
      )..refresh();
  final _invites = GlobalKey<AsyncViewState<List<StaffInvitation>>>();

  @override
  void dispose() {
    _list.dispose();
    super.dispose();
  }

  Future<void> _create() async {
    final saved = await Navigator.of(
      context,
    ).push<bool>(MaterialPageRoute(builder: (_) => const StaffFormScreen()));
    if (saved == true) {
      if (mounted) context.read<LookupProvider>().invalidate(staff: true);
      _list.refresh();
    }
  }

  Future<void> _invite() async {
    final rooms = await context.read<LookupProvider>().rooms();
    if (!mounted) return;
    final sent = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _InviteSheet(rooms: rooms),
    );
    if (sent == true) _invites.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) {
    final isOwner = context.watch<AuthProvider>().permissions.manageStaff;
    final staffList = PagedListView<StaffMember>(
      controller: _list,
      emptyIcon: Icons.badge_outlined,
      emptyMessage: 'No staff yet',
      itemBuilder: (context, s) => Card(
        child: ListTile(
          leading: PersonAvatar(name: s.name, url: s.profileImageUrl),
          title: Text(s.name),
          subtitle: Text(
            [
              s.isOwner ? 'Owner' : 'Staff',
              ...s.rooms.map((r) => r.name),
            ].join(' · '),
          ),
          trailing: const Icon(Icons.chevron_right),
          onTap: () async {
            if (widget.switchAccount) {
              if (s.isOwner || s.id == context.read<AuthProvider>().user?.id) {
                return;
              }
              final password = TextEditingController();
              final value = await showDialog<String>(
                context: context,
                builder: (dialog) => AlertDialog(
                  title: Text('Switch to ${s.name}'),
                  content: TextField(
                    controller: password,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'Staff password',
                    ),
                  ),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.pop(dialog),
                      child: const Text('Cancel'),
                    ),
                    FilledButton(
                      onPressed: () => Navigator.pop(dialog, password.text),
                      child: const Text('Switch'),
                    ),
                  ],
                ),
              );
              password.dispose();
              if (value == null || !context.mounted) return;
              final auth = context.read<AuthProvider>();
              final lookups = context.read<LookupProvider>();
              try {
                await auth.switchStaff(s.id, value);
                lookups.clear();
              } catch (e) {
                if (context.mounted) showError(context, e);
              }
              return;
            }
            final changed = await Navigator.of(context).push<bool>(
              MaterialPageRoute(
                builder: (_) => StaffDetailScreen(staffId: s.id),
              ),
            );
            if (changed == true) _list.refresh();
          },
        ),
      ),
    );

    if (!isOwner) {
      return Scaffold(
        appBar: AppBar(
          title: Text(widget.switchAccount ? 'Switch staff account' : 'Staff'),
        ),
        body: staffList,
      );
    }

    final service = context.read<StaffService>();
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Staff'),
          bottom: const TabBar(
            tabs: [
              Tab(text: 'Team'),
              Tab(text: 'Invitations'),
            ],
          ),
        ),
        floatingActionButton: Builder(
          builder: (context) => FloatingActionButton.extended(
            onPressed: () => DefaultTabController.of(context).index == 0
                ? _create()
                : _invite(),
            icon: const Icon(Icons.person_add_alt),
            label: const Text('Add'),
          ),
        ),
        body: TabBarView(
          children: [
            staffList,
            AsyncView<List<StaffInvitation>>(
              key: _invites,
              load: service.invitations,
              builder: (context, invites, reload) => invites.isEmpty
                  ? EmptyView(
                      message: 'No pending invitations',
                      icon: Icons.mail_outline,
                      action: FilledButton.tonalIcon(
                        onPressed: _invite,
                        icon: const Icon(Icons.send),
                        label: const Text('Invite staff'),
                      ),
                    )
                  : ListView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.all(16),
                      children: invites
                          .map(
                            (inv) => Card(
                              margin: const EdgeInsets.only(bottom: 8),
                              child: ListTile(
                                leading: const CircleAvatar(
                                  child: Icon(Icons.mail_outline),
                                ),
                                title: Text(inv.email),
                                subtitle: Text(
                                  'Expires ${Fmt.date(inv.expiresAt)}',
                                ),
                                trailing: IconButton(
                                  tooltip: 'Cancel invitation',
                                  icon: const Icon(Icons.close),
                                  onPressed: () async {
                                    final ok = await confirm(
                                      context,
                                      title:
                                          'Cancel invitation to ${inv.email}?',
                                      confirmLabel: 'Cancel invite',
                                    );
                                    if (!ok || !context.mounted) return;
                                    final done = await runWithProgress(
                                      context,
                                      () => service
                                          .cancelInvitation(inv.id)
                                          .then((_) => true),
                                    );
                                    if (done == true) reload();
                                  },
                                ),
                              ),
                            ),
                          )
                          .toList(),
                    ),
            ),
          ],
        ),
      ),
    );
  }
}

class _InviteSheet extends StatefulWidget {
  const _InviteSheet({required this.rooms});

  final List<Room> rooms;

  @override
  State<_InviteSheet> createState() => _InviteSheetState();
}

class _InviteSheetState extends State<_InviteSheet> {
  final _email = TextEditingController();
  List<int> _rooms = [];

  @override
  void dispose() {
    _email.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(
        16,
        0,
        16,
        MediaQuery.of(context).viewInsets.bottom + 16,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            'Invite staff member',
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 4),
          const Text(
            'They will receive an email link to create their account.',
          ),
          const SizedBox(height: 16),
          TextField(
            controller: _email,
            keyboardType: TextInputType.emailAddress,
            decoration: const InputDecoration(
              labelText: 'Email',
              prefixIcon: Icon(Icons.email_outlined),
            ),
          ),
          const SizedBox(height: 12),
          MultiSelectField<int>(
            label: 'Rooms *',
            icon: Icons.meeting_room_outlined,
            options: widget.rooms.map((r) => PickOption(r.id, r.name)).toList(),
            selected: _rooms,
            onChanged: (v) => setState(() => _rooms = v),
          ),
          const SizedBox(height: 16),
          FilledButton.icon(
            icon: const Icon(Icons.send),
            label: const Text('Send invitation'),
            onPressed: () async {
              if (!_email.text.contains('@') || _rooms.isEmpty) {
                showMessage(
                  context,
                  'Enter an email and choose at least one room.',
                );
                return;
              }
              final service = context.read<StaffService>();
              final message = await runWithProgress(
                context,
                () => service.invite(_email.text, _rooms),
              );
              if (message != null && context.mounted) {
                showMessage(context, message);
                Navigator.pop(context, true);
              }
            },
          ),
        ],
      ),
    );
  }
}
