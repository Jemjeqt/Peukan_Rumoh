import 'package:material_ui/material_ui.dart';

/// Ikon "i" kecil. Diketuk (di HP) atau di-hover (di desktop) menampilkan [teks]
/// sebagai gelembung. Area ketuknya lebih besar dari ikonnya.
class IkonKeterangan extends StatelessWidget {
  final String teks;
  final Color? warna;

  const IkonKeterangan(this.teks, {super.key, this.warna});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final garis = warna ?? scheme.onSurfaceVariant.withValues(alpha: 0.7);

    return Tooltip(
      message: teks,
      triggerMode: TooltipTriggerMode.tap,
      showDuration: const Duration(seconds: 5),
      constraints: const BoxConstraints(maxWidth: 260),
      margin: const EdgeInsets.symmetric(horizontal: 24),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
      decoration: BoxDecoration(
        color: scheme.surface,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.18),
            blurRadius: 24,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      textStyle: TextStyle(
        fontFamily: 'PlusJakartaSans',
        color: scheme.onSurface,
        fontSize: 12.5,
        height: 1.45,
      ),
      child: SizedBox(
        width: 32,
        height: 24,
        child: Center(
          child: Container(
            width: 11,
            height: 11,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              border: Border.all(color: garis, width: 1),
            ),
            child: Text(
              'i',
              style: TextStyle(
                color: garis,
                fontSize: 7.5,
                fontWeight: FontWeight.w800,
                height: 1,
              ),
            ),
          ),
        ),
      ),
    );
  }
}
