import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

/// Menampilkan status offline dan waktu sinkron terakhir.
class SyncStatusBar extends StatelessWidget {
  final bool isOffline;
  final bool isSyncing;
  final DateTime? lastSync;

  const SyncStatusBar({
    super.key,
    required this.isOffline,
    required this.isSyncing,
    required this.lastSync,
  });

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final time = lastSync == null
        ? 'belum pernah'
        : DateFormat('d MMM, HH:mm', 'id_ID').format(lastSync!.toLocal());

    final text = isSyncing
        ? 'Menyinkronkan...'
        : isOffline
        ? 'Offline. Data tersimpan per $time'
        : 'Terakhir sinkron $time';

    return Padding(
      padding: const EdgeInsets.only(top: 14),
      child: Row(
        children: [
          Icon(
            isOffline ? Icons.cloud_off_outlined : Icons.cloud_done_outlined,
            size: 16,
            color: scheme.onSurfaceVariant,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              text,
              style: TextStyle(fontSize: 12, color: scheme.onSurfaceVariant),
            ),
          ),
        ],
      ),
    );
  }
}
