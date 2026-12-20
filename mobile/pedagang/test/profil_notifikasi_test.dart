import 'package:flutter_test/flutter_test.dart';
import 'package:peukan_rumoh/models/notifikasi.dart';
import 'package:peukan_rumoh/models/profil.dart';

void main() {
  test('Profil akun belum aktif memuat syarat yang belum terpenuhi', () {
    final profil = Profil.fromJson({
      'id': 1,
      'name': 'Segar',
      'email': 'segar@email.com',
      'phone': null,
      'address': 'Pasar Induk',
      'store_name': 'Toko Segar',
      'store_description': null,
      'store_logo_url': null,
      'is_approved': false,
      'email_verified': false,
      'missing': ['Verifikasi email', 'Nomor telepon'],
    });

    expect(profil.isApproved, isFalse);
    expect(profil.missing, ['Verifikasi email', 'Nomor telepon']);
    expect(profil.phone, isNull);
  });

  test('Notifikasi membaca tujuan order dan return', () {
    final order = Notifikasi.fromJson({
      'id': 'a',
      'title': 'Pesanan baru',
      'message': 'Pesanan #5 sudah dibayar',
      'is_read': false,
      'created_at': '2026-12-10T09:00:00.000000Z',
      'target': {'type': 'order', 'id': 5},
    });
    final retur = Notifikasi.fromJson({
      'id': 'b',
      'title': 'Return',
      'message': 'm',
      'is_read': true,
      'target': {'type': 'return', 'id': 9},
    });
    final tanpaTujuan = Notifikasi.fromJson({
      'id': 'c',
      'title': 't',
      'message': 'm',
      'is_read': false,
      'target': null,
    });

    expect(order.targetType, TujuanNotifikasi.order);
    expect(order.targetId, 5);
    expect(retur.targetType, TujuanNotifikasi.retur);
    expect(tanpaTujuan.targetType, isNull);
    expect(order.sudahDibaca().isRead, isTrue);
  });

  test('HalamanNotifikasi membaca jumlah belum dibaca', () {
    final halaman = HalamanNotifikasi.fromJson({
      'unread_count': 2,
      'data': {
        'current_page': 1,
        'last_page': 1,
        'data': [
          {
            'id': 'a',
            'title': 't',
            'message': 'm',
            'is_read': false,
            'target': null,
          },
        ],
      },
    });

    expect(halaman.unreadCount, 2);
    expect(halaman.items, hasLength(1));
  });
}
