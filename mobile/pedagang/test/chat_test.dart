import 'package:flutter_test/flutter_test.dart';
import 'package:peukan_rumoh/models/chat.dart';

void main() {
  test('DaftarPercakapan membaca pesan terakhir dan jumlah belum dibaca', () {
    final daftar = DaftarPercakapan.fromJson({
      'unread_count': 2,
      'data': [
        {
          'partner': {'id': 7, 'name': 'Muhammad Ilham'},
          'last_message': {
            'id': 3,
            'body': 'Barangnya rusak',
            'mine': false,
            'is_read': false,
            'created_at': '2026-12-10T09:12:00.000000Z',
          },
          'unread_count': 2,
        },
      ],
    });

    expect(daftar.unreadCount, 2);
    expect(daftar.items.single.partnerName, 'Muhammad Ilham');
    expect(daftar.items.single.inisial, 'MI');
    expect(daftar.items.single.terakhir.mine, false);
  });

  test('RiwayatChat membaca konteks pesanan yang boleh kosong', () {
    final riwayat = RiwayatChat.fromJson({
      'partner': {'id': 7, 'name': 'Siti'},
      'order': null,
      'data': [
        {
          'id': 1,
          'body': 'Halo',
          'mine': true,
          'is_read': true,
          'created_at': '2026-12-10T09:00:00.000000Z',
        },
      ],
    });

    expect(riwayat.pesanan, isNull);
    expect(riwayat.pesan.single.mine, true);
  });
}
