import '../models/user.dart';

class AuthState {
  final User? user;
  final bool isChecking; // true saat aplikasi baru dibuka
  final bool isLoading; // login / register berjalan
  final String? message; // pesan SnackBar sekali tampil
  final bool isError;

  const AuthState({
    this.user,
    this.isChecking = true,
    this.isLoading = false,
    this.message,
    this.isError = false,
  });

  bool get isLoggedIn => user != null;

  /// user tetap bernilai lama kecuali [clearUser]. isLoading, message, dan
  /// isError kembali ke nilai awal jika tidak diisi. isChecking selalu false.
  AuthState copyWith({
    User? user,
    bool clearUser = false,
    bool isLoading = false,
    String? message,
    bool isError = false,
  }) {
    return AuthState(
      user: clearUser ? null : (user ?? this.user),
      isChecking: false,
      isLoading: isLoading,
      message: message,
      isError: isError,
    );
  }
}
