import 'package:material_ui/material_ui.dart';

import '../config/api_config.dart';
import '../database/database_provider.dart';
import '../services/api_service.dart';
import '../services/local_database_service.dart';
import 'delivery_detail_page.dart';

class DeliveriesPage extends StatefulWidget {
  final int initialTab;

  const DeliveriesPage({super.key, this.initialTab = 0});

  @override
  State<DeliveriesPage> createState() => _DeliveriesPageState();
}

class _DeliveriesPageState extends State<DeliveriesPage> {
  final ApiService _api = ApiService();

  final LocalDatabaseService _localDatabase = LocalDatabaseService(
    DatabaseProvider.database,
  );

  int _selectedTab = 0;
  bool _loading = true;
  bool _offlineMode = false;

  String? _error;
  List<dynamic> _deliveries = [];

  bool get _isDark => Theme.of(context).brightness == Brightness.dark;

  Color get _background => Theme.of(context).scaffoldBackgroundColor;

  Color get _surface => Theme.of(context).colorScheme.surface;

  Color get _surfaceVariant =>
      Theme.of(context).colorScheme.surfaceContainerHighest;

  Color get _textColor => Theme.of(context).colorScheme.onSurface;

  Color get _secondaryText => Theme.of(context).colorScheme.onSurfaceVariant;

  Color get _primary => Theme.of(context).colorScheme.primary;

  Color get _border => Theme.of(context).colorScheme.outlineVariant;

  Color get _paleGreen =>
      _isDark ? const Color(0xFF29483F) : const Color(0xFFE3F1EC);

  Color get _darkGreen =>
      _isDark ? const Color(0xFFE0F2EC) : const Color(0xFF153A32);

  @override
  void initState() {
    super.initState();
    _selectedTab = widget.initialTab.clamp(0, 2);
    _loadDeliveries();
  }

  // Menentukan data lokal berdasarkan tab yang sedang dibuka.
  List<Map<String, dynamic>> _filterCachedDeliveries(
    List<Map<String, dynamic>> records,
  ) {
    if (_selectedTab == 0) {
      return records
          .where((order) => order['status']?.toString() == 'ready_pickup')
          .toList();
    }

    if (_selectedTab == 1) {
      return records
          .where((order) => order['status']?.toString() == 'shipped')
          .toList();
    }

    return records.where((order) {
      final status = order['status']?.toString();

      return status == 'delivered' || status == 'completed';
    }).toList();
  }

  Future<void> _loadDeliveries() async {
    if (!mounted) return;

    setState(() {
      _loading = true;
      _error = null;
      _offlineMode = false;
    });

    // 1. Baca data dari SQLite terlebih dahulu.
    List<Map<String, dynamic>> cachedDeliveries = [];

    try {
      final cached = await _localDatabase.getDeliveries();
      cachedDeliveries = _filterCachedDeliveries(cached);

      if (!mounted) return;

      if (cachedDeliveries.isNotEmpty) {
        setState(() {
          _deliveries = cachedDeliveries;
          _loading = false;
        });
      }
    } catch (e) {
      debugPrint('Gagal membaca SQLite: $e');
    }

    // 2. Ambil data terbaru dari Laravel API.
    try {
      final endpoint = _selectedTab == 2
          ? ApiConfig.deliveryHistory
          : '${ApiConfig.deliveries}?status=${_selectedTab == 0 ? 'ready_pickup' : 'shipped'}';

      final response = await _api.request(endpoint);

      final pagination = response['data'];
      final items = pagination is Map ? pagination['data'] : null;

      final latestDeliveries = items is List ? items : [];

      // 3. Ganti cache sesuai tab yang sedang dibuka.
      await _localDatabase.replaceDeliveries(switch (_selectedTab) {
        0 => ['ready_pickup'],
        1 => ['shipped'],
        _ => ['delivered', 'completed'],
      }, latestDeliveries);

      if (!mounted) return;

      setState(() {
        _deliveries = latestDeliveries;
        _loading = false;
        _offlineMode = false;
        _error = null;
      });
    } catch (e) {
      // 4. Jika API gagal, gunakan data SQLite.
      if (!mounted) return;

      if (cachedDeliveries.isNotEmpty) {
        setState(() {
          _deliveries = cachedDeliveries;
          _loading = false;
          _offlineMode = true;
          _error = null;
        });

        debugPrint('Mode offline: menggunakan data SQLite.');
      } else {
        setState(() {
          _deliveries = [];
          _loading = false;
          _offlineMode = true;
          _error = 'Tidak dapat terhubung ke server dan belum ada data lokal.';
        });
      }
    }
  }

  String _customerName(Map<String, dynamic> order) {
    final user = order['user'];

    return user is Map ? user['name']?.toString() ?? 'Pelanggan' : 'Pelanggan';
  }

  String _address(Map<String, dynamic> order) {
    return order['shipping_address']?.toString() ?? 'Alamat tidak tersedia';
  }

  String _productImage(Map<String, dynamic> order) {
    final items = order['items'];

    if (items is List && items.isNotEmpty) {
      final first = items.first;

      if (first is Map) {
        final product = first['product'];

        if (product is Map) {
          return product['image_url']?.toString() ?? '';
        }
      }
    }

    return '';
  }

