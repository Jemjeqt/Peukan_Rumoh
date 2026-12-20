import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/produk_cubit.dart';
import '../cubits/produk_state.dart';
import '../models/produk.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/info_view.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';
import '../widgets/status_chip.dart';
import 'produk_form_page.dart';

class ProdukDetailPage extends StatefulWidget {
  final int produkId;

  const ProdukDetailPage({super.key, required this.produkId});

  @override
  State<ProdukDetailPage> createState() => _ProdukDetailPageState();
}

class _ProdukDetailPageState extends State<ProdukDetailPage> {
  @override
  void initState() {
    super.initState();
    context.read<ProdukCubit>().loadDetail(widget.produkId);
  }

  Future<void> _confirmDelete(Produk produk) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Hapus produk?'),
        content: Text('"${produk.name}" akan dihapus permanen.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    if (ok != true || !mounted) return;

    final deleted = await context.read<ProdukCubit>().deleteProduk(produk.id);
    if (deleted && mounted) Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        title: const Text(
          'Detail produk',
          style: TextStyle(fontWeight: FontWeight.w800),
        ),
      ),
      body: BlocBuilder<ProdukCubit, ProdukState>(
        builder: (context, state) {
          final detail = state.detail;

          if (detail == null || detail.produk.id != widget.produkId) {
            if (state.isDetailLoading) {
              return const Center(child: CircularProgressIndicator());
            }
            return InfoView(
              icon: Icons.cloud_off_outlined,
              text: state.errorText ?? 'Produk tidak ditemukan',
              onRetry: () =>
                  context.read<ProdukCubit>().loadDetail(widget.produkId),
            );
          }
          return _Content(
            detail: detail,
            isSaving: state.isSaving,
            onEdit: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => ProdukFormPage(produk: detail.produk),
              ),
            ),
            onDelete: () => _confirmDelete(detail.produk),
          );
        },
      ),
    );
  }
}

class _Content extends StatelessWidget {
  final ProdukDetail detail;
  final bool isSaving;
  final VoidCallback onEdit;
  final VoidCallback onDelete;

  const _Content({
    required this.detail,
    required this.isSaving,
    required this.onEdit,
    required this.onDelete,
  });

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final produk = detail.produk;

    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 0, 24, 32),
      children: [
        Center(child: ProdukImage(url: produk.imageUrl, size: 200)),
        const SizedBox(height: 20),
        Text(
          produk.name,
          style: const TextStyle(
            fontSize: 28,
            fontWeight: FontWeight.w800,
            height: 1.1,
          ),
        ),
        const SizedBox(height: 4),
        Text(produk.category, style: TextStyle(color: scheme.onSurfaceVariant)),
        const SizedBox(height: 12),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            StatusChip(
              produk.isActive ? 'Aktif' : 'Nonaktif',
              filled: produk.isActive,
            ),
            if (produk.isOutOfStock) const StatusChip('Habis'),
            if (produk.isLowStock) const StatusChip('Menipis'),
          ],
        ),
        if (produk.rejectionReason != null &&
            produk.rejectionReason!.isNotEmpty) ...[
          const SizedBox(height: 14),
          AppCard(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(Icons.info_outline, size: 20),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Dinonaktifkan otomatis: ${produk.rejectionReason}',
                    style: const TextStyle(height: 1.4),
                  ),
                ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 16),
        AppCard(
          child: Column(
            children: [
              _row(context, 'Harga', formatRupiah(produk.price)),
              _row(context, 'Stok', '${produk.stock}'),
              _row(context, 'Terjual', '${detail.totalSold}'),
              _row(context, 'Pendapatan', formatRupiah(detail.totalRevenue)),
              _row(
                context,
                'Rating',
                detail.averageRating == null
                    ? '-'
                    : detail.averageRating!.toStringAsFixed(1),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Deskripsi',
                style: TextStyle(fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 8),
              Text(produk.description, style: const TextStyle(height: 1.5)),
            ],
          ),
        ),
        const SizedBox(height: 22),
        const Text(
          'Ulasan pembeli',
          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 12),
        if (detail.reviews.isEmpty)
          Text(
            'Belum ada ulasan',
            style: TextStyle(color: scheme.onSurfaceVariant),
          )
        else
          for (final review in detail.reviews)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: AppCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          review.buyer,
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                        const Spacer(),
                        const Icon(Icons.star_rounded, size: 18),
                        Text(
                          ' ${review.rating}',
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                      ],
                    ),
                    if (review.comment != null &&
                        review.comment!.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Text(review.comment!),
                    ],
                  ],
                ),
              ),
            ),
        const SizedBox(height: 22),
        PillButton(label: 'Ubah produk', onPressed: onEdit),
        const SizedBox(height: 10),
        PillButton(
          label: 'Hapus produk',
          outlined: true,
          isLoading: isSaving,
          onPressed: onDelete,
        ),
      ],
    );
  }

  Widget _row(BuildContext context, String label, String value) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 6),
    child: Row(
      children: [
        Text(
          label,
          style: TextStyle(
            color: Theme.of(context).colorScheme.onSurfaceVariant,
          ),
        ),
        const Spacer(),
        Text(value, style: const TextStyle(fontWeight: FontWeight.w800)),
      ],
    ),
  );
}
