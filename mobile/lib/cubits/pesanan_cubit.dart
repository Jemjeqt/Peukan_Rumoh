import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../models/pesanan.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../utils/helpers.dart';
import 'pesanan_state.dart';

class PesananCubit extends Cubit<PesananState> {
  static const _listKey = 'pesanan_list';

  final ApiService api;
  final LocalDb db;

  /// Halaman pertama tanpa filter dari cache, untuk filter status saat offline.
  List<Pesanan> _cachedFirstPage = [];

  PesananCubit(this.api, this.db) : super(const PesananState());

  List<Pesanan> _parseItems(List raw) =>
      raw.map((e) => Pesanan.fromJson(e as Map<String, dynamic>)).toList();

  // ---------------- Daftar (offline-first) ----------------

  Future<void> load() async {
    final cached = await db.read(_listKey);
    _cachedFirstPage = cached == null
        ? []
        : _parseItems(jsonDecode(cached) as List);

    emit(
      state.copyWith(
        items: _cachedFirstPage,
        lastSync: await db.lastSync(_listKey),
        isLoading: _cachedFirstPage.isEmpty,
      ),
    );

    await sync();
  }

  Future<void> sync({bool notify = false}) async {
    emit(state.copyWith(isLoading: state.isLoading));

    try {
      final page = await api.getPesananPage(1, status: state.status);
      final rawItems = page['data'] as List;

      if (state.status == null) {
        await db.save(_listKey, jsonEncode(rawItems));
        _cachedFirstPage = _parseItems(rawItems);
      }

      emit(
        state.copyWith(
          items: _parseItems(rawItems),
          page: page['current_page'] as int,
          lastPage: page['last_page'] as int,
          lastSync: state.status == null ? DateTime.now() : null,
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

  List<Pesanan> _filterCache() => state.status == null
      ? _cachedFirstPage
      : _cachedFirstPage.where((o) => o.status == state.status).toList();

  Future<void> setStatus(String? status) async {
    emit(state.copyWith(status: status, clearStatus: status == null));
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
      final page = await api.getPesananPage(
        state.page + 1,
        status: state.status,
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
    final key = 'pesanan_$id';
    final cached = await db.read(key);

    emit(
      state.copyWith(
        detail: cached == null
            ? null
            : Pesanan.fromJson(jsonDecode(cached) as Map<String, dynamic>),
        clearDetail: cached == null,
        isDetailLoading: cached == null,
      ),
    );

    try {
      final data = await api.getPesananDetail(id);
      await db.save(key, jsonEncode(data));
      emit(state.copyWith(detail: Pesanan.fromJson(data), isOffline: false));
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

  // ---------------- Aksi (hanya online) ----------------

  Future<bool> prosesPesanan(int id) =>
      _aksi(id, () => api.prosesPesanan(id), 'Pesanan sedang diproses');

  Future<bool> siapDiambil(int id) =>
      _aksi(id, () => api.siapDiambil(id), 'Pesanan siap diambil kurir');

  Future<bool> _aksi(
    int id,
    Future<void> Function() action,
    String success,
  ) async {
    if (state.isOffline) {
      emit(state.copyWith(message: offlineWriteMessage, isError: true));
      return false;
    }

    emit(state.copyWith(isSaving: true));
    try {
      await action();
      emit(state.copyWith(message: success));
      await loadDetail(id);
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
        // Status di server mungkin sudah berubah (mis. dibatalkan otomatis).
        await loadDetail(id);
      }
      return false;
    }
  }

  void reset() {
    _cachedFirstPage = [];
    emit(const PesananState());
  }
}
