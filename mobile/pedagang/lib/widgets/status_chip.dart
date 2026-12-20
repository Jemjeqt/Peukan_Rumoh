import 'package:material_ui/material_ui.dart';

enum _Nada { ok, peringatan, buruk, info, netral }

/// Chip kapital gaya v4: terisi untuk status yang perlu tindakan, bingkai
/// untuk status lain. Warna mengikuti makna status (palet Rimba di web).
class StatusChip extends StatelessWidget {
  final String label;
  final bool filled;

  const StatusChip(this.label, {super.key, this.filled = false});

  static const _hijau = Color(0xFF0E7C6B);
  static const _kunyit = Color(0xFFC98A12);
  static const _merah = Color(0xFFA8231B);
  static const _biru = Color(0xFF2C5C93);

  _Nada _nada() {
    final teks = label.toLowerCase();
    bool memuat(List<String> kata) => kata.any(teks.contains);

    if (memuat(['habis', 'batal', 'tolak', 'kritis'])) return _Nada.buruk;
    if (memuat(['menipis', 'sisa', 'menunggu', 'diproses', 'segera'])) {
      return _Nada.peringatan;
    }
    if (memuat(['dikembalikan', 'refund', 'pengganti'])) return _Nada.info;
    if (memuat(['nonaktif'])) return _Nada.netral;
    if (memuat([
      'aktif',
      'aman',
      'dibayar',
      'selesai',
      'siap',
      'dikirim',
      'tiba',
      'setuju',
      'diterima',
    ])) {
      return _Nada.ok;
    }
    return _Nada.netral;
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final warna = switch (_nada()) {
      _Nada.ok => _hijau,
      _Nada.peringatan => _kunyit,
      _Nada.buruk => _merah,
      _Nada.info => _biru,
      _Nada.netral => scheme.onSurfaceVariant,
    };

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
      decoration: BoxDecoration(
        color: filled ? warna : Colors.transparent,
        border: Border.all(color: warna, width: 1.2),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        label.toUpperCase(),
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w800,
          letterSpacing: 0.9,
          color: filled ? Colors.white : warna,
        ),
      ),
    );
  }
}
