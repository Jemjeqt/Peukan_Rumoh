import 'package:drift/drift.dart';

class CachedDeliveries extends Table {
  IntColumn get id => integer()();

  TextColumn get status => text()();

  TextColumn get customerName => text()();

  TextColumn get shippingAddress => text()();

  TextColumn get orderJson => text()();

  DateTimeColumn get cachedAt => dateTime()();

  @override
  Set<Column> get primaryKey => {id};
}
