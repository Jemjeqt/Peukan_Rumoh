import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../models/dashboard.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import 'dashboard_state.dart';

class DashboardCubit extends Cubit<DashboardState> {
  static const _cacheKey = 'dashboard';

  final ApiService api;
  final LocalDb db;

  DashboardCubit(this.api, this.db) : super(const DashboardState());

  /// Tampilkan cache dulu, lalu sinkron dengan server.
  Future<void> load() async {
    final cached = await db.read(_cacheKey);
    final lastSync = await db.lastSync(_cacheKey);

    emit(
      state.copyWith(
        dashboard: cached == null
            ? null
            : Dashboard.fromJson(jsonDecode(cached) as Map<String, dynamic>),
        lastSync: lastSync,
        isLoading: cached == null,
      ),
    );

    await sync();
  }

  Future<void> sync({bool notify = false}) async {
    emit(state.copyWith(isLoading: state.isLoading, isSyncing: true));

    try {
      final data = await api.getDashboard();
      await db.save(_cacheKey, jsonEncode(data));

      emit(
        state.copyWith(
          dashboard: Dashboard.fromJson(data),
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
          errorText: state.dashboard == null ? e.message : null,
          message: notify || !offline ? e.message : null,
          isError: true,
        ),
      );
    }
  }

  void markOffline() => emit(state.copyWith(isOffline: true));

  /// Dipanggil saat logout agar data pedagang lama tidak tampil di akun lain.
  void reset() => emit(const DashboardState());
}
