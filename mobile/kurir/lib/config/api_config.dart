class ApiConfig {
  ApiConfig._();

  // Konfigurasi server dapat diatur melalui --dart-define.
  // Default diarahkan ke VPS untuk kebutuhan build release.
  static const String scheme = String.fromEnvironment(
    'API_SCHEME',
    defaultValue: 'https',
  );

  static const String host = String.fromEnvironment(
    'API_HOST',
    defaultValue: 'peukanrumoh.sikc.my.id',
  );

  static const String port = String.fromEnvironment(
    'API_PORT',
    defaultValue: '443',
  );

  static const String baseUrl = '$scheme://$host:$port/api';

  static const String register = '/register';
  static const String login = '/login';
  static const String logout = '/logout';
  static const String user = '/user';

  // Dashboard
  static const String dashboard = '/kurir/dashboard';

  // Pengiriman
  static const String deliveries = '/kurir/deliveries';
  static const String deliveryHistory = '/kurir/deliveries/history';

  // Return
  static const String returns = '/kurir/returns';

  // Chat
  static const String chats = '/kurir/chats';

  // Notifikasi
  static const String notifications = '/kurir/notifications';
  static const String notificationReadAll = '/kurir/notifications/read-all';
}
