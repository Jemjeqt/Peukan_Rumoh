import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/chat_cubit.dart';
import '../cubits/percakapan_cubit.dart';
import '../cubits/percakapan_state.dart';
import '../models/chat.dart';
import '../models/pesanan.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/sync_status_bar.dart';
import 'pesanan_detail_page.dart';

class PercakapanPage extends StatelessWidget {
  final int partnerId;

  const PercakapanPage({super.key, required this.partnerId});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) {
        final chat = context.read<ChatCubit>();
        return PercakapanCubit(chat.api, chat.db, chat, partnerId)..load();
      },
      child: const _PercakapanIsi(),
    );
  }
}

class _PercakapanIsi extends StatefulWidget {
  const _PercakapanIsi();

  @override
  State<_PercakapanIsi> createState() => _PercakapanIsiState();
}

class _PercakapanIsiState extends State<_PercakapanIsi> {
  final _teks = TextEditingController();
  final _gulir = ScrollController();

  @override
  void dispose() {
    _teks.dispose();
    _gulir.dispose();
    super.dispose();
  }

  void _keBawah() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_gulir.hasClients) {
        _gulir.jumpTo(_gulir.position.maxScrollExtent);
      }
    });
  }

  Future<void> _kirim() async {
    final terkirim = await context.read<PercakapanCubit>().kirim(_teks.text);
    if (terkirim) _teks.clear();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(backgroundColor: Colors.transparent, elevation: 0),
      body: BlocConsumer<PercakapanCubit, PercakapanState>(
        listenWhen: (a, b) =>
            b.message != null || a.pesan.length != b.pesan.length,
        listener: (context, state) {
          if (state.message != null) {
            showMessage(state.message!, isError: state.isError);
          }
          _keBawah();
        },
        builder: (context, state) {
          final scheme = Theme.of(context).colorScheme;
          final offline = state.isOffline;

          return Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(24, 0, 24, 8),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    PageHeader(
                      title: state.partnerName.split(' ').first,
                      subtitle: state.partnerName.split(' ').skip(1).join(' '),
                    ),
                    if (offline)
                      SyncStatusBar(
                        isOffline: true,
                        isSyncing: false,
                        lastSync: state.lastSync,
                      ),
                    if (state.pesanan != null) ...[
                      const SizedBox(height: 12),
                      _KonteksPesanan(pesanan: state.pesanan!),
                    ],
                  ],
                ),
              ),
              Expanded(
                child: state.isLoading
                    ? const Center(child: CircularProgressIndicator())
                    : state.pesan.isEmpty
                    ? Center(
                        child: Text(
                          state.errorText ?? 'Belum ada pesan',
                          style: TextStyle(color: scheme.onSurfaceVariant),
                        ),
                      )
                    : ListView(
                        controller: _gulir,
                        padding: const EdgeInsets.fromLTRB(24, 8, 24, 8),
                        children: [
                          for (final pesan in state.pesan)
                            _Gelembung(pesan: pesan),
                        ],
                      ),
              ),
              SafeArea(
                top: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(24, 4, 24, 12),
                  child: Opacity(
                    opacity: offline ? 0.5 : 1,
                    child: Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _teks,
                            enabled: !offline,
                            maxLength: 2000,
                            minLines: 1,
                            maxLines: 4,
                            textInputAction: TextInputAction.send,
                            onSubmitted: (_) => _kirim(),
                            decoration: InputDecoration(
                              hintText: offline
                                  ? 'Offline, tidak bisa mengirim'
                                  : 'Tulis pesan',
                              counterText: '',
                              filled: true,
                              fillColor: scheme.surface,
                              contentPadding: const EdgeInsets.symmetric(
                                horizontal: 20,
                                vertical: 14,
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(30),
                                borderSide: BorderSide.none,
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Tooltip(
                          message: 'Kirim pesan',
                          child: GestureDetector(
                            onTap: offline || state.isSending ? null : _kirim,
                            child: Container(
                              width: 48,
                              height: 48,
                              decoration: BoxDecoration(
                                color: scheme.primary,
                                shape: BoxShape.circle,
                              ),
                              child: state.isSending
                                  ? const Padding(
                                      padding: EdgeInsets.all(14),
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : const Icon(
                                      Icons.send_rounded,
                                      color: Colors.white,
                                      size: 20,
                                    ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}

class _KonteksPesanan extends StatelessWidget {
  final KonteksPesanan pesanan;

  const _KonteksPesanan({required this.pesanan});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      onTap: () => Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => PesananDetailPage(orderId: pesanan.id),
        ),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Pesanan #${pesanan.id.toString().padLeft(6, '0')}',
                  style: const TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 14,
                  ),
                ),
                Text(
                  '${pesanan.itemCount} produk, ${labelStatusPesanan[pesanan.status] ?? pesanan.status}',
                  style: TextStyle(
                    fontSize: 12.5,
                    color: scheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          ),
          Text(
            'Lihat ›',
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

class _Gelembung extends StatelessWidget {
  final PesanChat pesan;

  const _Gelembung({required this.pesan});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final mine = pesan.mine;
    final warnaTeks = mine ? Colors.white : scheme.onSurface;
    final jam = pesan.createdAt == null
        ? ''
        : DateFormat('HH:mm').format(pesan.createdAt!.toLocal());

    return Align(
      alignment: mine ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(bottom: 6),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.sizeOf(context).width * 0.78,
        ),
        decoration: BoxDecoration(
          color: mine ? scheme.primary : scheme.surface,
          borderRadius: BorderRadius.only(
            topLeft: const Radius.circular(20),
            topRight: const Radius.circular(20),
            bottomLeft: Radius.circular(mine ? 20 : 6),
            bottomRight: Radius.circular(mine ? 6 : 20),
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(pesan.body, style: TextStyle(color: warnaTeks, fontSize: 14)),
            const SizedBox(height: 3),
            Text(
              jam,
              style: TextStyle(
                color: warnaTeks.withValues(alpha: 0.65),
                fontSize: 10,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class TombolChatPembeli extends StatelessWidget {
  final int buyerId;

  const TombolChatPembeli({super.key, required this.buyerId});

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 10),
    child: PillButton(
      label: 'Chat pembeli',
      outlined: true,
      onPressed: () => Navigator.of(context).push(
        MaterialPageRoute(builder: (_) => PercakapanPage(partnerId: buyerId)),
      ),
    ),
  );
}
