import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

/// Daftar langkah vertikal. Langkah yang sudah terjadi terisi dan menampilkan
/// waktunya, yang belum menampilkan "Belum".
class RiwayatWaktu extends StatelessWidget {
  final List<(String, DateTime?)> langkah;

  const RiwayatWaktu(this.langkah, {super.key});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final format = DateFormat('d MMM y, HH:mm', 'id_ID');

    return Column(
      children: [
        for (var i = 0; i < langkah.length; i++)
          IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SizedBox(
                  width: 24,
                  child: Column(
                    children: [
                      Container(
                        margin: const EdgeInsets.only(top: 3),
                        width: 12,
                        height: 12,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: langkah[i].$2 == null
                              ? scheme.surface
                              : scheme.primary,
                          border: Border.all(
                            color: langkah[i].$2 == null
                                ? scheme.outline
                                : scheme.primary,
                            width: 2,
                          ),
                        ),
                      ),
                      if (i < langkah.length - 1)
                        Expanded(
                          child: Container(
                            width: 2,
                            color: scheme.onSurface.withValues(alpha: 0.12),
                          ),
                        ),
                    ],
                  ),
                ),
                Expanded(
                  child: Padding(
                    padding: EdgeInsets.only(
                      bottom: i < langkah.length - 1 ? 14 : 0,
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          langkah[i].$1,
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                        Text(
                          langkah[i].$2 == null
                              ? 'Belum'
                              : format.format(langkah[i].$2!.toLocal()),
                          style: TextStyle(
                            fontSize: 12.5,
                            color: scheme.onSurfaceVariant,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}
