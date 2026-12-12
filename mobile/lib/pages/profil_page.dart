import 'package:file_picker/file_picker.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../config/app_theme.dart';
import '../cubits/auth_cubit.dart';
import '../cubits/profil_cubit.dart';
import '../cubits/profil_state.dart';
import '../cubits/theme_cubit.dart';
import '../models/profil.dart';
import '../models/upload_file.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/app_text_field.dart';
import '../widgets/info_view.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';

/// Profil toko, ganti password, tema, dan keluar. Dipakai juga sebagai satu-satunya
/// halaman saat akun belum aktif ([wajibLengkap]).
class ProfilPage extends StatelessWidget {
  final bool wajibLengkap;

  const ProfilPage({super.key, this.wajibLengkap = false});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: wajibLengkap
          ? null
          : AppBar(backgroundColor: Colors.transparent, elevation: 0),
      body: SafeArea(
        child: BlocBuilder<ProfilCubit, ProfilState>(
          builder: (context, state) {
            final profil = state.profil;
            if (profil == null) {
              if (state.isLoading) {
                return const Center(child: CircularProgressIndicator());
              }
              return InfoView(
                icon: Icons.cloud_off_outlined,
                text: state.errorText ?? 'Profil belum tersedia',
                onRetry: context.read<ProfilCubit>().load,
              );
            }
            return _Isi(
              profil: profil,
              isSaving: state.isSaving,
              wajibLengkap: wajibLengkap,
            );
          },
        ),
      ),
    );
  }
}

class _Isi extends StatefulWidget {
  final Profil profil;
  final bool isSaving;
  final bool wajibLengkap;

  const _Isi({
    required this.profil,
    required this.isSaving,
    required this.wajibLengkap,
  });

  @override
  State<_Isi> createState() => _IsiState();
}

class _IsiState extends State<_Isi> {
  final _profilKey = GlobalKey<FormState>();
  final _passwordKey = GlobalKey<FormState>();

  late final _name = TextEditingController(text: widget.profil.name);
  late final _email = TextEditingController(text: widget.profil.email);
  late final _phone = TextEditingController(text: widget.profil.phone);
  late final _address = TextEditingController(text: widget.profil.address);
  late final _storeName = TextEditingController(text: widget.profil.storeName);
  late final _storeDescription = TextEditingController(
    text: widget.profil.storeDescription,
  );

  final _lama = TextEditingController();
  final _baru = TextEditingController();
  final _konfirmasi = TextEditingController();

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
      _lama,
      _baru,
      _konfirmasi,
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
    if (!_profilKey.currentState!.validate()) return;

    final ok = await context.read<ProfilCubit>().simpan({
      'name': _name.text.trim(),
      'email': _email.text.trim(),
      'phone': _phone.text.trim(),
      'address': _address.text.trim(),
      'store_name': _storeName.text.trim(),
      'store_description': _storeDescription.text.trim(),
    }, _logo);

