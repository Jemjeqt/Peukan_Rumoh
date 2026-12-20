import '../models/profil.dart';

class ProfilState {
  final Profil? profil;
  final bool isLoading; // belum ada data
  final bool isSaving;
  final bool isOffline;
  final String? errorText;
  final String? message;
  final bool isError;

  const ProfilState({
    this.profil,
    this.isLoading = false,
    this.isSaving = false,
    this.isOffline = false,
    this.errorText,
    this.message,
    this.isError = false,
  });

  /// profil dan isOffline bernilai tetap. Sisanya kembali ke nilai awal
  /// jika tidak diisi.
  ProfilState copyWith({
    Profil? profil,
    bool? isOffline,
    bool isLoading = false,
    bool isSaving = false,
    String? errorText,
    String? message,
    bool isError = false,
  }) {
    return ProfilState(
      profil: profil ?? this.profil,
      isOffline: isOffline ?? this.isOffline,
      isLoading: isLoading,
      isSaving: isSaving,
      errorText: errorText,
      message: message,
      isError: isError,
    );
  }
}
