import 'percakapan_page.dart';

import 'package:file_picker/file_picker.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/retur_cubit.dart';
import '../cubits/retur_state.dart';
import '../models/retur.dart';
import '../models/upload_file.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/app_text_field.dart';
import '../widgets/info_row.dart';
import '../widgets/info_view.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';
import '../widgets/riwayat_waktu.dart';
import '../widgets/status_chip.dart';

class ReturDetailPage extends StatefulWidget {
  final int returId;

  const ReturDetailPage({super.key, required this.returId});

  @override
  State<ReturDetailPage> createState() => _ReturDetailPageState();
}

class _ReturDetailPageState extends State<ReturDetailPage> {
  @override
  void initState() {
    super.initState();
    context.read<ReturCubit>().loadDetail(widget.returId);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        title: const Text(
          'Detail return',
          style: TextStyle(fontWeight: FontWeight.w800),
        ),
      ),
      body: BlocBuilder<ReturCubit, ReturState>(
        builder: (context, state) {
          final retur = state.detail;

          if (retur == null || retur.id != widget.returId) {
            if (state.isDetailLoading) {
              return const Center(child: CircularProgressIndicator());
            }
            return InfoView(
              icon: Icons.cloud_off_outlined,
              text: state.errorText ?? 'Return tidak ditemukan',
              onRetry: () =>
                  context.read<ReturCubit>().loadDetail(widget.returId),
            );
          }
          return _Content(retur: retur, isSaving: state.isSaving);
        },
      ),
    );
  }
}

class _Content extends StatelessWidget {
  final Retur retur;
  final bool isSaving;

  const _Content({required this.retur, required this.isSaving});

  Future<void> _tolak(BuildContext context) async {
    final alasan = await showDialog<String>(
      context: context,
      builder: (_) => const _TolakDialog(),
    );
    if (alasan == null || !context.mounted) return;
    await context.read<ReturCubit>().tolak(retur.id, alasan);
  }

  Future<void> _kirimBukti(BuildContext context) async {
    final picked = await FilePicker.pickFile(
      type: FileType.custom,
      allowedExtensions: formatBuktiRefund,
    );
    if (picked == null) return;

    final extension = picked.name.split('.').last.toLowerCase();
    if (!formatBuktiRefund.contains(extension)) {
      showMessage('Bukti harus berformat JPG atau PNG', isError: true);
      return;
    }

    final bytes = await picked.readAsBytes();
    if (bytes.length > maxBuktiRefund) {
      showMessage('Ukuran bukti maksimal 2 MB', isError: true);
      return;
    }
    if (!context.mounted) return;

    await context.read<ReturCubit>().kirimBuktiRefund(
      retur.id,
      UploadFile(name: picked.name, bytes: bytes),
    );
  }

