import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../models/profil.dart';
import '../models/upload_file.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../utils/helpers.dart';
import 'profil_state.dart';

class ProfilCubit extends Cubit<ProfilState> {
  static const _cacheKey = 'profil';

  final ApiService api;
  final LocalDb db;

  ProfilCubit(this.api, this.db) : super(const ProfilState());

  Future<void> load() async {
    final cached = await db.read(_cacheKey);
    emit(
      state.copyWith(
        profil: cached == null
            ? null
            : Profil.fromJson(jsonDecode(cached) as Map<String, dynamic>),
        isLoading: cached == null,
      ),
    );

    await sync();
  }

  Future<void> sync() async {
    try {
      final data = await api.getProfil();
      await db.save(_cacheKey, jsonEncode(data));
      emit(state.copyWith(profil: Profil.fromJson(data), isOffline: false));
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        emit(state.copyWith());
        return;
      }
      final offline = e.statusCode == 0;
      emit(
        state.copyWith(
          isOffline: offline ? true : null,
          errorText: state.profil == null ? e.message : null,
          message: state.profil == null || offline ? null : e.message,
          isError: true,
        ),
      );
    }
  }

  void markOffline() => emit(state.copyWith(isOffline: true));

  /// [fields] berisi name, email, phone, address, store_name, store_description.
  Future<bool> simpan(Map<String, String> fields, UploadFile? logo) async {
    return _tulis(() async {
      final data = await api.simpanProfil(fields, logo);
      await db.save(_cacheKey, jsonEncode(data));
      emit(state.copyWith(profil: Profil.fromJson(data)));
      return 'Profil berhasil diperbarui';
    });
  }

  Future<bool> ubahPassword(String lama, String baru, String konfirmasi) {
    return _tulis(() async {
      await api.ubahPassword(lama, baru, konfirmasi);
      return 'Password berhasil diubah';
    });
  }

  Future<bool> _tulis(Future<String> Function() action) async {
    if (state.isOffline) {
      emit(state.copyWith(message: offlineWriteMessage, isError: true));
      return false;
    }

    emit(state.copyWith(isSaving: true));
    try {
      final pesan = await action();
      emit(state.copyWith(message: pesan));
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

  void reset() => emit(const ProfilState());
}
