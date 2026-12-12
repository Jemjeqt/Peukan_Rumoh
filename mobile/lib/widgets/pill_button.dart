import 'package:material_ui/material_ui.dart';

class PillButton extends StatelessWidget {
  final String label;
  final VoidCallback? onPressed;
  final bool isLoading;
  final bool outlined;

  const PillButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.isLoading = false,
    this.outlined = false,
  });

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final shape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(30),
    );
    const size = Size.fromHeight(56);
    final child = isLoading
        ? SizedBox(
            height: 22,
            width: 22,
            child: CircularProgressIndicator(
              strokeWidth: 2.5,
              color: outlined ? scheme.primary : scheme.onPrimary,
            ),
          )
        : Text(
            label,
            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
          );
    final action = isLoading ? null : onPressed;

    if (outlined) {
      return OutlinedButton(
        onPressed: action,
        style: OutlinedButton.styleFrom(
          minimumSize: size,
          shape: shape,
          foregroundColor: scheme.primary,
          side: BorderSide(color: scheme.primary, width: 1.2),
        ),
        child: child,
      );
    }
    return FilledButton(
      onPressed: action,
      style: FilledButton.styleFrom(minimumSize: size, shape: shape),
      child: child,
    );
  }
}
