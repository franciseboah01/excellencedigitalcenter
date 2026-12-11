import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import '../config/api_config.dart';
import 'token_storage.dart';

class OpenedPushNotification {
  const OpenedPushNotification({this.category, this.title, this.body});

  final String? category;
  final String? title;
  final String? body;

  bool get hasReadableContent =>
      (title != null && title!.trim().isNotEmpty) ||
      (body != null && body!.trim().isNotEmpty);
}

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

  static const _cachedTokenPrefsKey = 'edc_device_push_identifier';
  static const _tokenBoundPrefsKey = 'edc_device_push_bound';

  bool _firebaseReady = false;
  bool _tapListenersAttached = false;
  bool _listenersAttached = false;
  String? _cachedDeviceToken;
  OpenedPushNotification? _pendingOpenedNotification;

  StreamSubscription<String>? _tokenRefreshSubscription;
  StreamSubscription<String>? _unregisteredSubscription;
  StreamSubscription<RemoteMessage>? _foregroundSubscription;
  StreamSubscription<RemoteMessage>? _openedAppSubscription;

  void Function(String title, String body)? onForegroundNotification;
  void Function(OpenedPushNotification notification)? onNotificationOpened;

  Future<void> initializeFirebase() async {
    if (_firebaseReady || kIsWeb) return;
    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }
      FirebaseMessaging.onBackgroundMessage(edcFirebaseBackgroundHandler);
      _firebaseReady = true;
      await _attachTapListeners();
    } catch (_) {
      _firebaseReady = false;
    }
  }

  Future<void> _attachTapListeners() async {
    if (_tapListenersAttached || !_firebaseReady) return;
    _tapListenersAttached = true;

    try {
      _openedAppSubscription = FirebaseMessaging.onMessageOpenedApp.listen(
        handleOpenedMessage,
      );
      final initialMessage = await FirebaseMessaging.instance
          .getInitialMessage();
      if (initialMessage != null) {
        handleOpenedMessage(initialMessage);
      }
    } catch (error) {
      debugPrint('PushNotificationsService._attachTapListeners error: $error');
    }
  }

  Future<void> syncDeviceToken({
    TokenStorage? tokenStorage,
    http.Client? client,
  }) async {
    final storage = tokenStorage ?? TokenStorage();
    final httpClient = client ?? http.Client();

    // Re-sync immédiatement le dernier identifiant connu (changement de compte / relance).
    final cachedToken = await _loadCachedDeviceToken();
    if (cachedToken != null && cachedToken.isNotEmpty) {
      await registerTokenWithBackend(
        cachedToken,
        tokenStorage: storage,
        client: httpClient,
      );
    }

    if (!_firebaseReady) {
      await initializeFirebase();
    }
    if (!_firebaseReady) return;

    try {
      await _attachTapListeners();

      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission(alert: true, badge: true, sound: true);

      if (!_listenersAttached) {
        _listenersAttached = true;
        _tokenRefreshSubscription = messaging.onRegistered.listen((newToken) {
          if (newToken.isNotEmpty) {
            unawaited(
              registerTokenWithBackend(
                newToken,
                tokenStorage: storage,
                client: httpClient,
              ),
            );
          }
        });
        _unregisteredSubscription = messaging.onUnregistered.listen((_) {
          unawaited(_clearCachedDeviceToken());
        });
        _foregroundSubscription = FirebaseMessaging.onMessage.listen(
          handleForegroundMessage,
        );
      }

      await messaging.register();
    } catch (error) {
      debugPrint('PushNotificationsService.syncDeviceToken error: $error');
    }
  }

  /// Traite un message FCM reçu lorsque l'application est au premier plan.
  void handleForegroundMessage(RemoteMessage message) {
    final title = message.notification?.title ?? 'Notification EDC';
    final body = message.notification?.body ?? '';
    if (body.isNotEmpty) {
      onForegroundNotification?.call(title, body);
    }
  }

  /// Traite l'ouverture de l'application suite au clic sur une notification push.
  void handleOpenedMessage(RemoteMessage message) {
    final rawCategory = message.data['category'];
    final category = rawCategory is String && rawCategory.trim().isNotEmpty
        ? rawCategory.trim().toLowerCase()
        : null;

    final rawTitle =
        message.notification?.title ?? message.data['title']?.toString();
    final title = rawTitle != null && rawTitle.trim().isNotEmpty
        ? rawTitle.trim()
        : null;

    final rawBody =
        message.notification?.body ?? message.data['body']?.toString();
    final body = rawBody != null && rawBody.trim().isNotEmpty
        ? rawBody.trim()
        : null;

    notifyNotificationOpened(
      OpenedPushNotification(category: category, title: title, body: body),
    );
  }

  /// Déclenche le callback d'ouverture de notification ou le met en file d'attente
  /// si l'écran principal n'est pas encore monté (lancement à froid).
  void notifyNotificationOpened(OpenedPushNotification notification) {
    final handler = onNotificationOpened;
    if (handler != null) {
      _pendingOpenedNotification = null;
      handler(notification);
      return;
    }

    _pendingOpenedNotification = notification;
  }

  /// Consomme une éventuelle notification en attente après le montage du Dashboard.
  void consumePendingNotificationOpen() {
    final pending = _pendingOpenedNotification;
    if (pending == null) return;
    final handler = onNotificationOpened;
    if (handler == null) return;
    _pendingOpenedNotification = null;
    handler(pending);
  }

  /// Enregistre l'identifiant d'appareil (FID ou jeton FCM) auprès de l'API EDC.
  Future<bool> registerTokenWithBackend(
    String fcmToken, {
    TokenStorage? tokenStorage,
    http.Client? client,
  }) async {
    final trimmed = fcmToken.trim();
    if (trimmed.isEmpty) return false;

    await _saveCachedDeviceToken(trimmed);

    final storage = tokenStorage ?? TokenStorage();
    final authToken = await storage.read();
    if (authToken == null || authToken.isEmpty) return false;

    final httpClient = client ?? http.Client();
    final platform = !kIsWeb && Platform.isIOS ? 'ios' : 'android';
    final uri = Uri.parse('${ApiConfig.baseUrl}/device-tokens');

    try {
      final response = await httpClient
          .post(
            uri,
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer $authToken',
            },
            body: jsonEncode({'token': trimmed, 'platform': platform}),
          )
          .timeout(const Duration(seconds: 12));

      if (response.statusCode >= 200 && response.statusCode < 300) {
        await _setTokenBound(true);
        return true;
      }

      debugPrint(
        'PushNotificationsService: register failed (${response.statusCode})',
      );
      return false;
    } catch (error) {
      debugPrint('PushNotificationsService: register network error ($error)');
      return false;
    }
  }

  /// Dissocie l'appareil du compte utilisateur côté serveur lors de la déconnexion.
  Future<void> unregisterDeviceToken({
    TokenStorage? tokenStorage,
    http.Client? client,
  }) async {
    final isBound = await _isTokenBound();
    final deviceToken = await _loadCachedDeviceToken();
    if (!isBound || deviceToken == null || deviceToken.isEmpty) {
      return;
    }

    final storage = tokenStorage ?? TokenStorage();
    final authToken = await storage.read();
    if (authToken == null || authToken.isEmpty) {
      await _setTokenBound(false);
      return;
    }

    final httpClient = client ?? http.Client();
    final uri = Uri.parse('${ApiConfig.baseUrl}/device-tokens');

    try {
      await httpClient
          .delete(
            uri,
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer $authToken',
            },
            body: jsonEncode({'token': deviceToken}),
          )
          .timeout(const Duration(seconds: 8));
    } catch (_) {
      // Ne jamais bloquer la déconnexion en cas d'erreur réseau.
    } finally {
      await _setTokenBound(false);
    }
  }

  Future<String?> _loadCachedDeviceToken() async {
    if (_cachedDeviceToken != null && _cachedDeviceToken!.isNotEmpty) {
      return _cachedDeviceToken;
    }
    try {
      final prefs = await SharedPreferences.getInstance();
      final stored = prefs.getString(_cachedTokenPrefsKey);
      if (stored != null && stored.isNotEmpty) {
        _cachedDeviceToken = stored;
        return stored;
      }
    } catch (_) {
      // Ignore storage failures.
    }
    return null;
  }

  Future<void> _saveCachedDeviceToken(String token) async {
    _cachedDeviceToken = token;
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_cachedTokenPrefsKey, token);
    } catch (_) {
      // Ignore storage failures.
    }
  }

  Future<void> _clearCachedDeviceToken() async {
    _cachedDeviceToken = null;
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove(_cachedTokenPrefsKey);
      await prefs.setBool(_tokenBoundPrefsKey, false);
    } catch (_) {
      // Ignore storage failures.
    }
  }

  Future<bool> _isTokenBound() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      return prefs.getBool(_tokenBoundPrefsKey) ?? false;
    } catch (_) {
      return false;
    }
  }

  Future<void> _setTokenBound(bool bound) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setBool(_tokenBoundPrefsKey, bound);
    } catch (_) {
      // Ignore storage failures.
    }
  }

  @visibleForTesting
  void resetForTesting() {
    _cachedDeviceToken = null;
    _pendingOpenedNotification = null;
    onForegroundNotification = null;
    onNotificationOpened = null;
  }

  Future<void> dispose() async {
    await _tokenRefreshSubscription?.cancel();
    await _unregisteredSubscription?.cancel();
    await _foregroundSubscription?.cancel();
    await _openedAppSubscription?.cancel();
    _listenersAttached = false;
    _tapListenersAttached = false;
  }
}
