import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/profil_cubit.dart';
import '../cubits/profil_state.dart';
import '../widgets/app_text_field.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';

class UbahPasswordPage extends StatefulWidget {
  const UbahPasswordPage({super.key});

  @override
  State<UbahPasswordPage> createState() => _UbahPasswordPageState();
}

class _UbahPasswordPageState extends State<UbahPasswordPage> {
  final _formKey = GlobalKey<FormState>();
  final _lama = TextEditingController();
  final _baru = TextEditingController();
  final _konfirmasi = TextEditingController();

  @override
  void dispose() {
    _lama.dispose();
    _baru.dispose();
    _konfirmasi.dispose();
    super.dispose();
  }

  String? _wajib(String? value) =>
      value == null || value.isEmpty ? 'Wajib diisi' : null;

  Future<void> _simpan() async {
    if (!_formKey.currentState!.validate()) return;

    final ok = await context.read<ProfilCubit>().ubahPassword(
      _lama.text,
      _baru.text,
      _konfirmasi.text,
    );
    if (ok && mounted) Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(24, 12, 24, 40),
          children: [
            Align(
              alignment: Alignment.centerLeft,
              child: AksiBulat(
                icon: Icons.arrow_back,
                tooltip: 'Kembali',
                onPressed: () => Navigator.of(context).pop(),
              ),
            ),
            const SizedBox(height: 14),
            const PageHeader(title: 'Ubah', subtitle: 'password'),
            const SizedBox(height: 20),
            Form(
              key: _formKey,
              child: Column(
                children: [
                  AppTextField(
                    controller: _lama,
                    label: 'Password lama',
                    obscure: true,
                    validator: _wajib,
                  ),
                  AppTextField(
                    controller: _baru,
                    label: 'Password baru',
                    obscure: true,
                    validator: (v) {
                      final error = _wajib(v);
                      if (error != null) return error;
                      return v!.length < 8 ? 'Minimal 8 karakter' : null;
                    },
                  ),
                  AppTextField(
                    controller: _konfirmasi,
                    label: 'Konfirmasi password baru',
                    obscure: true,
                    validator: (v) =>
                        v == _baru.text ? null : 'Konfirmasi tidak cocok',
                  ),
                  BlocBuilder<ProfilCubit, ProfilState>(
                    buildWhen: (a, b) => a.isSaving != b.isSaving,
                    builder: (context, state) => PillButton(
                      label: 'Simpan password',
                      isLoading: state.isSaving,
                      onPressed: _simpan,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
