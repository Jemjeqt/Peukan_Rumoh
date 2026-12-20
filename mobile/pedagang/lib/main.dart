import 'package:material_ui/material_ui.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'config/app_theme.dart';
import 'cubits/auth_cubit.dart';
import 'cubits/auth_state.dart';
import 'cubits/chat_cubit.dart';
import 'cubits/chat_state.dart';
import 'cubits/connectivity_cubit.dart';
import 'cubits/dashboard_cubit.dart';
import 'cubits/dashboard_state.dart';
import 'cubits/pesanan_cubit.dart';
import 'cubits/pesanan_state.dart';
import 'cubits/laporan_cubit.dart';
import 'cubits/laporan_state.dart';
import 'cubits/notifikasi_cubit.dart';
import 'cubits/notifikasi_state.dart';
import 'cubits/produk_cubit.dart';
import 'cubits/profil_cubit.dart';
import 'cubits/profil_state.dart';
import 'cubits/retur_cubit.dart';
import 'cubits/retur_state.dart';
import 'cubits/transaksi_cubit.dart';
import 'cubits/transaksi_state.dart';
import 'cubits/ulasan_cubit.dart';
import 'cubits/ulasan_state.dart';
import 'cubits/produk_state.dart';
import 'cubits/theme_cubit.dart';
import 'pages/home_page.dart';
import 'pages/login_page.dart';
import 'pages/splash_page.dart';
import 'services/api_service.dart';
import 'services/local_db.dart';
import 'services/pref_service.dart';
import 'utils/helpers.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('id_ID');

  final prefs = await PrefService.buka(
    await SharedPreferences.getInstance(),
    const FlutterSecureStorage(),
  );
  final api = ApiService(prefs: prefs, db: LocalDb.instance);

  runApp(PeukanRumohApp(api: api, prefs: prefs));
}

class PeukanRumohApp extends StatelessWidget {
  final ApiService api;
  final PrefService prefs;

  const PeukanRumohApp({super.key, required this.api, required this.prefs});

  @override
  Widget build(BuildContext context) {
    return MultiBlocProvider(
      providers: [
        BlocProvider(create: (_) => ThemeCubit(prefs)),
        BlocProvider(create: (_) => ConnectivityCubit()..startMonitoring()),
        BlocProvider(
          create: (_) {
            final authCubit = AuthCubit(api)..checkLogin();
            api.onUnauthorized = authCubit.handleUnauthorized;
            return authCubit;
          },
        ),
        BlocProvider(create: (_) => DashboardCubit(api, LocalDb.instance)),
        BlocProvider(create: (_) => ProdukCubit(api, LocalDb.instance)),
        BlocProvider(create: (_) => PesananCubit(api, LocalDb.instance)),
        BlocProvider(create: (_) => ReturCubit(api, LocalDb.instance)),
        BlocProvider(create: (_) => UlasanCubit(api, LocalDb.instance)),
        BlocProvider(create: (_) => TransaksiCubit(api, LocalDb.instance)),
        BlocProvider(create: (_) => ProfilCubit(api, LocalDb.instance)),
        BlocProvider(create: (_) => LaporanCubit(api, prefs)),
        BlocProvider(create: (_) => NotifikasiCubit(api, LocalDb.instance)),
        BlocProvider(create: (_) => ChatCubit(api, LocalDb.instance)),
      ],
      child: BlocBuilder<ThemeCubit, ThemeMode>(
        builder: (context, themeMode) => MaterialApp(
          title: 'Peukan Rumoh',
          debugShowCheckedModeBanner: false,
          scaffoldMessengerKey: messengerKey,
          theme: AppTheme.light,
          darkTheme: AppTheme.dark,
          themeMode: themeMode,
          home: const _AppListeners(child: _AuthGate()),
        ),
      ),
    );
  }
}

/// Pesan dari Cubit ditampilkan sebagai SnackBar.
class _AppListeners extends StatelessWidget {
  final Widget child;

  const _AppListeners({required this.child});

