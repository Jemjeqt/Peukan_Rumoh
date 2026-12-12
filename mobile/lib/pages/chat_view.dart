import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/chat_cubit.dart';
import '../cubits/chat_state.dart';
import '../models/chat.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/info_view.dart';
import '../widgets/lonceng_notifikasi.dart';
import '../widgets/page_header.dart';
import '../widgets/sync_status_bar.dart';
import 'percakapan_page.dart';

class ChatView extends StatelessWidget {
  final Widget? segmen;

  const ChatView({super.key, this.segmen});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<ChatCubit, ChatState>(
      builder: (context, state) {
        final cubit = context.read<ChatCubit>();

        return RefreshIndicator(
          onRefresh: cubit.sync,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(24, 24, 24, 120),
            children: [
              PageHeader(
                title: 'Pesan',
                subtitle: state.unreadCount == 0
                    ? 'semua terbaca'
                    : '${state.unreadCount} belum dibaca',
                actions: const [LoncengNotifikasi()],
              ),
              if (segmen != null) ...[const SizedBox(height: 16), segmen!],
              SyncStatusBar(
                isOffline: state.isOffline,
                isSyncing: false,
                lastSync: state.lastSync,
              ),
              const SizedBox(height: 16),
              if (state.isLoading)
                const Padding(
                  padding: EdgeInsets.all(40),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (state.items.isEmpty)
                SizedBox(
                  height: 260,
                  child: InfoView(
                    icon: Icons.chat_bubble_outline_rounded,
                    text: state.errorText ?? 'Belum ada percakapan',
                    onRetry: state.errorText == null ? null : cubit.load,
                  ),
                )
              else
                for (final percakapan in state.items)
                  _PercakapanTile(percakapan: percakapan),
            ],
          ),
        );
      },
    );
  }
}

class _PercakapanTile extends StatelessWidget {
  final Percakapan percakapan;

  const _PercakapanTile({required this.percakapan});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final belumBaca = percakapan.unreadCount > 0;

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: AppCard(
        padding: const EdgeInsets.all(14),
        onTap: () async {
          await Navigator.of(context).push(
            MaterialPageRoute(
              builder: (_) => PercakapanPage(partnerId: percakapan.partnerId),
            ),
          );
          if (context.mounted) context.read<ChatCubit>().sync();
        },
        child: Row(
          children: [
            CircleAvatar(
              radius: 23,
              backgroundColor: scheme.primary.withValues(alpha: 0.15),
              child: Text(
                percakapan.inisial,
                style: TextStyle(
                  fontWeight: FontWeight.w800,
                  color: scheme.onSurface,
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          percakapan.partnerName,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontWeight: FontWeight.w800,
                            fontSize: 15,
                          ),
                        ),
                      ),
                      Text(
                        waktuLalu(percakapan.terakhir.createdAt),
                        style: TextStyle(
                          fontSize: 12,
                          color: scheme.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          percakapan.terakhir.body,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: belumBaca
                                ? FontWeight.w800
                                : FontWeight.w500,
                            color: belumBaca
                                ? scheme.onSurface
                                : scheme.onSurfaceVariant,
                          ),
                        ),
                      ),
                      if (belumBaca)
                        Container(
                          margin: const EdgeInsets.only(left: 8),
                          padding: const EdgeInsets.symmetric(horizontal: 7),
                          constraints: const BoxConstraints(minWidth: 20),
                          height: 20,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: scheme.primary,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            '${percakapan.unreadCount}',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                            ),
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
    );
  }
}
