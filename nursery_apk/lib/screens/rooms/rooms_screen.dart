import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../models/room.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/feedback.dart';
import '../../widgets/state_views.dart';

/// Rooms list with add / edit. Rooms are hidden rather than deleted (as on the website).
class RoomsScreen extends StatefulWidget {
  const RoomsScreen({super.key});

  @override
  State<RoomsScreen> createState() => _RoomsScreenState();
}

class _RoomsScreenState extends State<RoomsScreen> {
  final _view = GlobalKey<AsyncViewState<List<Room>>>();

  Future<void> _edit([Room? room]) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _RoomForm(room: room),
    );
    if (saved == true) {
      if (mounted) context.read<LookupProvider>().invalidate(rooms: true);
      _view.currentState?.reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    final service = context.read<NurseryService>();
    return Scaffold(
      appBar: AppBar(title: const Text('Rooms')),
      floatingActionButton: FloatingActionButton.extended(onPressed: _edit, icon: const Icon(Icons.add), label: const Text('Add room')),
      body: AsyncView<List<Room>>(
        key: _view,
        load: () => service.rooms(includeHidden: true),
        builder: (context, rooms, _) => rooms.isEmpty
            ? const EmptyView(message: 'No rooms yet', icon: Icons.meeting_room_outlined)
            : ListView.separated(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
                itemCount: rooms.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (context, i) {
                  final r = rooms[i];
                  return Card(
                    child: ListTile(
                      leading: CircleAvatar(child: Icon(r.isVisible ? Icons.meeting_room_outlined : Icons.visibility_off_outlined)),
                      title: Text(r.name),
                      subtitle: Text(
                        [
                          if (r.ageGroup != null) r.ageGroup!,
                          '${r.childrenCount ?? 0} children',
                          '${r.staffCount ?? 0} staff',
                          if (r.capacity != null) 'capacity ${r.capacity}',
                          if (!r.isVisible) 'hidden',
                        ].join(' · '),
                      ),
                      trailing: const Icon(Icons.edit_outlined),
                      onTap: () => _edit(r),
                    ),
                  );
                },
              ),
      ),
    );
  }
}

class _RoomForm extends StatefulWidget {
  const _RoomForm({this.room});

  final Room? room;

  @override
  State<_RoomForm> createState() => _RoomFormState();
}

class _RoomFormState extends State<_RoomForm> {
  final _form = GlobalKey<FormState>();
  late final _name = TextEditingController(text: widget.room?.name);
  late final _capacity = TextEditingController(text: widget.room?.capacity?.toString());
  late final _ageGroup = TextEditingController(text: widget.room?.ageGroup);
  late final _description = TextEditingController(text: widget.room?.shortDescription);
  late bool _visible = widget.room?.isVisible ?? true;
  bool _saving = false;
  ApiException? _error;

  @override
  void dispose() {
    for (final c in [_name, _capacity, _ageGroup, _description]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _saving = true);
    try {
      await context.read<NurseryService>().saveRoom({
        'name': _name.text.trim(),
        'capacity': int.tryParse(_capacity.text.trim()),
        'age_group': _ageGroup.text.trim().isEmpty ? null : _ageGroup.text.trim(),
        'short_description': _description.text.trim().isEmpty ? null : _description.text.trim(),
        'is_visible': _visible,
      }, id: widget.room?.id);
      if (mounted) Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _error = e);
      _form.currentState!.validate();
      showError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, MediaQuery.of(context).viewInsets.bottom + 16),
      child: Form(
        key: _form,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(widget.room == null ? 'Add room' : 'Edit room', style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 16),
            TextFormField(
              controller: _name,
              decoration: const InputDecoration(labelText: 'Name *'),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Name is required' : _error?.fieldError('name'),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _capacity,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(labelText: 'Capacity'),
              validator: (_) => _error?.fieldError('capacity'),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _ageGroup,
              decoration: const InputDecoration(labelText: 'Age group (e.g. 2-3 years)'),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _description,
              decoration: const InputDecoration(labelText: 'Short description'),
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Visible on dashboard'),
              value: _visible,
              onChanged: (v) => setState(() => _visible = v),
            ),
            const SizedBox(height: 8),
            FilledButton(onPressed: _saving ? null : _save, child: Text(_saving ? 'Saving…' : 'Save')),
          ],
        ),
      ),
    );
  }
}
