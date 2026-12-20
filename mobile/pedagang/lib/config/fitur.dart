import 'package:flutter/foundation.dart';

const fiturPrediksiAktif = false;

final tabUtama = ValueNotifier<int>(0);
final segmenProduk = ValueNotifier<int>(0);

void bukaPrediksiStok() {
  segmenProduk.value = 1;
  tabUtama.value = 1;
}

final segmenPesanan = ValueNotifier<int>(0);
final segmenPembeli = ValueNotifier<int>(0);

void bukaPesanan({bool retur = false}) {
  segmenPesanan.value = retur ? 1 : 0;
  tabUtama.value = 2;
}

final segmenTransaksi = ValueNotifier<int>(0);

void bukaRingkasan() {
  segmenTransaksi.value = 1;
  tabUtama.value = 4;
}
