import 'package:material_ui/material_ui.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';

class DeliveryDetailPage extends StatefulWidget {
  final int orderId;

  const DeliveryDetailPage({super.key, required this.orderId});

  @override
  State<DeliveryDetailPage> createState() => _DeliveryDetailPageState();
}

class _DeliveryDetailPageState extends State<DeliveryDetailPage> {
  final ApiService _api = ApiService();

  bool _loading = true;
  bool _actionLoading = false;
  String? _error;
  Map<String, dynamic> _order = {};

  bool get _isDark => Theme.of(context).brightness == Brightness.dark;

  Color get _background => Theme.of(context).scaffoldBackgroundColor;

  Color get _surface => Theme.of(context).colorScheme.surface;

  Color get _textColor => Theme.of(context).colorScheme.onSurface;

  Color get _secondaryText => Theme.of(context).colorScheme.onSurfaceVariant;

  Color get _primary => Theme.of(context).colorScheme.primary;

  Color get _border => Theme.of(context).dividerColor;

  Color get _paleGreen =>
      _isDark ? const Color(0xFF24443D) : const Color(0xFFE3F1EC);

  @override
  void initState() {
    super.initState();
    _loadDetail();
  }

  Future<void> _loadDetail() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final response = await _api.request(
        '${ApiConfig.deliveries}/${widget.orderId}',
      );

      if (!mounted) return;

      setState(() {
        _order = Map<String, dynamic>.from(response['data'] ?? {});
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;

      setState(() {
        _error = e.toString().replaceFirst('Exception: ', '');
        _loading = false;
      });
    }
  }

