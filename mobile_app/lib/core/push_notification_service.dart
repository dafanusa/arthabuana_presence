import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';

@pragma('vm:entry-point')
Future<void> abpFirebaseBackgroundHandler(RemoteMessage message) async {
  try {
    await Firebase.initializeApp();
  } catch (_) {
    // Firebase configuration is supplied per deployment environment.
  }
}

class PushNotificationService {
  static bool _initialized = false;

  static Future<void> initialize() async {
    if (_initialized) return;
    try {
      await Firebase.initializeApp();
      FirebaseMessaging.onBackgroundMessage(abpFirebaseBackgroundHandler);
      await FirebaseMessaging.instance.requestPermission(alert: true, badge: true, sound: true);
      _initialized = true;
    } catch (_) {
      // The app remains usable in development before Firebase files are added.
    }
  }

  static Future<String?> token() async {
    await initialize();
    if (!_initialized) return null;
    try {
      // FCM 17 marks getToken deprecated in favor of FID registration, but
      // HTTP v1 direct sends still require the device registration token.
      // ignore: deprecated_member_use
      return await FirebaseMessaging.instance.getToken();
    } catch (_) {
      return null;
    }
  }
}
