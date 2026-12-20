import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';

import '../models/transaksi.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import 'transaksi_state.dart';

class TransaksiCubit extends Cubit<TransaksiState> {
  final ApiService api;
  final LocalDb db;

  TransaksiCubit(this.api, this.db)
    : super(
        TransaksiState(bulan: DateFormat('yyyy-MM').format(DateTime.now())),
      );

  String _key(String? bulan, int page) => 'transaksi_${bulan ?? 'semua'}_$page';

  /// Cache per bulan dan halaman, sehingga yang pernah dibuka tetap terbaca
  /// saat offline.
  Future<void> load({int page = 1}) async {
    final key = _key(state.bulan, page);
    final cached = await db.read(key);

    emit(
      state.copyWith(
        halaman: cached == null
            ? null
            : HalamanTransaksi.fromJson(
                jsonDecode(cached) as Map<String, dynamic>,
              ),
        clearHalaman: cached == null,
        lastSync: await db.lastSync(key),
        isLoading: cached == null,
      ),
    );

    await sync(page: page);
  }

  Future<void> sync({int? page, bool notify = false}) async {
    final target = page ?? state.halaman?.page ?? 1;
    emit(state.copyWith(isLoading: state.isLoading, isSyncing: true));

    try {
      final body = await api.getTransaksi(target, bulan: state.bulan);
      await db.save(_key(state.bulan, target), jsonEncode(body));

      emit(
        state.copyWith(
          halaman: HalamanTransaksi.fromJson(body),
          lastSync: DateTime.now(),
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
      emit(
        state.copyWith(
          isOffline: offline ? true : null,
          errorText: state.halaman == null
              ? (offline
                    ? 'Belum ada data tersimpan untuk pilihan ini'
                    : e.message)
              : null,
          message: state.halaman != null && (notify || !offline)
              ? e.message
              : null,
          isError: true,
        ),
      );
    }
  }

  Future<void> setBulan(String? bulan) async {
    emit(
      state.copyWith(
        bulan: bulan,
        semuaBulan: bulan == null,
        clearHalaman: true,
      ),
    );
    await load();
  }

  Future<void> ke(int page) => load(page: page);

  void markOffline() => emit(state.copyWith(isOffline: true));

  void reset() =>
      emit(TransaksiState(bulan: DateFormat('yyyy-MM').format(DateTime.now())));
}
