import 'package:material_ui/material_ui.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';
import '../services/auth_service.dart';
import '../services/theme_service.dart';

import 'returns_page.dart';
import 'delivery_detail_page.dart';
import 'deliveries_page.dart';
import 'chat_list_page.dart';
import 'notifications_page.dart';

class DashboardPage extends StatefulWidget {
  const DashboardPage({super.key});

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  final ApiService _api = ApiService();
  final AuthService _authService = AuthService();

  bool _loading = true;
  String? _error;

  Map<String, dynamic> _stats = {};
  Map<String, dynamic> _user = {};

  List<dynamic> _pendingPickups = [];
  List<dynamic> _inDelivery = [];

  int _unreadChats = 0;
  int _unreadNotifications = 0;

  Color get _background => Theme.of(context).scaffoldBackgroundColor;

  Color get _surface => Theme.of(context).colorScheme.surface;

  Color get _surfaceVariant =>
      Theme.of(context).colorScheme.surfaceContainerHighest;

  Color get _textColor => Theme.of(context).colorScheme.onSurface;

  Color get _secondaryText => Theme.of(context).colorScheme.onSurfaceVariant;

  Color get _primary => Theme.of(context).colorScheme.primary;

  Color get _border => Theme.of(context).colorScheme.outlineVariant;

  bool get _isDark => Theme.of(context).brightness == Brightness.dark;

  Color get _darkGreen =>
      _isDark ? const Color(0xFFE0F2EC) : const Color(0xFF153A32);

  Color get _paleGreen =>
      _isDark ? const Color(0xFF29483F) : const Color(0xFFE3F1EC);

