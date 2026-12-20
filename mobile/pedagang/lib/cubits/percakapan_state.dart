import '../models/chat.dart';

class PercakapanState {
  final String partnerName;
  final KonteksPesanan? pesanan;
  final List<PesanChat> pesan;
  final bool isLoading;
  final bool isSending;
  final bool isOffline;
  final String? errorText;
  final String? message;
  final bool isError;
  final DateTime? lastSync;

  const PercakapanState({
    this.partnerName = '',
    this.pesanan,
    this.pesan = const [],
    this.isLoading = false,
    this.isSending = false,
    this.isOffline = false,
    this.errorText,
    this.message,
    this.isError = false,
    this.lastSync,
  });

  /// partnerName, pesanan, pesan, dan isOffline bernilai tetap. Flag proses,
  /// errorText, message, dan isError kembali ke nilai awal jika tidak diisi.
  PercakapanState copyWith({
    String? partnerName,
    KonteksPesanan? pesanan,
    List<PesanChat>? pesan,
    bool? isOffline,
    DateTime? lastSync,
    bool isLoading = false,
    bool isSending = false,
    String? errorText,
    String? message,
    bool isError = false,
  }) => PercakapanState(
    partnerName: partnerName ?? this.partnerName,
    pesanan: pesanan ?? this.pesanan,
    pesan: pesan ?? this.pesan,
    isOffline: isOffline ?? this.isOffline,
    isLoading: isLoading,
    isSending: isSending,
    errorText: errorText,
    message: message,
    isError: isError,
    lastSync: lastSync ?? this.lastSync,
  );
}
