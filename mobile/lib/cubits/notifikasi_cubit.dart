import 'dart:async';
import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../models/notifikasi.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../utils/helpers.dart';
import 'notifikasi_state.dart';

class NotifikasiCubit extends Cubit<NotifikasiState> {
  static const _cacheKey = 'notifikasi';
  static const _interval = Duration(seconds: 30);

  final ApiService api;
  final LocalDb db;

  Timer? _timer;

  NotifikasiCubit(this.api, this.db) : super(const NotifikasiState());

  Future<void> load() async {
    final cached = await db.read(_cacheKey);
    final halaman = cached == null
        ? null
        : HalamanNotifikasi.fromJson(
            jsonDecode(cached) as Map<String, dynamic>,
          );

    emit(
      state.copyWith(
        items: halaman?.items,
        unreadCount: halaman?.unreadCount,
        lastSync: await db.lastSync(_cacheKey),
        isLoading: halaman == null,
      ),
    );

    await sync();
    startPolling();
  }

  /// Memeriksa notifikasi baru tiap 30 detik selama aplikasi terbuka.
  void startPolling() {
    _timer?.cancel();
    _timer = Timer.periodic(_interval, (_) => sync(announce: true));
  }

  /// [announce] true = tampilkan SnackBar jika ada notifikasi baru.
  Future<void> sync({bool announce = false}) async {
    emit(state.copyWith(isLoading: state.isLoading));

    try {
      final body = await api.getNotifikasi(1);
      await db.save(_cacheKey, jsonEncode(body));
      final halaman = HalamanNotifikasi.fromJson(body);

      final adaBaru = announce && halaman.unreadCount > state.unreadCount;
      emit(
        state.copyWith(
          items: halaman.items,
          unreadCount: halaman.unreadCount,
          page: halaman.page,
          lastPage: halaman.lastPage,
          lastSync: DateTime.now(),
          isOffline: false,
          message: adaBaru
              ? halaman.items
                    .firstWhere(
                      (n) => !n.isRead,
                      orElse: () => halaman.items.first,
                    )
                    .message
              : null,
        ),
      );
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        emit(state.copyWith());
        return;
      }
      final offline = e.statusCode == 0;
      emit(
        state.copyWith(
          isOffline: offline ? true : null,
          errorText: state.items.isEmpty ? e.message : null,
          message: announce || offline ? null : e.message,
          isError: true,
        ),
      );
    }
  }

  Future<void> loadMore() async {
    if (!state.hasMore || state.isLoadingMore || state.isOffline) return;
    emit(state.copyWith(isLoadingMore: true));

    try {
      final halaman = HalamanNotifikasi.fromJson(
        await api.getNotifikasi(state.page + 1),
      );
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

  /// Menandai satu notifikasi dibaca. Saat offline tidak diubah, karena
  /// status baca harus tersimpan di server.
  Future<void> baca(Notifikasi notifikasi) async {
    if (notifikasi.isRead || state.isOffline) return;

    try {
      await api.bacaNotifikasi(notifikasi.id);
      emit(
        state.copyWith(
          items: [
            for (final n in state.items)
              n.id == notifikasi.id ? n.sudahDibaca() : n,
          ],
          unreadCount: state.unreadCount > 0 ? state.unreadCount - 1 : 0,
        ),
      );
    } on ApiException catch (e) {
      emit(
        state.copyWith(
          isOffline: e.statusCode == 0 ? true : null,
          message: e.statusCode == 0 ? null : e.message,
          isError: true,
        ),
      );
    }
  }

  Future<void> bacaSemua() async {
    if (state.isOffline) {
      emit(state.copyWith(message: offlineWriteMessage, isError: true));
      return;
    }

    try {
      await api.bacaSemuaNotifikasi();
      emit(
        state.copyWith(
          items: [for (final n in state.items) n.sudahDibaca()],
          unreadCount: 0,
          message: 'Semua notifikasi ditandai sudah dibaca',
        ),
      );
    } on ApiException catch (e) {
      emit(
        state.copyWith(
          isOffline: e.statusCode == 0 ? true : null,
          message: e.statusCode == 0 ? offlineWriteMessage : e.message,
          isError: true,
        ),
      );
    }
  }

  void reset() {
    _timer?.cancel();
    emit(const NotifikasiState());
  }

  @override
  Future<void> close() {
    _timer?.cancel();
    return super.close();
  }
}
