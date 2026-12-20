import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

/// State: true = ada jaringan, false = tidak ada.
class ConnectivityCubit extends Cubit<bool> {
  StreamSubscription<List<ConnectivityResult>>? _subscription;

  ConnectivityCubit() : super(true);

  bool _hasNetwork(List<ConnectivityResult> results) =>
      results.any((result) => result != ConnectivityResult.none);

  Future<void> startMonitoring() async {
    emit(_hasNetwork(await Connectivity().checkConnectivity()));
    _subscription = Connectivity().onConnectivityChanged.listen(
      (results) => emit(_hasNetwork(results)),
    );
  }

  @override
  Future<void> close() {
    _subscription?.cancel();
    return super.close();
  }
}