  Widget _buildOrderCard(Map<String, dynamic> order) {
    final id = order['id']?.toString() ?? '-';
    final customer = _customerName(order);
    final address = _address(order);
    final image = _productImage(order);

    return Container(
      margin: const EdgeInsets.only(bottom: 14),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: _surface,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(color: _border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: Container(
                  width: 76,
                  height: 76,
                  color: _paleGreen,
                  child: image.isNotEmpty
                      ? Image.network(
                          image,
                          fit: BoxFit.cover,
                          errorBuilder: (_, _, _) => Icon(
                            Icons.shopping_basket_outlined,
                            color: _darkGreen,
                            size: 30,
                          ),
                        )
                      : Icon(
                          Icons.shopping_basket_outlined,
                          color: _darkGreen,
                          size: 30,
                        ),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Pesanan #$id',
                      style: TextStyle(color: _secondaryText, fontSize: 12),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      customer,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: _textColor,
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 7),
                    _statusBadge(order['status']?.toString() ?? '-'),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.location_on_outlined, size: 19, color: _primary),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  address,
                  style: TextStyle(
                    fontSize: 13,
                    color: _secondaryText,
                    height: 1.4,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            height: 46,
            child: OutlinedButton(
              onPressed: () {
                final orderId = int.tryParse(id);

                if (orderId == null) return;

                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => DeliveryDetailPage(orderId: orderId),
                  ),
                ).then((_) => _loadDeliveries());
              },
              style: OutlinedButton.styleFrom(
                foregroundColor: _textColor,
                side: BorderSide(color: _border),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(30),
                ),
              ),
              child: const Text(
                'Lihat Detail',
                style: TextStyle(fontWeight: FontWeight.bold),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _statusBadge(String status) {
    final label = switch (status) {
      'ready_pickup' => 'Siap Diambil',
      'shipped' => 'Dalam Pengiriman',
      'delivered' => 'Menunggu Konfirmasi',
      'completed' => 'Selesai',
      _ => status,
    };

    final isReady = status == 'ready_pickup';
    final isCompleted = status == 'completed';

    final color = isReady || isCompleted ? _primary : const Color(0xFF5794CE);

    final badgeColor = isReady || isCompleted
        ? _paleGreen
        : (_isDark ? const Color(0xFF263D55) : const Color(0xFFE7EFF9));

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: badgeColor,
        borderRadius: BorderRadius.circular(30),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: 11,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  Widget _buildTabs() {
    return Container(
      height: 56,
      padding: const EdgeInsets.all(5),
      decoration: BoxDecoration(
        color: _surfaceVariant,
        borderRadius: BorderRadius.circular(35),
      ),
      child: Row(
        children: [
          _tabButton('Menunggu', 0),
          _tabButton('Diantar', 1),
          _tabButton('Riwayat', 2),
        ],
      ),
    );
  }

  Widget _tabButton(String label, int index) {
    final selected = _selectedTab == index;

    return Expanded(
      child: GestureDetector(
        onTap: () {
          if (_selectedTab == index) return;

          setState(() {
            _selectedTab = index;
          });

          _loadDeliveries();
        },
        child: Container(
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: selected ? _surface : Colors.transparent,
            borderRadius: BorderRadius.circular(30),
          ),
          child: Text(
            label,
            textAlign: TextAlign.center,
            style: TextStyle(
              color: selected ? _textColor : _secondaryText,
              fontSize: 12,
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildContent() {
    if (_loading && _deliveries.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.cloud_off_outlined, size: 45),
              const SizedBox(height: 12),
              Text(
                _error!,
                textAlign: TextAlign.center,
                style: TextStyle(color: _textColor),
              ),
              const SizedBox(height: 12),
              ElevatedButton(
                onPressed: _loadDeliveries,
                child: const Text('Coba Lagi'),
              ),
            ],
          ),
        ),
      );
    }

    if (_deliveries.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.inventory_2_outlined, size: 55, color: _secondaryText),
            const SizedBox(height: 14),
            Text(
              'Belum ada tugas pengiriman',
              style: TextStyle(fontWeight: FontWeight.bold, color: _textColor),
            ),
            const SizedBox(height: 6),
            Text(
              'Tugas baru akan muncul di sini.',
              style: TextStyle(color: _secondaryText),
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.only(top: 18),
      itemCount: _deliveries.length,
      itemBuilder: (context, index) {
        return _buildOrderCard(Map<String, dynamic>.from(_deliveries[index]));
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _background,
      appBar: AppBar(
        backgroundColor: _background,
        foregroundColor: _textColor,
        elevation: 0,
        title: Text(
          'Tugas Pengiriman',
          style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
        ),
      ),
      body: Padding(
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 20),
        child: Column(
          children: [
            _buildTabs(),
            const SizedBox(height: 10),
            if (_offlineMode)
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 9,
                ),
                margin: const EdgeInsets.only(bottom: 8),
                decoration: BoxDecoration(
                  color: _paleGreen,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  children: [
                    Icon(Icons.wifi_off_rounded, size: 17, color: _darkGreen),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        'Mode offline • Menampilkan data tersimpan',
                        style: TextStyle(
                          fontSize: 11,
                          color: _darkGreen,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            Expanded(
              child: RefreshIndicator(
                onRefresh: _loadDeliveries,
                child: _loading && _deliveries.isEmpty
                    ? _buildContent()
                    : _error != null
                    ? _buildContent()
                    : _deliveries.isEmpty
                    ? ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        children: [
                          SizedBox(height: 350, child: _buildContent()),
                        ],
                      )
                    : ListView.builder(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.only(top: 18),
                        itemCount: _deliveries.length,
                        itemBuilder: (context, index) {
                          return _buildOrderCard(
                            Map<String, dynamic>.from(_deliveries[index]),
                          );
                        },
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
