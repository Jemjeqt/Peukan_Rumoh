// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_database.dart';

// ignore_for_file: type=lint
class $CachedDeliveriesTable extends CachedDeliveries
    with TableInfo<$CachedDeliveriesTable, CachedDelivery> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $CachedDeliveriesTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
    'id',
    aliasedName,
    false,
    type: DriftSqlType.int,
    requiredDuringInsert: false,
  );
  static const VerificationMeta _statusMeta = const VerificationMeta('status');
  @override
  late final GeneratedColumn<String> status = GeneratedColumn<String>(
    'status',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _customerNameMeta = const VerificationMeta(
    'customerName',
  );
  @override
  late final GeneratedColumn<String> customerName = GeneratedColumn<String>(
    'customer_name',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _shippingAddressMeta = const VerificationMeta(
    'shippingAddress',
  );
  @override
  late final GeneratedColumn<String> shippingAddress = GeneratedColumn<String>(
    'shipping_address',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _orderJsonMeta = const VerificationMeta(
    'orderJson',
  );
  @override
  late final GeneratedColumn<String> orderJson = GeneratedColumn<String>(
    'order_json',
    aliasedName,
    false,
    type: DriftSqlType.string,
    requiredDuringInsert: true,
  );
  static const VerificationMeta _cachedAtMeta = const VerificationMeta(
    'cachedAt',
  );
  @override
  late final GeneratedColumn<DateTime> cachedAt = GeneratedColumn<DateTime>(
    'cached_at',
    aliasedName,
    false,
    type: DriftSqlType.dateTime,
    requiredDuringInsert: true,
  );
  @override
  List<GeneratedColumn> get $columns => [
    id,
    status,
    customerName,
    shippingAddress,
    orderJson,
    cachedAt,
  ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'cached_deliveries';
  @override
  VerificationContext validateIntegrity(
    Insertable<CachedDelivery> instance, {
    bool isInserting = false,
  }) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('status')) {
      context.handle(
        _statusMeta,
        status.isAcceptableOrUnknown(data['status']!, _statusMeta),
      );
    } else if (isInserting) {
      context.missing(_statusMeta);
    }
    if (data.containsKey('customer_name')) {
      context.handle(
        _customerNameMeta,
        customerName.isAcceptableOrUnknown(
          data['customer_name']!,
          _customerNameMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_customerNameMeta);
    }
    if (data.containsKey('shipping_address')) {
      context.handle(
        _shippingAddressMeta,
        shippingAddress.isAcceptableOrUnknown(
          data['shipping_address']!,
          _shippingAddressMeta,
        ),
      );
    } else if (isInserting) {
      context.missing(_shippingAddressMeta);
    }
    if (data.containsKey('order_json')) {
      context.handle(
        _orderJsonMeta,
        orderJson.isAcceptableOrUnknown(data['order_json']!, _orderJsonMeta),
      );
    } else if (isInserting) {
      context.missing(_orderJsonMeta);
    }
    if (data.containsKey('cached_at')) {
      context.handle(
        _cachedAtMeta,
        cachedAt.isAcceptableOrUnknown(data['cached_at']!, _cachedAtMeta),
      );
    } else if (isInserting) {
      context.missing(_cachedAtMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  CachedDelivery map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return CachedDelivery(
      id: attachedDatabase.typeMapping.read(
        DriftSqlType.int,
        data['${effectivePrefix}id'],
      )!,
      status: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}status'],
      )!,
      customerName: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}customer_name'],
      )!,
      shippingAddress: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}shipping_address'],
      )!,
      orderJson: attachedDatabase.typeMapping.read(
        DriftSqlType.string,
        data['${effectivePrefix}order_json'],
      )!,
      cachedAt: attachedDatabase.typeMapping.read(
        DriftSqlType.dateTime,
        data['${effectivePrefix}cached_at'],
      )!,
    );
  }

  @override
  $CachedDeliveriesTable createAlias(String alias) {
    return $CachedDeliveriesTable(attachedDatabase, alias);
  }
}