  Future<void> _performAction({
    required String action,
    required String confirmationTitle,
    required String confirmationMessage,
  }) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(confirmationTitle),
        content: Text(confirmationMessage),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('Ya, Lanjutkan'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    setState(() => _actionLoading = true);

    try {
      await _api.request(
        '${ApiConfig.deliveries}/${widget.orderId}/$action',
        method: 'POST',
      );

      if (!mounted) return;

      await _loadDetail();

      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            action == 'pickup'
                ? 'Pesanan berhasil diambil.'
                : 'Pesanan berhasil diserahkan kepada pembeli.',
          ),
          backgroundColor: _primary,
        ),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString().replaceFirst('Exception: ', '')),
          backgroundColor: Colors.red,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _actionLoading = false);
      }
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

  Widget _sectionTitle(String title) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Text(
        title,
        style: TextStyle(
          fontSize: 18,
          fontWeight: FontWeight.bold,
          color: _textColor,
        ),
      ),
    );
  }

  Widget _infoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 13),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 115,
            child: Text(
              label,
              style: TextStyle(color: _secondaryText, fontSize: 13),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(
                color: _textColor,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProducts() {
    final items = _order['items'];

    if (items is! List || items.isEmpty) {
      return Text(
        'Tidak ada informasi produk.',
        style: TextStyle(color: _secondaryText),
      );
    }

    return Column(
      children: items.map<Widget>((item) {
        final data = Map<String, dynamic>.from(item);

        final product = data['product'] is Map
            ? Map<String, dynamic>.from(data['product'])
            : <String, dynamic>{};

        final name = data['product_name'] ?? product['name'] ?? 'Produk';

        final image = product['image_url']?.toString() ?? '';

        return Padding(
          padding: const EdgeInsets.only(bottom: 16),
          child: Row(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(14),
                child: Container(
                  width: 65,
                  height: 65,
                  color: _paleGreen,
                  child: image.isNotEmpty
                      ? Image.network(
                          image,
                          fit: BoxFit.cover,
                          errorBuilder: (_, _, _) => Icon(
                            Icons.shopping_basket_outlined,
                            color: _secondaryText,
                          ),
                        )
                      : Icon(
                          Icons.shopping_basket_outlined,
                          color: _secondaryText,
                        ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      name.toString(),
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                        color: _textColor,
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      '${data['quantity'] ?? 0} item × ${_currency(data['price'])}',
                      style: TextStyle(fontSize: 12, color: _secondaryText),
                    ),
                  ],
                ),
              ),
              Text(
                _currency(data['subtotal']),
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  color: _textColor,
                ),
              ),
            ],
          ),
        );
      }).toList(),
    );
  }

  Widget _buildDetail() {
    final user = _order['user'] is Map
        ? Map<String, dynamic>.from(_order['user'])
        : <String, dynamic>{};

    final status = _order['status']?.toString() ?? '-';

    final statusLabel = switch (status) {
      'ready_pickup' => 'Siap Diambil',
      'shipped' => 'Dalam Pengiriman',
      'delivered' => 'Menunggu Konfirmasi Pembeli',
      'completed' => 'Pesanan Selesai',
      _ => status,
    };

    return RefreshIndicator(
      onRefresh: _loadDetail,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(20),
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: _paleGreen,
              borderRadius: BorderRadius.circular(24),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Nomor Pesanan', style: TextStyle(color: _secondaryText)),
                const SizedBox(height: 5),
                Text(
                  '#${widget.orderId}',
                  style: TextStyle(
                    fontSize: 27,
                    fontWeight: FontWeight.bold,
                    color: _textColor,
                  ),
                ),
                const SizedBox(height: 15),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 8,
                  ),
                  decoration: BoxDecoration(
                    color: _surface,
                    borderRadius: BorderRadius.circular(30),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(
                      color: _primary,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 25),

          _sectionTitle('Informasi Pelanggan'),
          Container(
            padding: const EdgeInsets.all(18),
            decoration: _cardDecoration(),
            child: Column(
              children: [
                _infoRow('Nama', user['name']?.toString() ?? 'Pelanggan'),
                _infoRow('Telepon', _order['phone']?.toString() ?? '-'),
                _infoRow(
                  'Alamat',
                  _order['shipping_address']?.toString() ?? '-',
                ),
                _infoRow('Catatan', _order['notes']?.toString() ?? '-'),
              ],
            ),
          ),

          const SizedBox(height: 25),

          _sectionTitle('Daftar Produk'),
          Container(
            padding: const EdgeInsets.all(18),
            decoration: _cardDecoration(),
            child: _buildProducts(),
          ),

          const SizedBox(height: 25),

          _sectionTitle('Ringkasan Pesanan'),
          Container(
            padding: const EdgeInsets.all(18),
            decoration: _cardDecoration(),
            child: Column(
              children: [
                _infoRow('Total Pesanan', _currency(_order['total'])),
                _infoRow('Ongkos Kirim', _currency(_order['shipping_cost'])),
                _infoRow(
                  'Metode Bayar',
                  _order['payment_method']?.toString() ?? '-',
                ),
              ],
            ),
          ),

          const SizedBox(height: 25),

          if (status == 'ready_pickup')
            SizedBox(
              width: double.infinity,
              height: 54,
              child: ElevatedButton.icon(
                onPressed: _actionLoading
                    ? null
                    : () => _performAction(
                        action: 'pickup',
                        confirmationTitle: 'Ambil Pesanan?',
                        confirmationMessage:
                            'Pastikan pesanan #${widget.orderId} sudah siap diambil dari pedagang.',
                      ),
                icon: _actionLoading
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.inventory_2_outlined),
                label: Text(_actionLoading ? 'Memproses...' : 'Ambil Pesanan'),
                style: ElevatedButton.styleFrom(
                  backgroundColor: _primary,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(16),
                  ),
                ),
              ),
            ),

          if (status == 'shipped')
            SizedBox(
              width: double.infinity,
              height: 54,
              child: ElevatedButton.icon(
                onPressed: _actionLoading
                    ? null
                    : () => _performAction(
                        action: 'deliver',
                        confirmationTitle: 'Selesaikan Pengantaran?',
                        confirmationMessage:
                            'Pastikan pesanan #${widget.orderId} sudah diterima oleh pembeli.',
                      ),
                icon: _actionLoading
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.check_circle_outline),
                label: Text(
                  _actionLoading ? 'Memproses...' : 'Selesaikan Pengantaran',
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: _primary,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(16),
                  ),
                ),
              ),
            ),

          if (status == 'delivered')
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: _paleGreen,
                borderRadius: BorderRadius.circular(18),
              ),
              child: Row(
                children: [
                  Icon(Icons.check_circle, color: _primary),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Pesanan sudah diantar. Menunggu konfirmasi dari pembeli.',
                      style: TextStyle(color: _textColor, fontSize: 13),
                    ),
                  ),
                ],
              ),
            ),

          if (status == 'completed')
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: _paleGreen,
                borderRadius: BorderRadius.circular(18),
              ),
              child: Row(
                children: [
                  Icon(Icons.verified, color: _primary),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Pengantaran telah selesai dan dikonfirmasi pembeli.',
                      style: TextStyle(color: _textColor, fontSize: 13),
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  BoxDecoration _cardDecoration() {
    return BoxDecoration(
      color: _surface,
      borderRadius: BorderRadius.circular(22),
      border: Border.all(color: _border),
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
        title: const Text(
          'Detail Pengiriman',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      _error!,
                      textAlign: TextAlign.center,
                      style: TextStyle(color: _textColor),
                    ),
                    const SizedBox(height: 15),
                    ElevatedButton(
                      onPressed: _loadDetail,
                      child: const Text('Coba Lagi'),
                    ),
                  ],
                ),
              ),
            )
          : _buildDetail(),
    );
  }
}
