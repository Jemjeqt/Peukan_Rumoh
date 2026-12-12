class Produk {
  final int id;
  final String name;
  final String description;
  final double price;
  final int stock;
  final String category;
  final bool isActive;
  final String? imageUrl;
  final String? rejectionReason;

  const Produk({
    required this.id,
    required this.name,
    required this.description,
    required this.price,
    required this.stock,
    required this.category,
    required this.isActive,
    this.imageUrl,
    this.rejectionReason,
  });

  bool get isLowStock => stock > 0 && stock <= 5;
  bool get isOutOfStock => stock == 0;

  factory Produk.fromJson(Map<String, dynamic> json) {
    return Produk(
      id: json['id'] as int,
      name: json['name'] as String,
      description: (json['description'] as String?) ?? '',
      price: double.parse(json['price'].toString()),
      stock: json['stock'] as int,
      category: (json['category'] as String?) ?? '',
      isActive: json['is_active'] == true || json['is_active'] == 1,
      imageUrl: json['image_url'] as String?,
      rejectionReason: json['rejection_reason'] as String?,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'description': description,
    'price': price,
    'stock': stock,
    'category': category,
    'is_active': isActive,
    'image_url': imageUrl,
    'rejection_reason': rejectionReason,
  };
}

class UlasanProduk {
  final String buyer;
  final int rating;
  final String? comment;

  const UlasanProduk({required this.buyer, required this.rating, this.comment});

  factory UlasanProduk.fromJson(Map<String, dynamic> json) {
    final user = json['user'];
    return UlasanProduk(
      buyer: user is Map ? (user['name'] as String? ?? '-') : '-',
      rating: json['rating'] as int,
      comment: json['comment'] as String?,
    );
  }
}

/// Produk + angka penjualan untuk halaman detail.
class ProdukDetail {
  final Produk produk;
  final int totalSold;
  final double totalRevenue;
  final double? averageRating;
  final List<UlasanProduk> reviews;

  const ProdukDetail({
    required this.produk,
    required this.totalSold,
    required this.totalRevenue,
    required this.averageRating,
    required this.reviews,
  });

  /// [body] = respons penuh GET /pedagang/products/{id}
  factory ProdukDetail.fromJson(Map<String, dynamic> body) {
    final data = body['data'] as Map<String, dynamic>;
    final reviews = (data['reviews'] as List? ?? [])
        .map((r) => UlasanProduk.fromJson(r as Map<String, dynamic>))
        .toList();
    return ProdukDetail(
      produk: Produk.fromJson(data),
      totalSold: (body['total_sold'] as num?)?.toInt() ?? 0,
      totalRevenue: (body['total_revenue'] as num?)?.toDouble() ?? 0,
      averageRating: (body['average_rating'] as num?)?.toDouble(),
      reviews: reviews,
    );
  }
}
