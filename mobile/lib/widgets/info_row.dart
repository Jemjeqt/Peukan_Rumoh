import 'package:material_ui/material_ui.dart';

import 'ikon_keterangan.dart';

/// Baris label (abu) di kiri dan nilai (tebal) di kanan.
class InfoRow extends StatelessWidget {
  final String label;
  final String value;
  final bool strong;
  final String? keterangan;

  const InfoRow(
    this.label,
    this.value, {
    super.key,
    this.strong = false,
    this.keterangan,
  });

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: TextStyle(color: muted)),
          if (keterangan != null) IkonKeterangan(keterangan!),
          const SizedBox(width: 16),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(
                fontWeight: FontWeight.w800,
                fontSize: strong ? 18 : 14,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
