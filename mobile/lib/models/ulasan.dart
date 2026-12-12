DateTime? _waktu(Object? value) =>
    value == null ? null : DateTime.tryParse('$value');

class Ulasan {
  final int id;
  final String buyer;
  final int productId;
  final String productName;
  final int orderId;
  final int rating;
  final String comment;
  final String? reply;
  final DateTime? repliedAt;
  final DateTime? createdAt;

  const Ulasan({
    required this.id,
    required this.buyer,
    required this.productId,
    required this.productName,
    required this.orderId,
    required this.rating,
    required this.comment,
    this.reply,
    this.repliedAt,
    this.createdAt,
  });

  bool get hasReply => reply != null && reply!.isNotEmpty;

  Ulasan withReply(String text, DateTime? time) => Ulasan(
    id: id,
    buyer: buyer,
    productId: productId,
    productName: productName,
    orderId: orderId,
    rating: rating,
    comment: comment,
    reply: text,
    repliedAt: time,
    createdAt: createdAt,
  );

  factory Ulasan.fromJson(Map<String, dynamic> json) => Ulasan(
    id: json['id'] as int,
    buyer: (json['buyer'] as String?) ?? '-',
    productId: json['product_id'] as int,
    productName: (json['product_name'] as String?) ?? '-',
    orderId: json['order_id'] as int,
    rating: json['rating'] as int,
    comment: (json['comment'] as String?) ?? '',
    reply: json['reply'] as String?,
    repliedAt: _waktu(json['replied_at']),
    createdAt: _waktu(json['created_at']),
  );
}

class ProdukUlasan {
  final int id;
  final String name;
  final int reviewsCount;

  const ProdukUlasan({
    required this.id,
    required this.name,
    required this.reviewsCount,
  });

  factory ProdukUlasan.fromJson(Map<String, dynamic> json) => ProdukUlasan(
    id: json['id'] as int,
    name: json['name'] as String,
    reviewsCount: json['reviews_count'] as int,
  );
}

class RingkasanUlasan {
  final int total;
  final double average;
  final Map<int, int> perRating; // bintang -> jumlah

  const RingkasanUlasan({
    this.total = 0,
    this.average = 0,
    this.perRating = const {},
  });

  factory RingkasanUlasan.fromJson(Map<String, dynamic> json) =>
      RingkasanUlasan(
        total: (json['total'] as num).toInt(),
        average: (json['average'] as num).toDouble(),
        perRating: {
          for (final entry in (json['per_rating'] as Map).entries)
            int.parse('${entry.key}'): (entry.value as num).toInt(),
        },
      );
}

/// Isi satu respons GET /pedagang/reviews.
class HalamanUlasan {
  final RingkasanUlasan stats;
  final List<ProdukUlasan> products;
  final List<Ulasan> items;
  final int page;
  final int lastPage;

  const HalamanUlasan({
    required this.stats,
    required this.products,
    required this.items,
    required this.page,
    required this.lastPage,
  });

  factory HalamanUlasan.fromJson(Map<String, dynamic> body) {
    final data = body['data'] as Map<String, dynamic>;
    return HalamanUlasan(
      stats: RingkasanUlasan.fromJson(body['stats'] as Map<String, dynamic>),
      products: [
        for (final p in body['products'] as List)
          ProdukUlasan.fromJson(p as Map<String, dynamic>),
      ],
      items: [
        for (final r in data['data'] as List)
          Ulasan.fromJson(r as Map<String, dynamic>),
      ],
      page: data['current_page'] as int,
      lastPage: data['last_page'] as int,
    );
  }
}
