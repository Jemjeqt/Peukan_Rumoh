import 'dart:convert';

import 'package:drift/drift.dart';

import '../database/app_database.dart';

class LocalDatabaseService {
  final AppDatabase _database;

  LocalDatabaseService(this._database);

  Future<void> saveDeliveries(List<dynamic> deliveries) async {
    for (final item in deliveries) {
      if (item is! Map) continue;

      final order = Map<String, dynamic>.from(item);
      final id = int.tryParse(order['id']?.toString() ?? '');

      if (id == null) continue;

      final user = order['user'];
      final customerName = user is Map
          ? user['name']?.toString() ?? 'Pelanggan'
          : 'Pelanggan';

      final address =
          order['shipping_address']?.toString() ?? 'Alamat tidak tersedia';

      await _database
          .into(_database.cachedDeliveries)
          .insertOnConflictUpdate(
            CachedDeliveriesCompanion.insert(
              id: Value(id),
              status: order['status']?.toString() ?? '-',
              customerName: customerName,
              shippingAddress: address,
              orderJson: jsonEncode(order),
              cachedAt: DateTime.now(),
            ),
          );
    }
  }

  Future<void> replaceDeliveries(
    List<String> statuses,
    List<dynamic> deliveries,
  ) {
    return _database.transaction(() async {
      await (_database.delete(
        _database.cachedDeliveries,
      )..where((table) => table.status.isIn(statuses))).go();

      await saveDeliveries(deliveries);
    });
  }

  Future<List<Map<String, dynamic>>> getDeliveries() async {
    final records = await _database.select(_database.cachedDeliveries).get();

    return records.map((record) {
      return Map<String, dynamic>.from(jsonDecode(record.orderJson) as Map);
    }).toList();
  }

  Future<List<Map<String, dynamic>>> getDeliveriesByStatus(
    String status,
  ) async {
    final records = await (_database.select(
      _database.cachedDeliveries,
    )..where((table) => table.status.equals(status))).get();

    return records.map((record) {
      return Map<String, dynamic>.from(jsonDecode(record.orderJson) as Map);
    }).toList();
  }

  Future<void> clearDeliveries() async {
    await _database.delete(_database.cachedDeliveries).go();
  }
}
