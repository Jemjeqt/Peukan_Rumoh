import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../config/app_theme.dart';
import '../cubits/ulasan_cubit.dart';
import '../cubits/ulasan_state.dart';
import '../models/ulasan.dart';
import '../utils/helpers.dart';
import '../widgets/app_card.dart';
import '../widgets/app_text_field.dart';
import '../widgets/filter_pill.dart';
import '../widgets/info_view.dart';
import '../widgets/lonceng_notifikasi.dart';
import '../widgets/page_header.dart';
import '../widgets/pill_button.dart';
import '../widgets/sync_status_bar.dart';

class UlasanView extends StatelessWidget {
  final Widget? segmen;

  const UlasanView({super.key, this.segmen});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<UlasanCubit, UlasanState>(
      builder: (context, state) {
        final cubit = context.read<UlasanCubit>();
        final scheme = Theme.of(context).colorScheme;

        return RefreshIndicator(
          onRefresh: () => cubit.sync(notify: true),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(24, 24, 24, 120),
            children: [
              PageHeader(
                title: 'Ulasan pembeli',
                subtitle: '${state.stats.total} ulasan',
                actions: const [LoncengNotifikasi()],
              ),
              if (segmen != null) ...[const SizedBox(height: 16), segmen!],
              SyncStatusBar(
                isOffline: state.isOffline,
                isSyncing: false,
                lastSync: state.lastSync,
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        color: scheme.blok,
                        borderRadius: BorderRadius.circular(28),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Rata-rata rating',
                            style: TextStyle(
                              color: scheme.diBlok.withValues(alpha: 0.7),
                            ),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            state.stats.average
                                .toStringAsFixed(1)
                                .replaceAll('.', ','),
                            style: TextStyle(
                              fontSize: 40,
                              fontWeight: FontWeight.w800,
                              color: scheme.diBlok,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: AppCard(
                      padding: const EdgeInsets.all(20),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Total ulasan',
                            style: TextStyle(color: scheme.onSurfaceVariant),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            '${state.stats.total}',
                            style: const TextStyle(
                              fontSize: 40,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              SizedBox(
                height: 42,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    FilterPill(
                      label: 'Semua',
                      selected: state.rating == null,
                      onTap: () => cubit.setRating(null),
                    ),
                    for (final star in [5, 4, 3, 2, 1])
                      FilterPill(
                        label: '$star★ (${state.stats.perRating[star] ?? 0})',
                        selected: state.rating == star,
                        onTap: () => cubit.setRating(star),
                      ),
                  ],
                ),
              ),
              if (state.products.isNotEmpty) ...[
                const SizedBox(height: 12),
                DropdownButtonFormField<int?>(
                  initialValue: state.productId,
                  isExpanded: true,
                  items: [
                    const DropdownMenuItem<int?>(
                      value: null,
                      child: Text('Semua produk'),
                    ),
                    for (final product in state.products)
                      DropdownMenuItem<int?>(
                        value: product.id,
                        child: Text(
                          '${product.name} (${product.reviewsCount})',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                  ],
                  onChanged: cubit.setProduct,
                ),
              ],
              const SizedBox(height: 14),
              if (state.isLoading)
                const Padding(
                  padding: EdgeInsets.all(40),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (state.items.isEmpty)
                SizedBox(
                  height: 240,
                  child: InfoView(
                    icon: Icons.star_outline_rounded,
                    text: state.errorText ?? 'Belum ada ulasan',
                    onRetry: state.errorText == null ? null : cubit.load,
                  ),
                )
              else ...[
                for (final ulasan in state.items) _UlasanCard(ulasan: ulasan),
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

class _UlasanCard extends StatelessWidget {
  final Ulasan ulasan;

  const _UlasanCard({required this.ulasan});

  Future<void> _balas(BuildContext context) async {
    final teks = await showDialog<String>(
      context: context,
      builder: (_) => _BalasDialog(awal: ulasan.reply),
    );
    if (teks == null || !context.mounted) return;
    await context.read<UlasanCubit>().balas(ulasan.id, teks);
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final muted = scheme.onSurfaceVariant;
    final initials = ulasan.buyer.trim().isEmpty
        ? '?'
        : ulasan.buyer
              .trim()
              .substring(0, ulasan.buyer.trim().length >= 2 ? 2 : 1)
              .toUpperCase();

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                CircleAvatar(
                  radius: 22,
                  backgroundColor: scheme.onSurface,
                  child: Text(
                    initials,
                    style: TextStyle(
                      color: scheme.surface,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        ulasan.buyer,
                        style: const TextStyle(fontWeight: FontWeight.w800),
                      ),
                      Text(
                        '${'★' * ulasan.rating}${'☆' * (5 - ulasan.rating)}',
                        style: const TextStyle(letterSpacing: 2),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            if (ulasan.comment.isNotEmpty) ...[
              const SizedBox(height: 12),
              Text(ulasan.comment, style: const TextStyle(height: 1.4)),
            ],
            const SizedBox(height: 8),
            Text(
              '${ulasan.productName} · pesanan #${ulasan.orderId}',
              style: TextStyle(color: muted, fontSize: 12.5),
            ),
            if (ulasan.hasReply) ...[
              const SizedBox(height: 12),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: scheme.onSurface.withValues(alpha: 0.07),
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'BALASAN TOKO',
                      style: TextStyle(
                        color: muted,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 1.4,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(ulasan.reply!, style: const TextStyle(height: 1.4)),
                    if (ulasan.repliedAt != null) ...[
                      const SizedBox(height: 4),
                      Text(
                        waktuLalu(ulasan.repliedAt),
                        style: TextStyle(color: muted, fontSize: 12),
                      ),
                    ],
                  ],
                ),
              ),
            ],
            const SizedBox(height: 14),
            BlocBuilder<UlasanCubit, UlasanState>(
              buildWhen: (a, b) => a.isSaving != b.isSaving,
              builder: (context, state) => PillButton(
                label: ulasan.hasReply ? 'Ubah balasan' : 'Balas',
                outlined: ulasan.hasReply,
                onPressed: state.isSaving ? null : () => _balas(context),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _BalasDialog extends StatefulWidget {
  final String? awal;

  const _BalasDialog({this.awal});

  @override
  State<_BalasDialog> createState() => _BalasDialogState();
}

class _BalasDialogState extends State<_BalasDialog> {
  final _formKey = GlobalKey<FormState>();
  late final _balasan = TextEditingController(text: widget.awal);

  @override
  void dispose() {
    _balasan.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Balas ulasan'),
      content: Form(
        key: _formKey,
        child: AppTextField(
          controller: _balasan,
          label: 'Balasan (maks 500 karakter)',
          maxLines: 4,
          validator: (v) {
            if (v == null || v.trim().isEmpty) return 'Wajib diisi';
            return v.length > 500 ? 'Maksimal 500 karakter' : null;
          },
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Batal'),
        ),
        TextButton(
          onPressed: () {
            if (_formKey.currentState!.validate()) {
              Navigator.pop(context, _balasan.text.trim());
            }
          },
          child: const Text('Simpan'),
        ),
      ],
    );
  }
}