class CachedDelivery extends DataClass implements Insertable<CachedDelivery> {
  final int id;
  final String status;
  final String customerName;
  final String shippingAddress;
  final String orderJson;
  final DateTime cachedAt;
  const CachedDelivery({
    required this.id,
    required this.status,
    required this.customerName,
    required this.shippingAddress,
    required this.orderJson,
    required this.cachedAt,
  });
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['status'] = Variable<String>(status);
    map['customer_name'] = Variable<String>(customerName);
    map['shipping_address'] = Variable<String>(shippingAddress);
    map['order_json'] = Variable<String>(orderJson);
    map['cached_at'] = Variable<DateTime>(cachedAt);
    return map;
  }

  CachedDeliveriesCompanion toCompanion(bool nullToAbsent) {
    return CachedDeliveriesCompanion(
      id: Value(id),
      status: Value(status),
      customerName: Value(customerName),
      shippingAddress: Value(shippingAddress),
      orderJson: Value(orderJson),
      cachedAt: Value(cachedAt),
    );
  }

  factory CachedDelivery.fromJson(
    Map<String, dynamic> json, {
    ValueSerializer? serializer,
  }) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return CachedDelivery(
      id: serializer.fromJson<int>(json['id']),
      status: serializer.fromJson<String>(json['status']),
      customerName: serializer.fromJson<String>(json['customerName']),
      shippingAddress: serializer.fromJson<String>(json['shippingAddress']),
      orderJson: serializer.fromJson<String>(json['orderJson']),
      cachedAt: serializer.fromJson<DateTime>(json['cachedAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'status': serializer.toJson<String>(status),
      'customerName': serializer.toJson<String>(customerName),
      'shippingAddress': serializer.toJson<String>(shippingAddress),
      'orderJson': serializer.toJson<String>(orderJson),
      'cachedAt': serializer.toJson<DateTime>(cachedAt),
    };
  }

  CachedDelivery copyWith({
    int? id,
    String? status,
    String? customerName,
    String? shippingAddress,
    String? orderJson,
    DateTime? cachedAt,
  }) => CachedDelivery(
    id: id ?? this.id,
    status: status ?? this.status,
    customerName: customerName ?? this.customerName,
    shippingAddress: shippingAddress ?? this.shippingAddress,
    orderJson: orderJson ?? this.orderJson,
    cachedAt: cachedAt ?? this.cachedAt,
  );
  CachedDelivery copyWithCompanion(CachedDeliveriesCompanion data) {
    return CachedDelivery(
      id: data.id.present ? data.id.value : this.id,
      status: data.status.present ? data.status.value : this.status,
      customerName: data.customerName.present
          ? data.customerName.value
          : this.customerName,
      shippingAddress: data.shippingAddress.present
          ? data.shippingAddress.value
          : this.shippingAddress,
      orderJson: data.orderJson.present ? data.orderJson.value : this.orderJson,
      cachedAt: data.cachedAt.present ? data.cachedAt.value : this.cachedAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('CachedDelivery(')
          ..write('id: $id, ')
          ..write('status: $status, ')
          ..write('customerName: $customerName, ')
          ..write('shippingAddress: $shippingAddress, ')
          ..write('orderJson: $orderJson, ')
          ..write('cachedAt: $cachedAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
    id,
    status,
    customerName,
    shippingAddress,
    orderJson,
    cachedAt,
  );
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is CachedDelivery &&
          other.id == this.id &&
          other.status == this.status &&
          other.customerName == this.customerName &&
          other.shippingAddress == this.shippingAddress &&
          other.orderJson == this.orderJson &&
          other.cachedAt == this.cachedAt);
}

class CachedDeliveriesCompanion extends UpdateCompanion<CachedDelivery> {
  final Value<int> id;
  final Value<String> status;
  final Value<String> customerName;
  final Value<String> shippingAddress;
  final Value<String> orderJson;
  final Value<DateTime> cachedAt;
  const CachedDeliveriesCompanion({
    this.id = const Value.absent(),
    this.status = const Value.absent(),
    this.customerName = const Value.absent(),
    this.shippingAddress = const Value.absent(),
    this.orderJson = const Value.absent(),
    this.cachedAt = const Value.absent(),
  });
  CachedDeliveriesCompanion.insert({
    this.id = const Value.absent(),
    required String status,
    required String customerName,
    required String shippingAddress,
    required String orderJson,
    required DateTime cachedAt,
  }) : status = Value(status),
       customerName = Value(customerName),
       shippingAddress = Value(shippingAddress),
       orderJson = Value(orderJson),
       cachedAt = Value(cachedAt);
  static Insertable<CachedDelivery> custom({
    Expression<int>? id,
    Expression<String>? status,
    Expression<String>? customerName,
    Expression<String>? shippingAddress,
    Expression<String>? orderJson,
    Expression<DateTime>? cachedAt,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (status != null) 'status': status,
      if (customerName != null) 'customer_name': customerName,
      if (shippingAddress != null) 'shipping_address': shippingAddress,
      if (orderJson != null) 'order_json': orderJson,
      if (cachedAt != null) 'cached_at': cachedAt,
    });
  }

  CachedDeliveriesCompanion copyWith({
    Value<int>? id,
    Value<String>? status,
    Value<String>? customerName,
    Value<String>? shippingAddress,
    Value<String>? orderJson,
    Value<DateTime>? cachedAt,
  }) {
    return CachedDeliveriesCompanion(
      id: id ?? this.id,
      status: status ?? this.status,
      customerName: customerName ?? this.customerName,
      shippingAddress: shippingAddress ?? this.shippingAddress,
      orderJson: orderJson ?? this.orderJson,
      cachedAt: cachedAt ?? this.cachedAt,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (customerName.present) {
      map['customer_name'] = Variable<String>(customerName.value);
    }
    if (shippingAddress.present) {
      map['shipping_address'] = Variable<String>(shippingAddress.value);
    }
    if (orderJson.present) {
      map['order_json'] = Variable<String>(orderJson.value);
    }
    if (cachedAt.present) {
      map['cached_at'] = Variable<DateTime>(cachedAt.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('CachedDeliveriesCompanion(')
          ..write('id: $id, ')
          ..write('status: $status, ')
          ..write('customerName: $customerName, ')
          ..write('shippingAddress: $shippingAddress, ')
          ..write('orderJson: $orderJson, ')
          ..write('cachedAt: $cachedAt')
          ..write(')'))
        .toString();
  }
}

abstract class _$AppDatabase extends GeneratedDatabase {
  _$AppDatabase(QueryExecutor e) : super(e);
  $AppDatabaseManager get managers => $AppDatabaseManager(this);
  late final $CachedDeliveriesTable cachedDeliveries = $CachedDeliveriesTable(
    this,
  );
  @override
  Iterable<TableInfo<Table, Object?>> get allTables =>
      allSchemaEntities.whereType<TableInfo<Table, Object?>>();
  @override
  List<DatabaseSchemaEntity> get allSchemaEntities => [cachedDeliveries];
}

typedef $$CachedDeliveriesTableCreateCompanionBuilder =
    CachedDeliveriesCompanion Function({
      Value<int> id,
      required String status,
      required String customerName,
      required String shippingAddress,
      required String orderJson,
      required DateTime cachedAt,
    });
typedef $$CachedDeliveriesTableUpdateCompanionBuilder =
    CachedDeliveriesCompanion Function({
      Value<int> id,
      Value<String> status,
      Value<String> customerName,
      Value<String> shippingAddress,
      Value<String> orderJson,
      Value<DateTime> cachedAt,
    });

class $$CachedDeliveriesTableFilterComposer
    extends Composer<_$AppDatabase, $CachedDeliveriesTable> {
  $$CachedDeliveriesTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get customerName => $composableBuilder(
    column: $table.customerName,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get shippingAddress => $composableBuilder(
    column: $table.shippingAddress,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<String> get orderJson => $composableBuilder(
    column: $table.orderJson,
    builder: (column) => ColumnFilters(column),
  );

  ColumnFilters<DateTime> get cachedAt => $composableBuilder(
    column: $table.cachedAt,
    builder: (column) => ColumnFilters(column),
  );
}

class $$CachedDeliveriesTableOrderingComposer
    extends Composer<_$AppDatabase, $CachedDeliveriesTable> {
  $$CachedDeliveriesTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
    column: $table.id,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get status => $composableBuilder(
    column: $table.status,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get customerName => $composableBuilder(
    column: $table.customerName,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get shippingAddress => $composableBuilder(
    column: $table.shippingAddress,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<String> get orderJson => $composableBuilder(
    column: $table.orderJson,
    builder: (column) => ColumnOrderings(column),
  );

  ColumnOrderings<DateTime> get cachedAt => $composableBuilder(
    column: $table.cachedAt,
    builder: (column) => ColumnOrderings(column),
  );
}

class $$CachedDeliveriesTableAnnotationComposer
    extends Composer<_$AppDatabase, $CachedDeliveriesTable> {
  $$CachedDeliveriesTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get status =>
      $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<String> get customerName => $composableBuilder(
    column: $table.customerName,
    builder: (column) => column,
  );

  GeneratedColumn<String> get shippingAddress => $composableBuilder(
    column: $table.shippingAddress,
    builder: (column) => column,
  );

  GeneratedColumn<String> get orderJson =>
      $composableBuilder(column: $table.orderJson, builder: (column) => column);

  GeneratedColumn<DateTime> get cachedAt =>
      $composableBuilder(column: $table.cachedAt, builder: (column) => column);
}

class $$CachedDeliveriesTableTableManager
    extends
        RootTableManager<
          _$AppDatabase,
          $CachedDeliveriesTable,
          CachedDelivery,
          $$CachedDeliveriesTableFilterComposer,
          $$CachedDeliveriesTableOrderingComposer,
          $$CachedDeliveriesTableAnnotationComposer,
          $$CachedDeliveriesTableCreateCompanionBuilder,
          $$CachedDeliveriesTableUpdateCompanionBuilder,
          (
            CachedDelivery,
            BaseReferences<
              _$AppDatabase,
              $CachedDeliveriesTable,
              CachedDelivery
            >,
          ),
          CachedDelivery,
          PrefetchHooks Function()
        > {
  $$CachedDeliveriesTableTableManager(
    _$AppDatabase db,
    $CachedDeliveriesTable table,
  ) : super(
        TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$CachedDeliveriesTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$CachedDeliveriesTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$CachedDeliveriesTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                Value<String> status = const Value.absent(),
                Value<String> customerName = const Value.absent(),
                Value<String> shippingAddress = const Value.absent(),
                Value<String> orderJson = const Value.absent(),
                Value<DateTime> cachedAt = const Value.absent(),
              }) => CachedDeliveriesCompanion(
                id: id,
                status: status,
                customerName: customerName,
                shippingAddress: shippingAddress,
                orderJson: orderJson,
                cachedAt: cachedAt,
              ),
          createCompanionCallback:
              ({
                Value<int> id = const Value.absent(),
                required String status,
                required String customerName,
                required String shippingAddress,
                required String orderJson,
                required DateTime cachedAt,
              }) => CachedDeliveriesCompanion.insert(
                id: id,
                status: status,
                customerName: customerName,
                shippingAddress: shippingAddress,
                orderJson: orderJson,
                cachedAt: cachedAt,
              ),
          withReferenceMapper: (p0) => p0
              .map(
                (e) => (
                  e.readTable<$CachedDeliveriesTable, CachedDelivery>(table),
                  BaseReferences<
                    _$AppDatabase,
                    $CachedDeliveriesTable,
                    CachedDelivery
                  >(db, table, e),
                ),
              )
              .toList(),
          prefetchHooksCallback: null,
        ),
      );
}

typedef $$CachedDeliveriesTableProcessedTableManager =
    ProcessedTableManager<
      _$AppDatabase,
      $CachedDeliveriesTable,
      CachedDelivery,
      $$CachedDeliveriesTableFilterComposer,
      $$CachedDeliveriesTableOrderingComposer,
      $$CachedDeliveriesTableAnnotationComposer,
      $$CachedDeliveriesTableCreateCompanionBuilder,
      $$CachedDeliveriesTableUpdateCompanionBuilder,
      (
        CachedDelivery,
        BaseReferences<_$AppDatabase, $CachedDeliveriesTable, CachedDelivery>,
      ),
      CachedDelivery,
      PrefetchHooks Function()
    >;

class $AppDatabaseManager {
  final _$AppDatabase _db;
  $AppDatabaseManager(this._db);
  $$CachedDeliveriesTableTableManager get cachedDeliveries =>
      $$CachedDeliveriesTableTableManager(_db, _db.cachedDeliveries);
}
