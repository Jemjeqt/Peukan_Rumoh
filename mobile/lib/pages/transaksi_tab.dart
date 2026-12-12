import 'package:material_ui/material_ui.dart';

import '../config/fitur.dart';
import '../widgets/segmen_kontrol.dart';
import 'ringkasan_view.dart';
import 'transaksi_page.dart';

class TransaksiTab extends StatelessWidget {
  const TransaksiTab({super.key});

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<int>(
      valueListenable: segmenTransaksi,
      builder: (context, segmen, _) {
        final kontrol = SegmenKontrol(
          labels: const ['Riwayat', 'Ringkasan'],
          index: segmen,
          onChanged: (i) => segmenTransaksi.value = i,
        );
        return segmen == 0
            ? TransaksiPage(segmen: kontrol)
            : RingkasanView(segmen: kontrol);
      },
    );
  }
}
