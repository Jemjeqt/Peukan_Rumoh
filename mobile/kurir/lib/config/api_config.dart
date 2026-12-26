class ApiConfig {
  ApiConfig._();

  // Flutter Web di Mac
  static const String baseUrl = 'http://127.0.0.1:8000/api';

  // Android Emulator:
  // static const String baseUrl = 'http://10.0.2.2:8000/api';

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
