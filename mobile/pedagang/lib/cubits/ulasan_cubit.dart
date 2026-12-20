import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../models/ulasan.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../utils/helpers.dart';
import 'ulasan_state.dart';

class UlasanCubit extends Cubit<UlasanState> {
  static const _cacheKey = 'ulasan_awal';

  final ApiService api;
  final LocalDb db;

  /// Halaman pertama tanpa filter dari cache, untuk filter saat offline.
  List<Ulasan> _cachedFirstPage = [];

  UlasanCubit(this.api, this.db) : super(const UlasanState());

  // ---------------- Daftar (offline-first) ----------------

  Future<void> load() async {
    final cached = await db.read(_cacheKey);
    final halaman = cached == null
        ? null
        : HalamanUlasan.fromJson(jsonDecode(cached) as Map<String, dynamic>);
    _cachedFirstPage = halaman?.items ?? [];

    emit(
      state.copyWith(
        items: _cachedFirstPage,
        stats: halaman?.stats,
        products: halaman?.products,
        lastSync: await db.lastSync(_cacheKey),
        isLoading: halaman == null,
      ),
    );

    await sync();
  }

  Future<void> sync({bool notify = false}) async {
    emit(state.copyWith(isLoading: state.isLoading));

    try {
      final body = await api.getUlasan(
        1,
        rating: state.rating,
        productId: state.productId,
      );
      final halaman = HalamanUlasan.fromJson(body);
      final isUnfiltered = state.rating == null && state.productId == null;

      if (isUnfiltered) {
        await db.save(_cacheKey, jsonEncode(body));
        _cachedFirstPage = halaman.items;
      }

      emit(
        state.copyWith(
          items: halaman.items,
          stats: halaman.stats,
          products: halaman.products,
          page: halaman.page,
          lastPage: halaman.lastPage,
          lastSync: isUnfiltered ? DateTime.now() : null,
          isOffline: false,
          message: notify ? 'Data berhasil disinkronkan' : null,
        ),
      );
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        emit(state.copyWith());
        return;
      }
      if (e.statusCode == 0) {
        emit(
          state.copyWith(
            items: _filterCache(),
            isOffline: true,
            message: notify ? e.message : null,
            isError: true,
          ),
        );
      } else {
        emit(
          state.copyWith(
            errorText: state.items.isEmpty ? e.message : null,
            message: e.message,
            isError: true,
          ),
        );
      }
    }
  }

  List<Ulasan> _filterCache() => _cachedFirstPage.where((u) {
    final matchRating = state.rating == null || u.rating == state.rating;
    final matchProduct =
        state.productId == null || u.productId == state.productId;
    return matchRating && matchProduct;
  }).toList();

  Future<void> setRating(int? rating) async {
    emit(state.copyWith(rating: rating, clearRating: rating == null));
    await _applyFilter();
  }

  Future<void> setProduct(int? productId) async {
    emit(state.copyWith(productId: productId, clearProduct: productId == null));
    await _applyFilter();
  }

  Future<void> _applyFilter() async {
    if (state.isOffline) {
      emit(state.copyWith(items: _filterCache()));
    } else {
      await sync();
    }
  }

  Future<void> loadMore() async {
    if (!state.hasMore || state.isLoadingMore || state.isOffline) return;
    emit(state.copyWith(isLoadingMore: true));

    try {
      final body = await api.getUlasan(
        state.page + 1,
        rating: state.rating,
        productId: state.productId,
      );
      final halaman = HalamanUlasan.fromJson(body);
      emit(
        state.copyWith(
          items: [...state.items, ...halaman.items],
          page: halaman.page,
          lastPage: halaman.lastPage,
        ),
      );
    } on ApiException catch (e) {
      emit(
        state.copyWith(
          isOffline: e.statusCode == 0 ? true : null,
          message: e.message,
          isError: true,
        ),
      );
    }
  }

  void markOffline() => emit(state.copyWith(isOffline: true));

  // ---------------- Balas (hanya online) ----------------

  Future<bool> balas(int id, String balasan) async {
    if (state.isOffline) {
      emit(state.copyWith(message: offlineWriteMessage, isError: true));
      return false;
    }

    emit(state.copyWith(isSaving: true));
    try {
      final data = await api.balasUlasan(id, balasan);
      final waktu = DateTime.tryParse('${data['replied_at']}');
      emit(
        state.copyWith(
          items: [
            for (final u in state.items)
              u.id == id ? u.withReply(balasan, waktu) : u,
          ],
          message: 'Balasan disimpan',
        ),
      );
      return true;
    } on ApiException catch (e) {
      if (e.statusCode == 0) {
        emit(
          state.copyWith(
            isOffline: true,
            message: offlineWriteMessage,
            isError: true,
          ),
        );
      } else {
        emit(state.copyWith(message: e.message, isError: true));
      }
      return false;
    }
  }

  void reset() {
    _cachedFirstPage = [];
    emit(const UlasanState());
  }
}
