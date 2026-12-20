import 'package:path/path.dart';
import 'package:sqflite/sqflite.dart';

/// Cache data dari server. Satu baris per sumber data (mis. 'produk',
/// 'dashboard'), isinya JSON mentah dari API. Dibaca saat offline.
class LocalDb {
  LocalDb._();
  static final LocalDb instance = LocalDb._();

  Database? _db;

  Future<Database> get database async {
    _db ??= await _open();
    return _db!;
  }

  Future<Database> _open() async {
    final path = join(await getDatabasesPath(), 'peukan_rumoh.db');
    return openDatabase(
      path,
      version: 1,
      onCreate: (db, version) => db.execute('''
        CREATE TABLE cache (
          key TEXT PRIMARY KEY,
          json TEXT NOT NULL,
          synced_at TEXT NOT NULL
        )
      '''),
    );
  }

  Future<void> save(String key, String json) async {
    final db = await database;
    await db.insert('cache', {
      'key': key,
      'json': json,
      'synced_at': DateTime.now().toIso8601String(),
    }, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<String?> read(String key) async {
    final db = await database;
    final rows = await db.query('cache', where: 'key = ?', whereArgs: [key]);
    return rows.isEmpty ? null : rows.first['json'] as String;
  }

  Future<DateTime?> lastSync(String key) async {
    final db = await database;
    final rows = await db.query('cache', where: 'key = ?', whereArgs: [key]);
    if (rows.isEmpty) return null;
    return DateTime.tryParse(rows.first['synced_at'] as String);
  }

  Future<void> delete(String key) async {
    final db = await database;
    await db.delete('cache', where: 'key = ?', whereArgs: [key]);
  }

  /// Dipanggil saat logout: data pedagang tidak boleh tersisa di HP.
  Future<void> clear() async {
    final db = await database;
    await db.delete('cache');
  }
}
