double _angka(Object? value) =>
    value == null ? 0 : double.parse(value.toString());

class TitikPendapatan {
  final String label;
  final double amount;

  const TitikPendapatan(this.label, this.amount);
}

class PesananRingkas {
  final int id;
  final String buyer;
  final String status;
  final double total;
  final int itemCount;
  final String? imageUrl;
  final DateTime? createdAt;

  const PesananRingkas({
    required this.id,
    required this.buyer,
    required this.status,
    required this.total,
    required this.itemCount,
    this.imageUrl,
    this.createdAt,
  });

  factory PesananRingkas.fromJson(Map<String, dynamic> json) => PesananRingkas(
    id: json['id'] as int,
    buyer: (json['buyer'] as String?) ?? '-',
    status: json['status'] as String,
    total: _angka(json['total']),
    itemCount: json['item_count'] as int,
    imageUrl: json['image_url'] as String?,
    createdAt: DateTime.tryParse('${json['created_at']}'),
  );
}

class ProdukTerlaris {
  final String name;
  final String? imageUrl;
  final int totalSold;
  final double totalRevenue;

  const ProdukTerlaris({
    required this.name,
    this.imageUrl,
    required this.totalSold,
    required this.totalRevenue,
  });

  factory ProdukTerlaris.fromJson(Map<String, dynamic> json) => ProdukTerlaris(
    name: (json['name'] as String?) ?? '-',
    imageUrl: json['image_url'] as String?,
    totalSold: (json['total_sold'] as num).toInt(),
    totalRevenue: _angka(json['total_revenue']),
  );
}

class ProdukStokRendah {
  final int id;
  final String name;
  final int stock;
  final String? imageUrl;

  const ProdukStokRendah({
    required this.id,
    required this.name,
    required this.stock,
    this.imageUrl,
  });

  factory ProdukStokRendah.fromJson(Map<String, dynamic> json) =>
      ProdukStokRendah(
        id: json['id'] as int,
        name: json['name'] as String,
        stock: json['stock'] as int,
        imageUrl: json['image_url'] as String?,
      );
}

class Dashboard {
  final double revenueToday;
  final double revenueWeek;
  final double revenueMonth;
  final double revenueYear;
  final List<TitikPendapatan> daily;
  final List<TitikPendapatan> monthly;
  final int totalProducts;
  final int activeProducts;
  final int lowStock;
  final int outOfStock;
  final int totalOrders;
  final int pendingOrders;
  final int pendingTasks;
  final int pendingReturns;
  final List<PesananRingkas> recentOrders;
  final List<ProdukTerlaris> topProducts;
  final List<ProdukStokRendah> lowStockProducts;
  final DateTime? suspendedUntil;

  const Dashboard({
    required this.revenueToday,
    required this.revenueWeek,
    required this.revenueMonth,
    required this.revenueYear,
    required this.daily,
    required this.monthly,
    required this.totalProducts,
    required this.activeProducts,
    required this.lowStock,
    required this.outOfStock,
    required this.totalOrders,
    required this.pendingOrders,
    required this.pendingTasks,
    required this.pendingReturns,
    required this.recentOrders,
    required this.topProducts,
    required this.lowStockProducts,
    this.suspendedUntil,
  });

  /// [data] = isi field `data` dari GET /pedagang/dashboard
  factory Dashboard.fromJson(Map<String, dynamic> data) {
    final revenue = data['revenue'] as Map<String, dynamic>;
    final stats = data['stats'] as Map<String, dynamic>;
    List<T> list<T>(String key, T Function(Map<String, dynamic>) parse) =>
        (data[key] as List)
            .map((e) => parse(e as Map<String, dynamic>))
            .toList();

    return Dashboard(
      revenueToday: _angka(revenue['today']),
      revenueWeek: _angka(revenue['this_week']),
      revenueMonth: _angka(revenue['this_month']),
      revenueYear: _angka(revenue['this_year']),
      daily: list(
        'daily_revenue',
        (e) => TitikPendapatan('${e['date']}', _angka(e['amount'])),
      ),
      monthly: list(
        'monthly_revenue',
        (e) => TitikPendapatan('${e['month']}', _angka(e['amount'])),
      ),
      totalProducts: (stats['total_products'] as num).toInt(),
      activeProducts: (stats['active_products'] as num).toInt(),
      lowStock: (stats['low_stock'] as num).toInt(),
      outOfStock: (stats['out_of_stock'] as num).toInt(),
      totalOrders: (stats['total_orders'] as num).toInt(),
      pendingOrders: (stats['pending_orders'] as num).toInt(),
      pendingTasks: (data['pending_tasks'] as num).toInt(),
      pendingReturns: (data['pending_returns'] as num?)?.toInt() ?? 0,
      recentOrders: list('recent_orders', PesananRingkas.fromJson),
      topProducts: list('top_products', ProdukTerlaris.fromJson),
      lowStockProducts: list('low_stock_products', ProdukStokRendah.fromJson),
      suspendedUntil: data['suspended_until'] == null
          ? null
          : DateTime.tryParse('${data['suspended_until']}'),
    );
  }
}
