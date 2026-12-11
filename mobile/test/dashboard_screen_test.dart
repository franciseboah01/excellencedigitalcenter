import 'dart:convert';

import 'package:edc_mobile/models/authenticated_user.dart';
import 'package:edc_mobile/screens/dashboard_screen.dart';
import 'package:edc_mobile/services/catalog_api.dart';
import 'package:edc_mobile/services/push_notifications_service.dart';
import 'package:edc_mobile/services/token_storage.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    PushNotificationsService.instance.resetForTesting();
  });

  testWidgets('shows home shortcuts, live counts, and dynamic profile contact', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: DashboardScreen(
          user: _user,
          api: _dashboardApi(),
          onLogout: () {},
          enableAutoRefresh: false,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Bonjour, Awa'), findsOneWidget);
    expect(find.byKey(const Key('dashboard-logout-button')), findsNothing);
    expect(find.text('Mon compte'), findsNothing);
    expect(find.text('2'), findsOneWidget);
    expect(find.text('1'), findsOneWidget);

    final myFormationsButton = find.byKey(
      const Key('dashboard-my-formations-button'),
    );
    await tester.scrollUntilVisible(
      myFormationsButton,
      300,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.text('Mes formations'), findsOneWidget);

    await tester.tap(find.byKey(const Key('nav-profile-tab')));
    await tester.pumpAndSettle();

    expect(find.text('awa@example.com'), findsOneWidget);
    expect(find.text('Compte client #42'), findsNothing);
    expect(find.text('Membre depuis 30/11/2026'), findsOneWidget);
    expect(find.byKey(const Key('edit-profile-button')), findsOneWidget);
    expect(find.byKey(const Key('profile-news-button')), findsOneWidget);
    await tester.scrollUntilVisible(
      find.byKey(const Key('contact-chat-button')),
      200,
      scrollable: find.byType(Scrollable).last,
    );
    await tester.pumpAndSettle();
    expect(find.text('Sirasso, Korhogo, Côte d’Ivoire'), findsOneWidget);
    expect(find.byKey(const Key('contact-whatsapp-button')), findsOneWidget);
    expect(find.byKey(const Key('contact-call-button')), findsOneWidget);
    expect(find.byKey(const Key('contact-email-button')), findsOneWidget);
    expect(find.byKey(const Key('contact-chat-button')), findsOneWidget);

    await tester.tap(find.byKey(const Key('nav-home-tab')));
    await tester.pumpAndSettle();

    final formationSummary = find.byKey(
      const Key('dashboard-formations-summary'),
    );
    await tester.scrollUntilVisible(
      formationSummary,
      -300,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.pumpAndSettle();
    await tester.tap(formationSummary);
    await tester.pumpAndSettle();

    expect(find.text('Nos Formations'), findsOneWidget);
    expect(find.text('Voir mes formations'), findsOneWidget);
    expect(find.text('Développement web'), findsOneWidget);
  });

  testWidgets('shows a retry option when catalog statistics fail', (
    tester,
  ) async {
    var requests = 0;
    final api = CatalogApi(
      client: MockClient((request) async {
        if (request.url.path.endsWith('/config')) {
          return http.Response(
            jsonEncode({
              'data': {
                'contact': {
                  'whatsapp': null,
                  'phone': null,
                  'email': null,
                  'address': null,
                },
              },
            }),
            200,
          );
        }
        if (request.url.path.endsWith('/actualites') ||
            request.url.path.endsWith('/notifications') ||
            request.url.path.endsWith('/messages')) {
          return http.Response(jsonEncode({'data': <dynamic>[]}), 200);
        }
        requests++;
        if (requests <= 2) {
          return http.Response(
            jsonEncode({'message': 'Statistiques indisponibles.'}),
            503,
          );
        }
        return http.Response(jsonEncode({'data': <dynamic>[]}), 200);
      }),
    );

    await tester.pumpWidget(
      MaterialApp(
        home: DashboardScreen(
          user: _user,
          api: api,
          onLogout: () {},
          enableAutoRefresh: false,
        ),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));

    expect(find.text('Oups ! Vérifiez votre connexion'), findsOneWidget);
    expect(find.text('Statistiques indisponibles.'), findsOneWidget);
    await tester.drag(find.byType(ListView).first, const Offset(0, -250));
    await tester.pump();
    await tester.tap(find.byKey(const Key('dashboard-retry-button')));
    await tester.pumpAndSettle();

    expect(find.text('Statistiques indisponibles.'), findsNothing);
    expect(find.text('0'), findsNWidgets(2));
  });

  testWidgets(
    'opening a cold-start push notification refreshes and displays the notification live',
    (tester) async {
      // Simule un clic sur une push avant que le Dashboard ne soit monté.
      PushNotificationsService.instance.notifyNotificationOpened(
        const OpenedPushNotification(
          category: 'formation',
          title: 'Nouveau module disponible',
          body: 'Le module 2 est débloqué dans votre espace.',
        ),
      );

      final api = _dashboardApi(
        tokenStorage: _FakeTokenStorage('bearer-token'),
        notifications: [
          {
            'id': 77,
            'title': 'Nouveau module disponible',
            'body': 'Le module 2 est débloqué dans votre espace.',
            'category': 'formation',
            'action_url': null,
            'created_at': '2026-12-11T02:00:00Z',
          },
        ],
      );

      await tester.pumpWidget(
        MaterialApp(
          home: DashboardScreen(
            user: _user,
            api: api,
            onLogout: () {},
            enableAutoRefresh: false,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Actualités & Notifications'), findsOneWidget);
      expect(find.text('Nouveau module disponible'), findsOneWidget);
      expect(
        find.text('Le module 2 est débloqué dans votre espace.'),
        findsOneWidget,
      );
      expect(find.text('Aucune notification pour le moment'), findsNothing);
    },
  );

  testWidgets('opening a chat push notification navigates directly to Chat', (
    tester,
  ) async {
    final api = _dashboardApi(
      tokenStorage: _FakeTokenStorage('bearer-token'),
      messages: [
        {
          'id': 10,
          'sender_type': 'admin',
          'sender_name': 'Équipe EDC',
          'body': 'Bonjour Awa, votre attestation est prête.',
          'created_at': '2026-12-11T02:10:00Z',
        },
      ],
    );

    await tester.pumpWidget(
      MaterialApp(
        home: DashboardScreen(
          user: _user,
          api: api,
          onLogout: () {},
          enableAutoRefresh: false,
        ),
      ),
    );
    await tester.pumpAndSettle();

    PushNotificationsService.instance.notifyNotificationOpened(
      const OpenedPushNotification(
        category: 'message',
        title: 'Nouveau message EDC',
        body: 'Bonjour Awa, votre attestation est prête.',
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Chat avec EDC'), findsOneWidget);
    expect(
      find.text('Bonjour Awa, votre attestation est prête.'),
      findsOneWidget,
    );
  });

  testWidgets(
    'opening an external Firebase push not in DB shows fallback dialog with title and body',
    (tester) async {
      final api = _dashboardApi(
        tokenStorage: _FakeTokenStorage('bearer-token'),
        notifications: const [],
      );

      await tester.pumpWidget(
        MaterialApp(
          home: DashboardScreen(
            user: _user,
            api: api,
            onLogout: () {},
            enableAutoRefresh: false,
          ),
        ),
      );
      await tester.pumpAndSettle();

      PushNotificationsService.instance.notifyNotificationOpened(
        const OpenedPushNotification(
          category: null,
          title: 'Test Firebase Console',
          body: 'Message envoyé depuis la console Firebase.',
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Test Firebase Console'), findsOneWidget);
      expect(
        find.text('Message envoyé depuis la console Firebase.'),
        findsOneWidget,
      );
      expect(find.text('Fermer'), findsOneWidget);
    },
  );
}

class _FakeTokenStorage extends TokenStorage {
  _FakeTokenStorage(this._token);

  final String _token;

  @override
  Future<String?> read() async => _token;
}

final _user = AuthenticatedUser(
  id: 42,
  name: 'Awa Traoré',
  email: 'awa@example.com',
  createdAt: DateTime(2026, 11, 30),
);

CatalogApi _dashboardApi({
  TokenStorage? tokenStorage,
  List<Map<String, dynamic>> notifications = const [],
  List<Map<String, dynamic>> messages = const [],
}) {
  return CatalogApi(
    tokenStorage: tokenStorage,
    client: MockClient((request) async {
      if (request.url.path.endsWith('/config')) {
        return http.Response(
          jsonEncode({
            'data': {
              'contact': {
                'whatsapp': '+225 07 48 74 61 40',
                'phone': '+225 07 48 74 61 40',
                'email': 'contact@excellencedc.com',
                'address': 'Sirasso, Korhogo, Côte d’Ivoire',
              },
            },
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }

      if (request.url.path.endsWith('/notifications')) {
        return http.Response(
          jsonEncode({'data': notifications}),
          200,
          headers: {'content-type': 'application/json'},
        );
      }

      if (request.url.path.endsWith('/messages')) {
        return http.Response(
          jsonEncode({'data': messages}),
          200,
          headers: {'content-type': 'application/json'},
        );
      }

      if (request.url.path.endsWith('/actualites')) {
        return http.Response(
          jsonEncode({'data': <dynamic>[]}),
          200,
          headers: {'content-type': 'application/json'},
        );
      }

      final items = request.url.path.endsWith('/services')
          ? [_service(1, 'Bureautique'), _service(2, 'Design')]
          : [
              {
                'id': 1,
                'title': 'Développement web',
                'slug': 'developpement-web',
                'description': 'Formation de démonstration.',
                'price': 25000,
                'duration': '4 semaines',
                'image_url': null,
                'module': {'id': 1, 'name': 'Débutant', 'slug': 'debutant'},
              },
            ];
      return http.Response(
        jsonEncode({'data': items}),
        200,
        headers: {'content-type': 'application/json'},
      );
    }),
  );
}

Map<String, dynamic> _service(int id, String category) {
  return {
    'id': id,
    'title': 'Service $id',
    'slug': 'service-$id',
    'description': 'Service de démonstration.',
    'price': null,
    'icon': null,
    'category': {'id': id, 'name': category, 'slug': category.toLowerCase()},
  };
}
