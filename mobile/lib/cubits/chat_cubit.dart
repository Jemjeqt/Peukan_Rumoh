import 'dart:async';
import 'dart:convert';

import 'package:flutter_bloc/flutter_bloc.dart';

import '../models/chat.dart';
import '../services/api_service.dart';
import '../services/local_db.dart';
import 'chat_state.dart';

class ChatCubit extends Cubit<ChatState> {
  static const _cacheKey = 'chat_daftar';
  static const _interval = Duration(seconds: 30);

  final ApiService api;
  final LocalDb db;

  Timer? _timer;

  ChatCubit(this.api, this.db) : super(const ChatState());

  Future<void> load() async {
    final cached = await db.read(_cacheKey);
    final daftar = cached == null
        ? null
        : DaftarPercakapan.fromJson(jsonDecode(cached) as Map<String, dynamic>);

    emit(
      state.copyWith(
        items: daftar?.items,
        unreadCount: daftar?.unreadCount,
        lastSync: await db.lastSync(_cacheKey),
        isLoading: daftar == null,
      ),
    );

    await sync();
    _timer?.cancel();
    _timer = Timer.periodic(_interval, (_) => sync(announce: true));
  }

  /// [announce] true = tampilkan SnackBar jika ada pesan baru.
  Future<void> sync({bool announce = false}) async {
    emit(state.copyWith(isLoading: state.isLoading));

    try {
      final body = await api.getChats();
      await db.save(_cacheKey, jsonEncode(body));
      final daftar = DaftarPercakapan.fromJson(body);

      final adaBaru = announce && daftar.unreadCount > state.unreadCount;
      emit(
        state.copyWith(
          items: daftar.items,
          unreadCount: daftar.unreadCount,
          lastSync: DateTime.now(),
          isOffline: false,
          message: adaBaru
              ? 'Pesan baru dari ${daftar.items.firstWhere((p) => p.unreadCount > 0).partnerName}'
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

  void markOffline() => emit(state.copyWith(isOffline: true));

  void reset() {
    _timer?.cancel();
    emit(const ChatState());
  }

  @override
  Future<void> close() {
    _timer?.cancel();
    return super.close();
  }
}
