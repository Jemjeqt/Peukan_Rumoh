import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../config/app_theme.dart';
import '../cubits/transaksi_cubit.dart';
import '../cubits/transaksi_state.dart';
import '../models/transaksi.dart';
import '../utils/helpers.dart';
import '../widgets/ikon_keterangan.dart';
import '../widgets/app_card.dart';
import '../widgets/info_view.dart';
import '../widgets/lonceng_notifikasi.dart';
import '../widgets/page_header.dart';
import '../widgets/produk_image.dart';
import '../widgets/status_chip.dart';
import '../widgets/sync_status_bar.dart';
import 'pesanan_detail_page.dart';

class TransaksiPage extends StatelessWidget {
  final Widget? segmen;

  const TransaksiPage({super.key, this.segmen});

  /// 12 bulan terakhir, terbaru dulu. Format nilai Y-m, sama seperti API.
  static List<DateTime> _bulanTersedia() {
    final now = DateTime.now();
    return [for (var i = 0; i < 12; i++) DateTime(now.year, now.month - i)];
  }

  String _label(String? bulan) {
    if (bulan == null) return 'Semua bulan';
    return DateFormat('MMMM yyyy', 'id_ID').format(DateTime.parse('$bulan-01'));
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<TransaksiCubit, TransaksiState>(
      builder: (context, state) {
        final cubit = context.read<TransaksiCubit>();
        final scheme = Theme.of(context).colorScheme;
        final halaman = state.halaman;

        return RefreshIndicator(
          onRefresh: () => cubit.sync(notify: true),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(24, 24, 24, 120),
            children: [
              PageHeader(
                title: 'Transaksi',
                subtitle: 'Sudah dibayar',
                actions: const [LoncengNotifikasi()],
              ),
              if (segmen != null) ...[const SizedBox(height: 16), segmen!],
              SyncStatusBar(
                isOffline: state.isOffline,
                isSyncing: state.isSyncing,
                lastSync: state.lastSync,
              ),
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.all(22),
                decoration: BoxDecoration(
                  color: scheme.blok,
                  borderRadius: BorderRadius.circular(32),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          'Pendapatan ${_label(state.bulan)}',
                          style: TextStyle(
                            color: scheme.diBlok.withValues(alpha: 0.7),
                          ),
                        ),
                        IkonKeterangan(
                          'Dihitung menurut waktu bayar, tanpa ongkos kirim dan dana yang dikembalikan.',
                          warna: scheme.diBlok.withValues(alpha: 0.6),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      formatRupiah(halaman?.total ?? 0),
                      style: TextStyle(
                        fontSize: 32,
                        fontWeight: FontWeight.w800,
                        color: scheme.diBlok,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      '${halaman?.count ?? 0} transaksi',
                      style: TextStyle(
                        fontSize: 12.5,
                        color: scheme.diBlok.withValues(alpha: 0.7),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              DropdownButtonFormField<String?>(
                initialValue: state.bulan,
                isExpanded: true,
                items: [
                  const DropdownMenuItem<String?>(
                    value: null,
                    child: Text('Semua bulan'),
                  ),
                  for (final bulan in _bulanTersedia())
                    DropdownMenuItem<String?>(
                      value: DateFormat('yyyy-MM').format(bulan),
                      child: Text(_label(DateFormat('yyyy-MM').format(bulan))),
                    ),
                ],
                onChanged: cubit.setBulan,
              ),
              const SizedBox(height: 14),
              if (state.isLoading)
                const Padding(
                  padding: EdgeInsets.all(40),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (halaman == null)
                SizedBox(
                  height: 220,
                  child: InfoView(
                    icon: Icons.account_balance_wallet_outlined,
                    text: state.errorText ?? 'Belum ada transaksi',
                    onRetry: state.isOffline ? null : cubit.load,
                  ),
                )
              else if (halaman.items.isEmpty)
                const SizedBox(
                  height: 220,
                  child: InfoView(
                    icon: Icons.account_balance_wallet_outlined,
                    text: 'Belum ada transaksi',
                  ),
                )
              else ...[
                AppCard(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 8,
                  ),
                  child: Column(
                    children: [
                      for (final transaksi in halaman.items)
                        _TransaksiRow(transaksi: transaksi),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    TextButton(
                      onPressed: halaman.page > 1
                          ? () => cubit.ke(halaman.page - 1)
                          : null,
                      child: const Text('‹ Sebelumnya'),
                    ),
                    Text(
                      '${halaman.page} / ${halaman.lastPage}',
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                    TextButton(
                      onPressed: halaman.page < halaman.lastPage
                          ? () => cubit.ke(halaman.page + 1)
                          : null,
                      child: const Text('Berikutnya ›'),
                    ),
                  ],
                ),
              ],
            ],
          ),
        );
      },
    );
  }
}

class _TransaksiRow extends StatelessWidget {
  final Transaksi transaksi;

  const _TransaksiRow({required this.transaksi});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final tanggal = transaksi.paidAt == null
        ? ''
        : DateFormat(
            'd MMM, HH:mm',
            'id_ID',
          ).format(transaksi.paidAt!.toLocal());

    return InkWell(
      onTap: () => Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => PesananDetailPage(orderId: transaksi.id),
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 10),
        child: Row(
          children: [
            ProdukImage(
              url: transaksi.items.isEmpty
                  ? null
                  : transaksi.items.first.imageUrl,
              size: 54,
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    '${transaksi.nomor} · ${transaksi.buyer}',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 2),
                  Text(tanggal, style: TextStyle(fontSize: 12.5, color: muted)),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  formatRupiah(transaksi.amount),
                  style: TextStyle(
                    fontWeight: FontWeight.w800,
                    color: transaksi.refunded ? muted : null,
                    decoration: transaksi.refunded
                        ? TextDecoration.lineThrough
                        : null,
                  ),
                ),
                if (transaksi.refunded) ...[
                  const SizedBox(height: 6),
                  const StatusChip('Dana dikembalikan'),
                ],
              ],
            ),
            const SizedBox(width: 6),
            Icon(Icons.chevron_right_rounded, color: muted),
          ],
        ),
      ),
    );
  }
}
