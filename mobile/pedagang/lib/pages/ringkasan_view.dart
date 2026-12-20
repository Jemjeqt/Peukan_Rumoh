import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/dashboard_cubit.dart';
import '../cubits/dashboard_state.dart';
import '../cubits/laporan_cubit.dart';
import '../cubits/laporan_state.dart';
import '../models/dashboard.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/bar_chart_mini.dart';
import '../widgets/info_view.dart';
import '../widgets/judul_bagian.dart';
import '../widgets/lonceng_notifikasi.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';
import '../widgets/sync_status_bar.dart';

/// Segmen "Ringkasan" di tab Transaksi: angka per periode, laporan PDF,
/// grafik 6 bulan, dan produk terlaris.
class RingkasanView extends StatelessWidget {
  final Widget segmen;

  const RingkasanView({super.key, required this.segmen});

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
              const PageHeader(
                title: 'Transaksi',
                subtitle: 'Ringkasan penjualan',
                actions: [LoncengNotifikasi()],
              ),
              const SizedBox(height: 16),
              segmen,
              SyncStatusBar(
                isOffline: state.isOffline,
                isSyncing: state.isSyncing,
                lastSync: state.lastSync,
              ),
              const SizedBox(height: 16),
              _RingkasanPeriode(data: data),
              const SizedBox(height: 14),
              const _LaporanCard(),
              const SizedBox(height: 14),
              _GrafikBulanan(data: data),
              const JudulBagian('Produk terlaris'),
              if (data.topProducts.isEmpty)
                const PetunjukKosong('Belum ada penjualan')
              else
                for (final product in data.topProducts)
                  _ProdukTerlarisTile(product: product),
            ],
          ),
        );
      },
    );
  }
}

class _RingkasanPeriode extends StatelessWidget {
  final Dashboard data;

  const _RingkasanPeriode({required this.data});

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        children: [
          _row(context, 'Hari ini', formatRupiah(data.revenueToday)),
          _row(context, 'Minggu ini', formatRupiah(data.revenueWeek)),
          _row(context, 'Bulan ini', formatRupiah(data.revenueMonth)),
          _row(context, 'Tahun ini', formatRupiah(data.revenueYear)),
        ],
      ),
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

class _GrafikBulanan extends StatelessWidget {
  final Dashboard data;

  const _GrafikBulanan({required this.data});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Penjualan 6 bulan',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
          ),
          const SizedBox(height: 16),
          BarChartMini(
            values: [for (final m in data.monthly) m.amount],
            labels: [for (final m in data.monthly) m.label.split(' ').first],
            barColor: scheme.onSurface.withValues(alpha: 0.35),
            highlightColor: scheme.onSurface,
            labelColor: scheme.onSurfaceVariant,
          ),
        ],
      ),
    );
  }
}

class _ProdukTerlarisTile extends StatelessWidget {
  final ProdukTerlaris product;

  const _ProdukTerlarisTile({required this.product});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: AppCard(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: [
            ProdukImage(url: product.imageUrl, size: 48),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    product.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                  Text(
                    '${product.totalSold} terjual',
                    style: TextStyle(fontSize: 12.5, color: muted),
                  ),
                ],
              ),
            ),
            Text(
              formatRupiah(product.totalRevenue),
              style: const TextStyle(fontWeight: FontWeight.w800),
            ),
          ],
        ),
      ),
    );
  }
}

class _LaporanCard extends StatelessWidget {
  const _LaporanCard();

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    return BlocBuilder<LaporanCubit, LaporanState>(
      builder: (context, state) {
        final cubit = context.read<LaporanCubit>();

        return AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Laporan penjualan',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 14),
              PillButton(
                label: 'Unduh laporan PDF',
                isLoading: state.isDownloading,
                onPressed: cubit.unduh,
              ),
              if (state.path != null) ...[
                const SizedBox(height: 10),
                PillButton(
                  label: 'Buka laporan terakhir',
                  outlined: true,
                  onPressed: cubit.buka,
                ),
                const SizedBox(height: 8),
                Text(
                  '${state.fileName} - ${waktuLalu(state.waktu)}',
                  style: TextStyle(color: muted, fontSize: 12.5),
                ),
              ],
            ],
          ),
        );
      },
    );
  }
}
