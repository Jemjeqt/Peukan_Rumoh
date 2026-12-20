import '../models/dashboard.dart';

class DashboardState {
  final Dashboard? dashboard;
  final bool isLoading; // pertama kali, belum ada data
  final bool isSyncing;
  final bool isOffline;
  final DateTime? lastSync;
  final String? errorText;
  final String? message;
  final bool isError;

  const DashboardState({
    this.dashboard,
    this.isLoading = false,
    this.isSyncing = false,
    this.isOffline = false,
    this.lastSync,
    this.errorText,
    this.message,
    this.isError = false,
  });

  /// dashboard, isOffline, dan lastSync bernilai tetap. Sisanya kembali ke
  /// nilai awal jika tidak diisi.
  DashboardState copyWith({
    Dashboard? dashboard,
    bool? isOffline,
    DateTime? lastSync,
    bool isLoading = false,
    bool isSyncing = false,
    String? errorText,
    String? message,
    bool isError = false,
  }) {
    return DashboardState(
      dashboard: dashboard ?? this.dashboard,
      isOffline: isOffline ?? this.isOffline,
      lastSync: lastSync ?? this.lastSync,
      isLoading: isLoading,
      isSyncing: isSyncing,
      errorText: errorText,
      message: message,
      isError: isError,
    );
  }
}
