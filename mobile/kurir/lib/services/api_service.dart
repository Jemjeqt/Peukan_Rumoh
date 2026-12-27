import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../config/api_config.dart';
import '../database/database_provider.dart';
import 'local_database_service.dart';

class ApiService {
  static const String _tokenKey = 'auth_token';
  static const Duration _timeout = Duration(seconds: 20);

  Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_tokenKey);
  }

  Future<void> saveToken(String token) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, token);
  }

  Future<void> clearToken() async {
    final prefs = await SharedPreferences.getInstance();

    // Hapus token autentikasi.
    await prefs.remove(_tokenKey);

    // Hapus data pengiriman milik kurir sebelumnya.
    await LocalDatabaseService(DatabaseProvider.database).clearDeliveries();
  }

  Future<Map<String, dynamic>> request(
    String endpoint, {
    String method = 'GET',
    Map<String, dynamic>? body,
    bool authenticated = true,
  }) async {
    final uri = Uri.parse('${ApiConfig.baseUrl}$endpoint');

    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };

    if (authenticated) {
      final token = await getToken();

      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    }

    try {
      late http.Response response;

      switch (method.toUpperCase()) {
        case 'POST':
          response = await http
              .post(uri, headers: headers, body: jsonEncode(body ?? {}))
              .timeout(_timeout);
          break;

        case 'GET':
          response = await http.get(uri, headers: headers).timeout(_timeout);
          break;

        default:
          throw Exception('Metode HTTP tidak didukung: $method');
      }

      if (response.statusCode == 401 && authenticated) {
        await clearToken();
        throw Exception('Sesi login telah berakhir. Silakan login kembali.');
      }

      final responseBody = utf8.decode(response.bodyBytes);

      Map<String, dynamic> decoded = {};

      if (responseBody.trim().isNotEmpty) {
        final result = jsonDecode(responseBody);

        if (result is! Map<String, dynamic>) {
          throw Exception('Format respons server tidak valid.');
        }

        decoded = result;
      }

      if (response.statusCode >= 200 && response.statusCode < 300) {
        return decoded;
      }

      final message = decoded['message']?.toString();
      final errors = decoded['errors'];

      if (errors is Map && errors.isNotEmpty) {
        final firstError = errors.values.first;

        if (firstError is List && firstError.isNotEmpty) {
          throw Exception(firstError.first.toString());
        }

        throw Exception(firstError.toString());
      }

      throw Exception(
        message ?? 'Terjadi kesalahan pada server (${response.statusCode}).',
      );
    } on TimeoutException {
      throw Exception('Koneksi ke server timeout. Silakan coba lagi.');
    } on http.ClientException {
      throw Exception(
        'Tidak dapat terhubung ke server. Periksa koneksi internet dan server Laravel.',
      );
    } on FormatException {
      throw Exception('Respons server tidak dapat dibaca.');
    }
  }
}
