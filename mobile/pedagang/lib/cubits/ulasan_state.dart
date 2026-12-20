import '../models/ulasan.dart';

class UlasanState {
  final List<Ulasan> items;
  final RingkasanUlasan stats;
  final List<ProdukUlasan> products;
  final int page;
  final int lastPage;
  final int? rating; // filter bintang
  final int? productId; // filter produk
  final bool isLoading;
  final bool isLoadingMore;
  final bool isSaving;
  final bool isOffline;
  final DateTime? lastSync;
  final String? errorText;
  final String? message;
  final bool isError;

  const UlasanState({
    this.items = const [],
    this.stats = const RingkasanUlasan(),
    this.products = const [],
    this.page = 1,
    this.lastPage = 1,
    this.rating,
    this.productId,
    this.isLoading = false,
    this.isLoadingMore = false,
    this.isSaving = false,
    this.isOffline = false,
    this.lastSync,
    this.errorText,
    this.message,
    this.isError = false,
  });

  bool get hasMore => page < lastPage;

  /// items, stats, products, halaman, filter, isOffline, dan lastSync bernilai
  /// tetap. Flag proses, errorText, message, dan isError kembali ke nilai awal
  /// jika tidak diisi. [clearRating] dan [clearProduct] menghapus filter.
  UlasanState copyWith({
    List<Ulasan>? items,
    RingkasanUlasan? stats,
    List<ProdukUlasan>? products,
    int? page,
    int? lastPage,
    int? rating,
    bool clearRating = false,
    int? productId,
    bool clearProduct = false,
    bool? isOffline,
    DateTime? lastSync,
    bool isLoading = false,
    bool isLoadingMore = false,
    bool isSaving = false,
    String? errorText,
    String? message,
    bool isError = false,
  }) {
    return UlasanState(
      items: items ?? this.items,
      stats: stats ?? this.stats,
      products: products ?? this.products,
      page: page ?? this.page,
      lastPage: lastPage ?? this.lastPage,
      rating: clearRating ? null : (rating ?? this.rating),
      productId: clearProduct ? null : (productId ?? this.productId),
      isOffline: isOffline ?? this.isOffline,
      lastSync: lastSync ?? this.lastSync,
      isLoading: isLoading,
      isLoadingMore: isLoadingMore,
      isSaving: isSaving,
      errorText: errorText,
      message: message,
      isError: isError,
    );
  }
}
