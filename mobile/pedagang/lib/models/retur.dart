double _angka(Object? value) =>
    value == null ? 0 : double.parse(value.toString());

DateTime? _waktu(Object? value) =>
    value == null ? null : DateTime.tryParse('$value');

class ItemRetur {
  final String productName;
  final int quantity;
  final double price;
  final String? imageUrl;

  const ItemRetur({
    required this.productName,
    required this.quantity,
    required this.price,
    this.imageUrl,
  });

  factory ItemRetur.fromJson(Map<String, dynamic> json) => ItemRetur(
    productName: json['product_name'] as String,
    quantity: json['quantity'] as int,
    price: _angka(json['price']),
    imageUrl: json['image_url'] as String?,
  );
}

/// Daftar return memuat field ringkas. Detail menambah field sisanya.
class Retur {
  final int id;
  final int orderId;
  final String buyer;
  final int? buyerId;
  final String type; // refund | replacement
  final String typeLabel;
  final String reason;
  final String status;
  final String statusLabel;
  final DateTime? createdAt;

  final String? rejectionNotes;
  final String? evidenceUrl;
  final String? refundProofUrl;
  final double refundAmount;
  final String? kurir;
  final String? replacementKurir;
  final String? buyerEmail;
  final String? buyerPhone;
  final String? shippingAddress;
  final DateTime? approvedAt;
  final DateTime? pickedUpAt;
  final DateTime? receivedAt;
  final DateTime? replacementShippedAt;
  final DateTime? replacementDeliveredAt;
  final DateTime? refundSentAt;
  final DateTime? completedAt;
  final DateTime? autoApproveDeadline;
  final List<ItemRetur> items;

  const Retur({
    required this.id,
    required this.orderId,
    required this.buyer,
    this.buyerId,
    required this.type,
    required this.typeLabel,
    required this.reason,
    required this.status,
    required this.statusLabel,
    this.createdAt,
    this.rejectionNotes,
    this.evidenceUrl,
    this.refundProofUrl,
    this.refundAmount = 0,
    this.kurir,
    this.replacementKurir,
    this.buyerEmail,
    this.buyerPhone,
    this.shippingAddress,
    this.approvedAt,
    this.pickedUpAt,
    this.receivedAt,
    this.replacementShippedAt,
    this.replacementDeliveredAt,
    this.refundSentAt,
    this.completedAt,
    this.autoApproveDeadline,
    this.items = const [],
  });

  String get nomor => '#${id.toString().padLeft(6, '0')}';

  bool get isRefund => type == 'refund';

  List<(String, DateTime?)> get riwayat => [
    ('Diajukan', createdAt),
    if (status != 'rejected') ...[
      ('Disetujui', approvedAt),
      ('Dijemput kurir', pickedUpAt),
      ('Diterima pedagang', receivedAt),
      if (type == 'replacement') ...[
        ('Pengganti dikirim', replacementShippedAt),
        ('Pengganti sampai', replacementDeliveredAt),
      ] else
        ('Uang dikirim', refundSentAt),
      ('Selesai', completedAt),
    ],
  ];
  bool get canDecide => status == 'pending';
  bool get canSendReplacement => status == 'received' && type == 'replacement';
  bool get canSendRefund => status == 'received' && type == 'refund';

  factory Retur.fromJson(Map<String, dynamic> json) => Retur(
    id: json['id'] as int,
    orderId: json['order_id'] as int,
    buyer: (json['buyer'] as String?) ?? '-',
    buyerId: json['buyer_id'] as int?,
    type: json['type'] as String,
    typeLabel: (json['type_label'] as String?) ?? json['type'] as String,
    reason: (json['reason'] as String?) ?? '',
    status: json['status'] as String,
    statusLabel: (json['status_label'] as String?) ?? json['status'] as String,
    createdAt: _waktu(json['created_at']),
    rejectionNotes: json['rejection_notes'] as String?,
    evidenceUrl: json['evidence_url'] as String?,
    refundProofUrl: json['refund_proof_url'] as String?,
    refundAmount: _angka(json['refund_amount']),
    kurir: json['kurir'] as String?,
    replacementKurir: json['replacement_kurir'] as String?,
    buyerEmail: json['buyer_email'] as String?,
    buyerPhone: json['buyer_phone'] as String?,
    shippingAddress: json['shipping_address'] as String?,
    approvedAt: _waktu(json['approved_at']),
    pickedUpAt: _waktu(json['picked_up_at']),
    receivedAt: _waktu(json['received_at']),
    replacementShippedAt: _waktu(json['replacement_shipped_at']),
    replacementDeliveredAt: _waktu(json['replacement_delivered_at']),
    refundSentAt: _waktu(json['refund_sent_at']),
    completedAt: _waktu(json['completed_at']),
    autoApproveDeadline: _waktu(json['auto_approve_deadline']),
    items: [
      for (final item in (json['items'] as List? ?? []))
        ItemRetur.fromJson(item as Map<String, dynamic>),
    ],
  );
}
