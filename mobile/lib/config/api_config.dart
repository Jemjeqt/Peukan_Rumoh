class ApiConfig {
  // 10.0.2.2 = localhost komputer jika dijalankan di emulator Android.
  // Untuk HP asli, ganti dengan IP komputer di jaringan yang sama.
  static const String ip = '10.0.2.2';
  static const String port = '8000';

  static const String baseUrl = 'http://$ip:$port/api';
}
