import 'dart:io';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/json.dart';
import '../../models/child.dart';
import '../../models/room.dart';
import '../../providers/lookup_provider.dart';
import '../../services/nursery_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';
import '../../widgets/photo_header_card.dart';

/// Add or edit a child's main profile. The API keeps every field not sent here,
/// so the full website profile is never wiped by the app. Pops `true` when saved.
class ChildFormScreen extends StatefulWidget {
  const ChildFormScreen({super.key, this.child});

  final ChildDetail? child;

  @override
  State<ChildFormScreen> createState() => _ChildFormScreenState();
}

class _ChildFormScreenState extends State<ChildFormScreen> {
  static const _textKeys = [
    'name',
    'first_language',
    'parent_name',
    'parent_relationship',
    'parent_email',
    'parent_phone_prefix',
    'parent_phone',
    'parent_address',
    'emergency_contact_name',
    'emergency_contact_phone',
    'collection_name',
    'collection_phone',
    'medical_notes',
  ];

  final _form = GlobalKey<FormState>();
  late final Map<String, TextEditingController> _c;
  final Map<String, dynamic> _v = {};
  List<File> _photo = [];
  List<Room> _rooms = [];
  bool _saving = false;
  ApiException? _error;

  bool get _isEdit => widget.child != null;

  @override
  void initState() {
    super.initState();
    final p = widget.child?.profile ?? const <String, dynamic>{};
    _c = {for (final k in _textKeys) k: TextEditingController(text: asString(p[k]) ?? '')};

    // Phones are stored with the prefix applied; show only the local part next to the prefix.
    for (final key in ['parent_phone']) {
      final prefix = asString(p['${key}_prefix']);
      final phone = asString(p[key]) ?? '';
      if (prefix != null && phone.startsWith(prefix)) _c[key]!.text = phone.substring(prefix.length);
    }

    _v['room_id'] = asInt(p['room_id']) ?? widget.child?.summary.roomId;
    _v['gender'] = asString(p['gender']);
    _v['date_of_birth'] = asString(p['date_of_birth']);
    _v['booking_period_from'] = asString(p['booking_period_from']);
    _v['booking_period_to'] = asString(p['booking_period_to']);
    for (final key in [
      'parent_receives_text_messages',
      'emergency_contact_receives_text_messages',
      'child_toilet_trained',
      'is_immunised',
    ]) {
      _v[key] = asBool(p[key]);
    }

    context
        .read<LookupProvider>()
        .rooms()
        .then((rooms) {
          if (mounted) setState(() => _rooms = rooms);
        })
        .catchError((Object e) {
          if (mounted) showError(context, e);
          return null;
        });
  }

