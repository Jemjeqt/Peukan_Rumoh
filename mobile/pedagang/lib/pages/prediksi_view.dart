import 'package:material_ui/material_ui.dart';

import '../models/prediksi.dart';
import '../widgets/app_card.dart';
import '../widgets/pill_button.dart';
import '../widgets/segmen_kontrol.dart';
import '../widgets/status_chip.dart';

class SegmenProduk extends StatelessWidget {
  final int index;
  final ValueChanged<int> onChanged;

  const SegmenProduk({super.key, required this.index, required this.onChanged});

  @override
  Widget build(BuildContext context) => SegmenKontrol(
    labels: const ['Katalog', 'Stok saya', 'Tren pasar'],
    index: index,
    onChanged: onChanged,
  );
}

class StokSayaView extends StatelessWidget {
  final List<PrediksiProduk> items;
  final List<BelumCukup> belumCukup;
  final VoidCallback onLihatTren;

  const StokSayaView({
    super.key,
    required this.items,
    required this.belumCukup,
    required this.onLihatTren,
  });

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    if (items.isEmpty) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Butuh riwayat minimal ${BelumCukup.minimalHari} hari. Data dihitung dari pesanan yang sudah dibayar.',
            style: TextStyle(color: muted, height: 1.45),
          ),
          const SizedBox(height: 14),
          for (final item in belumCukup) _BelumCukupTile(item: item),
          PillButton(
            label: 'Lihat tren pasar',
            outlined: true,
            onPressed: onLihatTren,
          ),
        ],
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (final item in items) _PrediksiTile(item: item),
        Text(
          'Prediksi 7 hari dari riwayat pesanan dibayar. Isi ulang = prediksi dikurangi stok. Diperbarui $tanggalContohPrediksi.',
          style: TextStyle(color: muted, fontSize: 12, height: 1.5),
        ),
      ],
    );
  }
}

class _PrediksiTile extends StatelessWidget {
  final PrediksiProduk item;

  const _PrediksiTile({required this.item});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final bertahan = item.bertahanHari < 1
        ? '< 1 hari'
        : '${item.bertahanHari.toStringAsFixed(1).replaceAll('.', ',')} hari';

    Widget kolom(String label, String nilai) => Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: TextStyle(color: muted, fontSize: 12)),
          const SizedBox(height: 3),
          Text(
            nilai,
            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14),
          ),
        ],
      ),
    );

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text(
                  item.nama,
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 17,
                  ),
                ),
                if (item.kenaikanPersen > 0) ...[
                  const SizedBox(width: 8),
                  Text(
                    '+${item.kenaikanPersen}%',
                    style: TextStyle(
                      color: muted,
                      fontWeight: FontWeight.w700,
                      fontSize: 12,
                    ),
                  ),
                ],
                const Spacer(),
                StatusChip(item.status, filled: item.status == 'Kritis'),
              ],
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                kolom('Stok', '${item.stok}'),
                kolom('7 hari', '${item.prediksi7Hari} unit'),
                kolom('Bertahan', bertahan),
                kolom(
                  'Isi ulang',
                  item.isiUlang == 0 ? 'Tidak perlu' : '${item.isiUlang} unit',
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _BelumCukupTile extends StatelessWidget {
  final BelumCukup item;

  const _BelumCukupTile({required this.item});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              item.nama,
              style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
            ),
            const SizedBox(height: 10),
            Text(
              'Riwayat ${item.hariRiwayat} dari ${BelumCukup.minimalHari} hari',
              style: TextStyle(color: scheme.onSurfaceVariant, fontSize: 12.5),
            ),
            const SizedBox(height: 6),
            ClipRRect(
              borderRadius: BorderRadius.circular(4),
              child: LinearProgressIndicator(
                value: item.hariRiwayat / BelumCukup.minimalHari,
                minHeight: 6,
                color: scheme.primary,
                backgroundColor: scheme.primary.withValues(alpha: 0.12),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class TrenPasarView extends StatelessWidget {
  final List<TrenKategori> items;

  const TrenPasarView({super.key, required this.items});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final primary = Theme.of(context).colorScheme.primary;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        AppCard(
          child: Column(
            children: [
              for (final item in items)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 10),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item.nama,
                              style: const TextStyle(
                                fontWeight: FontWeight.w800,
                                fontSize: 16,
                              ),
                            ),
                            Text(
                              '${item.jumlahToko} toko',
                              style: TextStyle(color: muted, fontSize: 12.5),
                            ),
                          ],
                        ),
                      ),
                      Column(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            '${item.persen > 0 ? '+' : ''}${item.persen}%',
                            style: const TextStyle(
                              fontWeight: FontWeight.w800,
                              fontSize: 21,
                            ),
                          ),
                          Text(
                            item.status.toUpperCase(),
                            style: TextStyle(
                              color: item.status == 'Naik' ? primary : muted,
                              fontSize: 10.5,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 0.9,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
        const SizedBox(height: 10),
        Text(
          'Data gabungan anonim dari minimal 3 toko. Diperbarui $tanggalContohPrediksi.',
          style: TextStyle(color: muted, fontSize: 12, height: 1.5),
        ),
      ],
    );
  }
}