  Future<void> _logout() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        icon: Icon(Icons.logout_rounded, color: _primary, size: 42),
        title: const Text('Keluar dari Akun?'),
        content: const Text(
          'Apakah lu yakin ingin keluar dari akun Kurir Peukan Rumoh?',
          textAlign: TextAlign.center,
        ),
        actions: [
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: () => Navigator.pop(dialogContext, false),
                  child: const Text('Batal'),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ElevatedButton(
                  onPressed: () => Navigator.pop(dialogContext, true),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _primary,
                    foregroundColor: Colors.white,
                  ),
                  child: const Text('Keluar'),
                ),
              ),
            ],
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    try {
      await _authService.logout();
    } catch (_) {
      // Token tetap dihapus melalui finally pada AuthService.
    }

    if (!mounted) return;

    Navigator.pushNamedAndRemoveUntil(context, '/login', (route) => false);
  }

  Future<void> _loadDashboard() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final results = await Future.wait([
        _api.request(ApiConfig.dashboard),
        _api.request(ApiConfig.user),
        _api.request(ApiConfig.chats),
        _api.request(ApiConfig.notifications),
      ]);

      final dashboard = results[0];
      final profile = results[1];
      final chatResponse = results[2];
      final notificationResponse = results[3];

      if (!mounted) return;

      setState(() {
        _stats = Map<String, dynamic>.from(dashboard['stats'] ?? {});

        _user = Map<String, dynamic>.from(profile['user'] ?? profile);

        _pendingPickups = dashboard['pending_pickups'] ?? [];
        _inDelivery = dashboard['in_delivery'] ?? [];

        _unreadChats = chatResponse['unread_count'] ?? 0;
        _unreadNotifications = notificationResponse['unread_count'] ?? 0;

        _loading = false;
      });
    } catch (e) {
      final token = await _api.getToken();

      if (!mounted) return;

      if (token == null) {
        Navigator.pushNamedAndRemoveUntil(context, '/login', (route) => false);
        return;
      }

      setState(() {
        _error = e.toString().replaceFirst('Exception: ', '');
        _loading = false;
      });
    }
  }

  String _currency(dynamic value) {
    final amount = double.tryParse(value.toString()) ?? 0;
    final formatted = amount.toInt().toString();

    final result = formatted.replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (match) => '.',
    );

    return 'Rp$result';
  }

  String _customerName(Map<String, dynamic> order) {
    final user = order['user'];

    if (user is Map) {
      return user['name']?.toString() ?? 'Pelanggan';
    }

    return 'Pelanggan';
  }

  String _productImage(Map<String, dynamic> order) {
    final items = order['items'];

    if (items is List && items.isNotEmpty) {
      final firstItem = items.first;

      if (firstItem is Map) {
        final product = firstItem['product'];

        if (product is Map) {
          return product['image_url']?.toString() ?? '';
        }
      }
    }

    return '';
  }

  String _shippingAddress(Map<String, dynamic> order) {
    return order['shipping_address']?.toString() ?? 'Alamat tidak tersedia';
  }

  Widget _buildTaskItem(
    Map<String, dynamic> order, {
    required bool isDelivery,
  }) {
    final id = order['id']?.toString() ?? '-';
    final customer = _customerName(order);
    final address = _shippingAddress(order);
    final image = _productImage(order);

    final statusColor = isDelivery ? const Color(0xFF3974B5) : _primary;

    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Column(
        children: [
          Row(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(50),
                child: Container(
                  width: 60,
                  height: 60,
                  color: _paleGreen,
                  child: image.isNotEmpty
                      ? Image.network(
                          image,
                          fit: BoxFit.cover,
                          errorBuilder: (_, _, _) => Icon(
                            Icons.shopping_basket_outlined,
                            color: _darkGreen,
                          ),
                        )
                      : Icon(Icons.shopping_basket_outlined, color: _darkGreen),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      isDelivery
                          ? 'Antar ke $customer'
                          : 'Ambil pesanan untuk $customer',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                        color: _textColor,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '#$id, $address',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 12, color: _secondaryText),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 9,
                ),
                decoration: BoxDecoration(
                  color: isDelivery
                      ? (_isDark
                            ? const Color(0xFF263D55)
                            : const Color(0xFFE7EFF9))
                      : _paleGreen,
                  borderRadius: BorderRadius.circular(30),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.circle, size: 7, color: statusColor),
                    const SizedBox(width: 6),
                    Text(
                      isDelivery ? 'Dalam Pengiriman' : 'Siap Diambil Kurir',
                      style: TextStyle(
                        fontSize: 11,
                        color: isDelivery
                            ? (_isDark
                                  ? const Color(0xFF9CC7F2)
                                  : const Color(0xFF315D8B))
                            : _darkGreen,
                      ),
                    ),
                  ],
                ),
              ),
              _actionButton(
                isDelivery ? 'Proses Pengantaran' : 'Ambil Pesanan',
                filled: true,
                onPressed: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) =>
                          DeliveryDetailPage(orderId: int.parse(id)),
                    ),
                  ).then((_) => _loadDashboard());
                },
              ),
              _actionButton(
                'Detail',
                onPressed: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) =>
                          DeliveryDetailPage(orderId: int.parse(id)),
                    ),
                  );
                },
              ),
            ],
          ),
          const SizedBox(height: 16),
          Divider(height: 1, color: _border),
        ],
      ),
    );
  }

  Widget _actionButton(
    String label, {
    bool filled = false,
    required VoidCallback onPressed,
  }) {
    return OutlinedButton(
      onPressed: onPressed,
      style: OutlinedButton.styleFrom(
        backgroundColor: filled ? _primary : _surface,
        foregroundColor: filled ? Colors.white : _textColor,
        side: BorderSide(color: filled ? _primary : _border),
        padding: const EdgeInsets.symmetric(horizontal: 15, vertical: 10),
        minimumSize: const Size(0, 35),
        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(30)),
      ),
      child: Text(
        label,
        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600),
      ),
    );
  }

  Widget _buildTaskSection(
    String title,
    List<dynamic> tasks, {
    required bool isDelivery,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: TextStyle(
            fontSize: 20,
            fontWeight: FontWeight.bold,
            color: _textColor,
          ),
        ),
        const SizedBox(height: 22),
        if (tasks.isEmpty)
          Padding(
            padding: const EdgeInsets.only(bottom: 24),
            child: Text(
              'Belum ada tugas.',
              style: TextStyle(color: _secondaryText),
            ),
          )
        else
          ...tasks
              .take(3)
              .map(
                (task) => _buildTaskItem(
                  Map<String, dynamic>.from(task),
                  isDelivery: isDelivery,
                ),
              ),
      ],
    );
  }

  Widget _buildEarningsCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(25),
      decoration: BoxDecoration(
        color: _paleGreen,
        borderRadius: const BorderRadius.only(
          topLeft: Radius.circular(30),
          topRight: Radius.circular(30),
          bottomLeft: Radius.circular(30),
          bottomRight: Radius.circular(65),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Pendapatan ongkir hari ini',
            style: TextStyle(fontSize: 14, color: _secondaryText),
          ),
          const SizedBox(height: 8),
          Text(
            _currency(_stats['earnings_today']),
            style: TextStyle(
              fontSize: 30,
              fontWeight: FontWeight.bold,
              color: _darkGreen,
            ),
          ),
          const SizedBox(height: 22),
          _statRow('Selesai hari ini', '${_stats['completed_today'] ?? 0}'),
          _statRow('Total pengiriman', '${_stats['total_deliveries'] ?? 0}'),
          _statRow('Total pendapatan', _currency(_stats['total_earnings'])),
        ],
      ),
    );
  }

  Widget _statRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 13),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: TextStyle(color: _secondaryText, fontSize: 13)),
          Text(
            value,
            style: TextStyle(
              color: _darkGreen,
              fontSize: 13,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBottomNavigation() {
    return Container(
      padding: const EdgeInsets.fromLTRB(8, 8, 8, 12),
      decoration: BoxDecoration(
        color: _isDark ? const Color(0xFF102C26) : const Color(0xFF153A32),
        borderRadius: const BorderRadius.vertical(top: Radius.circular(30)),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceAround,
        children: [
          _navItem(Icons.grid_view_rounded, 'Beranda', true),
          _navItem(Icons.local_shipping_outlined, 'Tugas', false),
          _navItem(Icons.keyboard_return_rounded, 'Return', false),
          _navItem(Icons.receipt_long_outlined, 'Riwayat', false),
          _navItem(Icons.chat_bubble_outline, 'Pesan', false),
          _navItem(Icons.notifications_none, 'Notif', false),
        ],
      ),
    );
  }

  Widget _navItem(IconData icon, String label, bool selected) {
    return Expanded(
      child: InkWell(
        onTap: () {
          if (label == 'Tugas') {
            Navigator.pushNamed(context, '/deliveries');
          } else if (label == 'Riwayat') {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (context) => const DeliveriesPage(initialTab: 2),
              ),
            );
          } else if (label == 'Return') {
            Navigator.push(
              context,
              MaterialPageRoute(builder: (context) => const ReturnsPage()),
            );
          } else if (label == 'Pesan') {
            Navigator.push(
              context,
              MaterialPageRoute(builder: (context) => const ChatListPage()),
            ).then((_) => _loadDashboard());
          } else if (label == 'Notif') {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (context) => const NotificationsPage(),
              ),
            ).then((_) => _loadDashboard());
          }
        },
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
              decoration: BoxDecoration(
                color: selected ? Colors.white : Colors.transparent,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Stack(
                clipBehavior: Clip.none,
                children: [
                  Icon(
                    icon,
                    size: 20,
                    color: selected ? const Color(0xFF153A32) : Colors.white70,
                  ),
                  if ((label == 'Pesan' && _unreadChats > 0) ||
                      (label == 'Notif' && _unreadNotifications > 0))
                    Positioned(
                      right: -8,
                      top: -7,
                      child: Container(
                        padding: const EdgeInsets.all(4),
                        constraints: const BoxConstraints(
                          minWidth: 16,
                          minHeight: 16,
                        ),
                        decoration: const BoxDecoration(
                          color: Colors.red,
                          shape: BoxShape.circle,
                        ),
                        child: Text(
                          label == 'Pesan'
                              ? '$_unreadChats'
                              : '$_unreadNotifications',
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 9,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 3),
            Text(
              label,
              style: const TextStyle(fontSize: 9, color: Colors.white70),
            ),
          ],
        ),
      ),
    );
  }

  @override
  void initState() {
    super.initState();
    _loadDashboard();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _background,
      body: SafeArea(
        child: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
            ? Center(
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(
                        Icons.cloud_off_outlined,
                        size: 48,
                        color: Colors.grey,
                      ),
                      const SizedBox(height: 12),
                      Text(
                        _error!,
                        textAlign: TextAlign.center,
                        style: TextStyle(color: _textColor),
                      ),
                      const SizedBox(height: 16),
                      ElevatedButton(
                        onPressed: _loadDashboard,
                        child: const Text('Coba Lagi'),
                      ),
                    ],
                  ),
                ),
              )
            : RefreshIndicator(
                onRefresh: _loadDashboard,
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 24, 16, 24),
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Halo, ${_user['name'] ?? 'Kurir'}',
                                style: TextStyle(
                                  fontSize: 24,
                                  fontWeight: FontWeight.bold,
                                  color: _textColor,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                '${(_stats['pending_pickup'] ?? 0) + (_stats['in_delivery'] ?? 0)} tugas sedang jalan.',
                                style: TextStyle(
                                  color: _secondaryText,
                                  fontSize: 14,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          decoration: BoxDecoration(
                            color: _surfaceVariant,
                            borderRadius: BorderRadius.circular(16),
                          ),
                          child: IconButton(
                            onPressed: () {
                              ThemeScope.of(context).toggleTheme();
                            },
                            tooltip: 'Ganti Tema',
                            icon: Icon(
                              _isDark
                                  ? Icons.light_mode_rounded
                                  : Icons.dark_mode_rounded,
                              color: _textColor,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Container(
                          decoration: BoxDecoration(
                            color: _paleGreen,
                            borderRadius: BorderRadius.circular(16),
                          ),
                          child: IconButton(
                            onPressed: _logout,
                            tooltip: 'Logout',
                            icon: Icon(
                              Icons.logout_rounded,
                              color: _darkGreen,
                              size: 23,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 34),
                    _buildTaskSection(
                      'Menunggu diambil',
                      _pendingPickups,
                      isDelivery: false,
                    ),
                    const SizedBox(height: 20),
                    _buildTaskSection(
                      'Sedang diantar',
                      _inDelivery,
                      isDelivery: true,
                    ),
                    const SizedBox(height: 20),
                    OutlinedButton(
                      onPressed: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (context) => const ReturnsPage(),
                          ),
                        );
                      },
                      style: OutlinedButton.styleFrom(
                        foregroundColor: _textColor,
                        backgroundColor: _surface,
                        side: BorderSide(color: _border),
                        padding: const EdgeInsets.symmetric(
                          horizontal: 20,
                          vertical: 14,
                        ),
                        alignment: Alignment.centerLeft,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(30),
                        ),
                      ),
                      child: Text(
                        'Lihat ${_stats['returns'] ?? 0} tugas return',
                      ),
                    ),
                    const SizedBox(height: 28),
                    _buildEarningsCard(),
                  ],
                ),
              ),
      ),
      bottomNavigationBar: _loading ? null : _buildBottomNavigation(),
    );
  }
}
