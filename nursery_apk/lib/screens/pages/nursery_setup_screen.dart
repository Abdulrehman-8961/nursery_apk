import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/sync/live_refresh.dart';
import '../../core/theme/app_theme.dart';
import '../../core/utils/json.dart';
import '../../models/room.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/ref_widgets.dart';
import '../rooms/rooms_screen.dart';
import '../compliance/web_form_screen.dart';
import '../../providers/auth_provider.dart';

/// Nursery details (GET /nursery) and its rooms.
class NurserySetupScreen extends StatefulWidget {
  const NurserySetupScreen({super.key});

  @override
  State<NurserySetupScreen> createState() => _NurserySetupScreenState();
}

class _NurserySetupScreenState extends State<NurserySetupScreen>
    with LiveRefresh<NurserySetupScreen> {
  Map<String, dynamic>? _nursery;
  List<Room> _rooms = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  Future<void> liveReload() => _load(silent: true);

  Future<void> _load({bool silent = false}) async {
    markLoading();
    if (!silent) setState(() => _loading = true);
    try {
      final service = context.read<NurseryService>();
      final lookups = context.read<LookupProvider>();
      final results = await Future.wait([
        service.nurseryInfo(),
        lookups.rooms(refresh: true),
      ]);
      if (!mounted) return;
      setState(() {
        _nursery = results[0] as Map<String, dynamic>;
        _rooms = results[1] as List<Room>;
      });
    } on ApiException catch (e) {
      if (mounted && !silent) showError(context, e);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final n = _nursery ?? const <String, dynamic>{};
    final openingDays = (n['opening_days'] as List? ?? const [])
        .map((e) => e.toString())
        .join(', ');
    return RefPage(
      title: 'Nursery Setup',
      headerTitle: asString(n['name']) ?? 'Nursery Setup',
      headerSubtitle: 'Nursery setup and configuration.',
      loading: _loading,
      onRefresh: _load,
      children: [
        if (context.watch<AuthProvider>().isOwner)
          OutlinedButton.icon(
            icon: const Icon(Icons.edit_outlined),
            label: const Text('Edit nursery setup'),
            onPressed: () async {
              final saved = await Navigator.of(context).push<bool>(
                MaterialPageRoute(
                  builder: (_) => const WebFormScreen(
                    resource: 'nursery',
                    endpoint: '/nursery',
                  ),
                ),
              );
              if (saved == true && context.mounted) {
                await context.read<AuthProvider>().refresh();
                _load();
              }
            },
          ),
        const SectionTitle('Details'),
        AppCard(
          child: Column(
            children: [
              InfoRow(
                'Address',
                asString(n['address']),
                icon: Icons.place_outlined,
              ),
              InfoRow(
                'City',
                asString(n['city']),
                icon: Icons.location_city_outlined,
              ),
              InfoRow(
                'Postcode',
                asString(n['postal_code']),
                icon: Icons.markunread_mailbox_outlined,
              ),
              InfoRow('Country', asString(n['country']), icon: Icons.public),
              InfoRow(
                'Phone',
                asString(n['phone']),
                icon: Icons.phone_outlined,
              ),
              InfoRow(
                'Timezone',
                asString(n['timezone']),
                icon: Icons.schedule,
              ),
              InfoRow(
                'Opening days',
                openingDays,
                icon: Icons.event_available_outlined,
              ),
            ],
          ),
        ),
        SectionTitle(
          'Current rooms',
          caption: '${_rooms.length} rooms',
          trailing: TextButton(
            onPressed: () async {
              await Navigator.of(context).push(
                MaterialPageRoute<void>(builder: (_) => const RoomsScreen()),
              );
              _load();
            },
            child: const Text('Manage'),
          ),
        ),
        for (final room in _rooms)
          AppCard(
            margin: const EdgeInsets.only(bottom: 8),
            child: Row(
              children: [
                const ToneIcon(Icons.meeting_room_outlined, tone: Tone.blue),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        room.name,
                        style: const TextStyle(fontWeight: FontWeight.w800),
                      ),
                      Text(
                        [
                          if (room.ageGroup != null) room.ageGroup!,
                          '${room.childrenCount ?? 0} children',
                          if (room.capacity != null)
                            'capacity ${room.capacity}',
                        ].join(' · '),
                        style: const TextStyle(
                          color: AppColors.muted,
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        const SizedBox(height: 8),
      ],
    );
  }
}
