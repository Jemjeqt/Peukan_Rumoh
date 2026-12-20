import '../models/chat.dart';

class ChatState {
  final List<Percakapan> items;
  final int unreadCount;
  final bool isLoading;
  final bool isOffline;
  final DateTime? lastSync;
  final String? errorText;
  final String? message;
  final bool isError;

  const ChatState({
    this.items = const [],
    this.unreadCount = 0,
    this.isLoading = false,
    this.isOffline = false,
    this.lastSync,
    this.errorText,
    this.message,
    this.isError = false,
  });

  /// items, unreadCount, isOffline, dan lastSync bernilai tetap. Flag proses,
  /// errorText, message, dan isError kembali ke nilai awal jika tidak diisi.
  ChatState copyWith({
    List<Percakapan>? items,
    int? unreadCount,
    bool? isOffline,
    DateTime? lastSync,
    bool isLoading = false,
    String? errorText,
    String? message,
    bool isError = false,
  }) => ChatState(
    items: items ?? this.items,
    unreadCount: unreadCount ?? this.unreadCount,
    isOffline: isOffline ?? this.isOffline,
    lastSync: lastSync ?? this.lastSync,
    isLoading: isLoading,
    errorText: errorText,
    message: message,
    isError: isError,
  );
}
