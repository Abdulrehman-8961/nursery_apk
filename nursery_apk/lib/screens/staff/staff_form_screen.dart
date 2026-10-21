import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/utils/json.dart';
import '../../models/room.dart';
import '../../models/staff.dart';
import '../../providers/lookup_provider.dart';
import '../../services/staff_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/form_fields.dart';

/// Owner only: create a staff login, or edit an existing staff member. Pops `true` when saved.
class StaffFormScreen extends StatefulWidget {
  const StaffFormScreen({super.key, this.staff});

  final StaffMember? staff;

  @override
  State<StaffFormScreen> createState() => _StaffFormScreenState();
}

class _StaffFormScreenState extends State<StaffFormScreen> {
  static const _detailKeys = [
    'phone',
    'job_title',
    'qualification',
    'dbs_number',
    'emergency_contact_name',
    'emergency_contact_phone',
    'preferred_name',
    'address',
    'national_insurance_number',
    'employment_type',
    'emergency_contact_relationship',
    'notes',
  ];

  final _form = GlobalKey<FormState>();
  late final _name = TextEditingController(text: widget.staff?.name);
  final _email = TextEditingController();
  final _password = TextEditingController();
  late final Map<String, TextEditingController> _details = {
    for (final k in _detailKeys)
      k: TextEditingController(text: asString(widget.staff?.details[k])),
  };
  late String? _startDate = asString(widget.staff?.details['start_date']);
  late String? _birthDate = asString(widget.staff?.details['date_of_birth']);
  late String? _firstAidExpiry = asString(
    widget.staff?.details['paediatric_first_aid_expiry'],
  );
  late String? _dbsExpiry = widget.staff?.dbsExpiryDate;
  late String? _trainingExpiry = widget.staff?.trainingExpiryDate;
  late List<int> _roomIds = widget.staff?.rooms.map((r) => r.id).toList() ?? [];
  List<Room> _rooms = [];
  bool _saving = false;
  ApiException? _error;

  bool get _isEdit => widget.staff != null;

  @override
  void initState() {
    super.initState();
    context
        .read<LookupProvider>()
        .rooms()
        .then((r) {
          if (mounted) setState(() => _rooms = r);
        })
        .catchError(
          (Object _) => null,
        ); // Room list stays empty if it cannot load.
  }