    if (ok && mounted) {
      setState(() => _logo = null);
      await context.read<AuthCubit>().checkLogin();
    }
  }

  Future<void> _ubahPassword() async {
    if (!_passwordKey.currentState!.validate()) return;

    final ok = await context.read<ProfilCubit>().ubahPassword(
      _lama.text,
      _baru.text,
      _konfirmasi.text,
    );
    if (ok) {
      _lama.clear();
      _baru.clear();
      _konfirmasi.clear();
    }
  }

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final profil = widget.profil;
    final scheme = Theme.of(context).colorScheme;
    final lengkapi = !profil.isApproved;
    final ditangguhkan = profil.suspendedUntil != null;
    bool tampil(String label) => !lengkapi || profil.missing.contains(label);

    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 16, 24, 40),
      children: [
        lengkapi
            ? const PageHeader(
                title: 'Lengkapi dulu',
                subtitle: 'akun belum aktif',
              )
            : ditangguhkan
            ? PageHeader(title: profil.storeName, subtitle: 'akun ditangguhkan')
            : const PageHeader(
                title: 'Profil toko',
                subtitle: 'Data akun dan toko',
              ),
        if (ditangguhkan) ...[
          const SizedBox(height: 16),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              color: scheme.blok,
              borderRadius: BorderRadius.circular(30),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Ditangguhkan sampai ${DateFormat('d MMM y, HH.mm', 'id_ID').format(profil.suspendedUntil!.toLocal())}',
                  style: TextStyle(
                    color: scheme.diBlok,
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'Produk Anda disembunyikan dari toko. Pesanan dan tugas yang sedang berjalan tetap harus diselesaikan.',
                  style: TextStyle(
                    color: scheme.diBlok.withValues(alpha: 0.75),
                    height: 1.45,
                  ),
                ),
              ],
            ),
          ),
          if (profil.pelanggaran.isNotEmpty) ...[
            const SizedBox(height: 12),
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Riwayat pelanggaran',
                    style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
                  ),
                  for (final p in profil.pelanggaran)
                    Padding(
                      padding: const EdgeInsets.only(top: 12),
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  p.label,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                                Text(
                                  'Pesanan ${p.nomorPesanan}',
                                  style: TextStyle(
                                    color: muted,
                                    fontSize: 12.5,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          if (p.createdAt != null)
                            Text(
                              DateFormat(
                                'd MMM y',
                                'id_ID',
                              ).format(p.createdAt!.toLocal()),
                              style: TextStyle(color: muted, fontSize: 12.5),
                            ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
          ],
        ],
        if (lengkapi) ...[
          const SizedBox(height: 16),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              color: scheme.blok,
              borderRadius: BorderRadius.circular(30),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Akun belum aktif',
                  style: TextStyle(
                    color: scheme.diBlok,
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  profil.missing.isEmpty
                      ? 'Simpan profil untuk memeriksa ulang.'
                      : 'Lengkapi: ${profil.missing.join(', ')}.',
                  style: TextStyle(
                    color: scheme.diBlok.withValues(alpha: 0.75),
                    height: 1.45,
                  ),
                ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 20),
        if (!lengkapi)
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
                        label: 'Pilih logo',
                        outlined: true,
                        onPressed: _pickLogo,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        if (!lengkapi) const SizedBox(height: 16),
        Form(
          key: _profilKey,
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
                label: 'Simpan profil',
                isLoading: widget.isSaving,
                onPressed: _simpan,
              ),
            ],
          ),
        ),
        if (!lengkapi) ...[
          const SizedBox(height: 28),
          const Text(
            'Ubah password',
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 12),
          Form(
            key: _passwordKey,
            child: Column(
              children: [
                AppTextField(
                  controller: _lama,
                  label: 'Password lama',
                  obscure: true,
                  validator: (v) => _required(v),
                ),
                AppTextField(
                  controller: _baru,
                  label: 'Password baru',
                  obscure: true,
                  validator: (v) {
                    final error = _required(v);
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
                PillButton(
                  label: 'Ubah password',
                  outlined: true,
                  isLoading: widget.isSaving,
                  onPressed: _ubahPassword,
                ),
              ],
            ),
          ),
          const SizedBox(height: 28),
          BlocBuilder<ThemeCubit, ThemeMode>(
            builder: (context, mode) => AppCard(
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 4),
              child: SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text(
                  'Mode gelap',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
                value: mode == ThemeMode.dark,
                onChanged: (_) => context.read<ThemeCubit>().toggleTheme(),
              ),
            ),
          ),
        ],
        const SizedBox(height: 14),
        PillButton(
          label: 'Keluar',
          outlined: true,
          onPressed: () {
            if (!widget.wajibLengkap) Navigator.of(context).pop();
            context.read<AuthCubit>().logout();
          },
        ),
      ],
    );
  }
}
