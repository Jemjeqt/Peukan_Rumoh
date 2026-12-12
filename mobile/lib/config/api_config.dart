class ApiConfig {
  // Nilai bawaan untuk emulator Android (10.0.2.2 = localhost komputer).
  // HP asli atau server produksi: flutter run --dart-define=API_HOST=192.168.1.5
  // Rilis wajib HTTPS: --dart-define=API_SCHEME=https --dart-define=API_PORT=443
  static const String scheme = String.fromEnvironment(
    'API_SCHEME',
    defaultValue: 'http',
  );
  static const String ip = String.fromEnvironment(
    'API_HOST',
    defaultValue: '10.0.2.2',
  );
  static const String port = String.fromEnvironment(
    'API_PORT',
    defaultValue: '8000',
  );

  static const String baseUrl = '$scheme://$ip:$port/api';
}
