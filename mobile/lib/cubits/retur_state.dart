import '../models/retur.dart';

class ReturState {
  final List<Retur> items;
  final int page;
  final int lastPage;
  final String? status; // filter
  final Retur? detail;
  final bool isLoading;
  final bool isLoadingMore;
  final bool isDetailLoading;
  final bool isSaving;
  final bool isOffline;
  final DateTime? lastSync;
  final String? errorText;
  final String? message;
  final bool isError;

  const ReturState({
    this.items = const [],
    this.page = 1,
    this.lastPage = 1,
    this.status,
    this.detail,
    this.isLoading = false,
    this.isLoadingMore = false,
    this.isDetailLoading = false,
    this.isSaving = false,
    this.isOffline = false,
    this.lastSync,
    this.errorText,
    this.message,
    this.isError = false,
  });

  bool get hasMore => page < lastPage;

  /// items, halaman, filter, detail, isOffline, dan lastSync bernilai tetap.
  /// Flag proses, errorText, message, dan isError kembali ke nilai awal jika
  /// tidak diisi. [clearStatus] menghapus filter, [clearDetail] menghapus detail.
  ReturState copyWith({
    List<Retur>? items,
    int? page,
    int? lastPage,
    String? status,
    bool clearStatus = false,
    Retur? detail,
    bool clearDetail = false,
    bool? isOffline,
    DateTime? lastSync,
    bool isLoading = false,
    bool isLoadingMore = false,
    bool isDetailLoading = false,
    bool isSaving = false,
    String? errorText,
    String? message,
    bool isError = false,
  }) {
    return ReturState(
      items: items ?? this.items,
      page: page ?? this.page,
      lastPage: lastPage ?? this.lastPage,
      status: clearStatus ? null : (status ?? this.status),
      detail: clearDetail ? null : (detail ?? this.detail),
      isOffline: isOffline ?? this.isOffline,
      lastSync: lastSync ?? this.lastSync,
      isLoading: isLoading,
      isLoadingMore: isLoadingMore,
      isDetailLoading: isDetailLoading,
      isSaving: isSaving,
      errorText: errorText,
      message: message,
      isError: isError,
    );
  }
}
