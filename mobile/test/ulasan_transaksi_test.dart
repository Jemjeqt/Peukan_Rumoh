import 'package:flutter_test/flutter_test.dart';
import 'package:peukan_rumoh/models/transaksi.dart';
import 'package:peukan_rumoh/models/ulasan.dart';

void main() {
  test('HalamanUlasan membaca ringkasan bintang, produk, dan balasan', () {
    final halaman = HalamanUlasan.fromJson({
      'stats': {
        'total': 3,
        'average': 4.33,
        'per_rating': {'5': 2, '4': 0, '3': 1, '2': 0, '1': 0},
      },
      'products': [
        {'id': 1, 'name': 'Tomat', 'reviews_count': 2},
      ],
      'data': {
        'current_page': 1,
        'last_page': 2,
        'data': [
          {
            'id': 10,
            'buyer': 'Nurul',
            'product_id': 1,
            'product_name': 'Tomat',
            'order_id': 4,
            'rating': 5,
            'comment': 'Segar',
            'reply': 'Terima kasih',
            'replied_at': '2026-12-10T08:00:00.000000Z',
            'created_at': '2026-12-09T08:00:00.000000Z',
          },
          {
            'id': 11,
            'buyer': 'Fajar',
            'product_id': 1,
            'product_name': 'Tomat',
            'order_id': 5,
            'rating': 3,
            'comment': null,
            'reply': null,
            'replied_at': null,
            'created_at': '2026-12-08T08:00:00.000000Z',
          },
        ],
      },
    });

    expect(halaman.stats.perRating[5], 2);
    expect(halaman.stats.average, 4.33);
    expect(halaman.products.single.reviewsCount, 2);
    expect(halaman.items.first.hasReply, isTrue);
    expect(halaman.items.last.hasReply, isFalse);
    expect(halaman.items.last.comment, '');
    expect(halaman.lastPage, 2);
  });

  test('Ulasan.withReply hanya mengganti balasan', () {
    final awal = Ulasan.fromJson({
      'id': 1,
      'product_id': 2,
      'order_id': 3,
      'rating': 4,
      'comment': 'Bagus',
    });
    final dibalas = awal.withReply('Terima kasih', DateTime(2026, 12, 10));

    expect(dibalas.reply, 'Terima kasih');
    expect(dibalas.rating, 4);
    expect(dibalas.comment, 'Bagus');
  });

  test('HalamanTransaksi menandai dana dikembalikan dan membaca total', () {
    final halaman = HalamanTransaksi.fromJson({
      'count': 2,
      'total': 20000,
      'data': {
        'current_page': 1,
        'last_page': 1,
        'data': [
          {
            'id': 1,
            'buyer': 'Demo',
            'paid_at': '2026-11-29T16:37:00.000000Z',
            'amount': 10000,
            'refunded': false,
            'items': [
              {'product_name': 'Tomat', 'quantity': 1, 'image_url': null},
            ],
          },
          {
            'id': 6,
            'buyer': 'Fajar',
            'paid_at': '2026-11-27T09:15:00.000000Z',
            'amount': 25000,
            'refunded': true,
            'items': [],
          },
        ],
      },
    });

    expect(halaman.total, 20000);
    expect(halaman.items.first.nomor, '#000001');
    expect(halaman.items.first.refunded, isFalse);
    expect(halaman.items.last.refunded, isTrue);
  });
}
