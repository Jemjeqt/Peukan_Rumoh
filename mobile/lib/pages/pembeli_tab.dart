import 'package:material_ui/material_ui.dart';

import '../config/fitur.dart';
import '../widgets/segmen_kontrol.dart';
import 'chat_view.dart';
import 'ulasan_page.dart';

class PembeliTab extends StatelessWidget {
  const PembeliTab({super.key});

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<int>(
      valueListenable: segmenPembeli,
      builder: (context, segmen, _) {
        final kontrol = SegmenKontrol(
          labels: const ['Pesan', 'Ulasan'],
          index: segmen,
          onChanged: (i) => segmenPembeli.value = i,
        );
        return segmen == 0
            ? ChatView(segmen: kontrol)
            : UlasanView(segmen: kontrol);
      },
    );
  }
}
