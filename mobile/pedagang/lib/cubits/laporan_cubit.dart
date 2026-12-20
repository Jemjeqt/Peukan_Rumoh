import 'dart:io';

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:open_filex/open_filex.dart';
import 'package:path_provider/path_provider.dart';

import '../services/api_service.dart';
import '../services/pref_service.dart';
import '../utils/helpers.dart';
import 'laporan_state.dart';

class LaporanCubit extends Cubit<LaporanState> {
  final ApiService api;
  final PrefService prefs;

  bool isOffline = false;

  LaporanCubit(this.api, this.prefs) : super(const LaporanState());

  /// Memulihkan laporan terakhir jika berkasnya masih ada di ponsel.
  void load() {
    final path = prefs.laporanPath;
    if (path != null && File(path).existsSync()) {
      emit(state.copyWith(path: path, waktu: prefs.laporanWaktu));
    }
  }

  void markOffline(bool value) => isOffline = value;

  Future<void> unduh() async {
    if (isOffline) {
      emit(state.copyWith(message: offlineWriteMessage, isError: true));
      return;
    }

    emit(state.copyWith(isDownloading: true));
    try {
      final laporan = await api.unduhLaporan();
      final folder = await getApplicationDocumentsDirectory();
      final file = File(
        '${folder.path}${Platform.pathSeparator}${laporan.fileName}',
      );
      await file.writeAsBytes(laporan.bytes, flush: true);

      final waktu = DateTime.now();
      await prefs.saveLaporan(file.path, waktu);
      emit(
        state.copyWith(
          path: file.path,
          waktu: waktu,
          message: 'Laporan berhasil diunduh',
        ),
      );

      await buka();
    } on ApiException catch (e) {
      if (e.statusCode == 0) isOffline = true;
      emit(state.copyWith(message: e.message, isError: true));
    } on FileSystemException {
      emit(
        state.copyWith(
          message: 'Laporan tidak bisa disimpan di ponsel',
          isError: true,
        ),
      );
    }
  }

  Future<void> buka() async {
    final path = state.path;
    if (path == null || !File(path).existsSync()) {
      emit(
        state.copyWith(
          clearLaporan: true,
          message: 'Berkas laporan tidak ditemukan, unduh ulang',
          isError: true,
        ),
      );
      return;
    }

    final hasil = await OpenFilex.open(path, type: 'application/pdf');
    if (hasil.type == ResultType.noAppToOpen) {
      emit(
        state.copyWith(
          message:
              'Tidak ada aplikasi PDF terpasang. Berkas tersimpan di ${state.fileName}',
          isError: true,
        ),
      );
    } else if (hasil.type != ResultType.done) {
      emit(state.copyWith(message: 'Laporan tidak bisa dibuka', isError: true));
    }
  }

  /// Dipanggil saat logout: laporan berisi data penjualan pedagang.
  Future<void> reset() async {
    final path = state.path ?? prefs.laporanPath;
    emit(const LaporanState());
    if (path != null) {
      final file = File(path);
      if (await file.exists()) await file.delete();
    }
  }
}
