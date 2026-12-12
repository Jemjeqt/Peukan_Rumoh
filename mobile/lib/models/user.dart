class User {
  final int id;
  final String name;
  final String email;
  final String role;
  final String? phone;
  final String? address;
  final String? storeName;
  final String? storeDescription;
  final bool isApproved;

  const User({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.phone,
    this.address,
    this.storeName,
    this.storeDescription,
    this.isApproved = false,
  });

  bool get isPedagang => role == 'pedagang';

  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: json['id'] as int,
      name: json['name'] as String,
      email: json['email'] as String,
      role: json['role'] as String,
      phone: json['phone'] as String?,
      address: json['address'] as String?,
      storeName: json['store_name'] as String?,
      storeDescription: json['store_description'] as String?,
      isApproved: json['is_approved'] == true || json['is_approved'] == 1,
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'email': email,
    'role': role,
    'phone': phone,
    'address': address,
    'store_name': storeName,
    'store_description': storeDescription,
    'is_approved': isApproved,
  };
}
