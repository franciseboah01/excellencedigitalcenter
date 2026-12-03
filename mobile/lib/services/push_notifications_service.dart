import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'token_storage.dart';

@pragma('vm:entry-point')
Future<void> edcFirebaseBackgroundHandler(RemoteMessage message) async {
  try {
    if (Firebase.apps.isEmpty) {
      await Firebase.initializeApp();
    }
  } catch (_) {
    // Ignore when Firebase isn't configured on this platform.
  }
}

class PushNotificationsService {
  PushNotificationsService._();

  static final PushNotificationsService instance = PushNotificationsService._();

  bool _firebaseReady = false;
  bool _listenersAttached = false;
  StreamSubscription<String>? _tokenRefreshSubscription;
  StreamSubscription<RemoteMessage>? _foregroundSubscription;

  void Function(String title, String body)? onForegroundNotification;

  Future<void> initializeFirebase() async {
    if (_firebaseReady || kIsWeb) return;
    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }
      FirebaseMessaging.onBackgroundMessage(edcFirebaseBackgroundHandler);
      _firebaseReady = true;
    } catch (_) {
      _firebaseReady = false;
    }
  }

  Future<void> syncDeviceToken({
    TokenStorage? tokenStorage,
    http.Client? client,
  }) async {
    if (!_firebaseReady) {
      await initializeFirebase();
    }
    if (!_firebaseReady) return;

    final storage = tokenStorage ?? TokenStorage();
    final httpClient = client ?? http.Client();

    try {
      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission(alert: true, badge: true, sound: true);

      if (!_listenersAttached) {
        _listenersAttached = true;
        _tokenRefreshSubscription = messaging.onRegistered.listen((newToken) {
          if (newToken.isNotEmpty) {
            _sendTokenToBackend(newToken, storage, httpClient);
          }
        });
        _foregroundSubscription = FirebaseMessaging.onMessage.listen((message) {
          final title = message.notification?.title ?? 'Notification EDC';
          final body = message.notification?.body ?? '';
          if (body.isNotEmpty) {
            onForegroundNotification?.call(title, body);
          }
        });
      }

      await messaging.register();
    } catch (_) {
      // Never block app UX if Firebase/Play Services is unavailable on device.
    }
  }

  Future<void> _sendTokenToBackend(
    String fcmToken,
    TokenStorage storage,
    http.Client client,
  ) async {
    final authToken = await storage.read();
    if (authToken == null || authToken.isEmpty) return;

    final platform = !kIsWeb && Platform.isIOS ? 'ios' : 'android';
    final uri = Uri.parse('${ApiConfig.baseUrl}/device-tokens');

    try {
      await client
          .post(
            uri,
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer $authToken',
            },
            body: jsonEncode({'token': fcmToken, 'platform': platform}),
          )
          .timeout(const Duration(seconds: 12));
    } catch (_) {
      // Silently ignore network errors; token will sync on next app launch.
    }
  }

  Future<void> dispose() async {
    await _tokenRefreshSubscription?.cancel();
    await _foregroundSubscription?.cancel();
    _listenersAttached = false;
  }
}
