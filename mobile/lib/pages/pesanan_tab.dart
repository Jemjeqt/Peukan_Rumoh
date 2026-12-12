import 'package:material_ui/material_ui.dart';

import '../config/fitur.dart';
import '../widgets/segmen_kontrol.dart';
import 'pesanan_page.dart';
import 'retur_page.dart';

class PesananTab extends StatelessWidget {
  const PesananTab({super.key});

  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder<int>(
      valueListenable: segmenPesanan,
      builder: (context, segmen, _) {
        final kontrol = SegmenKontrol(
          labels: const ['Pesanan', 'Return'],
          index: segmen,
          onChanged: (i) => segmenPesanan.value = i,
        );
        return segmen == 0
            ? PesananPage(segmen: kontrol)
            : ReturPage(segmen: kontrol);
      },
    );
  }
}
