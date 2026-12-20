class PrediksiProduk {
  final String nama;
  final int stok;
  final int prediksi7Hari;
  final double bertahanHari;
  final int kenaikanPersen;

  const PrediksiProduk({
    required this.nama,
    required this.stok,
    required this.prediksi7Hari,
    required this.bertahanHari,
    this.kenaikanPersen = 0,
  });

  int get isiUlang => (prediksi7Hari - stok).clamp(0, 1 << 30);

  String get status {
    if (bertahanHari < 1) return 'Kritis';
    if (isiUlang > 0) return 'Segera isi';
    return 'Aman';
  }
}

class BelumCukup {
  final String nama;
  final int hariRiwayat;

  const BelumCukup(this.nama, this.hariRiwayat);

  static const minimalHari = 28;
}

class TrenKategori {
  final String nama;
  final int persen;
  final int jumlahToko;

  const TrenKategori(this.nama, this.persen, this.jumlahToko);

  String get status =>
      persen >= 10 ? 'Naik' : (persen <= -10 ? 'Turun' : 'Stabil');
}

const contohPrediksi = [
  PrediksiProduk(
    nama: 'Pisang',
    stok: 3,
    prediksi7Hari: 42,
    bertahanHari: 0.5,
    kenaikanPersen: 24,
  ),
  PrediksiProduk(
    nama: 'Wortel',
    stok: 52,
    prediksi7Hari: 56,
    bertahanHari: 6.5,
  ),
  PrediksiProduk(
    nama: 'Tomat',
    stok: 73,
    prediksi7Hari: 49,
    bertahanHari: 10.4,
  ),
];

const contohBelumCukup = [
  BelumCukup('Cabai', 12),
  BelumCukup('Jahe', 5),
  BelumCukup('Bayam', 20),
];

const contohTren = [
  TrenKategori('Sayuran', 32, 9),
  TrenKategori('Bumbu', 28, 5),
  TrenKategori('Buah', 24, 6),
  TrenKategori('Protein', -6, 4),
];

const tanggalContohPrediksi = '29 Nov';
