import 'percakapan_page.dart';

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/pesanan_cubit.dart';
import '../cubits/pesanan_state.dart';
import '../models/pesanan.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/info_row.dart';
import '../widgets/info_view.dart';
import '../widgets/pill_button.dart';
import '../widgets/produk_image.dart';
import '../widgets/riwayat_waktu.dart';

class PesananDetailPage extends StatefulWidget {
  final int orderId;

  const PesananDetailPage({super.key, required this.orderId});

  @override
  State<PesananDetailPage> createState() => _PesananDetailPageState();
}

class _PesananDetailPageState extends State<PesananDetailPage> {
  @override
  void initState() {
    super.initState();
    context.read<PesananCubit>().loadDetail(widget.orderId);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        title: const Text(
          'Detail pesanan',
          style: TextStyle(fontWeight: FontWeight.w800),
        ),
      ),
      body: BlocBuilder<PesananCubit, PesananState>(
        builder: (context, state) {
          final order = state.detail;

          if (order == null || order.id != widget.orderId) {
            if (state.isDetailLoading) {
              return const Center(child: CircularProgressIndicator());
            }
            return InfoView(
              icon: Icons.cloud_off_outlined,
              text: state.errorText ?? 'Pesanan tidak ditemukan',
              onRetry: () =>
                  context.read<PesananCubit>().loadDetail(widget.orderId),
            );
          }
          return _Content(order: order, isSaving: state.isSaving);
        },
      ),
    );
  }
}

class _Content extends StatelessWidget {
  final Pesanan order;
  final bool isSaving;

  const _Content({required this.order, required this.isSaving});

  static const _steps = [
    ('paid', 'Dibayar'),
    ('processing', 'Diproses'),
    ('ready_pickup', 'Siap'),
    ('shipped', 'Dikirim'),
    ('completed', 'Selesai'),
  ];

  String _batas(DateTime waktu) =>
      DateFormat('d MMM, HH:mm', 'id_ID').format(waktu.toLocal());

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final cubit = context.read<PesananCubit>();

