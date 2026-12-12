import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../config/app_theme.dart';
import '../config/fitur.dart';
import '../cubits/auth_cubit.dart';
import '../cubits/dashboard_cubit.dart';
import '../cubits/dashboard_state.dart';
import '../models/dashboard.dart';
import '../models/prediksi.dart';
import '../models/pesanan.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/bar_chart_mini.dart';
import '../widgets/info_view.dart';
import '../widgets/judul_bagian.dart';
import '../widgets/lonceng_notifikasi.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';
import '../widgets/status_chip.dart';
import '../widgets/sync_status_bar.dart';
import 'profil_page.dart';

class DashboardPage extends StatelessWidget {
  const DashboardPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<DashboardCubit, DashboardState>(
      builder: (context, state) {
        final data = state.dashboard;

        if (data == null) {
          if (state.isLoading) {
            return const Center(child: CircularProgressIndicator());
          }
          return InfoView(
            icon: Icons.cloud_off_outlined,
            text: state.errorText ?? 'Belum ada data',
            onRetry: context.read<DashboardCubit>().load,
          );
        }

        return RefreshIndicator(
          onRefresh: () => context.read<DashboardCubit>().sync(notify: true),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(24, 24, 24, 120),
            children: [
              _Header(state: state),
              if (data.suspendedUntil != null) ...[
                const SizedBox(height: 14),
                _BannerDitangguhkan(sampai: data.suspendedUntil!),
              ],
              const SizedBox(height: 20),
              if (fiturPrediksiAktif) ...[
                const _StokPerluDiisiCard(),
                const SizedBox(height: 14),
              ],
              _RevenueCard(data: data),
              const SizedBox(height: 14),
              Row(
                children: [
                  Expanded(
                    child: _StatCard(
                      label: 'Perlu diproses',
                      value: data.pendingTasks - data.pendingReturns,
                      aksi: 'Buka pesanan ›',
                      onTap: bukaPesanan,
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: _StatCard(
                      label: 'Return menunggu',
                      value: data.pendingReturns,
                      aksi: 'Buka return ›',
                      onTap: () => bukaPesanan(retur: true),
                      tinted: true,
                    ),
                  ),
                ],
              ),
              if (data.lowStockProducts.isNotEmpty) ...[
                const JudulBagian('Stok menipis'),
                AppCard(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 6,
                  ),
                  child: Column(
                    children: [
                      for (final produk in data.lowStockProducts)
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 8),
                          child: Row(
                            children: [
                              ClipOval(
                                child: ProdukImage(
                                  url: produk.imageUrl,
                                  size: 40,
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Text(
                                  produk.name,
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 8),
                              StatusChip('Sisa ${produk.stock}'),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
              ],
              Padding(
                padding: const EdgeInsets.fromLTRB(4, 26, 4, 12),
                child: Row(
                  children: [
                    const Expanded(
                      child: Text(
                        'Pesanan terbaru',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    if (data.recentOrders.isNotEmpty)
                      GestureDetector(
                        onTap: bukaPesanan,
                        child: Text(
                          'Lihat semua',
                          style: TextStyle(
                            color: Theme.of(context).colorScheme.primary,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              if (data.recentOrders.isEmpty)
                const PetunjukKosong('Belum ada pesanan')
              else
                for (final order in data.recentOrders.take(3))
                  _OrderTile(order: order),
            ],
          ),
        );
      },
    );
  }
}

class _BannerDitangguhkan extends StatelessWidget {
  final DateTime sampai;

  const _BannerDitangguhkan({required this.sampai});

  @override
  Widget build(BuildContext context) {
    final merah = Theme.of(context).colorScheme.error;

    return Material(
      color: merah.withValues(alpha: 0.1),
      borderRadius: BorderRadius.circular(24),
      child: InkWell(
        borderRadius: BorderRadius.circular(24),
        onTap: () =>
            Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const ProfilPage())),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Akun ditangguhkan sampai ${DateFormat('d MMM y, HH.mm', 'id_ID').format(sampai.toLocal())}',
                      style: TextStyle(
                        color: merah,
                        fontWeight: FontWeight.w800,
                        height: 1.3,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'Produk disembunyikan dari toko.',
                      style: TextStyle(
                        color: merah.withValues(alpha: 0.85),
                        fontSize: 12.5,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Text(
                'Lihat ›',
                style: TextStyle(color: merah, fontWeight: FontWeight.w800),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Header extends StatelessWidget {
  final DashboardState state;

  const _Header({required this.state});

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthCubit>().state.user;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        PageHeader(
          title: sapaan(),
          subtitle: user?.storeName ?? user?.name ?? '',
          actions: [
            AksiBulat(
              icon: Icons.person_outline_rounded,
              tooltip: 'Profil toko',
              onPressed: () => Navigator.of(context)
                  .push(MaterialPageRoute(builder: (_) => const ProfilPage())),
            ),
            const LoncengNotifikasi(),
          ],
        ),
        SyncStatusBar(
          isOffline: state.isOffline,
          isSyncing: state.isSyncing,
          lastSync: state.lastSync,
        ),
      ],
    );
  }
}

class _StokPerluDiisiCard extends StatelessWidget {
  const _StokPerluDiisiCard();

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final perlu = contohPrediksi.where((p) => p.status != 'Aman').toList();

    return Container(
      padding: const EdgeInsets.all(22),
      decoration: BoxDecoration(
        color: scheme.blok,
        borderRadius: BorderRadius.circular(32),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Stok perlu diisi',
            style: TextStyle(color: scheme.diBlok.withValues(alpha: 0.7)),
          ),
          const SizedBox(height: 4),
          Text(
            '${perlu.length} produk',
            style: TextStyle(
              fontSize: 32,
              fontWeight: FontWeight.w800,
              color: scheme.diBlok,
            ),
          ),
          for (final p in perlu) ...[
            Divider(height: 24, color: scheme.diBlok.withValues(alpha: 0.2)),
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        p.nama,
                        style: TextStyle(
                          fontWeight: FontWeight.w800,
                          color: scheme.diBlok,
                        ),
                      ),
                      Text(
                        p.bertahanHari < 1
                            ? 'habis dalam kurang dari 1 hari'
                            : 'bertahan ${p.bertahanHari.toStringAsFixed(1).replaceAll('.', ',')} hari',
                        style: TextStyle(
                          fontSize: 12.5,
                          color: scheme.diBlok.withValues(alpha: 0.7),
                        ),
                      ),
                    ],
                  ),
                ),
                StatusChip(p.status, filled: true),
              ],
            ),
          ],
          const SizedBox(height: 16),
          PillButton(label: 'Lihat prediksi stok', onPressed: bukaPrediksiStok),
        ],
      ),
    );
  }
}

class _RevenueCard extends StatelessWidget {
  final Dashboard data;

  const _RevenueCard({required this.data});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final bulan = DateFormat('MMMM', 'id_ID').format(DateTime.now());

    return GestureDetector(
      onTap: bukaRingkasan,
      child: Container(
        padding: const EdgeInsets.all(22),
        decoration: BoxDecoration(
          color: scheme.blok,
          borderRadius: BorderRadius.circular(32),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    'Pendapatan $bulan',
                    style: TextStyle(
                      color: scheme.diBlok.withValues(alpha: 0.7),
                    ),
                  ),
                ),
                Text(
                  'Rincian ›',
                  style: TextStyle(
                    color: scheme.diBlok,
                    fontWeight: FontWeight.w800,
                    fontSize: 12.5,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              formatRupiah(data.revenueMonth),
              style: TextStyle(
                fontSize: 32,
                fontWeight: FontWeight.w800,
                color: scheme.diBlok,
              ),
            ),
            const SizedBox(height: 20),
            BarChartMini(
              values: [for (final d in data.daily) d.amount],
              labels: _hurufHari(data.daily.length),
              barColor: scheme.diBlok.withValues(alpha: 0.2),
              highlightColor: scheme.diBlok,
              labelColor: scheme.diBlok.withValues(alpha: 0.7),
            ),
            const SizedBox(height: 4),
            Text(
              '7 hari terakhir',
              style: TextStyle(
                fontSize: 12,
                color: scheme.diBlok.withValues(alpha: 0.6),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

List<String> _hurufHari(int jumlah) {
  final hariIni = DateTime.now();
  return [
    for (var i = jumlah - 1; i >= 0; i--)
      DateFormat(
        'E',
        'id_ID',
      ).format(hariIni.subtract(Duration(days: i)))[0].toUpperCase(),
  ];
}

class _StatCard extends StatelessWidget {
  final String label;
  final int value;
  final String aksi;
  final VoidCallback onTap;
  final bool tinted;

  const _StatCard({
    required this.label,
    required this.value,
    required this.aksi,
    required this.onTap,
    this.tinted = false,
  });

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return AppCard(
      tinted: tinted,
      onTap: onTap,
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: TextStyle(color: scheme.onSurfaceVariant)),
          const SizedBox(height: 8),
          Text(
            '$value',
            style: const TextStyle(fontSize: 40, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 4),
          Text(
            aksi,
            style: TextStyle(
              color: scheme.primary,
              fontWeight: FontWeight.w800,
              fontSize: 12.5,
            ),
          ),
        ],
      ),
    );
  }
}

class _OrderTile extends StatelessWidget {
  final PesananRingkas order;

  const _OrderTile({required this.order});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: AppCard(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: [
            ClipOval(child: ProdukImage(url: order.imageUrl, size: 56)),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    '#${order.id.toString().padLeft(6, '0')} · ${order.buyer}',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '${order.itemCount} produk · ${waktuLalu(order.createdAt)}',
                    style: TextStyle(fontSize: 12.5, color: muted),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            StatusChip(
              labelStatusPesanan[order.status] ?? order.status,
              filled: order.status == 'paid',
            ),
          ],
        ),
      ),
    );
  }
}
