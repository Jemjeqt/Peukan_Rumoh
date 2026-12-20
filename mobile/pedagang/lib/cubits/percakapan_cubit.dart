import 'dart:async';
import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../models/chat.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import '../utils/helpers.dart';
import 'chat_cubit.dart';
import 'percakapan_state.dart';

class PercakapanCubit extends Cubit<PercakapanState> {
  static const _interval = Duration(seconds: 10);

  final ApiService api;
  final LocalDb db;
  final ChatCubit daftar;
  final int partnerId;

  Timer? _timer;

  PercakapanCubit(this.api, this.db, this.daftar, this.partnerId)
    : super(const PercakapanState());

  String get _cacheKey => 'chat_$partnerId';

  Future<void> load() async {
    final cached = await db.read(_cacheKey);
    final riwayat = cached == null
        ? null
        : RiwayatChat.fromJson(jsonDecode(cached) as Map<String, dynamic>);

    emit(
      state.copyWith(
        partnerName: riwayat?.partnerName,
        pesanan: riwayat?.pesanan,
        pesan: riwayat?.pesan,
        isLoading: riwayat == null,
        lastSync: await db.lastSync(_cacheKey),
      ),
    );

    await sync();
    _timer = Timer.periodic(_interval, (_) => sync());
  }

  Future<void> sync() async {
    emit(state.copyWith(isLoading: state.isLoading));

    try {
      final body = await api.getChat(partnerId);
      await db.save(_cacheKey, jsonEncode(body));
      final riwayat = RiwayatChat.fromJson(body);
      final berubah = riwayat.pesan.length != state.pesan.length;

      emit(
        state.copyWith(
          partnerName: riwayat.partnerName,
          pesanan: riwayat.pesanan,
          pesan: riwayat.pesan,
          isOffline: false,
          lastSync: DateTime.now(),
        ),
      );
      if (berubah) daftar.sync();
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        emit(state.copyWith());
        return;
      }
      final offline = e.statusCode == 0;
      emit(
        state.copyWith(
          isOffline: offline ? true : null,
          errorText: state.pesan.isEmpty ? e.message : null,
          message: offline ? null : e.message,
          isError: !offline,
        ),
      );
    }
  }

  /// Mengembalikan true jika pesan terkirim, supaya kolom tulis dikosongkan.
  Future<bool> kirim(String isi) async {
    final teks = isi.trim();
    if (teks.isEmpty || state.isSending) return false;

    if (state.isOffline) {
      emit(state.copyWith(message: offlineWriteMessage, isError: true));
      return false;
    }

    emit(state.copyWith(isSending: true));
    try {
      await api.kirimChat(partnerId, teks);
      await sync();
      return true;
    } on ApiException catch (e) {
      emit(
        state.copyWith(
          isOffline: e.statusCode == 0 ? true : null,
          message: e.statusCode == 0 ? offlineWriteMessage : e.message,
          isError: true,
        ),
      );
      return false;
    }
  }

  @override
  Future<void> close() {
    _timer?.cancel();
    return super.close();
  }
}
