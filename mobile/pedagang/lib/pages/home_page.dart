import 'package:material_ui/material_ui.dart';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../config/app_theme.dart';
import '../config/fitur.dart';
import '../cubits/auth_cubit.dart';
import '../cubits/chat_cubit.dart';
import '../cubits/dashboard_cubit.dart';
import 'dashboard_page.dart';
import 'pembeli_tab.dart';
import 'pesanan_tab.dart';
import 'produk_page.dart';
import 'profil_page.dart';
import 'transaksi_tab.dart';

class _Tab {
  final String label;
  final IconData icon;
  const _Tab(this.label, this.icon);
}

/// Kerangka utama: isi tab diisi per gelombang fitur.
class HomePage extends StatefulWidget {
  const HomePage({super.key});

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  static const _tabs = [
    _Tab('Beranda', Icons.grid_view_outlined),
    _Tab('Produk', Icons.inventory_2_outlined),
    _Tab('Pesanan', Icons.receipt_long_outlined),
    _Tab('Pembeli', Icons.chat_bubble_outline_rounded),
    _Tab('Transaksi', Icons.account_balance_wallet_outlined),
  ];

  int get _index => tabUtama.value;

  @override
  void initState() {
    super.initState();
    tabUtama.addListener(_ganti);
  }

  @override
  void dispose() {
    tabUtama.removeListener(_ganti);
    super.dispose();
  }

  void _ganti() => setState(() {});

  @override
  Widget build(BuildContext context) {
    final isApproved = context.select<AuthCubit, bool>(
      (cubit) => cubit.state.user?.isApproved ?? false,
    );
    if (!isApproved) return const ProfilPage(wajibLengkap: true);

    return Scaffold(
      extendBody: true,
      body: SafeArea(
        child: IndexedStack(
          index: _index,
          children: [
            const DashboardPage(),
            const ProdukPage(),
            const PesananTab(),
            const PembeliTab(),
            const TransaksiTab(),
          ],
        ),
      ),
      bottomNavigationBar: _bottomNav(),
    );
  }

  Widget _bottomNav() {
    final scheme = Theme.of(context).colorScheme;
    return SafeArea(
      child: Container(
        margin: const EdgeInsets.fromLTRB(22, 0, 22, 12),
        padding: const EdgeInsets.all(8),
        height: 70,
        decoration: BoxDecoration(
          color: scheme.blok,
          borderRadius: BorderRadius.circular(36),
        ),
        child: Row(
          children: [
            for (var i = 0; i < _tabs.length; i++) _navItem(i, scheme),
          ],
        ),
      ),
    );
  }

  Widget _navItem(int i, ColorScheme scheme) {
    final selected = i == _index;
    final tab = _tabs[i];
    final jumlah = switch (i) {
      2 => context.select<DashboardCubit, int>(
        (c) => c.state.dashboard?.pendingTasks ?? 0,
      ),
      3 => context.select<ChatCubit, int>((c) => c.state.unreadCount),
      _ => 0,
    };
    return Expanded(
      flex: selected ? 3 : 1,
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () => tabUtama.value = i,
        child: Container(
          decoration: BoxDecoration(
            color: selected ? scheme.pilNav : Colors.transparent,
            borderRadius: BorderRadius.circular(30),
          ),
          alignment: Alignment.center,
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Badge(
                isLabelVisible: jumlah > 0 && !selected,
                label: Text('$jumlah'),
                child: Icon(
                  tab.icon,
                  size: 22,
                  color: selected ? scheme.isiPilNav : scheme.diBlok,
                ),
              ),
              if (selected) ...[
                const SizedBox(width: 6),
                Flexible(
                  child: Text(
                    tab.label,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontWeight: FontWeight.w800,
                      color: scheme.isiPilNav,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
