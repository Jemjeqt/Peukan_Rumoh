import 'package:material_ui/material_ui.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';

class ReturnsPage extends StatefulWidget {
  const ReturnsPage({super.key});

  @override
  State<ReturnsPage> createState() => _ReturnsPageState();
}

class _ReturnsPageState extends State<ReturnsPage> {
  final ApiService _api = ApiService();

  bool _loading = true;
  String? _error;
  List<dynamic> _returns = [];
  int _selectedTab = 0;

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
    _loadReturns();
  }

  Future<void> _loadReturns() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      List<dynamic> items = [];

      if (_selectedTab == 0) {
        final response = await _api.request(ApiConfig.returns);
        final pagination = response['data'];
        final data = pagination is Map ? pagination['data'] : null;

        if (data is List) {
          items = data;
        }
      } else {
        const historyStatuses = [
          'received',
          'replacement_delivered',
          'refund_sent',
          'refund_confirmed',
          'completed',
        ];

        final responses = await Future.wait(
          historyStatuses.map(
            (status) => _api.request('${ApiConfig.returns}?status=$status'),
          ),
        );

        for (final response in responses) {
          final pagination = response['data'];
          final data = pagination is Map ? pagination['data'] : null;

          if (data is List) {
            items.addAll(data);
          }
        }
      }

      if (!mounted) return;

      setState(() {
        _returns = items;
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

  String _statusLabel(String status) {
    switch (status) {
      case 'pickup':
        return 'Menunggu Diambil';
      case 'delivering':
        return 'Sedang Diambil';
      case 'received':
        return 'Barang Diterima';
      case 'replacement_shipping':
        return 'Pengiriman Pengganti';
      case 'replacement_delivered':
        return 'Pengganti Diantar';
      case 'refund_sent':
        return 'Refund Dikirim';
      case 'refund_confirmed':
        return 'Refund Dikonfirmasi';
      case 'completed':
        return 'Selesai';
      case 'approved':
        return 'Disetujui';
      case 'rejected':
        return 'Ditolak';
      default:
        return status;
    }
  }

  String _returnType(dynamic type) {
    final value = type?.toString() ?? '';

    if (value.toLowerCase().contains('replacement')) {
      return 'Tukar Barang';
    }

    if (value.toLowerCase().contains('refund')) {
      return 'Pengembalian Dana';
    }

    return value.isEmpty ? 'Pengembalian Barang' : value;
  }

  Widget _statusBadge(String status) {
    final completed = [
      'completed',
      'replacement_delivered',
      'refund_confirmed',
    ].contains(status);

    final badgeColor = completed
        ? _paleGreen
        : (_isDark ? const Color(0xFF263B52) : const Color(0xFFE7EFF9));

    final badgeTextColor = completed
        ? _primary
        : (_isDark ? const Color(0xFFB6D5F5) : const Color(0xFF315D8B));

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
      decoration: BoxDecoration(
        color: badgeColor,
        borderRadius: BorderRadius.circular(30),
      ),
      child: Text(
        _statusLabel(status),
        style: TextStyle(
          color: badgeTextColor,
          fontSize: 11,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  Widget _returnCard(Map<String, dynamic> item) {
    final id = item['id'];
    final status = item['status']?.toString() ?? '';

    final order = item['order'] is Map
        ? Map<String, dynamic>.from(item['order'])
        : <String, dynamic>{};

    final user = item['user'] is Map
        ? Map<String, dynamic>.from(item['user'])
        : <String, dynamic>{};

    return Container(
      margin: const EdgeInsets.only(bottom: 14),
      padding: const EdgeInsets.all(17),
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
              Container(
                width: 52,
                height: 52,
                decoration: BoxDecoration(
                  color: _paleGreen,
                  borderRadius: BorderRadius.circular(15),
                ),
                child: Icon(
                  Icons.keyboard_return_rounded,
                  color: _primary,
                  size: 27,
                ),
              ),
              const SizedBox(width: 13),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Return #$id',
                      style: TextStyle(color: _secondaryText, fontSize: 12),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      user['name']?.toString() ?? 'Pelanggan',
                      style: TextStyle(
                        color: _textColor,
                        fontWeight: FontWeight.bold,
                        fontSize: 15,
                      ),
                    ),
                  ],
                ),
              ),
              _statusBadge(status),
            ],
          ),
          const SizedBox(height: 15),
          Text(
            'Pesanan #${order['id'] ?? '-'}',
            style: TextStyle(color: _textColor, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 5),
          Text(
            _returnType(item['type']),
            style: TextStyle(color: _secondaryText, fontSize: 13),
          ),
          const SizedBox(height: 15),
          SizedBox(
            width: double.infinity,
            height: 45,
            child: OutlinedButton(
              onPressed: () => _openDetail(id),
              style: OutlinedButton.styleFrom(
                foregroundColor: _primary,
                side: BorderSide(color: _primary.withValues(alpha: 0.4)),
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

  Future<void> _openDetail(dynamic id) async {
    final changed = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) => ReturnDetailPage(returnId: id.toString()),
      ),
    );

    if (changed == true) {
      _loadReturns();
    }
  }

  Widget _buildTabs() {
    return Container(
      height: 54,
      padding: const EdgeInsets.all(5),
      decoration: BoxDecoration(
        color: _paleGreen,
        borderRadius: BorderRadius.circular(35),
      ),
      child: Row(children: [_tabButton('Aktif', 0), _tabButton('Riwayat', 1)]),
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

          _loadReturns();
        },
        child: Container(
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: selected ? _surface : Colors.transparent,
            borderRadius: BorderRadius.circular(30),
          ),
          child: Text(
            label,
            style: TextStyle(
              color: selected ? _textColor : _secondaryText,
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildContent() {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_error != null) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              _error!,
              textAlign: TextAlign.center,
              style: TextStyle(color: _textColor),
            ),
            const SizedBox(height: 12),
            ElevatedButton(
              onPressed: _loadReturns,
              child: const Text('Coba Lagi'),
            ),
          ],
        ),
      );
    }

    if (_returns.isEmpty) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          SizedBox(
            height: 400,
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(
                  Icons.assignment_return_outlined,
                  size: 60,
                  color: _secondaryText,
                ),
                const SizedBox(height: 15),
                Text(
                  _selectedTab == 0
                      ? 'Belum ada tugas return aktif'
                      : 'Belum ada riwayat return',
                  style: TextStyle(
                    color: _textColor,
                    fontWeight: FontWeight.bold,
                    fontSize: 16,
                  ),
                ),
                const SizedBox(height: 7),
                Text(
                  _selectedTab == 0
                      ? 'Tugas pengembalian akan muncul di sini.'
                      : 'Return yang sudah diproses akan muncul di sini.',
                  style: TextStyle(color: _secondaryText),
                ),
              ],
            ),
          ),
        ],
      );
    }

    return ListView.builder(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 18),
      itemCount: _returns.length,
      itemBuilder: (context, index) {
        return _returnCard(Map<String, dynamic>.from(_returns[index]));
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
        title: const Text(
          'Tugas Return',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            _buildTabs(),
            const SizedBox(height: 10),
            Expanded(
              child: RefreshIndicator(
                onRefresh: _loadReturns,
                child: _buildContent(),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// =====================================================
// HALAMAN DETAIL RETURN
// =====================================================

class ReturnDetailPage extends StatefulWidget {
  final String returnId;

  const ReturnDetailPage({super.key, required this.returnId});

  @override
  State<ReturnDetailPage> createState() => _ReturnDetailPageState();
}

class _ReturnDetailPageState extends State<ReturnDetailPage> {
  final ApiService _api = ApiService();

  bool _loading = true;
  bool _actionLoading = false;
  String? _error;
  Map<String, dynamic> _data = {};
  int? _currentUserId;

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
      final results = await Future.wait([
        _api.request('${ApiConfig.returns}/${widget.returnId}'),
        _api.request(ApiConfig.user),
      ]);

      final detailResponse = results[0];
      final userResponse = results[1];

      final detail = detailResponse['data'];
      final profile = userResponse['user'] ?? userResponse;

      if (!mounted) return;

      setState(() {
        _data = detail is Map ? Map<String, dynamic>.from(detail) : {};

        _currentUserId = int.tryParse(profile['id']?.toString() ?? '');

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

  String _statusLabel(String status) {
    switch (status) {
      case 'pickup':
        return 'Menunggu Diambil';
      case 'delivering':
        return 'Sedang Diambil';
      case 'received':
        return 'Barang Diterima';
      case 'replacement_shipping':
        return 'Pengiriman Pengganti';
      case 'replacement_delivered':
        return 'Pengganti Diantar';
      case 'completed':
        return 'Selesai';
      case 'refund_sent':
        return 'Refund Dikirim';
      case 'refund_confirmed':
        return 'Refund Dikonfirmasi';
      default:
        return status;
    }
  }

  Future<void> _performAction({
    required String action,
    required String title,
    required String message,
  }) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(title),
        content: Text(message),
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
        '${ApiConfig.returns}/${widget.returnId}/$action',
        method: 'POST',
      );

      if (!mounted) return;

      await _loadDetail();

      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: const Text('Status return berhasil diperbarui.'),
          backgroundColor: _primary,
        ),
      );

      Navigator.pop(context, true);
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

  Widget _infoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 110,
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

  BoxDecoration _cardDecoration() {
    return BoxDecoration(
      color: _surface,
      borderRadius: BorderRadius.circular(20),
      border: Border.all(color: _border),
    );
  }

  Widget _buildActionButton({
    required String label,
    required String action,
    required String title,
    required String message,
  }) {
    return SizedBox(
      width: double.infinity,
      height: 52,
      child: ElevatedButton(
        onPressed: _actionLoading
            ? null
            : () => _performAction(
                action: action,
                title: title,
                message: message,
              ),
        style: ElevatedButton.styleFrom(
          backgroundColor: _primary,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
        ),
        child: _actionLoading
            ? const SizedBox(
                width: 22,
                height: 22,
                child: CircularProgressIndicator(
                  color: Colors.white,
                  strokeWidth: 2,
                ),
              )
            : Text(label, style: const TextStyle(fontWeight: FontWeight.bold)),
      ),
    );
  }

  Widget _buildDetail() {
    final status = _data['status']?.toString() ?? '';

    final returnKurirId = int.tryParse(_data['kurir_id']?.toString() ?? '');

    final replacementKurirId = int.tryParse(
      _data['replacement_kurir_id']?.toString() ?? '',
    );

    final isOriginalCourier =
        _currentUserId != null && _currentUserId == returnKurirId;

    final isReplacementCourier =
        _currentUserId != null && _currentUserId == replacementKurirId;

    final user = _data['user'] is Map
        ? Map<String, dynamic>.from(_data['user'])
        : <String, dynamic>{};

    final order = _data['order'] is Map
        ? Map<String, dynamic>.from(_data['order'])
        : <String, dynamic>{};

    final canPickup = isOriginalCourier && status == 'pickup';

    final canDeliver = isOriginalCourier && status == 'delivering';

    final canDeliverReplacement =
        isReplacementCourier && status == 'replacement_shipping';

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(20),
      children: [
        Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: _paleGreen,
            borderRadius: BorderRadius.circular(22),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Nomor Return', style: TextStyle(color: _secondaryText)),
              const SizedBox(height: 5),
              Text(
                '#${widget.returnId}',
                style: TextStyle(
                  color: _textColor,
                  fontSize: 27,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 12),
              Text(
                _statusLabel(status),
                style: TextStyle(color: _primary, fontWeight: FontWeight.bold),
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
              _infoRow('Telepon', order['phone']?.toString() ?? '-'),
              _infoRow('Alamat', order['shipping_address']?.toString() ?? '-'),
              _infoRow('Pesanan', '#${order['id'] ?? '-'}'),
            ],
          ),
        ),

        const SizedBox(height: 25),

        _sectionTitle('Informasi Pengembalian'),
        Container(
          padding: const EdgeInsets.all(18),
          decoration: _cardDecoration(),
          child: Column(
            children: [
              _infoRow('Jenis', _data['type']?.toString() ?? '-'),
              _infoRow('Alasan', _data['reason']?.toString() ?? '-'),
              _infoRow('Status', _statusLabel(status)),
              _infoRow('Catatan', _data['rejection_notes']?.toString() ?? '-'),
            ],
          ),
        ),

        const SizedBox(height: 25),

        if (canPickup)
          _buildActionButton(
            label: 'Ambil Barang Return',
            action: 'pickup',
            title: 'Ambil Barang Return?',
            message: 'Konfirmasi bahwa barang return sudah diambil.',
          ),

        if (canDeliver)
          _buildActionButton(
            label: 'Konfirmasi Barang Diterima',
            action: 'deliver',
            title: 'Serahkan Barang Return?',
            message: 'Pastikan barang sudah diserahkan kepada pedagang.',
          ),

        if (canDeliverReplacement)
          _buildActionButton(
            label: 'Konfirmasi Pengiriman Pengganti',
            action: 'deliver-replacement',
            title: 'Selesaikan Pengiriman?',
            message: 'Pastikan barang pengganti sudah diterima pembeli.',
          ),

        if (!canPickup && !canDeliver && !canDeliverReplacement)
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: _paleGreen,
              borderRadius: BorderRadius.circular(16),
            ),
            child: Text(
              'Belum ada aksi yang tersedia untuk penugasan dan status return ini.',
              style: TextStyle(color: _textColor, fontSize: 13),
            ),
          ),
      ],
    );
  }

  Widget _sectionTitle(String title) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Text(
        title,
        style: TextStyle(
          color: _textColor,
          fontSize: 18,
          fontWeight: FontWeight.bold,
        ),
      ),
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
          'Detail Return',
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
                    const SizedBox(height: 12),
                    ElevatedButton(
                      onPressed: _loadDetail,
                      child: const Text('Coba Lagi'),
                    ),
                  ],
                ),
              ),
            )
          : RefreshIndicator(onRefresh: _loadDetail, child: _buildDetail()),
    );
  }
}
