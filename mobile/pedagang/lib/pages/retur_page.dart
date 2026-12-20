import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/retur_cubit.dart';
import '../cubits/retur_state.dart';
import '../models/retur.dart';
import '../widgets/app_card.dart';
import '../widgets/filter_pill.dart';
import '../widgets/info_view.dart';
import '../widgets/lonceng_notifikasi.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/status_chip.dart';
import '../widgets/sync_status_bar.dart';
import 'retur_detail_page.dart';

class ReturPage extends StatelessWidget {
  final Widget? segmen;

  const ReturPage({super.key, this.segmen});

  static const _filters = {
    'pending': 'Menunggu',
    'pickup': 'Siap diambil',
    'delivering': 'Diantar',
    'received': 'Diterima',
    'replacement_shipping': 'Pengganti dikirim',
    'replacement_delivered': 'Pengganti sampai',
    'refund_sent': 'Uang dikirim',
    'completed': 'Selesai',
    'rejected': 'Ditolak',
  };

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<ReturCubit, ReturState>(
      builder: (context, state) {
        final cubit = context.read<ReturCubit>();

        return RefreshIndicator(
          onRefresh: () => cubit.sync(notify: true),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(24, 24, 24, 120),
            children: [
              PageHeader(
                title: 'Return',
                subtitle:
                    '${state.items.length} permohonan${state.hasMore ? '+' : ''}',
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
                    icon: Icons.keyboard_return_rounded,
                    text:
                        state.errorText ??
                        (state.status == null
                            ? 'Belum ada permohonan return'
                            : 'Tidak ada return dengan status ini'),
                    onRetry: state.errorText == null ? null : cubit.load,
                  ),
                )
              else ...[
                for (final retur in state.items) _ReturTile(retur: retur),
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

class _ReturTile extends StatelessWidget {
  final Retur retur;

  const _ReturTile({required this.retur});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final cubit = context.read<ReturCubit>();
    final isSaving = context.select<ReturCubit, bool>((c) => c.state.isSaving);

    void bukaDetail() => Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => ReturDetailPage(returId: retur.id)),
    );

    Widget baris(String label, String nilai) => Padding(
      padding: const EdgeInsets.only(top: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: TextStyle(color: muted)),
          const SizedBox(width: 16),
          Expanded(
            child: Text(
              nilai,
              textAlign: TextAlign.end,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontWeight: FontWeight.w800),
            ),
          ),
        ],
      ),
    );

    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: AppCard(
        padding: const EdgeInsets.all(20),
        onTap: bukaDetail,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text(
                  retur.nomor,
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.5,
                  ),
                ),
                const Spacer(),
                StatusChip(retur.statusLabel, filled: retur.canDecide),
              ],
            ),
            const SizedBox(height: 4),
            baris('Pembeli', retur.buyer),
            baris('Jenis', retur.typeLabel),
            baris('Alasan', retur.reason),
            if (retur.canDecide) ...[
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: PillButton(
                      label: 'Setujui',
                      isLoading: isSaving,
                      onPressed: () => cubit.setujui(retur.id),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: PillButton(
                      label: 'Tolak',
                      outlined: true,
                      onPressed: bukaDetail,
                    ),
                  ),
                ],
              ),
            ] else if (retur.canSendReplacement || retur.canSendRefund) ...[
              const SizedBox(height: 16),
              PillButton(
                label: retur.canSendReplacement
                    ? 'Kirim barang pengganti'
                    : 'Kirim bukti refund',
                onPressed: bukaDetail,
              ),
            ],
          ],
        ),
      ),
    );
  }
}
