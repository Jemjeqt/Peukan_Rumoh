import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../models/produk.dart';
import '../models/upload_file.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../utils/helpers.dart';
import 'produk_state.dart';

class ProdukCubit extends Cubit<ProdukState> {
  static const _listKey = 'produk_list';
  static const _usedKey = 'produk_kategori';
  static const _formKey = 'produk_kategori_form';

  final ApiService api;
  final LocalDb db;

  /// Halaman pertama tanpa filter dari cache. Dipakai untuk mencari dan
  /// memfilter saat offline.
  List<Produk> _cachedFirstPage = [];

  ProdukCubit(this.api, this.db) : super(const ProdukState());

  List<Produk> _parseItems(List raw) =>
      raw.map((e) => Produk.fromJson(e as Map<String, dynamic>)).toList();

  List<String> _parseNames(String? raw) =>
      raw == null ? [] : (jsonDecode(raw) as List).cast<String>();

  // ---------------- Daftar (offline-first) ----------------

  Future<void> load() async {
    final cachedList = await db.read(_listKey);
    _cachedFirstPage = cachedList == null
        ? []
        : _parseItems(jsonDecode(cachedList) as List);

    emit(
      state.copyWith(
        items: _cachedFirstPage,
        usedCategories: _parseNames(await db.read(_usedKey)),
        lastSync: await db.lastSync(_listKey),
        isLoading: _cachedFirstPage.isEmpty,
      ),
    );

    await sync();
  }

  Future<void> sync({bool notify = false}) async {
    emit(state.copyWith(isLoading: state.isLoading));

    try {
      final page = await api.getProdukPage(
        1,
        search: state.search,
        category: state.category,
      );
      final rawItems = page['data'] as List;
      final isUnfiltered = state.search.isEmpty && state.category == null;

      if (isUnfiltered) {
        await db.save(_listKey, jsonEncode(rawItems));
        _cachedFirstPage = _parseItems(rawItems);
      }

      final used = await api.getKategoriDipakai();
      await db.save(_usedKey, jsonEncode(used));

      emit(
        state.copyWith(
          items: _parseItems(rawItems),
          page: page['current_page'] as int,
          lastPage: page['last_page'] as int,
          usedCategories: used,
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
      final offline = e.statusCode == 0;
      if (offline) {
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

  List<Produk> _filterCache() {
    final keyword = state.search.toLowerCase();
    return _cachedFirstPage.where((p) {
      final matchName =
          keyword.isEmpty || p.name.toLowerCase().contains(keyword);
      final matchCategory =
          state.category == null || p.category == state.category;
      return matchName && matchCategory;
    }).toList();
  }

  Future<void> setSearch(String keyword) async {
    emit(state.copyWith(search: keyword.trim()));
    await _applyFilter();
  }

  Future<void> setCategory(String? category) async {
    emit(state.copyWith(category: category, clearCategory: category == null));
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
      final page = await api.getProdukPage(
        state.page + 1,
        search: state.search,
        category: state.category,
      );
      emit(
        state.copyWith(
          items: [...state.items, ..._parseItems(page['data'] as List)],
          page: page['current_page'] as int,
          lastPage: page['last_page'] as int,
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

  // ---------------- Detail ----------------

  Future<void> loadDetail(int id) async {
    final key = 'produk_$id';
    final cached = await db.read(key);

    emit(
      state.copyWith(
        detail: cached == null
            ? null
            : ProdukDetail.fromJson(jsonDecode(cached) as Map<String, dynamic>),
        clearDetail: cached == null,
        isDetailLoading: cached == null,
      ),
    );

    try {
      final body = await api.getProdukDetail(id);
      await db.save(key, jsonEncode(body));
      emit(
        state.copyWith(detail: ProdukDetail.fromJson(body), isOffline: false),
      );
    } on ApiException catch (e) {
      if (e.statusCode == 401) return;
      emit(
        state.copyWith(
          isOffline: e.statusCode == 0 ? true : null,
          errorText: state.detail == null ? e.message : null,
          message: state.detail == null ? null : e.message,
          isError: true,
        ),
      );
    }
  }

  // ---------------- Kategori form ----------------

  Future<void> loadKategoriForm() async {
    emit(state.copyWith(formCategories: _parseNames(await db.read(_formKey))));

    try {
      final names = await api.getKategoriForm();
      await db.save(_formKey, jsonEncode(names));
      emit(state.copyWith(formCategories: names));
    } on ApiException {
      // Daftar kategori dari cache tetap dipakai.
    }
  }

  // ---------------- Tambah / ubah / hapus (hanya online) ----------------

  Future<bool> createProduk(Map<String, dynamic> fields, UploadFile? image) {
    return _write(() async {
      final id = await api.createProduk(fields);
      return _afterSave(id, image, 'Produk berhasil ditambahkan');
    });
  }

  Future<bool> updateProduk(
    int id,
    Map<String, dynamic> fields,
    UploadFile? image,
  ) {
    return _write(() async {
      await api.updateProduk(id, fields);
      return _afterSave(id, image, 'Produk berhasil diubah');
    });
  }

  Future<bool> deleteProduk(int id) {
    return _write(() async {
      await api.deleteProduk(id);
      await db.delete('produk_$id');
      return 'Produk berhasil dihapus';
    }, clearDetail: true);
  }

  /// Unggah gambar, lalu periksa apakah server menonaktifkan produk otomatis.
  Future<String> _afterSave(int id, UploadFile? image, String success) async {
    var warning = '';

    if (image != null) {
      try {
        await api.uploadGambarProduk(id, image);
      } on ApiException catch (e) {
        warning = ' Gambar gagal diunggah: ${e.message}.';
      }
    }

    final body = await api.getProdukDetail(id);
    final detail = ProdukDetail.fromJson(body);
    await db.save('produk_$id', jsonEncode(body));
    emit(state.copyWith(detail: detail));

    final reason = detail.produk.rejectionReason;
    if (reason != null && reason.isNotEmpty) {
      warning += ' Produk dinonaktifkan otomatis: $reason.';
    }
    return '$success.$warning'.replaceAll('..', '.');
  }

  Future<bool> _write(
    Future<String> Function() action, {
    bool clearDetail = false,
  }) async {
    if (state.isOffline) {
      emit(state.copyWith(message: offlineWriteMessage, isError: true));
      return false;
    }

    emit(state.copyWith(isSaving: true));
    try {
      final message = await action();
      emit(state.copyWith(message: message, clearDetail: clearDetail));
      await sync();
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

  /// Dipanggil saat logout.
  void reset() {
    _cachedFirstPage = [];
    emit(const ProdukState());
  }
}
