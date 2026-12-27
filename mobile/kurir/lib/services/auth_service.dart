import '../config/api_config.dart';
import 'api_service.dart';

class AuthService {
  final ApiService _api = ApiService();

  Future<Map<String, dynamic>> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? phone,
    String? address,
  }) async {
    final response = await _api.request(
      ApiConfig.register,
      method: 'POST',
      authenticated: false,
      body: {
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
        'role': 'kurir',
        'phone': phone,
        'address': address,
      },
    );

    final user = response['user'];

    if (response['success'] != true || user is! Map) {
      throw Exception(response['message'] ?? 'Registrasi gagal.');
    }

    if (user['role'] != 'kurir') {
      throw Exception('Registrasi akun Kurir gagal.');
    }

    // Tidak menyimpan token karena akun kurir
    // harus diverifikasi dan disetujui terlebih dahulu.
    return response;
  }

  Future<Map<String, dynamic>> login({
    required String email,
    required String password,
  }) async {
    final response = await _api.request(
      ApiConfig.login,
      method: 'POST',
      authenticated: false,
      body: {'email': email, 'password': password},
    );

    final user = response['user'];

    if (user is! Map) {
      throw Exception('Data pengguna tidak ditemukan.');
    }

    if (user['role'] != 'kurir') {
      throw Exception('Akun ini bukan akun Kurir.');
    }

    if (user['is_approved'] != true) {
      throw Exception('Akun Kurir belum aktif.');
    }

    final token = response['token'];

    if (token == null || token.toString().isEmpty) {
      throw Exception('Token autentikasi tidak ditemukan.');
    }

    await _api.saveToken(token.toString());

    return response;
  }

  Future<void> logout() async {
    try {
      await _api.request(ApiConfig.logout, method: 'POST');
    } finally {
      await _api.clearToken();
    }
  }

  Future<bool> isLoggedIn() async {
    final token = await _api.getToken();

    if (token == null || token.isEmpty) {
      return false;
    }

    try {
      final response = await _api.request(ApiConfig.user);
      final user = response['user'] ?? response;

      return user is Map &&
          user['role'] == 'kurir' &&
          user['is_approved'] == true;
    } catch (_) {
      // Token sudah dihapus ApiService kalau server membalas 401.
      // Jika server offline, token tetap tersimpan.
      return await _api.getToken() != null;
    }
  }
}
