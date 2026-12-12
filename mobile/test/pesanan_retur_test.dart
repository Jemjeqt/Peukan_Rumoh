import 'package:flutter_test/flutter_test.dart';
import 'package:peukan_rumoh/models/pesanan.dart';
import 'package:peukan_rumoh/models/retur.dart';

void main() {
  test('Pesanan dari daftar tanpa field detail tetap terbaca', () {
    final order = Pesanan.fromJson({
      'id': 1,
      'buyer': 'Pembeli Demo',
      'status': 'paid',
      'total': 27000,
      'item_count': 2,
      'image_url': null,
      'paid_at': '2026-12-10T09:30:00.000000Z',
      'created_at': '2026-12-10T09:00:00.000000Z',
    });

    expect(order.nomor, '#000001');
    expect(order.statusLabel, 'Dibayar');
    expect(order.items, isEmpty);
    expect(order.canProcess, isTrue);
    expect(order.canReadyPickup, isTrue);
  });

  test('Pesanan detail membaca rincian biaya, batas waktu, dan item', () {
    final order = Pesanan.fromJson({
      'id': 2,
      'buyer': 'Siti',
      'status': 'processing',
      'total': '27000.00',
      'item_count': 1,
      'subtotal': 22000,
      'shipping_cost': 5000,
      'phone': '0812',
      'shipping_address': 'Jl. Teuku Umar No. 8',
      'process_deadline': null,
      'ready_deadline': '2026-12-11T10:00:00.000000Z',
      'items': [
        {
          'product_name': 'Tomat',
          'quantity': 2,
          'price': 11000,
          'subtotal': 22000,
          'image_url': null,
        },
      ],
    });

    expect(order.subtotal + order.shippingCost, order.total);
    expect(order.readyDeadline, isNotNull);
    expect(order.items.single.quantity, 2);
    expect(order.canProcess, isFalse);
    expect(order.canReadyPickup, isTrue);
  });

  test('Pesanan selesai tidak bisa diproses lagi', () {
    final order = Pesanan.fromJson({
      'id': 3,
      'status': 'completed',
      'total': 1,
      'item_count': 1,
    });

    expect(order.canProcess, isFalse);
    expect(order.canReadyPickup, isFalse);
  });

  Map<String, dynamic> json(String type, String status) => {
    'id': 7,
    'order_id': 5,
    'buyer': 'Ilham',
    'type': type,
    'type_label': 'Label',
    'reason': 'Barang rusak',
    'status': status,
    'status_label': 'Status',
    'refund_amount': 15000,
    'items': [
      {
        'product_name': 'Tomat',
        'quantity': 1,
        'price': 10000,
        'image_url': null,
      },
    ],
  };

  test('Retur pending bisa disetujui atau ditolak', () {
    final retur = Retur.fromJson(json('refund', 'pending'));

    expect(retur.nomor, '#000007');
    expect(retur.canDecide, isTrue);
    expect(retur.canSendRefund, isFalse);
    expect(retur.refundAmount, 15000);
  });

  test('Retur received menentukan aksi menurut jenisnya', () {
    final refund = Retur.fromJson(json('refund', 'received'));
    final pengganti = Retur.fromJson(json('replacement', 'received'));

    expect(refund.canSendRefund, isTrue);
    expect(refund.canSendReplacement, isFalse);
    expect(pengganti.canSendReplacement, isTrue);
    expect(pengganti.canSendRefund, isFalse);
  });
}
