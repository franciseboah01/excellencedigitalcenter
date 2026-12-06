import 'dart:convert';

import 'package:edc_mobile/screens/catalog_screen.dart';
import 'package:edc_mobile/services/catalog_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  testWidgets('filters services by category and displays formations', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(home: CatalogScreen(api: _catalogApi())),
    );
    await tester.pumpAndSettle();

    expect(find.text('Création de visuels'), findsOneWidget);
    expect(find.text('Accompagnement bureautique'), findsOneWidget);

    await tester.tap(find.widgetWithText(ChoiceChip, 'Design graphique'));
    await tester.pumpAndSettle();

    expect(find.text('Création de visuels'), findsOneWidget);
    expect(find.text('Accompagnement bureautique'), findsNothing);

    await tester.tap(find.byKey(const Key('catalog-formations-tab')));
    await tester.pumpAndSettle();

    expect(find.text('Nos formations'), findsOneWidget);
    expect(find.text('Design graphique avec Canva'), findsOneWidget);
    expect(find.text('30 000 FCFA'), findsOneWidget);

    final formationDetailsButton = find.byKey(const Key('formation-details-1'));
    await tester.ensureVisible(formationDetailsButton);
    await tester.tap(formationDetailsButton);
    await tester.pumpAndSettle();

    expect(find.text('Détail de la formation'), findsOneWidget);
    final loginCta = find.text('Se connecter pour s’inscrire');
    await tester.scrollUntilVisible(loginCta, 200);
    await tester.pumpAndSettle();
    expect(loginCta, findsOneWidget);
  });

  testWidgets('shows an empty state when the catalog has no listings', (
    tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: CatalogScreen(
          api: CatalogApi(
            client: MockClient(
              (_) async =>
                  http.Response(jsonEncode({'data': <dynamic>[]}), 200),
            ),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(
      find.text('Aucun service disponible pour le moment.'),
      findsOneWidget,
    );
  });

  testWidgets('shows an API error and lets the user retry', (tester) async {
    var requests = 0;
    final api = CatalogApi(
      client: MockClient((_) async {
        requests++;
        if (requests <= 2) {
          return http.Response(
            jsonEncode({'message': 'Catalogue momentanément indisponible.'}),
            503,
          );
        }
        return http.Response(jsonEncode({'data': <dynamic>[]}), 200);
      }),
    );

    await tester.pumpWidget(MaterialApp(home: CatalogScreen(api: api)));
    await tester.pumpAndSettle();

    expect(find.text('Catalogue momentanément indisponible.'), findsOneWidget);

    await tester.tap(find.byKey(const Key('catalog-retry-button')));
    await tester.pumpAndSettle();

    expect(find.text('Catalogue momentanément indisponible.'), findsNothing);
    expect(
      find.text('Aucun service disponible pour le moment.'),
      findsOneWidget,
    );
  });
}

CatalogApi _catalogApi() {
  return CatalogApi(
    client: MockClient((request) async {
      if (request.url.path.endsWith('/services')) {
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 1,
                'title': 'Accompagnement bureautique',
                'slug': 'accompagnement-bureautique',
                'description': 'Conseils et assistance bureautique.',
                'price': 10000,
                'icon': 'computer',
                'category': {
                  'id': 1,
                  'name': 'Bureautique',
                  'slug': 'bureautique',
                },
              },
              {
                'id': 2,
                'title': 'Création de visuels',
                'slug': 'creation-de-visuels',
                'description': 'Conception de visuels professionnels.',
                'price': null,
                'icon': 'palette',
                'category': {
                  'id': 2,
                  'name': 'Design graphique',
                  'slug': 'design-graphique',
                },
              },
            ],
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }

      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 1,
              'title': 'Design graphique avec Canva',
              'slug': 'design-graphique-avec-canva',
              'description': 'Apprenez à concevoir des visuels.',
              'price': 30000,
              'duration': '5 semaines',
              'image_url': null,
              'module': {'id': 1, 'name': 'Débutant', 'slug': 'debutant'},
            },
          ],
        }),
        200,
        headers: {'content-type': 'application/json'},
      );
    }),
  );
}
