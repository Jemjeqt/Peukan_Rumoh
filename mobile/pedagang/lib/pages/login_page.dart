import 'package:material_ui/material_ui.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../cubits/auth_cubit.dart';
import '../cubits/auth_state.dart';
import '../widgets/app_text_field.dart';
import '../widgets/pill_button.dart';

/// Satu halaman dengan dua tab: Masuk dan Daftar (sesuai mockup v6).
class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  bool _isRegister = false;

  final _loginKey = GlobalKey<FormState>();
  final _registerKey = GlobalKey<FormState>();

  final _email = TextEditingController();
  final _password = TextEditingController();

  final _name = TextEditingController();
  final _regEmail = TextEditingController();
  final _regPassword = TextEditingController();
  final _phone = TextEditingController();
  final _address = TextEditingController();
  final _storeName = TextEditingController();

  @override
  void dispose() {
    for (final c in [
      _email,
      _password,
      _name,
      _regEmail,
      _regPassword,
      _phone,
      _address,
      _storeName,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  String? _required(String? value, {int? max}) {
    if (value == null || value.trim().isEmpty) return 'Wajib diisi';
    if (max != null && value.length > max) return 'Maksimal $max karakter';
    return null;
  }

  String? _emailRule(String? value) {
    final error = _required(value, max: 255);
    if (error != null) return error;
    return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(value!.trim())
        ? null
        : 'Format email tidak valid';
  }

  Future<void> _submitLogin() async {
    if (!_loginKey.currentState!.validate()) return;
    await context.read<AuthCubit>().login(_email.text.trim(), _password.text);
  }

  Future<void> _submitRegister() async {
    if (!_registerKey.currentState!.validate()) return;
    final ok = await context.read<AuthCubit>().register({
      'name': _name.text.trim(),
      'email': _regEmail.text.trim(),
      'password': _regPassword.text,
      'password_confirmation': _regPassword.text,
      'phone': _phone.text.trim(),
      'address': _address.text.trim(),
      'store_name': _storeName.text.trim(),
    });
    if (ok && mounted) {
      _email.text = _regEmail.text;
      setState(() => _isRegister = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return Scaffold(
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(24, 32, 24, 32),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                _isRegister ? 'Buka toko' : 'Masuk ke',
                style: const TextStyle(
                  fontSize: 40,
                  fontWeight: FontWeight.w800,
                  height: 1.05,
                ),
              ),
              Text(
                _isRegister ? 'di sini' : 'tokomu',
                style: TextStyle(
                  fontSize: 40,
                  fontWeight: FontWeight.w800,
                  height: 1.05,
                  color: scheme.primary,
                ),
              ),
              const SizedBox(height: 24),
              _tabs(),
              const SizedBox(height: 20),
              _isRegister ? _registerForm() : _loginForm(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _tabs() {
    final scheme = Theme.of(context).colorScheme;
    Widget tab(String label, bool selected, VoidCallback onTap) {
      return Expanded(
        child: GestureDetector(
          onTap: onTap,
          child: Container(
            height: 48,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: selected ? scheme.surface : Colors.transparent,
              borderRadius: BorderRadius.circular(26),
            ),
            child: Text(
              label,
              style: TextStyle(
                fontWeight: FontWeight.w700,
                color: selected ? scheme.onSurface : scheme.onSurfaceVariant,
              ),
            ),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: scheme.onSurface.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(30),
      ),
      child: Row(
        children: [
          tab('Masuk', !_isRegister, () => setState(() => _isRegister = false)),
          tab('Daftar', _isRegister, () => setState(() => _isRegister = true)),
        ],
      ),
    );
  }

  Widget _loginForm() {
    return Form(
      key: _loginKey,
      child: Column(
        children: [
          AppTextField(
            controller: _email,
            label: 'Email',
            keyboardType: TextInputType.emailAddress,
            validator: _emailRule,
          ),
          AppTextField(
            controller: _password,
            label: 'Password',
            obscure: true,
            validator: (v) => _required(v),
          ),
          const SizedBox(height: 6),
          BlocBuilder<AuthCubit, AuthState>(
            buildWhen: (a, b) => a.isLoading != b.isLoading,
            builder: (context, state) => PillButton(
              label: 'Masuk',
              isLoading: state.isLoading,
              onPressed: _submitLogin,
            ),
          ),
        ],
      ),
    );
  }

  Widget _registerForm() {
    return Form(
      key: _registerKey,
      child: Column(
        children: [
          AppTextField(
            controller: _name,
            label: 'Nama pemilik',
            validator: (v) => _required(v, max: 255),
          ),
          AppTextField(
            controller: _regEmail,
            label: 'Email',
            keyboardType: TextInputType.emailAddress,
            validator: _emailRule,
          ),
          AppTextField(
            controller: _phone,
            label: 'Telepon',
            keyboardType: TextInputType.phone,
            validator: (v) => _required(v, max: 20),
          ),
          AppTextField(
            controller: _storeName,
            label: 'Nama toko',
            validator: (v) => _required(v, max: 255),
          ),
          AppTextField(
            controller: _address,
            label: 'Alamat',
            validator: (v) => _required(v, max: 500),
          ),
          AppTextField(
            controller: _regPassword,
            label: 'Password',
            obscure: true,
            validator: (v) {
              final error = _required(v);
              if (error != null) return error;
              return v!.length < 6 ? 'Minimal 6 karakter' : null;
            },
          ),
          const SizedBox(height: 6),
          BlocBuilder<AuthCubit, AuthState>(
            buildWhen: (a, b) => a.isLoading != b.isLoading,
            builder: (context, state) => PillButton(
              label: 'Daftar sebagai Pedagang',
              isLoading: state.isLoading,
              onPressed: _submitRegister,
            ),
          ),
        ],
      ),
    );
  }
}
