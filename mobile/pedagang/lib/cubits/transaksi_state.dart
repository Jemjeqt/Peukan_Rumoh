import '../models/transaksi.dart';

class TransaksiState {
  final HalamanTransaksi? halaman;
  final String? bulan; // Y-m, null = semua bulan
  final bool isLoading; // belum ada data untuk bulan dan halaman ini
  final bool isSyncing;
  final bool isOffline;
  final DateTime? lastSync;
  final String? errorText;
  final String? message;
  final bool isError;

  const TransaksiState({
    this.halaman,
    this.bulan,
    this.isLoading = false,
    this.isSyncing = false,
    this.isOffline = false,
    this.lastSync,
    this.errorText,
    this.message,
    this.isError = false,
  });

  /// halaman, bulan, isOffline, dan lastSync bernilai tetap. Sisanya kembali
  /// ke nilai awal jika tidak diisi. [clearHalaman] menghapus data lama,
  /// [bulan] boleh null lewat [semuaBulan].
  TransaksiState copyWith({
    HalamanTransaksi? halaman,
    bool clearHalaman = false,
    String? bulan,
    bool semuaBulan = false,
    bool? isOffline,
    DateTime? lastSync,
    bool isLoading = false,
    bool isSyncing = false,
    String? errorText,
    String? message,
    bool isError = false,
  }) {
    return TransaksiState(
      halaman: clearHalaman ? null : (halaman ?? this.halaman),
      bulan: semuaBulan ? null : (bulan ?? this.bulan),
      isOffline: isOffline ?? this.isOffline,
      lastSync: lastSync ?? this.lastSync,
      isLoading: isLoading,
      isSyncing: isSyncing,
      errorText: errorText,
      message: message,
      isError: isError,
    );
  }
}