  @override
  Widget build(BuildContext context) {
    return MultiBlocListener(
      listeners: [
        BlocListener<AuthCubit, AuthState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        // Login -> muat profil, dan data lain jika akun sudah aktif (akun belum
        // aktif ditolak server). Logout -> kosongkan data pedagang di memori.
        BlocListener<AuthCubit, AuthState>(
          listenWhen: (before, after) =>
              before.user?.id != after.user?.id ||
              before.user?.isApproved != after.user?.isApproved,
          listener: (context, state) {
            final user = state.user;
            if (user == null) {
              context.read<DashboardCubit>().reset();
              context.read<ProdukCubit>().reset();
              context.read<PesananCubit>().reset();
              context.read<ReturCubit>().reset();
              context.read<UlasanCubit>().reset();
              context.read<TransaksiCubit>().reset();
              context.read<ProfilCubit>().reset();
              context.read<NotifikasiCubit>().reset();
              context.read<ChatCubit>().reset();
              context.read<LaporanCubit>().reset();
              return;
            }

            context.read<ProfilCubit>().load();
            if (user.isApproved) {
              context.read<DashboardCubit>().load();
              context.read<ProdukCubit>().load();
              context.read<PesananCubit>().load();
              context.read<ReturCubit>().load();
              context.read<UlasanCubit>().load();
              context.read<TransaksiCubit>().load();
              context.read<NotifikasiCubit>().load();
              context.read<ChatCubit>().load();
              context.read<LaporanCubit>().load();
            }
          },
        ),
        BlocListener<DashboardCubit, DashboardState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<ProdukCubit, ProdukState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<PesananCubit, PesananState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<ReturCubit, ReturState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<UlasanCubit, UlasanState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<TransaksiCubit, TransaksiState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<LaporanCubit, LaporanState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<ProfilCubit, ProfilState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<NotifikasiCubit, NotifikasiState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        BlocListener<ChatCubit, ChatState>(
          listenWhen: (before, after) => after.message != null,
          listener: (context, state) =>
              showMessage(state.message!, isError: state.isError),
        ),
        // Jaringan kembali -> sinkron otomatis. Putus -> mode offline.
        BlocListener<ConnectivityCubit, bool>(
          listenWhen: (before, after) => before != after,
          listener: (context, isOnline) {
            if (!context.read<AuthCubit>().state.isLoggedIn) return;

            if (isOnline) {
              context.read<AuthCubit>().checkLogin();
              context.read<ProfilCubit>().sync();
              if (context.read<AuthCubit>().state.user!.isApproved) {
                context.read<DashboardCubit>().sync();
                context.read<ProdukCubit>().sync();
                context.read<PesananCubit>().sync();
                context.read<ReturCubit>().sync();
                context.read<UlasanCubit>().sync();
                context.read<TransaksiCubit>().sync();
                context.read<NotifikasiCubit>().sync();
                context.read<ChatCubit>().sync();
              }
              context.read<LaporanCubit>().markOffline(false);
              showMessage('Kembali online');
            } else {
              context.read<DashboardCubit>().markOffline();
              context.read<ProdukCubit>().markOffline();
              context.read<PesananCubit>().markOffline();
              context.read<ReturCubit>().markOffline();
              context.read<UlasanCubit>().markOffline();
              context.read<TransaksiCubit>().markOffline();
              context.read<ProfilCubit>().markOffline();
              context.read<NotifikasiCubit>().markOffline();
              context.read<ChatCubit>().markOffline();
              context.read<LaporanCubit>().markOffline(true);
              showMessage(
                'Anda sedang offline, menampilkan data tersimpan',
                isError: true,
              );
            }
          },
        ),
      ],
      child: child,
    );
  }
}

/// Splash saat cek sesi, Login jika belum masuk, Home jika sudah.
class _AuthGate extends StatelessWidget {
  const _AuthGate();

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<AuthCubit, AuthState>(
      buildWhen: (before, after) =>
          before.isChecking != after.isChecking ||
          before.isLoggedIn != after.isLoggedIn,
      builder: (context, state) {
        if (state.isChecking) return const SplashPage();
        if (!state.isLoggedIn) return const LoginPage();
        return const HomePage();
      },
    );
  }
}
