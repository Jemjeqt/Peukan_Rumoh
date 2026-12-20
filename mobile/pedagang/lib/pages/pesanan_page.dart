import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/pesanan_cubit.dart';
import '../cubits/pesanan_state.dart';
import '../models/pesanan.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/filter_pill.dart';
import '../widgets/info_view.dart';
import '../widgets/lonceng_notifikasi.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';
import '../widgets/status_chip.dart';
import '../widgets/sync_status_bar.dart';
import 'pesanan_detail_page.dart';

class PesananPage extends StatelessWidget {
  final Widget? segmen;

  const PesananPage({super.key, this.segmen});

  static const _filters = {
    'paid': 'Dibayar',
    'processing': 'Diproses',
    'ready_pickup': 'Siap diambil',
    'shipped': 'Dikirim',
    'delivered': 'Tiba',
    'completed': 'Selesai',
    'cancelled': 'Dibatalkan',
  };

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<PesananCubit, PesananState>(
      builder: (context, state) {
        final cubit = context.read<PesananCubit>();

        return RefreshIndicator(
          onRefresh: () => cubit.sync(notify: true),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(24, 24, 24, 120),
            children: [
              PageHeader(
                title: 'Pesanan masuk',
                subtitle:
                    '${state.items.length} pesanan${state.hasMore ? '+' : ''}',
                actions: const [LoncengNotifikasi()],
              ),
              if (segmen != null) ...[const SizedBox(height: 16), segmen!],
              SyncStatusBar(
                isOffline: state.isOffline,
                isSyncing: false,
                lastSync: state.lastSync,
              ),
              const SizedBox(height: 16),
              SizedBox(
                height: 42,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    FilterPill(
                      label: 'Semua',
                      selected: state.status == null,
                      onTap: () => cubit.setStatus(null),
                    ),
                    for (final entry in _filters.entries)
                      FilterPill(
                        label: entry.value,
                        selected: state.status == entry.key,
                        onTap: () => cubit.setStatus(entry.key),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              if (state.isLoading)
                const Padding(
                  padding: EdgeInsets.all(40),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (state.items.isEmpty)
                SizedBox(
                  height: 260,
                  child: InfoView(
                    icon: Icons.receipt_long_outlined,
                    text:
                        state.errorText ??
                        (state.status == null
                            ? 'Belum ada pesanan'
                            : 'Tidak ada pesanan dengan status ini'),
                    onRetry: state.errorText == null ? null : cubit.load,
                  ),
                )
              else ...[
                for (final order in state.items) _PesananTile(order: order),
                if (state.hasMore)
                  PillButton(
                    label: 'Muat lebih banyak',
                    outlined: true,
                    isLoading: state.isLoadingMore,
                    onPressed: cubit.loadMore,
                  ),
              ],
            ],
          ),
        );
      },
    );
  }
}

class _PesananTile extends StatelessWidget {
  final Pesanan order;

  const _PesananTile({required this.order});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final cubit = context.read<PesananCubit>();
    final isSaving = context.select<PesananCubit, bool>(
      (c) => c.state.isSaving,
    );

    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: AppCard(
        padding: const EdgeInsets.all(20),
        onTap: () => Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => PesananDetailPage(orderId: order.id),
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text(
                  order.nomor,
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.5,
                  ),
                ),
                const Spacer(),
                StatusChip(order.statusLabel, filled: order.status == 'paid'),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              '${order.buyer} · ${waktuLalu(order.paidAt ?? order.createdAt)}',
              style: TextStyle(color: muted),
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                ProdukImage(url: order.imageUrl, size: 54),
                const SizedBox(width: 12),
                Text(
                  '${order.itemCount} produk',
                  style: TextStyle(color: muted),
                ),
                const Spacer(),
                Text(
                  formatRupiah(order.total),
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.5,
                  ),
                ),
              ],
            ),
            if (order.canProcess || order.status == 'processing') ...[
              const SizedBox(height: 16),
              PillButton(
                label: order.canProcess ? 'Proses pesanan' : 'Siapkan pesanan',
                outlined: !order.canProcess,
                isLoading: isSaving,
                onPressed: () => order.canProcess
                    ? cubit.prosesPesanan(order.id)
                    : cubit.siapDiambil(order.id),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
