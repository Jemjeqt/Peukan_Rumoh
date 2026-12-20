import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../config/app_theme.dart';
import '../cubits/auth_cubit.dart';
import '../cubits/profil_cubit.dart';
import '../cubits/profil_state.dart';
import '../models/profil.dart';
import '../widgets/app_card.dart';
import '../widgets/info_row.dart';
import '../widgets/info_view.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';
import 'pengaturan_sheet.dart';
import 'profil_form_page.dart';

/// Profil toko dalam mode baca. Dipakai juga sebagai satu-satunya halaman saat
/// akun belum aktif ([wajibLengkap]); di situ yang tampil adalah form kolom
/// yang masih kurang.
class ProfilPage extends StatelessWidget {
  final bool wajibLengkap;

  const ProfilPage({super.key, this.wajibLengkap = false});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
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
            return wajibLengkap
                ? _Lengkapi(profil: profil, isSaving: state.isSaving)
                : _Baca(profil: profil);
          },
        ),
      ),
    );
  }
}

class _Lengkapi extends StatelessWidget {
  final Profil profil;
  final bool isSaving;

  const _Lengkapi({required this.profil, required this.isSaving});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 16, 24, 40),
      children: [
        const PageHeader(title: 'Lengkapi dulu', subtitle: 'akun belum aktif'),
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
        const SizedBox(height: 20),
        ProfilForm(profil: profil, isSaving: isSaving, wajibLengkap: true),
        const SizedBox(height: 14),
        PillButton(
          label: 'Keluar',
          outlined: true,
          onPressed: () => context.read<AuthCubit>().logout(),
        ),
      ],
    );
  }
}

class _Baca extends StatelessWidget {
  final Profil profil;

  const _Baca({required this.profil});

  String _atauStrip(String? value) =>
      value == null || value.trim().isEmpty ? '-' : value;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final ditangguhkan = profil.suspendedUntil != null;
    const judul = TextStyle(
      fontSize: 26,
      fontWeight: FontWeight.w800,
      height: 1.08,
      letterSpacing: -1,
    );

    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 12, 24, 40),
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            AksiBulat(
              icon: Icons.arrow_back,
              tooltip: 'Kembali',
              onPressed: () => Navigator.of(context).pop(),
            ),
            AksiBulat(
              icon: Icons.settings_outlined,
              tooltip: 'Pengaturan',
              onPressed: () => showPengaturan(context),
            ),
          ],
        ),
        const SizedBox(height: 18),
        Row(
          children: [
            ProdukImage(url: profil.logoUrl, size: 64),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    profil.storeName,
                    style: judul,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  Text(
                    profil.name,
                    style: judul.copyWith(color: scheme.primary),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
        if (ditangguhkan) ...[
          const SizedBox(height: 20),
          _Penangguhan(profil: profil),
        ],
        const SizedBox(height: 20),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Expanded(
                    child: Text(
                      'Data toko',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                  TextButton.icon(
                    onPressed: () => Navigator.of(context).push(
                      MaterialPageRoute(builder: (_) => const ProfilFormPage()),
                    ),
                    icon: const Icon(Icons.edit_outlined, size: 18),
                    label: const Text('Ubah'),
                  ),
                ],
              ),
              InfoRow('Telepon', _atauStrip(profil.phone)),
              InfoRow('Alamat', _atauStrip(profil.address)),
              InfoRow('Deskripsi', _atauStrip(profil.storeDescription)),
            ],
          ),
        ),
        const SizedBox(height: 12),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Pemilik',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 6),
              InfoRow('Nama', profil.name),
              InfoRow('Email', profil.email),
              InfoRow('Status', ditangguhkan ? 'Ditangguhkan' : 'Aktif'),
            ],
          ),
        ),
      ],
    );
  }
}

class _Penangguhan extends StatelessWidget {
  final Profil profil;

  const _Penangguhan({required this.profil});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final muted = scheme.onSurfaceVariant;

    return Column(
      children: [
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
                                style: TextStyle(color: muted, fontSize: 12.5),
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
    );
  }
}
