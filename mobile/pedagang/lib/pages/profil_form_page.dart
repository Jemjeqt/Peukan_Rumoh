import 'package:file_picker/file_picker.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/auth_cubit.dart';
import '../cubits/profil_cubit.dart';
import '../cubits/profil_state.dart';
import '../models/profil.dart';
import '../models/upload_file.dart';
import '../utils/helpers.dart';
import '../widgets/app_text_field.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';

/// Layar "Ubah data toko", dibuka dari tombol Ubah di halaman Profil.
class ProfilFormPage extends StatelessWidget {
  const ProfilFormPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: BlocBuilder<ProfilCubit, ProfilState>(
          builder: (context, state) {
            final profil = state.profil;
            if (profil == null) return const SizedBox.shrink();
            return ListView(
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
                const PageHeader(title: 'Ubah', subtitle: 'data toko'),
                const SizedBox(height: 20),
                ProfilForm(
                  profil: profil,
                  isSaving: state.isSaving,
                  wajibLengkap: false,
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

/// Form data toko. Saat akun belum aktif ([wajibLengkap]) hanya kolom yang
/// masih kurang yang ditampilkan.
class ProfilForm extends StatefulWidget {
  final Profil profil;
  final bool isSaving;
  final bool wajibLengkap;

  const ProfilForm({
    super.key,
    required this.profil,
    required this.isSaving,
    required this.wajibLengkap,
  });

  @override
  State<ProfilForm> createState() => _ProfilFormState();
}

class _ProfilFormState extends State<ProfilForm> {
  final _formKey = GlobalKey<FormState>();

  late final _name = TextEditingController(text: widget.profil.name);
  late final _email = TextEditingController(text: widget.profil.email);
  late final _phone = TextEditingController(text: widget.profil.phone);
  late final _address = TextEditingController(text: widget.profil.address);
  late final _storeName = TextEditingController(text: widget.profil.storeName);
  late final _storeDescription = TextEditingController(
    text: widget.profil.storeDescription,
  );

  UploadFile? _logo;

  @override
  void dispose() {
    for (final c in [
      _name,
      _email,
      _phone,
      _address,
      _storeName,
      _storeDescription,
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

  String? _optional(String? value, int max) =>
      value != null && value.length > max ? 'Maksimal $max karakter' : null;

  String? _emailRule(String? value) {
    final error = _required(value, max: 255);
    if (error != null) return error;
    return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(value!.trim())
        ? null
        : 'Format email tidak valid';
  }

  Future<void> _pickLogo() async {
    final picked = await FilePicker.pickFile(
      type: FileType.custom,
      allowedExtensions: formatGambarProduk,
    );
    if (picked == null) return;

    final extension = picked.name.split('.').last.toLowerCase();
    if (!formatGambarProduk.contains(extension)) {
      showMessage('Logo harus berformat JPG, PNG, atau GIF', isError: true);
      return;
    }

    final bytes = await picked.readAsBytes();
    if (bytes.length > maxLogoToko) {
      showMessage('Ukuran logo maksimal 2 MB', isError: true);
      return;
    }

    setState(() => _logo = UploadFile(name: picked.name, bytes: bytes));
  }

  Future<void> _simpan() async {
    if (!_formKey.currentState!.validate()) return;

    final ok = await context.read<ProfilCubit>().simpan({
      'name': _name.text.trim(),
      'email': _email.text.trim(),
      'phone': _phone.text.trim(),
      'address': _address.text.trim(),
      'store_name': _storeName.text.trim(),
      'store_description': _storeDescription.text.trim(),
    }, _logo);

    if (!ok || !mounted) return;
    setState(() => _logo = null);
    await context.read<AuthCubit>().checkLogin();
    if (mounted && !widget.wajibLengkap) Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final profil = widget.profil;
    final lengkapi = widget.wajibLengkap;
    bool tampil(String label) => !lengkapi || profil.missing.contains(label);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (!lengkapi) ...[
          Row(
            children: [
              if (_logo != null)
                ClipRRect(
                  borderRadius: BorderRadius.circular(20),
                  child: Image.memory(
                    _logo!.bytes,
                    width: 80,
                    height: 80,
                    fit: BoxFit.cover,
                  ),
                )
              else
                ProdukImage(url: profil.logoUrl, size: 80),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _logo == null
                          ? 'Logo toko'
                          : '${_logo!.name} (${_logo!.sizeText})',
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 8),
                    SizedBox(
                      width: 160,
                      child: PillButton(
                        label: _logo == null ? 'Ganti logo' : 'Pilih ulang',
                        outlined: true,
                        onPressed: _pickLogo,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
        ],
        Form(
          key: _formKey,
          child: Column(
            children: [
              if (!lengkapi) ...[
                AppTextField(
                  controller: _name,
                  label: 'Nama pemilik',
                  validator: (v) => _required(v, max: 255),
                ),
                AppTextField(
                  controller: _email,
                  label: 'Email',
                  keyboardType: TextInputType.emailAddress,
                  validator: _emailRule,
                ),
              ],
              if (tampil('Nomor telepon'))
                AppTextField(
                  controller: _phone,
                  label: 'Telepon',
                  keyboardType: TextInputType.phone,
                  validator: (v) => _optional(v, 20),
                ),
              if (tampil('Alamat'))
                AppTextField(
                  controller: _address,
                  label: 'Alamat',
                  maxLines: 2,
                  validator: (v) => _optional(v, 500),
                ),
              if (tampil('Nama toko'))
                AppTextField(
                  controller: _storeName,
                  label: 'Nama toko',
                  validator: (v) => _required(v, max: 255),
                ),
              if (tampil('Deskripsi toko'))
                AppTextField(
                  controller: _storeDescription,
                  label: 'Deskripsi toko',
                  maxLines: 3,
                  validator: (v) => _optional(v, 1000),
                ),
              PillButton(
                label: 'Simpan perubahan',
                isLoading: widget.isSaving,
                onPressed: _simpan,
              ),
            ],
          ),
        ),
      ],
    );
  }
}