    String? batas;
    if (order.processDeadline != null) {
      batas = 'Proses sebelum ${_batas(order.processDeadline!)}';
    } else if (order.readyDeadline != null) {
      batas = 'Tandai siap sebelum ${_batas(order.readyDeadline!)}';
    }

    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 0, 24, 32),
      children: [
        Text(
          order.nomor,
          style: TextStyle(
            color: muted,
            fontWeight: FontWeight.w800,
            letterSpacing: 1.6,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          order.buyer,
          style: const TextStyle(
            fontSize: 32,
            fontWeight: FontWeight.w800,
            height: 1.05,
          ),
        ),
        Text(
          'memesan ${order.itemCount} produk',
          style: TextStyle(
            fontSize: 32,
            fontWeight: FontWeight.w800,
            height: 1.05,
            color: muted.withValues(alpha: 0.6),
          ),
        ),
        const SizedBox(height: 20),
        if (order.status == 'cancelled')
          AppCard(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(Icons.cancel_outlined, size: 20),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Dibatalkan${order.cancelReason == null ? '' : ': ${order.cancelReason}'}',
                    style: const TextStyle(height: 1.4),
                  ),
                ),
              ],
            ),
          )
        else
          _Timeline(current: order.status, steps: _steps),
        const SizedBox(height: 16),
        AppCard(
          child: Column(
            children: [
              for (final item in order.items)
                Padding(
                  padding: const EdgeInsets.only(bottom: 14),
                  child: Row(
                    children: [
                      ProdukImage(url: item.imageUrl, size: 52),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item.productName,
                              style: const TextStyle(
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                            Text(
                              '${item.quantity} × ${formatRupiah(item.price)}',
                              style: TextStyle(fontSize: 12.5, color: muted),
                            ),
                          ],
                        ),
                      ),
                      Text(
                        formatRupiah(item.subtotal),
                        style: const TextStyle(fontWeight: FontWeight.w800),
                      ),
                    ],
                  ),
                ),
              const Divider(),
              InfoRow('Subtotal produk', formatRupiah(order.subtotal)),
              InfoRow('Ongkos kirim', formatRupiah(order.shippingCost)),
              InfoRow('Total', formatRupiah(order.total), strong: true),
            ],
          ),
        ),
        const SizedBox(height: 14),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Pengiriman',
                style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
              ),
              const SizedBox(height: 6),
              InfoRow('Telepon', order.phone ?? '-'),
              InfoRow('Alamat', order.shippingAddress ?? '-'),
              if (order.notes != null && order.notes!.isNotEmpty)
                InfoRow('Catatan', order.notes!),
              if (order.metodeBayarLabel != null)
                InfoRow('Metode bayar', order.metodeBayarLabel!),
            ],
          ),
        ),
        if (order.kurirNama != null) ...[
          const SizedBox(height: 14),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Kurir',
                  style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
                ),
                const SizedBox(height: 6),
                InfoRow('Nama', order.kurirNama!),
                InfoRow('Telepon', order.kurirTelepon ?? '-'),
              ],
            ),
          ),
        ],
        if (batas != null) ...[
          const SizedBox(height: 14),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.schedule, size: 18, color: muted),
              const SizedBox(width: 8),
              Expanded(
                child: Text(batas, style: TextStyle(color: muted, height: 1.4)),
              ),
            ],
          ),
        ],
        const SizedBox(height: 22),
        if (order.canProcess)
          PillButton(
            label: 'Mulai proses pesanan',
            isLoading: isSaving,
            onPressed: () => cubit.prosesPesanan(order.id),
          ),
        if (order.canProcess && order.canReadyPickup)
          const SizedBox(height: 10),
        if (order.canReadyPickup)
          PillButton(
            label: 'Siap diambil kurir',
            outlined: order.canProcess,
            isLoading: isSaving && !order.canProcess,
            onPressed: isSaving ? null : () => cubit.siapDiambil(order.id),
          ),
        if (order.buyerId != null || order.kurirId != null)
          Padding(
            padding: const EdgeInsets.only(top: 10),
            child: Row(
              children: [
                if (order.buyerId != null)
                  Expanded(
                    child: PillButton(
                      label: 'Chat pembeli',
                      outlined: true,
                      onPressed: () => _bukaChat(context, order.buyerId!),
                    ),
                  ),
                if (order.buyerId != null && order.kurirId != null)
                  const SizedBox(width: 10),
                if (order.kurirId != null)
                  Expanded(
                    child: PillButton(
                      label: 'Chat kurir',
                      outlined: true,
                      onPressed: () => _bukaChat(context, order.kurirId!),
                    ),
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
                'Riwayat',
                style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
              ),
              const SizedBox(height: 12),
              RiwayatWaktu([
                ('Pesanan dibuat', order.createdAt),
                ('Dibayar', order.paidAt),
                ('Mulai diproses', order.processedAt),
                ('Kurir ditugaskan', order.kurirDitugaskanAt),
                ('Diambil kurir', order.pickedUpAt),
                ('Sampai', order.deliveredAt),
              ]),
            ],
          ),
        ),
      ],
    );
  }
}

class _Timeline extends StatelessWidget {
  final String current;
  final List<(String, String)> steps;

  const _Timeline({required this.current, required this.steps});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    // delivered (tiba) dianggap setara dengan langkah Dikirim.
    final key = current == 'delivered' ? 'shipped' : current;
    final index = steps.indexWhereKey(key);

    return Row(
      children: [
        for (var i = 0; i < steps.length; i++) ...[
          Expanded(
            child: Column(
              children: [
                Container(
                  width: 18,
                  height: 18,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: i <= index ? scheme.onSurface : scheme.surface,
                    border: Border.all(color: scheme.onSurface, width: 2),
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  steps[i].$2,
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: i == index ? FontWeight.w800 : FontWeight.w600,
                    color: i <= index
                        ? scheme.onSurface
                        : scheme.onSurfaceVariant,
                  ),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }
}

extension on List<(String, String)> {
  int indexWhereKey(String key) => indexWhere((step) => step.$1 == key);
}

void _bukaChat(BuildContext context, int partnerId) => Navigator.of(
  context,
).push(MaterialPageRoute(builder: (_) => PercakapanPage(partnerId: partnerId)));
