/// Single place to change where the app talks to.
///
/// - Android emulator -> WAMP on this PC: http://10.0.2.2/laravel/nursery/api/v1
/// - Real phone on the same Wi-Fi:         `http://{PC LAN IP}/laravel/nursery/api/v1`
/// - Production:                          https://nurseryflow.org/api/v1
///
/// It can also be overridden at build time:
///   flutter run --dart-define=API_BASE_URL=http://192.168.1.20/laravel/nursery/api/v1
class AppConfig {
  AppConfig._();

  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://nurseryflow.org/v1/api/v1',
    // defaultValue: 'http://192.168.100.10:8000/api/v1',
    // defaultValue: 'http://192.168.100.13:8000/api/v1',
    // defaultValue: 'http://localhost/laravel/nursery/api/v1',
    // defaultValue: 'http://10.0.2.2/laravel/nursery/api/v1',
  );

  static const String appName = 'NurseryFlow';
  static const String deviceName = 'NurseryFlow Android';

  static const Duration connectTimeout = Duration(seconds: 20);
  static const Duration receiveTimeout = Duration(seconds: 60);

  static const int defaultPageSize = 25;

  /// How often an open screen re-checks the server for changes made elsewhere
  /// (website, other phones). Changes made in this app refresh immediately.
  static const Duration liveRefreshInterval = Duration(seconds: 20);
}
