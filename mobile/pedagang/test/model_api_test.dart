import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:peukan_rumoh/models/dashboard.dart';
import 'package:peukan_rumoh/models/produk.dart';
import 'package:peukan_rumoh/services/api_service.dart';
import 'package:peukan_rumoh/services/local_db.dart';
import 'package:peukan_rumoh/services/pref_service.dart';
import 'package:peukan_rumoh/utils/helpers.dart';
import 'package:shared_preferences/shared_preferences.dart';

class DbPalsu implements LocalDb {
  @override
  dynamic noSuchMethod(Invocation invocation) => Future<void>.value();
}

Future<ApiService> buatApi(
  http.Client client, {
  String? token,
  LocalDb? db,
}) async {
  SharedPreferences.setMockInitialValues({'token': ?token});
  final prefs = PrefService(await SharedPreferences.getInstance());
  return ApiService(client: client, prefs: prefs, db: db ?? LocalDb.instance);
}

void main() {
  test('Dashboard.fromJson membaca bentuk respons API', () {
    final dashboard = Dashboard.fromJson({
      'revenue': {
        'total': 5000,
        'today': 0,
        'this_week': 1000.5,
        'this_month': 3480000,
        'this_year': 9000000,
      },
      'daily_revenue': [
        {'date': '04 Des', 'amount': 0},
        {'date': '05 Des', 'amount': 12000.0},
      ],
      'monthly_revenue': [
        {'month': 'Nov 2026', 'amount': 3480000},
      ],
      'stats': {
        'total_products': 5,
        'active_products': 4,
        'low_stock': 1,
        'out_of_stock': 0,
        'total_orders': 7,
        'pending_orders': 2,
      },
      'pending_tasks': 3,
      'recent_orders': [
        {
          'id': 1,
          'buyer': 'Pembeli Demo',
          'status': 'paid',
          'total': 37000,
          'item_count': 2,
          'image_url': null,
          'created_at': '2026-12-10T09:30:00.000000Z',
        },
      ],
      'top_products': [
        {
          'product_id': 1,
          'name': 'Tomat',
          'image_url': null,
          'total_sold': 4,
          'total_revenue': 48000,
        },
      ],
      'low_stock_products': [
        {'id': 3, 'name': 'Pisang', 'stock': 3, 'image_url': null},
      ],
    });

    expect(dashboard.revenueMonth, 3480000);
    expect(dashboard.daily.last.amount, 12000);
    expect(dashboard.pendingTasks, 3);
    expect(dashboard.recentOrders.single.buyer, 'Pembeli Demo');
    expect(dashboard.topProducts.single.totalSold, 4);
    expect(dashboard.lowStockProducts.single.stock, 3);
  });

  test('Produk membaca harga desimal berbentuk string dari Laravel', () {
    final produk = Produk.fromJson({
      'id': 1,
      'name': 'Tomat',
      'description': 'Segar',
      'price': '12000.00',
      'stock': 4,
      'category': 'Sayuran',
      'is_active': true,
      'image_url': null,
      'rejection_reason': null,
    });

    expect(produk.price, 12000);
    expect(produk.isLowStock, isTrue);
    expect(produk.isOutOfStock, isFalse);
  });

  test('ProdukDetail membaca angka penjualan dan ulasan', () {
    final detail = ProdukDetail.fromJson({
      'data': {
        'id': 1,
        'name': 'Tomat',
        'description': 'Segar',
        'price': '12000.00',
        'stock': 0,
        'category': 'Sayuran',
        'is_active': false,
        'reviews': [
          {
            'rating': 5,
            'comment': 'Mantap',
            'user': {'id': 9, 'name': 'Siti'},
          },
        ],
      },
      'total_sold': 4,
      'total_revenue': 48000,
      'average_rating': 4.5,
    });

    expect(detail.produk.isOutOfStock, isTrue);
    expect(detail.totalSold, 4);
    expect(detail.averageRating, 4.5);
    expect(detail.reviews.single.buyer, 'Siti');
  });

  test('urlGambar mengganti localhost dengan host server', () {
    expect(urlGambar('http://localhost/storage/a.jpg'), contains('10.0.2.2'));
    expect(urlGambar('https://contoh.test/a.jpg'), 'https://contoh.test/a.jpg');
    expect(urlGambar(null), isNull);
  });

  test('formatRupiah memakai titik sebagai pemisah ribuan', () {
    expect(formatRupiah(3480000), 'Rp 3.480.000');
  });

  test('ApiService mengambil pesan validasi 422 pertama', () async {
    final api = await buatApi(
      MockClient(
        (_) async => http.Response(
          jsonEncode({
            'message': 'The given data was invalid.',
            'errors': {
              'email': ['Email atau password salah.'],
            },
          }),
          422,
        ),
      ),
    );

    expect(
      () => api.post('/login', {}),
      throwsA(
        isA<ApiException>()
            .having((e) => e.message, 'message', 'Email atau password salah.')
            .having((e) => e.statusCode, 'statusCode', 422),
      ),
    );
  });

  test('login akun non-pedagang mencabut token baru di server', () async {
    final permintaan = <String>[];
    final api = await buatApi(
      MockClient((request) async {
        permintaan.add(
          '${request.method} ${request.url.path} ${request.headers['Authorization']}',
        );
        if (request.url.path.endsWith('/login')) {
          return http.Response(
            jsonEncode({
              'token': 'token-baru',
              'user': {
                'id': 2,
                'name': 'Pembeli',
                'email': 'p@p.com',
                'role': 'pembeli',
              },
            }),
            200,
          );
        }
        return http.Response('{"success":true}', 200);
      }),
      db: DbPalsu(),
    );

    await expectLater(
      api.login('p@p.com', 'rahasia123'),
      throwsA(
        isA<ApiException>().having(
          (e) => e.message,
          'message',
          'Aplikasi ini khusus akun pedagang',
        ),
      ),
    );

    expect(permintaan.last, 'POST /api/logout Bearer token-baru');
    expect(api.prefs.token, isNull);
  });

  test('ApiService memanggil onUnauthorized saat 401 dengan token', () async {
    final api = await buatApi(
      MockClient(
        (_) async => http.Response('{"message":"Unauthenticated."}', 401),
      ),
      token: 'abc',
    );
    var dipanggil = false;
    api.onUnauthorized = () => dipanggil = true;

    await expectLater(api.get('/user'), throwsA(isA<ApiException>()));
    expect(dipanggil, isTrue);
  });

  test(
    'ApiService mengirim Bearer token dan statusCode 0 saat tanpa jaringan',
    () async {
      String? header;
      final api = await buatApi(
        MockClient((request) async {
          header = request.headers['Authorization'];
          throw http.ClientException('tidak ada jaringan');
        }),
        token: 'abc',
      );

      await expectLater(
        api.get('/pedagang/dashboard'),
        throwsA(
          isA<ApiException>().having((e) => e.statusCode, 'statusCode', 0),
        ),
      );
      expect(header, 'Bearer abc');
    },
  );
}