  Future<void> _kirimPengganti(BuildContext context) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Kirim barang pengganti?'),
        content: const Text(
          'Stok setiap barang dikurangi dan kurir dipilih otomatis.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Kirim'),
          ),
        ],
      ),
    );
    if (ok != true || !context.mounted) return;
    await context.read<ReturCubit>().kirimPengganti(retur.id);
  }

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final cubit = context.read<ReturCubit>();
    final bukti = urlGambar(retur.evidenceUrl);
    final buktiRefund = urlGambar(retur.refundProofUrl);

    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 0, 24, 32),
      children: [
        Wrap(
          alignment: WrapAlignment.spaceBetween,
          crossAxisAlignment: WrapCrossAlignment.center,
          spacing: 12,
          runSpacing: 8,
          children: [
            Text(
              'Return ${retur.nomor}',
              style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800),
            ),
            StatusChip(retur.statusLabel, filled: retur.canDecide),
          ],
        ),
        const SizedBox(height: 16),
        AppCard(
          child: Column(
            children: [
              InfoRow('Pembeli', retur.buyer),
              if (retur.buyerEmail != null) InfoRow('Email', retur.buyerEmail!),
              if (retur.buyerPhone != null)
                InfoRow('Telepon', retur.buyerPhone!),
              if (retur.shippingAddress != null)
                InfoRow('Alamat', retur.shippingAddress!),
              InfoRow('Jenis', retur.typeLabel),
              InfoRow('Alasan', retur.reason),
              if (retur.kurir != null) InfoRow('Kurir penjemput', retur.kurir!),
              if (retur.replacementKurir != null)
                InfoRow('Kurir pengganti', retur.replacementKurir!),
              if (retur.rejectionNotes != null)
                InfoRow('Alasan penolakan', retur.rejectionNotes!),
            ],
          ),
        ),
        const SizedBox(height: 14),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Riwayat',
                style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
              ),
              const SizedBox(height: 12),
              RiwayatWaktu(retur.riwayat),
            ],
          ),
        ),
        const SizedBox(height: 14),
        _FotoBukti(label: 'Bukti foto dari pembeli', url: bukti),
        if (buktiRefund != null) ...[
          const SizedBox(height: 14),
          _FotoBukti(label: 'Bukti transfer refund', url: buktiRefund),
        ],
        const SizedBox(height: 14),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Barang',
                style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
              ),
              const SizedBox(height: 10),
              for (final item in retur.items)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Row(
                    children: [
                      ProdukImage(url: item.imageUrl, size: 46),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          item.productName,
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                      ),
                      Text('${item.quantity}×', style: TextStyle(color: muted)),
                    ],
                  ),
                ),
              if (retur.isRefund) ...[
                const Divider(),
                InfoRow(
                  'Total refund',
                  formatRupiah(retur.refundAmount),
                  strong: true,
                  keterangan: 'Mencakup ongkos kirim.',
                ),
              ],
            ],
          ),
        ),
        if (retur.autoApproveDeadline != null) ...[
          const SizedBox(height: 14),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.schedule, size: 18, color: muted),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Tanpa respons sebelum '
                  '${DateFormat('d MMM, HH:mm', 'id_ID').format(retur.autoApproveDeadline!.toLocal())}, '
                  'permohonan disetujui otomatis.',
                  style: TextStyle(color: muted, height: 1.4),
                ),
              ),
            ],
          ),
        ],
        const SizedBox(height: 22),
        if (retur.canDecide)
          Row(
            children: [
              Expanded(
                child: PillButton(
                  label: 'Setujui',
                  isLoading: isSaving,
                  onPressed: () => cubit.setujui(retur.id),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: PillButton(
                  label: 'Tolak',
                  outlined: true,
                  onPressed: isSaving ? null : () => _tolak(context),
                ),
              ),
            ],
          ),
        if (retur.canSendReplacement)
          PillButton(
            label: 'Kirim barang pengganti',
            isLoading: isSaving,
            onPressed: () => _kirimPengganti(context),
          ),
        if (retur.canSendRefund) ...[
          PillButton(
            label: 'Kirim bukti refund',
            isLoading: isSaving,
            onPressed: () => _kirimBukti(context),
          ),
        ],
        if (retur.buyerId != null) TombolChatPembeli(buyerId: retur.buyerId!),
      ],
    );
  }
}

class _FotoBukti extends StatelessWidget {
  final String label;
  final String? url;

  const _FotoBukti({required this.label, required this.url});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontWeight: FontWeight.w800)),
          const SizedBox(height: 10),
          if (url == null)
            Text('Tidak ada foto', style: TextStyle(color: muted))
          else
            ClipRRect(
              borderRadius: BorderRadius.circular(18),
              child: Image.network(
                url!,
                height: 200,
                width: double.infinity,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => SizedBox(
                  height: 120,
                  child: Center(
                    child: Text(
                      'Foto tidak bisa dimuat',
                      style: TextStyle(color: muted),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _TolakDialog extends StatefulWidget {
  const _TolakDialog();

  @override
  State<_TolakDialog> createState() => _TolakDialogState();
}

class _TolakDialogState extends State<_TolakDialog> {
  final _formKey = GlobalKey<FormState>();
  final _alasan = TextEditingController();

  @override
  void dispose() {
    _alasan.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Tolak return'),
      content: Form(
        key: _formKey,
        child: AppTextField(
          controller: _alasan,
          label: 'Alasan penolakan',
          maxLines: 3,
          validator: (v) {
            if (v == null || v.trim().isEmpty) return 'Wajib diisi';
            return v.length > 500 ? 'Maksimal 500 karakter' : null;
          },
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Batal'),
        ),
        TextButton(
          onPressed: () {
            if (_formKey.currentState!.validate()) {
              Navigator.pop(context, _alasan.text.trim());
            }
          },
          child: const Text('Tolak'),
        ),
      ],
    );
  }
}
