import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../config/fitur.dart';
import '../cubits/produk_cubit.dart';
import '../cubits/produk_state.dart';
import '../models/prediksi.dart';
import '../models/produk.dart';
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
import 'produk_detail_page.dart';
import 'prediksi_view.dart';
import 'produk_form_page.dart';

class ProdukPage extends StatefulWidget {
  const ProdukPage({super.key});

  @override
  State<ProdukPage> createState() => _ProdukPageState();
}

class _ProdukPageState extends State<ProdukPage> {
  final _search = TextEditingController();

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return ValueListenableBuilder<int>(
      valueListenable: segmenProduk,
      builder: (context, segmen, _) => BlocBuilder<ProdukCubit, ProdukState>(
        builder: (context, state) {
          final cubit = context.read<ProdukCubit>();
          final katalog = !fiturPrediksiAktif || segmen == 0;
          final hasFilter = state.search.isNotEmpty || state.category != null;

          return Stack(
            children: [
              RefreshIndicator(
                onRefresh: () => cubit.sync(notify: true),
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(24, 24, 24, 160),
                  children: [
                    PageHeader(
                      title: katalog
                          ? 'Daganganmu'
                          : (segmen == 1 ? 'Stok minggu' : 'Pasar'),
                      subtitle: katalog
                          ? '${state.items.length} produk${state.hasMore ? '+' : ''}'
                          : (segmen == 1 ? 'depan' : 'minggu ini'),
                      actions: const [LoncengNotifikasi()],
                    ),
                    SyncStatusBar(
                      isOffline: state.isOffline,
                      isSyncing: false,
                      lastSync: state.lastSync,
                    ),
                    const SizedBox(height: 16),
                    if (fiturPrediksiAktif) ...[
                      SegmenProduk(
                        index: segmen,
                        onChanged: (i) => segmenProduk.value = i,
                      ),
                      const SizedBox(height: 16),
                    ],
                    if (!katalog && segmen == 1)
                      StokSayaView(
                        items: contohPrediksi,
                        belumCukup: contohBelumCukup,
                        onLihatTren: () => segmenProduk.value = 2,
                      )
                    else if (!katalog)
                      const TrenPasarView(items: contohTren)
                    else ...[
                      TextField(
                        controller: _search,
                        textInputAction: TextInputAction.search,
                        onSubmitted: cubit.setSearch,
                        decoration: InputDecoration(
                          hintText: 'Cari nama produk',
                          prefixIcon: Icon(
                            Icons.search,
                            color: scheme.onSurfaceVariant,
                          ),
                          suffixIcon: state.search.isEmpty
                              ? null
                              : IconButton(
                                  icon: const Icon(Icons.close),
                                  onPressed: () {
                                    _search.clear();
                                    cubit.setSearch('');
                                  },
                                ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      SizedBox(
                        height: 42,
                        child: ListView(
                          scrollDirection: Axis.horizontal,
                          children: [
                            FilterPill(
                              label: 'Semua',
                              selected: state.category == null,
                              onTap: () => cubit.setCategory(null),
                            ),
                            for (final name in state.usedCategories)
                              FilterPill(
                                label: name,
                                selected: state.category == name,
                                onTap: () => cubit.setCategory(name),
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
                            icon: Icons.inventory_2_outlined,
                            text:
                                state.errorText ??
                                (hasFilter
                                    ? 'Produk tidak ditemukan'
                                    : 'Belum ada produk'),
                            onRetry: state.errorText == null
                                ? null
                                : cubit.load,
                          ),
                        )
                      else ...[
                        for (final produk in state.items)
                          _ProdukTile(produk: produk),
                        if (state.hasMore)
                          PillButton(
                            label: 'Muat lebih banyak',
                            outlined: true,
                            isLoading: state.isLoadingMore,
                            onPressed: cubit.loadMore,
                          ),
                      ],
                    ],
                  ],
                ),
              ),
              if (katalog)
                Positioned(
                  right: 24,
                  bottom: 16,
                  child: FloatingActionButton.extended(
                    onPressed: () => Navigator.of(context).push(
                      MaterialPageRoute(builder: (_) => const ProdukFormPage()),
                    ),
                    backgroundColor: scheme.primary,
                    foregroundColor: scheme.onPrimary,
                    icon: const Icon(Icons.add),
                    label: const Text(
                      'Tambah produk',
                      style: TextStyle(fontWeight: FontWeight.w700),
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

class _ProdukTile extends StatelessWidget {
  final Produk produk;

  const _ProdukTile({required this.produk});

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;

    Widget status;
    if (!produk.isActive) {
      status = const StatusChip('Nonaktif');
    } else if (produk.isOutOfStock) {
      status = const StatusChip('Habis', filled: true);
    } else if (produk.isLowStock) {
      status = const StatusChip('Menipis');
    } else {
      status = Text(
        'stok ${produk.stock}',
        style: TextStyle(color: muted, fontSize: 12.5),
      );
    }

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: AppCard(
        padding: const EdgeInsets.all(14),
        onTap: () => Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => ProdukDetailPage(produkId: produk.id),
          ),
        ),
        child: Row(
          children: [
            ProdukImage(url: produk.imageUrl, size: 62),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    produk.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    produk.category,
                    style: TextStyle(color: muted, fontSize: 13),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  formatRupiah(produk.price),
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 6),
                status,
              ],
            ),
          ],
        ),
      ),
    );
  }
}
