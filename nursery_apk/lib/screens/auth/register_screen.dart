import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_exception.dart';
import '../../core/theme/app_theme.dart';
import '../../providers/auth_provider.dart';
import 'auth_widgets.dart';

/// Creates a nursery owner account + nursery (POST /auth/register).
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _form = GlobalKey<FormState>();
  final _c = {
    for (final key in ['name', 'email', 'password', 'password_confirmation', 'nursery_name', 'phone', 'city', 'country'])
      key: TextEditingController(),
  };
  bool _busy = false;
  bool _obscure = true;
  ApiException? _error;

  @override
  void dispose() {
    for (final c in _c.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    setState(() => _error = null);
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    try {
      // Timezone is left to the server default (the nursery can change it on the website).
      await context.read<AuthProvider>().register({
        for (final e in _c.entries)
          if (e.value.text.trim().isNotEmpty) e.key: e.value.text.trim(),
      });
      if (mounted) Navigator.of(context).popUntil((r) => r.isFirst);
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _error = e);
        _form.currentState!.validate();
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _field(String key, String label, IconData icon, {String? requiredMessage, bool obscure = false, TextInputType? keyboard}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          FieldLabel(label),
          TextFormField(
            controller: _c[key],
            obscureText: obscure && _obscure,
            keyboardType: keyboard,
            textCapitalization: keyboard == null && !obscure ? TextCapitalization.words : TextCapitalization.none,
            decoration: InputDecoration(prefixIcon: Icon(icon)),
            validator: (v) {
              if (requiredMessage != null && (v == null || v.trim().isEmpty)) return requiredMessage;
              if (key == 'email' && v != null && v.isNotEmpty && !v.contains('@')) return 'Enter a valid email';
              if (key == 'password' && (v ?? '').length < 8) return 'Password must be at least 8 characters';
              if (key == 'password_confirmation' && v != _c['password']!.text) return 'Passwords do not match';
              return _error?.fieldError(key);
            },
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return AuthLayout(
      showBack: true,
      title: 'Create account',
      subtitle: 'Set up your nursery and start recording daily care.',
      card: Form(
        key: _form,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Your nursery',
              style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: AppColors.ink),
            ),
            const SizedBox(height: 18),
            if (_error != null && _error!.errors.isEmpty) ...[AuthErrorBox(_error!.message), const SizedBox(height: 14)],
            _field('name', 'Your name', Icons.person_outline, requiredMessage: 'Name required'),
            _field('nursery_name', 'Nursery name', Icons.home_work_outlined, requiredMessage: 'Nursery name required'),
            _field('email', 'Email address', Icons.mail_outline, requiredMessage: 'Email required', keyboard: TextInputType.emailAddress),
            _field('phone', 'Phone (optional)', Icons.phone_outlined, keyboard: TextInputType.phone),
            _field('city', 'City', Icons.location_city_outlined),
            _field('country', 'Country', Icons.public),
            _field('password', 'Password', Icons.lock_outline, requiredMessage: 'Password required', obscure: true),
            _field(
              'password_confirmation',
              'Confirm password',
              Icons.lock_outline,
              requiredMessage: 'Confirm password required',
              obscure: true,
            ),
            Align(
              alignment: Alignment.centerLeft,
              child: TextButton.icon(
                onPressed: () => setState(() => _obscure = !_obscure),
                icon: Icon(_obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined, size: 18),
                label: Text(_obscure ? 'Show passwords' : 'Hide passwords'),
              ),
            ),
            const SizedBox(height: 6),
            FilledButton.icon(
              onPressed: _busy ? null : _submit,
              icon: _busy
                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : const Icon(Icons.person_add_alt_1_outlined, size: 20),
              label: const Text('Create account'),
            ),
            const SizedBox(height: 10),
            const Text(
              'We will email you a link to verify your address.',
              textAlign: TextAlign.center,
              style: TextStyle(color: AppColors.muted),
            ),
          ],
        ),
      ),
    );
  }
}
