import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

/// Bentuk mengikuti mockup v4, warna mengikuti palet Rimba di web Laravel.
/// Terang: latar hijau muda, kartu putih, tombol hijau rimba. Gelap: dibalik.
class AppTheme {
  static final ThemeData light = _build(
    brightness: Brightness.light,
    background: const Color(0xFFF2F5F2),
    card: Colors.white,
    ink: const Color(0xFF0F2B26),
    muted: const Color(0xFF5C6C66),
    onInk: Colors.white,
    accent: const Color(0xFF0E7C6B),
    line: const Color(0xFFDDE5E0),
  );

  static final ThemeData dark = _build(
    brightness: Brightness.dark,
    background: const Color(0xFF0A1512),
    card: const Color(0xFF13251F),
    ink: const Color(0xFFE4F1EC),
    muted: const Color(0xFF9DB0A8),
    onInk: const Color(0xFF0F2B26),
    accent: const Color(0xFF14937F),
    line: const Color(0xFF24403A),
  );

  static ThemeData _build({
    required Brightness brightness,
    required Color background,
    required Color card,
    required Color ink,
    required Color muted,
    required Color onInk,
    required Color accent,
    required Color line,
  }) {
    final scheme = ColorScheme(
      brightness: brightness,
      primary: accent,
      onPrimary: Colors.white,
      secondary: muted,
      onSecondary: onInk,
      error: brightness == Brightness.dark
          ? const Color(0xFFE5766E)
          : const Color(0xFFA8231B),
      onError: brightness == Brightness.dark
          ? const Color(0xFF3B0A06)
          : Colors.white,
      surface: card,
      onSurface: ink,
      onSurfaceVariant: muted,
      outline: line,
    );

    final base = ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: background,
    );

    return base.copyWith(
      textTheme: base.textTheme.apply(
        fontFamily: 'PlusJakartaSans',
        bodyColor: ink,
        displayColor: ink,
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0,
        iconTheme: IconThemeData(color: ink),
        systemOverlayStyle: brightness == Brightness.light
            ? SystemUiOverlayStyle.dark
            : SystemUiOverlayStyle.light,
      ),
      dialogTheme: DialogThemeData(backgroundColor: background),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: card,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 22,
          vertical: 18,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(30),
          borderSide: BorderSide.none,
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(30),
          borderSide: BorderSide.none,
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(30),
          borderSide: BorderSide(color: accent, width: 1.5),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(30),
          borderSide: BorderSide(color: scheme.error),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(30),
          borderSide: BorderSide(color: scheme.error, width: 1.5),
        ),
        hintStyle: TextStyle(color: muted),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: ink,
        contentTextStyle: TextStyle(color: onInk),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      ),
    );
  }
}

extension WarnaBlok on ColorScheme {
  bool get _gelap => brightness == Brightness.dark;

  Color get blok => _gelap ? const Color(0xFF1F4A40) : onSurface;
  Color get diBlok => _gelap ? Colors.white : surface;
  Color get pilNav => _gelap ? const Color(0xFFE4F1EC) : surface;
  Color get isiPilNav => _gelap ? const Color(0xFF0F2B26) : onSurface;
}
