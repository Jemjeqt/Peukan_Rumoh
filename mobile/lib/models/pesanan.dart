double _angka(Object? value) =>
    value == null ? 0 : double.parse(value.toString());

DateTime? _waktu(Object? value) =>
    value == null ? null : DateTime.tryParse('$value');

const Map<String, String> labelStatusPesanan = {
  'pending': 'Menunggu bayar',
  'paid': 'Dibayar',
  'processing': 'Diproses',
  'ready_pickup': 'Siap diambil',
  'shipped': 'Dikirim',
  'delivered': 'Tiba',
  'completed': 'Selesai',
  'cancelled': 'Dibatalkan',
};

const Map<String, String> labelMetodeBayar = {
  'cash': 'Tunai',
  'bank_transfer': 'Transfer bank',
  'e_wallet': 'E-wallet',
};

class ItemPesanan {
  final String productName;
  final int quantity;
  final double price;
  final double subtotal;
  final String? imageUrl;

  const ItemPesanan({
    required this.productName,
    required this.quantity,
    required this.price,
    required this.subtotal,
    this.imageUrl,
  });

  factory ItemPesanan.fromJson(Map<String, dynamic> json) => ItemPesanan(
    productName: json['product_name'] as String,
    quantity: json['quantity'] as int,
    price: _angka(json['price']),
    subtotal: _angka(json['subtotal']),
    imageUrl: json['image_url'] as String?,
  );
}

/// Daftar pesanan memuat field ringkas. Detail menambah field sisanya.
class Pesanan {
  final int id;
  final String buyer;
  final int? buyerId;
  final String status;
  final double total;
  final int itemCount;
  final String? imageUrl;
  final DateTime? paidAt;
  final DateTime? createdAt;

  final String? phone;
  final String? shippingAddress;
  final String? notes;
  final String? cancelReason;
  final double subtotal;
  final double shippingCost;
  final DateTime? processDeadline;
  final DateTime? readyDeadline;
  final String? kurirNama;
  final String? kurirTelepon;
  final int? kurirId;
  final String? metodeBayar;
  final DateTime? processedAt;
  final DateTime? kurirDitugaskanAt;
  final DateTime? pickedUpAt;
  final DateTime? deliveredAt;
  final List<ItemPesanan> items;

  const Pesanan({
    required this.id,
    required this.buyer,
    this.buyerId,
    required this.status,
    required this.total,
    required this.itemCount,
    this.imageUrl,
    this.paidAt,
    this.createdAt,
    this.phone,
    this.shippingAddress,
    this.notes,
    this.cancelReason,
    this.subtotal = 0,
    this.shippingCost = 0,
    this.processDeadline,
    this.readyDeadline,
    this.kurirNama,
    this.kurirTelepon,
    this.kurirId,
    this.metodeBayar,
    this.processedAt,
    this.kurirDitugaskanAt,
    this.pickedUpAt,
    this.deliveredAt,
    this.items = const [],
  });

  String get nomor => '#${id.toString().padLeft(6, '0')}';

  String get statusLabel => labelStatusPesanan[status] ?? status;

  String? get metodeBayarLabel => metodeBayar == null
      ? null
      : (labelMetodeBayar[metodeBayar] ?? metodeBayar);

  bool get canProcess => status == 'paid';
  bool get canReadyPickup => status == 'paid' || status == 'processing';

  factory Pesanan.fromJson(Map<String, dynamic> json) => Pesanan(
    id: json['id'] as int,
    buyer: (json['buyer'] as String?) ?? '-',
    buyerId: json['buyer_id'] as int?,
    status: json['status'] as String,
    total: _angka(json['total']),
    itemCount: json['item_count'] as int,
    imageUrl: json['image_url'] as String?,
    paidAt: _waktu(json['paid_at']),
    createdAt: _waktu(json['created_at']),
    phone: json['phone'] as String?,
    shippingAddress: json['shipping_address'] as String?,
    notes: json['notes'] as String?,
    cancelReason: json['cancel_reason'] as String?,
    subtotal: _angka(json['subtotal']),
    shippingCost: _angka(json['shipping_cost']),
    processDeadline: _waktu(json['process_deadline']),
    readyDeadline: _waktu(json['ready_deadline']),
    kurirNama: (json['kurir'] as Map<String, dynamic>?)?['name'] as String?,
    kurirTelepon: (json['kurir'] as Map<String, dynamic>?)?['phone'] as String?,
    kurirId: (json['kurir'] as Map<String, dynamic>?)?['id'] as int?,
    metodeBayar: json['payment_method'] as String?,
    processedAt: _waktu(json['processed_at']),
    kurirDitugaskanAt: _waktu(json['kurir_assigned_at']),
    pickedUpAt: _waktu(json['picked_up_at']),
    deliveredAt: _waktu(json['delivered_at']),
    items: [
      for (final item in (json['items'] as List? ?? []))
        ItemPesanan.fromJson(item as Map<String, dynamic>),
    ],
  );
}
