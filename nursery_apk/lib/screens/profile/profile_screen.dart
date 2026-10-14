import 'dart:io';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../providers/auth_provider.dart';
import '../../services/auth_service.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../core/theme/app_theme.dart';
import '../../widgets/photo_header_card.dart';
import '../../widgets/ref_widgets.dart';

/// View and update the signed-in user's name, email, password and photo.
class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  final _form = GlobalKey<FormState>();
  late final AuthProvider _auth = context.read<AuthProvider>();
  late final _name = TextEditingController(text: _auth.user?.name);
  late final _email = TextEditingController(text: _auth.user?.email);
  final _current = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  List<File> _photo = [];
  bool _saving = false;
  ApiException? _error;

  @override
  void dispose() {
    for (final c in [_name, _email, _current, _password, _confirm]) {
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
    try {
      final user = await context.read<AuthService>().updateProfile({
        'name': _name.text.trim(),
        'email': _email.text.trim(),
        if (_password.text.isNotEmpty) ...{
          'current_password': _current.text,
          'password': _password.text,
          'password_confirmation': _confirm.text,
        },
      }, photo: _photo.isEmpty ? null : _photo.first);
      _auth.updateUser(user);
      if (!mounted) return;
      _current.clear();
      _password.clear();
      _confirm.clear();
      setState(() => _photo = []);
      showMessage(context, 'Profile updated');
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
    final user = context.watch<AuthProvider>().user;
    final nursery = context.watch<AuthProvider>().nursery;
    return Scaffold(
      appBar: AppBar(title: const Text('My profile')),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            PhotoHeaderCard(
              name: _name,
              photoUrl: user?.profileImageUrl,
              picked: _photo.isEmpty ? null : _photo.first,
              subtitle: [nursery?.name, nursery?.timezone].whereType<String>().join(' · '),
              emptyName: 'Your name',
              sheetTitle: 'Profile photo',
              footer: user?.roleLabel == null ? null : StatusPill(user!.roleLabel, tone: Tone.teal),
              onPicked: (file) => setState(() => _photo = file == null ? [] : [file]),
            ),
            const SizedBox(height: 4),
            const SectionHeader('Account'),
            TextFormField(
              controller: _name,
              decoration: const InputDecoration(labelText: 'Name', prefixIcon: Icon(Icons.person_outline)),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Name is required' : _error?.fieldError('name'),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              decoration: const InputDecoration(labelText: 'Email', prefixIcon: Icon(Icons.email_outlined)),
              validator: (v) => (v == null || !v.contains('@')) ? 'Enter a valid email' : _error?.fieldError('email'),
            ),
            const SectionHeader('Change password (optional)'),
            TextFormField(
              controller: _current,
              obscureText: true,
              decoration: const InputDecoration(labelText: 'Current password', prefixIcon: Icon(Icons.lock_clock_outlined)),
              validator: (_) => _error?.fieldError('current_password'),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _password,
              obscureText: true,
              decoration: const InputDecoration(labelText: 'New password', prefixIcon: Icon(Icons.lock_outline)),
              validator: (v) => (v != null && v.isNotEmpty && v.length < 8) ? 'At least 8 characters' : _error?.fieldError('password'),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _confirm,
              obscureText: true,
              decoration: const InputDecoration(labelText: 'Confirm new password', prefixIcon: Icon(Icons.lock_outline)),
              validator: (v) => v != _password.text ? 'Passwords do not match' : null,
            ),
            const SizedBox(height: 20),
            FilledButton(onPressed: _saving ? null : _save, child: Text(_saving ? 'Saving…' : 'Save profile')),
          ],
        ),
      ),
    );
  }
}
