const Map<String, String> labelPelanggaran = {
  'pesanan_tidak_diproses': 'Pesanan tidak diproses',
  'pengiriman_tidak_diambil': 'Pengiriman tidak diambil',
};

class Pelanggaran {
  final String type;
  final int orderId;
  final DateTime? createdAt;

  const Pelanggaran({
    required this.type,
    required this.orderId,
    this.createdAt,
  });

  String get label => labelPelanggaran[type] ?? type;

  String get nomorPesanan => '#${orderId.toString().padLeft(6, '0')}';

  factory Pelanggaran.fromJson(Map<String, dynamic> json) => Pelanggaran(
    type: json['type'] as String,
    orderId: json['order_id'] as int,
    createdAt: DateTime.tryParse('${json['created_at']}'),
  );
}

class Profil {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String? address;
  final String storeName;
  final String? storeDescription;
  final String? logoUrl;
  final bool isApproved;
  final bool emailVerified;
  final List<String> missing; // syarat aktivasi yang belum terpenuhi
  final DateTime? suspendedUntil;
  final List<Pelanggaran> pelanggaran;

  const Profil({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    this.address,
    required this.storeName,
    this.storeDescription,
    this.logoUrl,
    required this.isApproved,
    required this.emailVerified,
    required this.missing,
    this.suspendedUntil,
    this.pelanggaran = const [],
  });

  factory Profil.fromJson(Map<String, dynamic> json) => Profil(
    id: json['id'] as int,
    name: json['name'] as String,
    email: json['email'] as String,
    phone: json['phone'] as String?,
    address: json['address'] as String?,
    storeName: (json['store_name'] as String?) ?? '',
    storeDescription: json['store_description'] as String?,
    logoUrl: json['store_logo_url'] as String?,
    isApproved: json['is_approved'] == true || json['is_approved'] == 1,
    emailVerified: json['email_verified'] == true,
    missing: [for (final m in json['missing'] as List) '$m'],
    suspendedUntil: json['suspended_until'] == null
        ? null
        : DateTime.tryParse('${json['suspended_until']}'),
    pelanggaran: [
      for (final p in (json['violations'] as List? ?? []))
        Pelanggaran.fromJson(p as Map<String, dynamic>),
    ],
  );
}
