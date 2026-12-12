import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

import '../models/user.dart';

/// Pengaturan ringan di SharedPreferences: pilihan tema dan sesi login.
class PrefService {
  static const _tokenKey = 'token';
  static const _themeKey = 'theme_mode';
  static const _userKey = 'user';
  static const _laporanKey = 'laporan_terakhir';
  static const _laporanWaktuKey = 'laporan_waktu';

  final SharedPreferences _prefs;

  PrefService(this._prefs);

  String? get token => _prefs.getString(_tokenKey);

  String? get themeMode => _prefs.getString(_themeKey);

  User? get user {
    final raw = _prefs.getString(_userKey);
    if (raw == null) return null;
    return User.fromJson(jsonDecode(raw) as Map<String, dynamic>);
  }

  /// Path laporan PDF terakhir yang diunduh, agar bisa dibuka lagi saat offline.
  String? get laporanPath => _prefs.getString(_laporanKey);

  DateTime? get laporanWaktu =>
      DateTime.tryParse(_prefs.getString(_laporanWaktuKey) ?? '');

  Future<void> saveLaporan(String path, DateTime waktu) async {
    await _prefs.setString(_laporanKey, path);
    await _prefs.setString(_laporanWaktuKey, waktu.toIso8601String());
  }

  Future<void> saveTheme(String mode) => _prefs.setString(_themeKey, mode);

  Future<void> saveUser(User user) =>
      _prefs.setString(_userKey, jsonEncode(user.toJson()));

  Future<void> saveSession(String token, User user) async {
    await _prefs.setString(_tokenKey, token);
    await saveUser(user);
  }

  /// Tema sengaja tidak ikut dihapus saat logout.
  Future<void> clearSession() async {
    await _prefs.remove(_tokenKey);
    await _prefs.remove(_userKey);
    await _prefs.remove(_laporanKey);
    await _prefs.remove(_laporanWaktuKey);
  }
}
