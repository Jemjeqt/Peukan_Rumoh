import 'package:flutter_bloc/flutter_bloc.dart';

import '../services/api_service.dart';
import 'auth_state.dart';

class AuthCubit extends Cubit<AuthState> {
  final ApiService api;

  AuthCubit(this.api) : super(const AuthState());

  /// Cek sesi saat aplikasi dibuka. Tanpa jaringan, pakai data user
  /// yang tersimpan di SharedPreferences sehingga tetap login.
  Future<void> checkLogin() async {
    if (api.prefs.token == null) {
      emit(state.copyWith(clearUser: true));
      return;
    }

    try {
      final user = await api.getMe();
      await api.prefs.saveUser(user);
      emit(state.copyWith(user: user));
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        await api.clearSession();
        emit(state.copyWith(clearUser: true));
        return;
      }
      final saved = api.prefs.user;
      emit(state.copyWith(user: saved, clearUser: saved == null));
    }
  }

  Future<bool> login(String email, String password) async {
    emit(state.copyWith(user: state.user, isLoading: true));
    try {
      final user = await api.login(email, password);
      emit(state.copyWith(user: user, message: 'Login berhasil'));
      return true;
    } on ApiException catch (e) {
      emit(state.copyWith(message: e.message, isError: true));
      return false;
    }
  }

  Future<bool> register(Map<String, dynamic> fields) async {
    emit(state.copyWith(user: state.user, isLoading: true));
    try {
      await api.register(fields);
      emit(
        state.copyWith(
          message: 'Registrasi berhasil. Verifikasi email lalu masuk.',
        ),
      );
      return true;
    } on ApiException catch (e) {
      emit(state.copyWith(message: e.message, isError: true));
      return false;
    }
  }

  Future<void> logout() async {
    try {
      await api.logout();
    } on ApiException {
      // Sesi lokal sudah dihapus oleh ApiService.logout()
    }
    emit(state.copyWith(clearUser: true, message: 'Anda telah keluar'));
  }

  Future<void> handleUnauthorized() async {
    if (!state.isLoggedIn) return;
    await api.clearSession();
    emit(
      state.copyWith(
        clearUser: true,
        message: 'Sesi habis, silakan masuk lagi',
        isError: true,
      ),
    );
  }
}
