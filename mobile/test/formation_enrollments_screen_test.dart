import 'dart:convert';

import 'package:edc_mobile/models/authenticated_user.dart';
import 'package:edc_mobile/models/catalog_item.dart';
import 'package:edc_mobile/screens/formation_details_screen.dart';
import 'package:edc_mobile/screens/my_formations_screen.dart';
import 'package:edc_mobile/services/catalog_api.dart';
import 'package:edc_mobile/services/formation_enrollments_api.dart';
import 'package:edc_mobile/services/payment_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({'auth_token': 'client-token'});
  });

  testWidgets('submits an enrollment for the selected formation', (
    tester,
  ) async {
    http.Request? submittedRequest;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => Scaffold(
            body: Center(
              child: ElevatedButton(
                onPressed: () => Navigator.of(context).push<bool>(
                  MaterialPageRoute<bool>(
                    builder: (_) => FormationDetailsScreen(
                      formation: _formation,
                      api: FormationEnrollmentsApi(
                        client: MockClient((request) async {
                          submittedRequest = request;
                          return http.Response(
                            jsonEncode({'data': _enrollmentData}),
                            201,
                            headers: {'content-type': 'application/json'},
                          );
                        }),
                      ),
                      isAuthenticated: true,
                      paymentApi: PaymentApi(
                        client: MockClient((request) async {
                          return http.Response(
                            jsonEncode({
                              'data': {
                                'payment': {
                                  'provider_name': 'Wave',
                                  'base_url': 'https://pay.wave.com/m/edc',
                                  'fee_percent': 1,
                                },
                              },
                            }),
                            200,
                            headers: {'content-type': 'application/json'},
                          );
                        }),
                      ),
                    ),
                  ),
                ),
                child: const Text('Ouvrir'),
              ),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Ouvrir'));
    await tester.pumpAndSettle();
    expect(find.text('Développement web'), findsOneWidget);

    final enrollButton = find.byKey(const Key('enroll-formation-button'));
    await tester.scrollUntilVisible(enrollButton, 200);
    await tester.pumpAndSettle();
    await tester.tap(enrollButton);
    await tester.pumpAndSettle();

    expect(submittedRequest?.method, 'POST');
    expect(submittedRequest?.url.path, '/api/v1/inscriptions-formations');
    expect(submittedRequest?.headers['authorization'], 'Bearer client-token');
    expect(jsonDecode(submittedRequest!.body), {'formation_id': 9});
    // Si la formation a un tarif restant à payer, on arrive directement sur Paiement
    // (avec le champ numéro Wave et sans demande de preuve tant que rien n'est payé).
    if (find.byKey(const Key('payment-phone-field')).evaluate().isNotEmpty) {
      expect(find.byKey(const Key('pick-proof-button')), findsNothing);
    } else {
      expect(find.text('Ouvrir'), findsOneWidget);
    }
  });

  testWidgets('shows the signed-in client enrollment and validation status', (
    tester,
  ) async {
    http.Request? request;
    await tester.pumpWidget(
      MaterialApp(
        home: MyFormationsScreen(
          user: _user,
          api: FormationEnrollmentsApi(
            client: MockClient((value) async {
              request = value;
              return http.Response(
                jsonEncode({
                  'data': [_enrollmentData],
                }),
                200,
                headers: {'content-type': 'application/json'},
              );
            }),
          ),
          catalogApi: _catalogApi(),
          onLogout: () {},
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Mes formations'), findsOneWidget);
    expect(find.text('Développement web'), findsOneWidget);
    expect(find.text('En attente de validation'), findsOneWidget);
    expect(
      find.text('Accès bloqué : inscription non validée.'),
      findsOneWidget,
    );
    expect(request?.headers['authorization'], 'Bearer client-token');
  });

  testWidgets('recovers from an error and offers the formation catalog', (
    tester,
  ) async {
    var requests = 0;
    await tester.pumpWidget(
      MaterialApp(
        home: MyFormationsScreen(
          user: _user,
          api: FormationEnrollmentsApi(
            client: MockClient((_) async {
              requests++;
              if (requests == 1) {
                return http.Response(
                  jsonEncode({'message': 'Inscriptions indisponibles.'}),
                  503,
                );
              }
              return http.Response(jsonEncode({'data': <dynamic>[]}), 200);
            }),
          ),
          catalogApi: _catalogApi(),
          onLogout: () {},
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Inscriptions indisponibles.'), findsOneWidget);
    await tester.tap(find.byKey(const Key('my-formations-retry-button')));
    await tester.pumpAndSettle();

    expect(
      find.text('Vous n’avez pas encore demandé d’inscription.'),
      findsOneWidget,
    );
    await tester.tap(find.byKey(const Key('formation-catalog-button')));
    await tester.pumpAndSettle();
    expect(find.text('Nos formations'), findsOneWidget);
  });

  testWidgets(
    'allows the client to cancel an unpaid enrollment after confirmation',
    (tester) async {
      var cancelled = false;
      String? deletePath;

      await tester.pumpWidget(
        MaterialApp(
          home: MyFormationsScreen(
            user: _user,
            api: FormationEnrollmentsApi(
              client: MockClient((request) async {
                if (request.method == 'DELETE') {
                  deletePath = request.url.path;
                  cancelled = true;
                  return http.Response(
                    jsonEncode({'message': 'Votre inscription a été annulée.'}),
                    200,
                    headers: {'content-type': 'application/json; charset=utf-8'},
                  );
                }
                return http.Response(
                  jsonEncode({
                    'data': cancelled ? <dynamic>[] : [_enrollmentData],
                  }),
                  200,
                  headers: {'content-type': 'application/json; charset=utf-8'},
                );
              }),
            ),
            catalogApi: _catalogApi(),
            onLogout: () {},
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('cancel-enrollment-42')), findsOneWidget);
      await tester.tap(find.byKey(const Key('cancel-enrollment-42')));
      await tester.pumpAndSettle();

      expect(find.text('Annuler cette inscription ?'), findsOneWidget);
      await tester.tap(
        find.byKey(const Key('confirm-cancel-enrollment-button')),
      );
      await tester.pumpAndSettle();

      expect(deletePath, endsWith('/inscriptions-formations/42'));
      expect(
        find.text('Vous n’avez pas encore demandé d’inscription.'),
        findsOneWidget,
      );
    },
  );
}

final _user = AuthenticatedUser(
  id: 8,
  name: 'Awa Traoré',
  email: 'awa@example.com',
);

const _formation = FormationListing(
  id: 9,
  title: 'Développement web',
  slug: 'developpement-web',
  description: 'Apprenez à créer des applications web.',
  price: 75000,
  duration: '8 semaines',
  module: CatalogCategory(id: 1, name: 'Avancé', slug: 'avance'),
);

const _enrollmentData = {
  'id': 42,
  'status': 'en_attente',
  'created_at': '2026-11-30T12:00:00.000000Z',
  'access': {'granted': false, 'reason': 'inscription_non_validee'},
  'formation': {
    'id': 9,
    'title': 'Développement web',
    'slug': 'developpement-web',
    'description': 'Apprenez à créer des applications web.',
    'price': 75000,
    'duration': '8 semaines',
    'image_url': null,
    'module': {'id': 1, 'name': 'Avancé', 'slug': 'avance'},
  },
};

CatalogApi _catalogApi() {
  return CatalogApi(
    client: MockClient(
      (_) async => http.Response(jsonEncode({'data': <dynamic>[]}), 200),
    ),
  );
}
