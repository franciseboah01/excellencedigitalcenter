import 'dart:convert';

import 'package:edc_mobile/models/authenticated_user.dart';
import 'package:edc_mobile/screens/dashboard_screen.dart';
import 'package:edc_mobile/services/catalog_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  testWidgets('shows account details and live catalog counts', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: DashboardScreen(
          user: _user,
          api: _dashboardApi(),
          onLogout: () {},
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Bonjour, Awa'), findsOneWidget);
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
    expect(find.text('Compte client #42'), findsOneWidget);
    expect(find.text('Membre depuis 30/11/2026'), findsOneWidget);

    await tester.tap(find.byKey(const Key('nav-home-tab')));
    await tester.pumpAndSettle();

    final formationSummary = find.byKey(
      const Key('dashboard-formations-summary'),
    );
    await tester.ensureVisible(formationSummary);
    await tester.pumpAndSettle();
    await tester.tap(formationSummary);
    await tester.pumpAndSettle();

    expect(find.text('Nos formations'), findsOneWidget);
    expect(find.text('Développement web'), findsOneWidget);
  });

  testWidgets('shows a retry option when catalog statistics fail', (
    tester,
  ) async {
    var requests = 0;
    final api = CatalogApi(
      client: MockClient((_) async {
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
        home: DashboardScreen(user: _user, api: api, onLogout: () {}),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Statistiques indisponibles.'), findsOneWidget);
    await tester.tap(find.byKey(const Key('dashboard-retry-button')));
    await tester.pumpAndSettle();

    expect(find.text('Statistiques indisponibles.'), findsNothing);
    expect(find.text('0'), findsNWidgets(2));
  });
}

final _user = AuthenticatedUser(
  id: 42,
  name: 'Awa Traoré',
  email: 'awa@example.com',
  createdAt: DateTime(2026, 11, 30),
);

CatalogApi _dashboardApi() {
  return CatalogApi(
    client: MockClient((request) async {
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
