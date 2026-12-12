import '../models/produk.dart';

class ProdukState {
  final List<Produk> items;
  final int page;
  final int lastPage;
  final String search;
  final String? category;
  final List<String> usedCategories; // chip filter di daftar
  final List<String> formCategories; // dropdown di form
  final ProdukDetail? detail;
  final bool isLoading; // pertama kali, belum ada data
  final bool isLoadingMore;
  final bool isDetailLoading;
  final bool isSaving;
  final bool isOffline;
  final DateTime? lastSync;
  final String? errorText;
  final String? message;
  final bool isError;

  const ProdukState({
    this.items = const [],
    this.page = 1,
    this.lastPage = 1,
    this.search = '',
    this.category,
    this.usedCategories = const [],
    this.formCategories = const [],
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

  /// items, halaman, filter, kategori, detail, isOffline, dan lastSync
  /// bernilai tetap. Flag proses, errorText, message, dan isError kembali
  /// ke nilai awal jika tidak diisi. [clearCategory] menghapus filter kategori.
  ProdukState copyWith({
    List<Produk>? items,
    int? page,
    int? lastPage,
    String? search,
    String? category,
    bool clearCategory = false,
    List<String>? usedCategories,
    List<String>? formCategories,
    ProdukDetail? detail,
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
    return ProdukState(
      items: items ?? this.items,
      page: page ?? this.page,
      lastPage: lastPage ?? this.lastPage,
      search: search ?? this.search,
      category: clearCategory ? null : (category ?? this.category),
      usedCategories: usedCategories ?? this.usedCategories,
      formCategories: formCategories ?? this.formCategories,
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
