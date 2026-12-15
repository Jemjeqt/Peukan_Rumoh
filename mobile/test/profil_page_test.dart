import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:peukan_rumoh/cubits/auth_cubit.dart';
import 'package:peukan_rumoh/cubits/profil_cubit.dart';
import 'package:peukan_rumoh/cubits/profil_state.dart';
import 'package:peukan_rumoh/cubits/theme_cubit.dart';
import 'package:peukan_rumoh/models/profil.dart';
import 'package:peukan_rumoh/pages/profil_page.dart';
import 'package:peukan_rumoh/services/api_service.dart';
import 'package:peukan_rumoh/services/local_db.dart';
import 'package:peukan_rumoh/services/pref_service.dart';
import 'package:shared_preferences/shared_preferences.dart';

class _ProfilCubitUji extends ProfilCubit {
  _ProfilCubitUji(ApiService api, ProfilState awal)
    : super(api, LocalDb.instance) {
    emit(awal);
  }
}

void main() {
  late PrefService prefs;
  late ApiService api;

  Profil profil({List<String> missing = const [], bool aktif = true}) =>
      Profil.fromJson({
        'id': 1,
        'name': 'Bu Aminah',
        'email': 'pedagang.sayur@peukanrumoh.com',
        'phone': '081234567001',
        'address': null,
        'store_name': 'Toko Sayur',
        'store_description': 'Sayur segar dari petani lokal',
        'store_logo_url': null,
        'is_approved': aktif,
        'email_verified': true,
        'missing': missing,
      });

  Future<void> buka(
    WidgetTester tester,
    Profil data, {
    bool wajib = false,
  }) async {
    SharedPreferences.setMockInitialValues({});
    prefs = PrefService(await SharedPreferences.getInstance());
    api = ApiService(prefs: prefs, db: LocalDb.instance);

    await tester.pumpWidget(
      MultiBlocProvider(
        providers: [
          BlocProvider<ProfilCubit>(
            create: (_) => _ProfilCubitUji(api, ProfilState(profil: data)),
          ),
          BlocProvider<AuthCubit>(create: (_) => AuthCubit(api)),
          BlocProvider<ThemeCubit>(create: (_) => ThemeCubit(prefs)),
        ],
        child: MaterialApp(home: ProfilPage(wajibLengkap: wajib)),
      ),
    );
  }

  testWidgets('profil tampil mode baca, email hanya di panel Pemilik', (
    tester,
  ) async {
    await buka(tester, profil());

    expect(find.text('Toko Sayur'), findsOneWidget);
    expect(find.text('Bu Aminah'), findsNWidgets(2));
    expect(find.text('pedagang.sayur@peukanrumoh.com'), findsOneWidget);
    expect(find.text('Data toko'), findsOneWidget);
    expect(find.text('Pemilik'), findsOneWidget);
    expect(find.text('-'), findsOneWidget);
    expect(find.byType(TextFormField), findsNothing);
    expect(find.text('Mode gelap'), findsNothing);
  });

  testWidgets('tombol pengaturan membuka lembar, keluar minta konfirmasi', (
    tester,
  ) async {
    await buka(tester, profil());

    await tester.tap(find.byTooltip('Pengaturan'));
    await tester.pumpAndSettle();
    expect(find.text('Mode gelap'), findsOneWidget);
    expect(find.text('Ubah password'), findsOneWidget);

    await tester.tap(find.text('Keluar'));
    await tester.pumpAndSettle();
    expect(find.text('Keluar dari akun?'), findsOneWidget);

    await tester.tap(find.text('Batal'));
    await tester.pumpAndSettle();
    expect(find.text('Keluar dari akun?'), findsNothing);
    expect(find.text('Pengaturan'), findsOneWidget);
  });

  testWidgets('tombol Ubah membuka form data toko', (tester) async {
    await buka(tester, profil());

    await tester.tap(find.text('Ubah'));
    await tester.pumpAndSettle();

    expect(find.text('data toko'), findsOneWidget);
    expect(find.text('Simpan perubahan'), findsOneWidget);
    expect(find.byType(TextFormField), findsWidgets);
  });

  testWidgets('akun belum aktif langsung menampilkan form kolom yang kurang', (
    tester,
  ) async {
    await buka(
      tester,
      profil(missing: ['Nomor telepon'], aktif: false),
      wajib: true,
    );

    expect(find.text('Lengkapi dulu'), findsOneWidget);
    expect(find.text('Lengkapi: Nomor telepon.'), findsOneWidget);
    expect(find.byType(TextFormField), findsOneWidget);
    expect(find.byTooltip('Pengaturan'), findsNothing);
  });
}
