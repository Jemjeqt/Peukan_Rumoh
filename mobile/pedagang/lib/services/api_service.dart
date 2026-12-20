import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/upload_file.dart';
import '../models/user.dart';
import 'local_db.dart';
import 'pref_service.dart';

class ApiException implements Exception {
  final String message;

  /// 0 = tidak bisa terhubung ke server
  final int statusCode;

  ApiException(this.message, this.statusCode);

  @override
  String toString() => message;
}

class ApiService {
  final http.Client client;
  final PrefService prefs;
  final LocalDb db;

  /// Dipanggil saat server menjawab 401 untuk request ber-token.
  void Function()? onUnauthorized;

  ApiService({http.Client? client, required this.prefs, required this.db})
    : client = client ?? http.Client();

  Uri _uri(String path) => Uri.parse('${ApiConfig.baseUrl}$path');

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    if (prefs.token != null) 'Authorization': 'Bearer ${prefs.token}',
  };

  Future<Map<String, dynamic>> get(String path) =>
      _send(() => client.get(_uri(path), headers: _headers));

  Future<Map<String, dynamic>> post(
    String path, [
    Map<String, dynamic>? body,
  ]) => _send(
    () => client.post(
      _uri(path),
      headers: _headers,
      body: jsonEncode(body ?? {}),
    ),
  );

  Future<Map<String, dynamic>> put(String path, Map<String, dynamic> body) =>
      _send(
        () => client.put(_uri(path), headers: _headers, body: jsonEncode(body)),
      );

  Future<Map<String, dynamic>> delete(String path) =>
      _send(() => client.delete(_uri(path), headers: _headers));

  /// Unggah satu berkas (multipart). [field] harus sama dengan nama field
  /// di Laravel, mis. $request->file('image').
  Future<Map<String, dynamic>> postFile(
    String path,
    String field,
    UploadFile? file, {
    Map<String, String> fields = const {},
  }) {
    return _send(() async {
      final request = http.MultipartRequest('POST', _uri(path))
        ..headers.addAll(_headers..remove('Content-Type'))
        ..fields.addAll(fields);
      if (file != null) {
        request.files.add(
          http.MultipartFile.fromBytes(field, file.bytes, filename: file.name),
        );
      }
      return http.Response.fromStream(await client.send(request));
    });
  }

  /// Menjalankan request dan mengubah kegagalan jaringan menjadi ApiException.
  Future<http.Response> _execute(
    Future<http.Response> Function() request,
  ) async {
    try {
      return await request().timeout(const Duration(seconds: 15));
    } on SocketException {
      throw ApiException('Tidak bisa terhubung ke server', 0);
    } on TimeoutException {
      throw ApiException('Server tidak merespons', 0);
    } on http.ClientException {
      throw ApiException('Tidak bisa terhubung ke server', 0);
    }
  }

  Map<String, dynamic> _decode(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) return decoded;
    } on FormatException {
      // Respons bukan JSON, pesan umum dipakai di _errorMessage.
    }
    return {};
  }

  /// 401 untuk request ber-token memicu logout otomatis.
  Never _fail(http.Response response, bool hadToken) {
    if (response.statusCode == 401 && hadToken) onUnauthorized?.call();
    throw ApiException(
      _errorMessage(_decode(response), response.statusCode),
      response.statusCode,
    );
  }

  bool _ok(http.Response response) =>
      response.statusCode >= 200 && response.statusCode < 300;

  Future<Map<String, dynamic>> _send(
    Future<http.Response> Function() request,
  ) async {
    final hadToken = prefs.token != null;
    final response = await _execute(request);

    if (!_ok(response)) _fail(response, hadToken);
    return _decode(response);
  }

  /// Mengunduh berkas (mis. PDF). Mengembalikan isi dan nama berkas dari server.
  Future<({Uint8List bytes, String fileName})> getBytes(
    String path, {
    required String fallbackName,
  }) async {
    final hadToken = prefs.token != null;
    final response = await _execute(
      () => client.get(
        _uri(path),
        headers: {..._headers, 'Accept': '*/*'}..remove('Content-Type'),
      ),
    );

    if (!_ok(response)) _fail(response, hadToken);

    final disposition = response.headers['content-disposition'] ?? '';
    final name = RegExp(r'filename="?([^";]+)"?')
        .firstMatch(disposition)
        ?.group(1);
    final safe = name?.replaceAll(RegExp(r'[^A-Za-z0-9._-]'), '_');
    return (bytes: response.bodyBytes, fileName: safe ?? fallbackName);
  }

  /// 422: ambil pesan validasi pertama. Lainnya: field `message`.
  String _errorMessage(Map<String, dynamic> body, int status) {
    final errors = body['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final first = errors.values.first;
      if (first is List && first.isNotEmpty) return first.first.toString();
    }
    final message = body['message'];
    if (message is String && message.isNotEmpty) return message;
    return 'Terjadi kesalahan (kode $status)';
  }

  // ---------------- Autentikasi ----------------

  Future<User> login(String email, String password) async {
    final body = await post('/login', {'email': email, 'password': password});
    final user = User.fromJson(body['user'] as Map<String, dynamic>);

    await prefs.saveSession(body['token'] as String, user);

    if (!user.isPedagang) {
      try {
        await logout(); // token baru tidak boleh tersisa di server
      } on ApiException {
        // Sesi lokal sudah dihapus oleh logout; pesan utama tetap dilempar.
      }
      throw ApiException('Aplikasi ini khusus akun pedagang', 403);
    }

    return user;
  }

  Future<void> register(Map<String, dynamic> fields) async {
    await post('/register', {...fields, 'role': 'pedagang'});
  }

  Future<User> getMe() async {
    final body = await get('/user');
    return User.fromJson(body['user'] as Map<String, dynamic>);
  }

  /// Sesi lokal selalu dihapus, walau server tidak terjangkau.
  Future<void> logout() async {
    try {
      await post('/logout');
    } finally {
      await clearSession();
    }
  }

  Future<void> clearSession() async {
    await prefs.clearSession();
    await db.clear();
  }

  // ---------------- Dashboard ----------------

  Future<Map<String, dynamic>> getDashboard() async =>
      (await get('/pedagang/dashboard'))['data'] as Map<String, dynamic>;

  // ---------------- Produk ----------------

  /// Mengembalikan objek paginasi Laravel: data, current_page, last_page.
  Future<Map<String, dynamic>> getProdukPage(
    int page, {
    String search = '',
    String? category,
  }) async {
    final query = Uri(
      queryParameters: {
        'page': '$page',
        if (search.isNotEmpty) 'search': search,
        'category': ?category,
      },
    ).query;
    return (await get('/pedagang/products?$query'))['data']
        as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> getProdukDetail(int id) =>
      get('/pedagang/products/$id');

  Future<List<String>> getKategoriForm() async =>
      ((await get('/pedagang/categories'))['data'] as List).cast<String>();

  Future<List<String>> getKategoriDipakai() async =>
      ((await get('/pedagang/used-categories'))['data'] as List).cast<String>();

  /// Mengembalikan id produk baru.
  Future<int> createProduk(Map<String, dynamic> fields) async {
    final body = await post('/products', fields);
    return (body['data'] as Map<String, dynamic>)['id'] as int;
  }

  Future<void> updateProduk(int id, Map<String, dynamic> fields) =>
      put('/products/$id', fields);

  Future<void> uploadGambarProduk(int id, UploadFile file) =>
      postFile('/products/$id/image', 'image', file);

  Future<void> deleteProduk(int id) => delete('/products/$id');

  // ---------------- Pesanan ----------------

  Future<Map<String, dynamic>> getPesananPage(
    int page, {
    String? status,
  }) async {
    final query = Uri(queryParameters: {'page': '$page', 'status': ?status})
        .query;
    return (await get('/pedagang/orders?$query'))['data']
        as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> getPesananDetail(int id) async =>
      (await get('/pedagang/orders/$id'))['data'] as Map<String, dynamic>;

  Future<void> prosesPesanan(int id) => post('/pedagang/orders/$id/process');

  Future<void> siapDiambil(int id) => post('/pedagang/orders/$id/ready-pickup');

  // ---------------- Return ----------------

  Future<Map<String, dynamic>> getReturPage(int page, {String? status}) async {
    final query = Uri(queryParameters: {'page': '$page', 'status': ?status})
        .query;
    return (await get('/pedagang/returns?$query'))['data']
        as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> getReturDetail(int id) async =>
      (await get('/pedagang/returns/$id'))['data'] as Map<String, dynamic>;

  Future<void> setujuiRetur(int id) => post('/pedagang/returns/$id/approve');

  Future<void> tolakRetur(int id, String alasan) =>
      post('/pedagang/returns/$id/reject', {'rejection_notes': alasan});

  Future<void> kirimPengganti(int id) =>
      post('/pedagang/returns/$id/send-replacement');

  Future<void> kirimBuktiRefund(int id, UploadFile bukti) =>
      postFile('/pedagang/returns/$id/send-refund', 'refund_proof', bukti);

  // ---------------- Ulasan ----------------

  /// Mengembalikan respons penuh: stats, products, dan data berpaginasi.
  Future<Map<String, dynamic>> getUlasan(
    int page, {
    int? rating,
    int? productId,
  }) {
    final query = Uri(
      queryParameters: {
        'page': '$page',
        'rating': ?rating?.toString(),
        'product_id': ?productId?.toString(),
      },
    ).query;
    return get('/pedagang/reviews?$query');
  }

  Future<Map<String, dynamic>> balasUlasan(int id, String balasan) async =>
      (await post('/pedagang/reviews/$id/reply', {'reply': balasan}))['data']
          as Map<String, dynamic>;

  // ---------------- Riwayat transaksi ----------------

  /// [bulan] berformat Y-m, null = semua bulan.
  Future<Map<String, dynamic>> getTransaksi(int page, {String? bulan}) {
    final query = Uri(queryParameters: {'page': '$page', 'bulan': ?bulan})
        .query;
    return get('/pedagang/transactions?$query');
  }

  // ---------------- Profil ----------------

  Future<Map<String, dynamic>> getProfil() async =>
      (await get('/pedagang/profile'))['data'] as Map<String, dynamic>;

  /// Multipart karena logo ikut dikirim. Mengembalikan profil terbaru.
  Future<Map<String, dynamic>> simpanProfil(
    Map<String, String> fields,
    UploadFile? logo,
  ) async =>
      (await postFile(
            '/pedagang/profile',
            'store_logo',
            logo,
            fields: fields,
          ))['data']
          as Map<String, dynamic>;

  Future<void> ubahPassword(String lama, String baru, String konfirmasi) =>
      put('/user/password', {
        'current_password': lama,
        'new_password': baru,
        'new_password_confirmation': konfirmasi,
      });

  // ---------------- Chat ----------------

  Future<Map<String, dynamic>> getChats() => get('/pedagang/chats');

  Future<Map<String, dynamic>> getChat(int userId) =>
      get('/pedagang/chats/$userId');

  Future<void> kirimChat(int userId, String body) =>
      post('/pedagang/chats/$userId', {'body': body});

  // ---------------- Notifikasi ----------------

  /// Respons penuh: unread_count dan data berpaginasi.
  Future<Map<String, dynamic>> getNotifikasi(int page) =>
      get('/pedagang/notifications?page=$page');

  Future<void> bacaNotifikasi(String id) =>
      post('/pedagang/notifications/$id/read');

  Future<void> bacaSemuaNotifikasi() =>
      post('/pedagang/notifications/read-all');

  // ---------------- Laporan ----------------

  Future<({Uint8List bytes, String fileName})> unduhLaporan() => getBytes(
    '/pedagang/report/export',
    fallbackName: 'laporan_penjualan.pdf',
  );
}
