import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../config/api_config.dart';

/// Dipasang di MaterialApp agar SnackBar bisa ditampilkan dari mana saja.
final GlobalKey<ScaffoldMessengerState> messengerKey =
    GlobalKey<ScaffoldMessengerState>();

const String offlineWriteMessage =
    'Anda sedang offline. Perubahan data butuh koneksi internet.';

void showMessage(String message, {bool isError = false}) {
  messengerKey.currentState
    ?..hideCurrentSnackBar()
    ..showSnackBar(
      SnackBar(
        content: Text(message),
        duration: Duration(seconds: isError ? 4 : 2),
      ),
    );
}

const int maxGambarProduk = 10 * 1024 * 1024;
const List<String> formatGambarProduk = ['jpg', 'jpeg', 'png', 'gif'];
const int maxBuktiRefund = 2 * 1024 * 1024;
const int maxLogoToko = 2 * 1024 * 1024;
const List<String> formatBuktiRefund = ['jpg', 'jpeg', 'png'];

final NumberFormat _rupiah = NumberFormat.currency(
  locale: 'id_ID',
  symbol: 'Rp ',
  decimalDigits: 0,
);

String formatRupiah(num value) => _rupiah.format(value);

/// APP_URL Laravel sering `localhost`, yang tidak terjangkau dari emulator.
/// Host-nya diganti dengan host server di ApiConfig.
String? urlGambar(String? url) {
  if (url == null || url.isEmpty) return null;
  final uri = Uri.parse(url);
  if (uri.host != 'localhost' && uri.host != '127.0.0.1') return url;
  return uri
      .replace(host: ApiConfig.ip, port: int.parse(ApiConfig.port))
      .toString();
}

String waktuLalu(DateTime? time) {
  if (time == null) return '';
  final selisih = DateTime.now().difference(time.toLocal());
  if (selisih.inMinutes < 1) return 'baru saja';
  if (selisih.inMinutes < 60) return '${selisih.inMinutes} menit lalu';
  if (selisih.inHours < 24) return '${selisih.inHours} jam lalu';
  if (selisih.inDays < 7) return '${selisih.inDays} hari lalu';
  return DateFormat('d MMM y', 'id_ID').format(time.toLocal());
}

String sapaan() {
  final jam = DateTime.now().hour;
  if (jam < 11) return 'Pagi,';
  if (jam < 15) return 'Siang,';
  if (jam < 18) return 'Sore,';
  return 'Malam,';
}