  @override
  void dispose() {
    for (final c in [_name, _email, _password, ..._details.values]) {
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
    final details = <String, dynamic>{
      for (final e in _details.entries)
        e.key: e.value.text.trim().isEmpty ? null : e.value.text.trim(),
      'start_date': _startDate,
      'date_of_birth': _birthDate,
      'paediatric_first_aid_expiry': _firstAidExpiry,
    };
    final service = context.read<StaffService>();
    try {
      if (_isEdit) {
        await service.update(widget.staff!.id, {
          'name': _name.text.trim(),
          'dbs_expiry_date': _dbsExpiry,
          'training_certificate_expiry_date': _trainingExpiry,
          'rooms': _roomIds,
          'staff_profile_details': details,
        });
      } else {
        await service.create({
          'name': _name.text.trim(),
          'email': _email.text.trim(),
          'password': _password.text,
          'password_confirmation': _password.text,
          'rooms': _roomIds,
          'staff_profile_details': {
            'phone': details['phone'],
            'job_title': details['job_title'],
            'start_date': _startDate,
          },
        });
      }
      if (!mounted) return;
      context.read<LookupProvider>().invalidate(staff: true);
      showMessage(
        context,
        _isEdit ? 'Staff member updated' : 'Staff member created',
      );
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

  Widget _detail(
    String key,
    String label,
    IconData icon, {
    TextInputType? keyboard,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: TextFormField(
      controller: _details[key],
      keyboardType: keyboard,
      decoration: InputDecoration(labelText: label, prefixIcon: Icon(icon)),
    ),
  );

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(_isEdit ? 'Edit staff member' : 'New staff login'),
      ),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 120),
          children: [
            TextFormField(
              controller: _name,
              decoration: const InputDecoration(
                labelText: 'Full name *',
                prefixIcon: Icon(Icons.person_outline),
              ),
              validator: (v) => (v == null || v.trim().isEmpty)
                  ? 'Name is required'
                  : _error?.fieldError('name'),
            ),
            const SizedBox(height: 12),
            if (!_isEdit) ...[
              TextFormField(
                controller: _email,
                keyboardType: TextInputType.emailAddress,
                decoration: const InputDecoration(
                  labelText: 'Email *',
                  prefixIcon: Icon(Icons.email_outlined),
                ),
                validator: (v) => (v == null || !v.contains('@'))
                    ? 'Enter a valid email'
                    : _error?.fieldError('email'),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _password,
                obscureText: true,
                decoration: const InputDecoration(
                  labelText: 'Temporary password *',
                  prefixIcon: Icon(Icons.lock_outline),
                ),
                validator: (v) => (v == null || v.length < 8)
                    ? 'At least 8 characters'
                    : _error?.fieldError('password'),
              ),
              const SizedBox(height: 12),
            ],
            MultiSelectField<int>(
              label: 'Rooms',
              icon: Icons.meeting_room_outlined,
              options: _rooms.map((r) => PickOption(r.id, r.name)).toList(),
              selected: _roomIds,
              errorText: _error?.fieldError('rooms'),
              onChanged: (v) => setState(() => _roomIds = v),
            ),
            const SectionHeader('Profile'),
            _detail('job_title', 'Job title', Icons.work_outline),
            _detail(
              'phone',
              'Phone',
              Icons.phone_outlined,
              keyboard: TextInputType.phone,
            ),
            DateField(
              label: 'Start date',
              value: _startDate,
              onChanged: (v) => setState(() => _startDate = v),
            ),
            if (_isEdit) ...[
              const SizedBox(height: 12),
              _detail('preferred_name', 'Preferred name', Icons.person_outline),
              DateField(
                label: 'Date of birth',
                value: _birthDate,
                onChanged: (v) => setState(() => _birthDate = v),
              ),
              const SizedBox(height: 12),
              _detail('address', 'Address', Icons.home_outlined),
              _detail(
                'national_insurance_number',
                'National Insurance number',
                Icons.badge_outlined,
              ),
              _detail('employment_type', 'Employment type', Icons.work_outline),
              _detail('qualification', 'Qualification', Icons.school_outlined),
              _detail(
                'emergency_contact_name',
                'Emergency contact',
                Icons.contact_emergency_outlined,
              ),
              _detail(
                'emergency_contact_relationship',
                'Emergency contact relationship',
                Icons.family_restroom,
              ),
              _detail(
                'emergency_contact_phone',
                'Emergency phone',
                Icons.phone_outlined,
                keyboard: TextInputType.phone,
              ),
              const SectionHeader('Checks'),
              _detail('dbs_number', 'DBS number', Icons.verified_outlined),
              DateField(
                label: 'DBS expiry',
                value: _dbsExpiry,
                onChanged: (v) => setState(() => _dbsExpiry = v),
              ),
              const SizedBox(height: 12),
              DateField(
                label: 'Training certificate expiry',
                value: _trainingExpiry,
                onChanged: (v) => setState(() => _trainingExpiry = v),
              ),
              const SizedBox(height: 12),
              DateField(
                label: 'Paediatric first aid expiry',
                value: _firstAidExpiry,
                onChanged: (v) => setState(() => _firstAidExpiry = v),
              ),
              const SizedBox(height: 12),
              _detail('notes', 'Notes', Icons.notes),
            ],
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton(
            onPressed: _saving ? null : _save,
            child: Text(_saving ? 'Saving…' : 'Save'),
          ),
        ),
      ),
    );
  }
}
