import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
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
  final FlutterSecureStorage? _secure;
  String? _token;

  /// Tanpa [secure], token disimpan di SharedPreferences (dipakai test).
  PrefService(this._prefs, [this._secure])
    : _token = _secure == null ? _prefs.getString(_tokenKey) : null;

  /// Token disimpan terenkripsi di Keystore Android lewat [secure].
  static Future<PrefService> buka(
    SharedPreferences prefs,
    FlutterSecureStorage secure,
  ) async {
    final service = PrefService(prefs, secure);
    await service._muatToken();
    return service;
  }

  Future<void> _muatToken() async {
    final secure = _secure!;
    try {
      _token = await secure.read(key: _tokenKey);
    } on PlatformException {
      _token = null; // Keystore rusak (mis. setelah restore): login ulang.
    }

    // Token lama di SharedPreferences dipindahkan sekali.
    final lama = _prefs.getString(_tokenKey);
    if (lama != null) {
      if (_token == null) {
        _token = lama;
        await secure.write(key: _tokenKey, value: lama);
      }
      await _prefs.remove(_tokenKey);
    }
  }

  String? get token => _token;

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
    _token = token;
    if (_secure == null) {
      await _prefs.setString(_tokenKey, token);
    } else {
      await _secure.write(key: _tokenKey, value: token);
    }
    await saveUser(user);
  }

  /// Tema sengaja tidak ikut dihapus saat logout.
  Future<void> clearSession() async {
    _token = null;
    await _prefs.remove(_tokenKey);
    await _secure?.delete(key: _tokenKey);
    await _prefs.remove(_userKey);
    await _prefs.remove(_laporanKey);
    await _prefs.remove(_laporanWaktuKey);
  }
}
