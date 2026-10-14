import 'package:flutter/material.dart';

/// Colours sampled from the NurseryFlow reference app.
class AppColors {
  AppColors._();

  static const Color primary = Color(0xFF106E69);
  static const Color primaryDark = Color(0xFF0B5F5A);
  static const Color heroStart = Color(0xFF0B4F4D);
  static const Color heroEnd = Color(0xFF0D6D68);
  static const Color navBar = Color(0xFF073B3C);
  static const Color navSelected = Color(0xFF2D5653);
  static const Color ink = Color(0xFF13201E);
  static const Color muted = Color(0xFF6B7280);
  static const Color pageBg = Color(0xFFECEEF0);
  static const Color loginBg = Color(0xFFF3EEE7);
  static const Color card = Colors.white;
  static const Color border = Color(0xFFE3E6E8);
  static const Color accentOrange = Color(0xFFF0A35E);
  static const Color chipMint = Color(0xFFD4FAF6);
  static const Color chipSand = Color(0xFFE7DBC8);
}

/// Pastel tile + icon colour pairs used for quick actions, stats and menu icons.
class Tone {
  const Tone(this.bg, this.fg);

  final Color bg;
  final Color fg;

  static const green = Tone(Color(0xFFE8F6F1), Color(0xFF13896F));
  static const blue = Tone(Color(0xFFEAF3FE), Color(0xFF3180E2));
  static const amber = Tone(Color(0xFFFEF4E2), Color(0xFFE59828));
  static const pink = Tone(Color(0xFFFDEDF3), Color(0xFFD9467C));
  static const purple = Tone(Color(0xFFF1EDFD), Color(0xFF6B3ADE));
  static const teal = Tone(Color(0xFFE3F1F0), Color(0xFF106E69));
  static const red = Tone(Color(0xFFFDECEC), Color(0xFFD64545));
  static const orange = Tone(Color(0xFFFDEEE3), Color(0xFFD9772B));
  static const slate = Tone(Color(0xFFEDEFF2), Color(0xFF52606D));

  /// Colour family for a daily-log module (matches the reference quick-action grid).
  static Tone forModule(String key) => switch (key) {
    'attendance' || 'diapers' || 'photos' || 'potties' || 'baths' => green,
    'messages' ||
    'healths' ||
    'medicines' ||
    'vaccines' ||
    'doctor-visits' ||
    'heights' ||
    'weights' ||
    'head-sizes' ||
    'temperatures' ||
    'teethings' => blue,
    'medicine-reminders' || 'cups' || 'needs' || 'solids' => amber,
    'bottles' || 'pumpings' => pink,
    'incident-reports' => red,
    _ => purple,
  };
}

class AppTheme {
  AppTheme._();

  static ThemeData light() {
    final scheme = ColorScheme.fromSeed(seedColor: AppColors.primary, primary: AppColors.primary, surface: Colors.white);

    final outline = OutlineInputBorder(
      borderRadius: BorderRadius.circular(12),
      borderSide: const BorderSide(color: AppColors.border),
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: AppColors.pageBg,
      textTheme: Typography.blackMountainView.apply(bodyColor: AppColors.ink, displayColor: AppColors.ink),
      appBarTheme: const AppBarTheme(
        backgroundColor: Colors.white,
        foregroundColor: AppColors.ink,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0.5,
        centerTitle: false,
        titleTextStyle: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: AppColors.ink),
      ),
      cardTheme: CardThemeData(
        color: Colors.white,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        margin: EdgeInsets.zero,
        shadowColor: Colors.black12,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        border: outline,
        enabledBorder: outline,
        focusedBorder: outline.copyWith(borderSide: const BorderSide(color: AppColors.primary, width: 1.6)),
        errorBorder: outline.copyWith(borderSide: BorderSide(color: scheme.error)),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 15),
        labelStyle: const TextStyle(color: AppColors.muted, fontWeight: FontWeight.w600),
        hintStyle: const TextStyle(color: Color(0xFF9AA3AB)),
        prefixIconColor: AppColors.muted,
        suffixIconColor: AppColors.muted,
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AppColors.primary,
          foregroundColor: Colors.white,
          minimumSize: const Size(64, 50),
          textStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.primary,
          minimumSize: const Size(64, 48),
          side: const BorderSide(color: AppColors.border),
          backgroundColor: Colors.white,
          textStyle: const TextStyle(fontWeight: FontWeight.w700),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: AppColors.primary,
          textStyle: const TextStyle(fontWeight: FontWeight.w700),
        ),
      ),
      floatingActionButtonTheme: FloatingActionButtonThemeData(
        backgroundColor: AppColors.primary,
        foregroundColor: Colors.white,
        extendedTextStyle: const TextStyle(fontWeight: FontWeight.w700),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: Colors.white,
        selectedColor: Tone.teal.bg,
        side: const BorderSide(color: AppColors.border),
        labelStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12, color: AppColors.ink),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      ),
      checkboxTheme: CheckboxThemeData(
        fillColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? AppColors.primary : null),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(4)),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        showDragHandle: false,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      ),
      dialogTheme: const DialogThemeData(backgroundColor: Colors.white, surfaceTintColor: Colors.transparent),
      dividerTheme: const DividerThemeData(color: Color(0xFFEEF0F2), space: 1),
      listTileTheme: const ListTileThemeData(contentPadding: EdgeInsets.symmetric(horizontal: 14)),
      snackBarTheme: const SnackBarThemeData(behavior: SnackBarBehavior.floating),
      progressIndicatorTheme: const ProgressIndicatorThemeData(color: AppColors.primary),
      pageTransitionsTheme: const PageTransitionsTheme(builders: {TargetPlatform.android: FadeForwardsPageTransitionsBuilder()}),
    );
  }

  /// The reference app is light-only.
  static ThemeData dark() => light();
}
