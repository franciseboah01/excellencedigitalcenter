import 'dart:convert';

import 'package:edc_mobile/services/push_notifications_service.dart';
import 'package:edc_mobile/services/token_storage.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

class _MemoryTokenStorage extends TokenStorage {
  String? value;

  @override
  Future<String?> read() async => value;

  @override
  Future<void> write(String token, {DateTime? issuedAt}) async => value = token;

  @override
  Future<void> clear() async => value = null;
}

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    PushNotificationsService.instance.resetForTesting();
  });

  test(
    'enregistre le FID côté backend, le supprime au logout, puis le ré-associe au nouveau compte',
    () async {
      final storage = _MemoryTokenStorage()..value = 'token-user-a';
      final recordedRequests = <({String method, String path, String auth, Map<String, dynamic> body})>[];

      final client = MockClient((request) async {
        final decoded = request.body.isEmpty
            ? <String, dynamic>{}
            : jsonDecode(request.body) as Map<String, dynamic>;
        recordedRequests.add((
          method: request.method,
          path: request.url.path,
          auth: request.headers['Authorization'] ?? '',
          body: decoded,
        ));
        return http.Response(jsonEncode({'status': 'ok'}), 201);
      });

      const deviceFid = 'c9Kp1-AbCdEfGhIjKlMnOp';

      // 1. Enregistrement initial pour l'utilisateur A
      final registered = await PushNotificationsService.instance
          .registerTokenWithBackend(
            deviceFid,
            tokenStorage: storage,
            client: client,
          );
      expect(registered, isTrue);
      expect(recordedRequests, hasLength(1));
      expect(recordedRequests.last.method, 'POST');
      expect(recordedRequests.last.path, endsWith('/device-tokens'));
      expect(recordedRequests.last.auth, 'Bearer token-user-a');
      expect(recordedRequests.last.body['token'], deviceFid);

      // 2. Déconnexion de l'utilisateur A -> DELETE /device-tokens
      await PushNotificationsService.instance.unregisterDeviceToken(
        tokenStorage: storage,
        client: client,
      );
      expect(recordedRequests, hasLength(2));
      expect(recordedRequests.last.method, 'DELETE');
      expect(recordedRequests.last.path, endsWith('/device-tokens'));
      expect(recordedRequests.last.auth, 'Bearer token-user-a');
      expect(recordedRequests.last.body['token'], deviceFid);

      // Un 2e appel unregister ne fait aucune requête réseau supplémentaire.
      await PushNotificationsService.instance.unregisterDeviceToken(
        tokenStorage: storage,
        client: client,
      );
      expect(recordedRequests, hasLength(2));

      // 3. Connexion de l'utilisateur B sur le même appareil -> re-sync automatique du FID en cache
      storage.value = 'token-user-b';
      await PushNotificationsService.instance.syncDeviceToken(
        tokenStorage: storage,
        client: client,
      );
      expect(recordedRequests, hasLength(3));
      expect(recordedRequests.last.method, 'POST');
      expect(recordedRequests.last.auth, 'Bearer token-user-b');
      expect(recordedRequests.last.body['token'], deviceFid);
    },
  );

  test(
    'file d’attente et déclenchement du clic sur notification (lancement à froid et arrière-plan)',
    () {
      final service = PushNotificationsService.instance;
      final openedPayloads = <OpenedPushNotification>[];

      // Notification cliquée avant que le Dashboard ne monte (lancement à froid)
      service.handleOpenedMessage(
        const RemoteMessage(
          notification: RemoteNotification(
            title: 'Paiement confirmé !',
            body: 'Votre formation est débloquée.',
          ),
          data: {'category': 'paiement'},
        ),
      );
      expect(openedPayloads, isEmpty);

      // Le Dashboard s'attache et consomme la notification en attente
      service.onNotificationOpened = openedPayloads.add;
      service.consumePendingNotificationOpen();
      expect(openedPayloads, hasLength(1));
      expect(openedPayloads.first.category, 'paiement');
      expect(openedPayloads.first.title, 'Paiement confirmé !');
      expect(openedPayloads.first.body, 'Votre formation est débloquée.');

      // Un deuxième consume ne redéclenche rien
      service.consumePendingNotificationOpen();
      expect(openedPayloads, hasLength(1));

      // Notification cliquée en arrière-plan (Dashboard déjà monté)
      service.handleOpenedMessage(
        const RemoteMessage(
          data: {
            'category': 'message',
            'title': 'Réponse EDC',
            'body': 'Bonjour, votre certificat est prêt.',
          },
        ),
      );
      expect(openedPayloads, hasLength(2));
      expect(openedPayloads.last.category, 'message');
      expect(openedPayloads.last.title, 'Réponse EDC');
    },
  );

  test('transmet les notifications premier plan au callback UI', () {
    final service = PushNotificationsService.instance;
    String? receivedTitle;
    String? receivedBody;

    service.onForegroundNotification = (title, body) {
      receivedTitle = title;
      receivedBody = body;
    };

    service.handleForegroundMessage(
      const RemoteMessage(
        notification: RemoteNotification(
          title: 'Paiement confirmé !',
          body: 'Votre formation est débloquée.',
        ),
      ),
    );

    expect(receivedTitle, 'Paiement confirmé !');
    expect(receivedBody, 'Votre formation est débloquée.');
  });
}
