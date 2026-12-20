import 'package:material_ui/material_ui.dart';

import 'pill_button.dart';

/// Tampilan kosong atau gagal-muat, dengan tombol coba lagi (opsional).
class InfoView extends StatelessWidget {
  final IconData icon;
  final String text;
  final VoidCallback? onRetry;

  const InfoView({
    super.key,
    required this.icon,
    required this.text,
    this.onRetry,
  });

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 44, color: muted),
            const SizedBox(height: 12),
            Text(
              text,
              textAlign: TextAlign.center,
              style: TextStyle(color: muted),
            ),
            if (onRetry != null) ...[
              const SizedBox(height: 16),
              SizedBox(
                width: 180,
                child: PillButton(
                  label: 'Coba lagi',
                  outlined: true,
                  onPressed: onRetry,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
