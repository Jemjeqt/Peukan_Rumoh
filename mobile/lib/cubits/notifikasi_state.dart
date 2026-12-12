import '../models/notifikasi.dart';

class NotifikasiState {
  final List<Notifikasi> items;
  final int unreadCount;
  final int page;
  final int lastPage;
  final bool isLoading;
  final bool isLoadingMore;
  final bool isOffline;
  final DateTime? lastSync;
  final String? errorText;
  final String? message;
  final bool isError;

  const NotifikasiState({
    this.items = const [],
    this.unreadCount = 0,
    this.page = 1,
    this.lastPage = 1,
    this.isLoading = false,
    this.isLoadingMore = false,
    this.isOffline = false,
    this.lastSync,
    this.errorText,
    this.message,
    this.isError = false,
  });

  bool get hasMore => page < lastPage;

  /// items, unreadCount, halaman, isOffline, dan lastSync bernilai tetap.
  /// Flag proses, errorText, message, dan isError kembali ke nilai awal jika
  /// tidak diisi.
  NotifikasiState copyWith({
    List<Notifikasi>? items,
    int? unreadCount,
    int? page,
    int? lastPage,
    bool? isOffline,
    DateTime? lastSync,
    bool isLoading = false,
    bool isLoadingMore = false,
    String? errorText,
    String? message,
    bool isError = false,
  }) {
    return NotifikasiState(
      items: items ?? this.items,
      unreadCount: unreadCount ?? this.unreadCount,
      page: page ?? this.page,
      lastPage: lastPage ?? this.lastPage,
      isOffline: isOffline ?? this.isOffline,
      lastSync: lastSync ?? this.lastSync,
      isLoading: isLoading,
      isLoadingMore: isLoadingMore,
      errorText: errorText,
      message: message,
      isError: isError,
    );
  }
}
