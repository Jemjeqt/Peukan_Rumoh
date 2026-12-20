double _angka(Object? value) =>
    value == null ? 0 : double.parse(value.toString());

class ItemTransaksi {
  final String productName;
  final int quantity;
  final String? imageUrl;

  const ItemTransaksi({
    required this.productName,
    required this.quantity,
    this.imageUrl,
  });

  factory ItemTransaksi.fromJson(Map<String, dynamic> json) => ItemTransaksi(
    productName: json['product_name'] as String,
    quantity: json['quantity'] as int,
    imageUrl: json['image_url'] as String?,
  );
}

class Transaksi {
  final int id;
  final String buyer;
  final DateTime? paidAt;
  final double amount; // tanpa ongkos kirim
  final bool refunded; // dana sudah dikembalikan ke pembeli
  final List<ItemTransaksi> items;

  const Transaksi({
    required this.id,
    required this.buyer,
    required this.paidAt,
    required this.amount,
    required this.refunded,
    required this.items,
  });

  String get nomor => '#${id.toString().padLeft(6, '0')}';

  factory Transaksi.fromJson(Map<String, dynamic> json) => Transaksi(
    id: json['id'] as int,
    buyer: (json['buyer'] as String?) ?? '-',
    paidAt: DateTime.tryParse('${json['paid_at']}'),
    amount: _angka(json['amount']),
    refunded: json['refunded'] == true,
    items: [
      for (final item in json['items'] as List)
        ItemTransaksi.fromJson(item as Map<String, dynamic>),
    ],
  );
}

/// Isi satu respons GET /pedagang/transactions.
class HalamanTransaksi {
  final int count;
  final double total;
  final List<Transaksi> items;
  final int page;
  final int lastPage;

  const HalamanTransaksi({
    required this.count,
    required this.total,
    required this.items,
    required this.page,
    required this.lastPage,
  });

  factory HalamanTransaksi.fromJson(Map<String, dynamic> body) {
    final data = body['data'] as Map<String, dynamic>;
    return HalamanTransaksi(
      count: (body['count'] as num).toInt(),
      total: _angka(body['total']),
      items: [
        for (final t in data['data'] as List)
          Transaksi.fromJson(t as Map<String, dynamic>),
      ],
      page: data['current_page'] as int,
      lastPage: data['last_page'] as int,
    );
  }
}
