class LaporanState {
  final String? path; // laporan terakhir yang tersimpan di ponsel
  final DateTime? waktu;
  final bool isDownloading;
  final String? message;
  final bool isError;

  const LaporanState({
    this.path,
    this.waktu,
    this.isDownloading = false,
    this.message,
    this.isError = false,
  });

  String? get fileName => path?.split(RegExp(r'[\\/]')).last;

  /// path dan waktu bernilai tetap. isDownloading, message, dan isError
  /// kembali ke nilai awal jika tidak diisi.
  LaporanState copyWith({
    String? path,
    DateTime? waktu,
    bool clearLaporan = false,
    bool isDownloading = false,
    String? message,
    bool isError = false,
  }) {
    return LaporanState(
      path: clearLaporan ? null : (path ?? this.path),
      waktu: clearLaporan ? null : (waktu ?? this.waktu),
      isDownloading: isDownloading,
      message: message,
      isError: isError,
    );
  }
}
