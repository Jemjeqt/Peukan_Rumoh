import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:peukan_rumoh/cubits/theme_cubit.dart';
import 'package:peukan_rumoh/models/user.dart';
import 'package:peukan_rumoh/services/pref_service.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  const pedagang = User(
    id: 1,
    name: 'Segar',
    email: 'segar@email.com',
    role: 'pedagang',
    storeName: 'Toko Segar Dua',
  );

  Future<PrefService> buatPrefs([Map<String, Object> awal = const {}]) async {
    SharedPreferences.setMockInitialValues(awal);
    return PrefService(await SharedPreferences.getInstance());
  }

  test('tema tersimpan dan dibaca lagi saat aplikasi dibuka ulang', () async {
    final prefs = await buatPrefs();
    final cubit = ThemeCubit(prefs);
    expect(cubit.state, ThemeMode.light);

    await cubit.toggleTheme();
    expect(cubit.state, ThemeMode.dark);

    expect(ThemeCubit(prefs).state, ThemeMode.dark);
  });

  test('sesi login tersimpan lalu terhapus saat logout, tema tetap', () async {
    final prefs = await buatPrefs();
    await prefs.saveTheme('dark');
    await prefs.saveSession('token-123', pedagang);

    expect(prefs.token, 'token-123');
    expect(prefs.user?.storeName, 'Toko Segar Dua');

    await prefs.clearSession();
    expect(prefs.token, isNull);
    expect(prefs.user, isNull);
    expect(prefs.themeMode, 'dark');
  });

  test(
    'token lama di SharedPreferences dipindah ke penyimpanan aman',
    () async {
      SharedPreferences.setMockInitialValues({'token': 'token-lama'});
      FlutterSecureStorage.setMockInitialValues({});
      final prefs = await PrefService.buka(
        await SharedPreferences.getInstance(),
        const FlutterSecureStorage(),
      );

      expect(prefs.token, 'token-lama');
      final mentah = await SharedPreferences.getInstance();
      expect(mentah.getString('token'), isNull);
      expect(
        await const FlutterSecureStorage().read(key: 'token'),
        'token-lama',
      );

      await prefs.clearSession();
      expect(await const FlutterSecureStorage().read(key: 'token'), isNull);
    },
  );

  test('User.fromJson membaca is_approved dari angka 0/1', () {
    final user = User.fromJson({
      'id': 2,
      'name': 'A',
      'email': 'a@a.com',
      'role': 'pembeli',
      'is_approved': 1,
    });
    expect(user.isApproved, isTrue);
    expect(user.isPedagang, isFalse);
  });
}