  @override
  void dispose() {
    for (final c in _c.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _saving = true;
      _error = null;
    });
    final data = <String, dynamic>{for (final e in _c.entries) e.key: e.value.text.trim().isEmpty ? null : e.value.text.trim(), ..._v};
    try {
      await context.read<NurseryService>().saveChild(data, id: widget.child?.id, photo: _photo.isEmpty ? null : _photo.first);
      if (!mounted) return;
      showMessage(context, _isEdit ? 'Child updated' : 'Child added');
      Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _error = e);
      _form.currentState!.validate();
      showError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Widget _text(String key, String label, {IconData? icon, bool required = false, TextInputType? keyboard, int lines = 1}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: TextFormField(
        controller: _c[key],
        keyboardType: keyboard,
        minLines: lines,
        maxLines: lines == 1 ? 1 : lines + 3,
        textCapitalization: keyboard == null ? TextCapitalization.words : TextCapitalization.none,
        decoration: InputDecoration(labelText: required ? '$label *' : label, prefixIcon: icon == null ? null : Icon(icon)),
        validator: (v) {
          if (required && (v == null || v.trim().isEmpty)) return '$label is required';
          return _error?.fieldError(key);
        },
      ),
    );
  }

  Widget _switch(String key, String label) => SwitchListTile(
    contentPadding: EdgeInsets.zero,
    title: Text(label),
    value: asBool(_v[key]),
    onChanged: (v) => setState(() => _v[key] = v),
  );

  @override
  Widget build(BuildContext context) {
    final roomValue = _rooms.any((r) => r.id == _v['room_id']) ? _v['room_id'] as int? : null;
    return Scaffold(
      appBar: AppBar(title: Text(_isEdit ? 'Edit child' : 'Add child')),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 120),
          children: [
            PhotoHeaderCard(
              name: _c['name']!,
              subtitle: _rooms.where((r) => r.id == _v['room_id']).map((r) => r.name).firstOrNull ?? 'No room selected',
              photoUrl: widget.child?.summary.photoUrl,
              picked: _photo.isEmpty ? null : _photo.first,
              emptyName: _isEdit ? 'Child' : 'New child',
              sheetTitle: 'Child photo',
              onPicked: (file) => setState(() => _photo = file == null ? [] : [file]),
            ),
            const SizedBox(height: 4),
            const SectionHeader('Child'),
            _text('name', 'Full name', icon: Icons.child_care, required: true),
            DropdownButtonFormField<int>(
              // Rebuilt once the rooms arrive, so the saved room shows as the selected value.
              key: ValueKey(_rooms.length),
              initialValue: roomValue,
              isExpanded: true,
              decoration: InputDecoration(
                labelText: 'Room *',
                prefixIcon: const Icon(Icons.meeting_room_outlined),
                errorText: _error?.fieldError('room_id'),
              ),
              items: _rooms.map((r) => DropdownMenuItem(value: r.id, child: Text(r.name))).toList(),
              validator: (v) => v == null ? 'Choose a room' : null,
              onChanged: (v) => setState(() => _v['room_id'] = v),
            ),
            const SizedBox(height: 14),
            DateField(label: 'Date of birth', value: _v['date_of_birth'], onChanged: (v) => setState(() => _v['date_of_birth'] = v)),
            const SizedBox(height: 14),
            DropdownButtonFormField<String?>(
              initialValue: const ['male', 'female', 'other'].contains(_v['gender']) ? _v['gender'] as String : null,
              decoration: const InputDecoration(labelText: 'Gender', prefixIcon: Icon(Icons.wc)),
              items: const [
                DropdownMenuItem(value: null, child: Text('Not set')),
                DropdownMenuItem(value: 'male', child: Text('Male')),
                DropdownMenuItem(value: 'female', child: Text('Female')),
                DropdownMenuItem(value: 'other', child: Text('Other')),
              ],
              onChanged: (v) => _v['gender'] = v,
            ),
            const SizedBox(height: 14),
            _text('first_language', 'First language', icon: Icons.translate),
            _switch('child_toilet_trained', 'Toilet trained'),
            const SectionHeader('Parent / guardian'),
            _text('parent_name', 'Name', icon: Icons.person_outline),
            _text('parent_relationship', 'Relationship', icon: Icons.family_restroom),
            _text('parent_email', 'Email', icon: Icons.email_outlined, keyboard: TextInputType.emailAddress),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(width: 110, child: _text('parent_phone_prefix', 'Code', keyboard: TextInputType.phone)),
                const SizedBox(width: 8),
                Expanded(
                  child: _text('parent_phone', 'Phone', icon: Icons.phone_outlined, keyboard: TextInputType.phone),
                ),
              ],
            ),
            _text('parent_address', 'Address', icon: Icons.home_outlined, keyboard: TextInputType.streetAddress, lines: 2),
            _switch('parent_receives_text_messages', 'Send SMS updates to parent'),
            const SectionHeader('Emergency contact'),
            _text('emergency_contact_name', 'Name', icon: Icons.contact_emergency_outlined),
            _text('emergency_contact_phone', 'Phone', icon: Icons.phone_outlined, keyboard: TextInputType.phone),
            _switch('emergency_contact_receives_text_messages', 'Send SMS updates to emergency contact'),
            const SectionHeader('Collection'),
            _text('collection_name', 'Authorised to collect', icon: Icons.directions_walk),
            _text('collection_phone', 'Collector phone', icon: Icons.phone_outlined, keyboard: TextInputType.phone),
            const SectionHeader('Health'),
            _text('medical_notes', 'Medical notes', icon: Icons.medical_information_outlined, keyboard: TextInputType.multiline, lines: 3),
            _switch('is_immunised', 'Immunised'),
            const SectionHeader('Booking'),
            DateField(
              label: 'Booking from',
              value: _v['booking_period_from'],
              onChanged: (v) => setState(() => _v['booking_period_from'] = v),
            ),
            const SizedBox(height: 14),
            DateField(label: 'Booking to', value: _v['booking_period_to'], onChanged: (v) => setState(() => _v['booking_period_to'] = v)),
            const SizedBox(height: 12),
            Text(
              'Allergies, consent forms, documents and other detailed records can be edited on the website.',
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton.icon(
            onPressed: _saving ? null : _save,
            icon: _saving
                ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
                : const Icon(Icons.check),
            label: Text(_isEdit ? 'Save changes' : 'Add child'),
          ),
        ),
      ),
    );
  }
}
