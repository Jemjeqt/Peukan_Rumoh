import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/notifikasi_cubit.dart';
import '../cubits/notifikasi_state.dart';
import '../models/notifikasi.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/info_view.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/sync_status_bar.dart';
import 'pesanan_detail_page.dart';
import 'retur_detail_page.dart';

class NotifikasiPage extends StatelessWidget {
  const NotifikasiPage({super.key});

  Future<void> _buka(BuildContext context, Notifikasi notifikasi) async {
    final navigator = Navigator.of(context);
    await context.read<NotifikasiCubit>().baca(notifikasi);

    final id = notifikasi.targetId;
    if (id == null) return;

    final halaman = switch (notifikasi.targetType) {
      TujuanNotifikasi.order => PesananDetailPage(orderId: id),
      TujuanNotifikasi.retur => ReturDetailPage(returId: id),
      null => null,
    };
    if (halaman != null) {
      navigator.push(MaterialPageRoute(builder: (_) => halaman));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(backgroundColor: Colors.transparent, elevation: 0),
      body: BlocBuilder<NotifikasiCubit, NotifikasiState>(
        builder: (context, state) {
          final cubit = context.read<NotifikasiCubit>();

          return RefreshIndicator(
            onRefresh: cubit.sync,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(24, 0, 24, 40),
              children: [
                PageHeader(
                  title: 'Notifikasi',
                  subtitle: '${state.unreadCount} belum dibaca',
                ),
                SyncStatusBar(
                  isOffline: state.isOffline,
                  isSyncing: false,
                  lastSync: state.lastSync,
                ),
                Align(
                  alignment: Alignment.centerRight,
                  child: TextButton(
                    onPressed: state.unreadCount == 0 ? null : cubit.bacaSemua,
                    child: const Text(
                      'Tandai semua dibaca',
                      style: TextStyle(fontWeight: FontWeight.w800),
                    ),
                  ),
                ),
                if (state.isLoading)
                  const Padding(
                    padding: EdgeInsets.all(40),
                    child: Center(child: CircularProgressIndicator()),
                  )
                else if (state.items.isEmpty)
                  SizedBox(
                    height: 240,
                    child: InfoView(
                      icon: Icons.notifications_none_rounded,
                      text: state.errorText ?? 'Belum ada notifikasi',
                      onRetry: state.errorText == null ? null : cubit.load,
                    ),
                  )
                else ...[
                  for (final item in state.items)
                    _NotifikasiTile(
                      item: item,
                      onTap: () => _buka(context, item),
                    ),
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
      ),
    );
  }
}

class _NotifikasiTile extends StatelessWidget {
  final Notifikasi item;
  final VoidCallback onTap;

  const _NotifikasiTile({required this.item, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final unread = !item.isRead;

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: AppCard(
        onTap: onTap,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            CircleAvatar(
              radius: 22,
              backgroundColor: unread
                  ? scheme.onSurface
                  : scheme.onSurface.withValues(alpha: 0.12),
              child: Icon(
                Icons.shopping_bag_outlined,
                color: unread ? scheme.surface : scheme.onSurfaceVariant,
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item.title,
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: unread ? FontWeight.w800 : FontWeight.w600,
                      color: unread ? null : scheme.onSurfaceVariant,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(item.message, style: const TextStyle(height: 1.35)),
                  const SizedBox(height: 6),
                  Text(
                    waktuLalu(item.createdAt),
                    style: TextStyle(
                      fontSize: 12,
                      color: scheme.onSurfaceVariant,
                    ),
                  ),
                ],
              ),
            ),
            if (unread)
              Container(
                width: 10,
                height: 10,
                margin: const EdgeInsets.only(top: 6),
                decoration: BoxDecoration(
                  color: scheme.onSurface,
                  shape: BoxShape.circle,
                ),
              ),
          ],
        ),
      ),
    );
  }
}
