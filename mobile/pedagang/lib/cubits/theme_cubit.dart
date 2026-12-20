import 'package:material_ui/material_ui.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../services/pref_service.dart';

/// Pilihan tema disimpan di SharedPreferences.
class ThemeCubit extends Cubit<ThemeMode> {
  final PrefService prefs;

  ThemeCubit(this.prefs)
    : super(prefs.themeMode == 'dark' ? ThemeMode.dark : ThemeMode.light);

  bool get isDark => state == ThemeMode.dark;

  Future<void> toggleTheme() async {
    final mode = isDark ? ThemeMode.light : ThemeMode.dark;
    emit(mode);
    await prefs.saveTheme(mode.name);
  }
}
