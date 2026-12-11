import 'dart:convert';

import 'package:edc_mobile/models/authenticated_user.dart';
import 'package:edc_mobile/models/catalog_item.dart';
import 'package:edc_mobile/screens/payment_screen.dart';
import 'package:edc_mobile/screens/service_request_form_screen.dart';
import 'package:edc_mobile/screens/service_requests_screen.dart';
import 'package:edc_mobile/services/catalog_api.dart';
import 'package:edc_mobile/services/payment_api.dart';
import 'package:edc_mobile/services/service_requests_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({'auth_token': 'client-token'});
  });

  testWidgets('submits the selected service and returns to the previous page', (
    tester,
  ) async {
    http.Request? submittedRequest;
    final api = ServiceRequestsApi(
      client: MockClient((request) async {
        submittedRequest = request;
        return http.Response(
          jsonEncode({'data': _requestData}),
          201,
          headers: {'content-type': 'application/json'},
        );
      }),
    );

    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => Scaffold(
            body: Center(
              child: ElevatedButton(
                onPressed: () => Navigator.of(context).push<bool>(
                  MaterialPageRoute<bool>(
                    builder: (_) =>
                        ServiceRequestFormScreen(service: _service, api: api),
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
    await tester.enterText(
      find.byKey(const Key('service-request-description-field')),
      'Je souhaite créer un site vitrine.',
    );
    final submitBtn = find.byKey(const Key('submit-service-request-button'));
    await tester.scrollUntilVisible(
      submitBtn,
      200,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.pumpAndSettle();
    await tester.tap(submitBtn);
    await tester.pumpAndSettle();

    expect(find.text('Ouvrir'), findsOneWidget);
    expect(submittedRequest?.method, 'POST');
    expect(submittedRequest?.url.path, '/api/v1/demandes');
    expect(submittedRequest?.headers['authorization'], 'Bearer client-token');
    expect(jsonDecode(submittedRequest!.body), {
      'service_id': 5,
      'description': 'Je souhaite créer un site vitrine.',
    });
  });

  testWidgets('requires a clear description before submission', (tester) async {
    var requests = 0;
    await tester.pumpWidget(
      MaterialApp(
        home: ServiceRequestFormScreen(
          service: _service,
          api: ServiceRequestsApi(
            client: MockClient((_) async {
              requests++;
              return http.Response('{}', 201);
            }),
          ),
        ),
      ),
    );

    final submitBtn = find.byKey(const Key('submit-service-request-button'));
    await tester.scrollUntilVisible(
      submitBtn,
      200,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.pumpAndSettle();
    await tester.tap(submitBtn);
    await tester.pumpAndSettle();
    expect(find.text('Décrivez votre besoin.'), findsOneWidget);

    await tester.enterText(
      find.byKey(const Key('service-request-description-field')),
      'Trop peu',
    );
    await tester.scrollUntilVisible(
      submitBtn,
      200,
      scrollable: find.byType(Scrollable).first,
    );
    await tester.pumpAndSettle();
    await tester.tap(submitBtn);
    await tester.pumpAndSettle();

    expect(
      find.text('La description doit contenir au moins 10 caractères.'),
      findsOneWidget,
    );
    expect(requests, 0);
  });

  testWidgets('shows the signed-in client request and its current status', (
    tester,
  ) async {
    http.Request? request;
    await tester.pumpWidget(
      MaterialApp(
        home: ServiceRequestsScreen(
          user: _user,
          api: ServiceRequestsApi(
            client: MockClient((value) async {
              request = value;
              return http.Response(
                jsonEncode({
                  'data': [_requestData],
                }),
                200,
                headers: {'content-type': 'application/json'},
              );
            }),
          ),
          catalogApi: CatalogApi(
            client: MockClient(
              (_) async => http.Response(jsonEncode({'data': []}), 200),
            ),
          ),
          onLogout: () {},
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Mes demandes'), findsOneWidget);
    expect(find.text('Site vitrine'), findsOneWidget);
    expect(find.text('En attente'), findsOneWidget);
    expect(find.text('Je souhaite créer un site vitrine.'), findsOneWidget);
    expect(request?.headers['authorization'], 'Bearer client-token');
  });

  testWidgets('shows an error and recovers to the empty state on retry', (
    tester,
  ) async {
    var requests = 0;
    await tester.pumpWidget(
      MaterialApp(
        home: ServiceRequestsScreen(
          user: _user,
          api: ServiceRequestsApi(
            client: MockClient((_) async {
              requests++;
              if (requests == 1) {
                return http.Response(
                  jsonEncode({'message': 'Demandes indisponibles.'}),
                  503,
                );
              }
              return http.Response(jsonEncode({'data': <dynamic>[]}), 200);
            }),
          ),
          catalogApi: CatalogApi(
            client: MockClient(
              (_) async => http.Response(jsonEncode({'data': []}), 200),
            ),
          ),
          onLogout: () {},
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Demandes indisponibles.'), findsOneWidget);
    await tester.tap(find.byKey(const Key('service-requests-retry-button')));
    await tester.pumpAndSettle();

    expect(find.text('Demandes indisponibles.'), findsNothing);
    expect(
      find.text('Vous n’avez pas encore envoyé de demande.'),
      findsOneWidget,
    );
  });

  testWidgets(
    'displays service description on form and allows cancelling an unpaid service request',
    (tester) async {
      await tester.pumpWidget(
        MaterialApp(
          home: ServiceRequestFormScreen(
            service: _service,
            api: ServiceRequestsApi(
              client: MockClient((_) async => http.Response('{}', 200)),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(
        find.byKey(const Key('service-form-description')),
        findsOneWidget,
      );
      expect(find.text('Création de site.'), findsOneWidget);

      var cancelled = false;
      String? deletePath;

      await tester.pumpWidget(
        MaterialApp(
          home: ServiceRequestsScreen(
            user: _user,
            api: ServiceRequestsApi(
              client: MockClient((request) async {
                if (request.method == 'DELETE') {
                  deletePath = request.url.path;
                  cancelled = true;
                  return http.Response(
                    jsonEncode({'message': 'Votre demande de service a été annulée.'}),
                    200,
                    headers: {'content-type': 'application/json; charset=utf-8'},
                  );
                }
                return http.Response(
                  jsonEncode({
                    'data': cancelled ? <dynamic>[] : [_requestData],
                  }),
                  200,
                  headers: {'content-type': 'application/json; charset=utf-8'},
                );
              }),
            ),
            catalogApi: CatalogApi(
              client: MockClient(
                (_) async => http.Response(jsonEncode({'data': []}), 200),
              ),
            ),
            onLogout: () {},
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('cancel-service-request-42')), findsOneWidget);
      await tester.tap(find.byKey(const Key('cancel-service-request-42')));
      await tester.pumpAndSettle();

      await tester.tap(
        find.byKey(const Key('confirm-cancel-service-request-button')),
      );
      await tester.pumpAndSettle();

      expect(deletePath, endsWith('/demandes/42'));
      expect(
        find.text('Vous n’avez pas encore envoyé de demande.'),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'submitting a fixed-price service immediately opens PaymentScreen',
    (tester) async {
      const fixedService = ServiceListing(
        id: 9,
        title: 'CV Professionnel',
        slug: 'cv-professionnel',
        description: 'Création de CV moderne en 24h.',
        price: 5000,
        category: CatalogCategory(id: 2, name: 'Bureautique', slug: 'bureautique'),
      );

      final serviceApi = ServiceRequestsApi(
        client: MockClient((request) async {
          return http.Response(
            jsonEncode({
              'data': {
                'id': 99,
                'description': 'Je veux un CV moderne pour un poste en comptabilité.',
                'status': 'en_attente',
                'created_at': '2026-12-11T10:00:00Z',
                'service': {
                  'id': 9,
                  'title': 'CV Professionnel',
                  'slug': 'cv-professionnel',
                  'price': 5000,
                },
                'payment_summary': {
                  'expected_amount': 5000,
                  'paid_amount': 0,
                  'remaining_amount': 5000,
                  'pending_amount': 0,
                  'min_payment_amount': null,
                  'is_fully_paid': false,
                  'has_approved_payment': false,
                  'latest_payment': null,
                },
              },
            }),
            201,
            headers: {'content-type': 'application/json'},
          );
        }),
      );

      final paymentApi = PaymentApi(
        client: MockClient((request) async {
          return http.Response(
            jsonEncode({
              'data': {
                'payment': {
                  'provider_name': 'Wave',
                  'base_url': 'https://pay.wave.com/m/test',
                  'fee_percent': 1,
                  'chariow_enabled': true,
                  'chariow_min_amount': 5000,
                },
              },
            }),
            200,
            headers: {'content-type': 'application/json'},
          );
        }),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: ServiceRequestFormScreen(
            service: fixedService,
            api: serviceApi,
            paymentApi: paymentApi,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('service-steps-card')), findsOneWidget);
      expect(find.text('Commander & passer au paiement'), findsOneWidget);

      await tester.enterText(
        find.byKey(const Key('service-request-description-field')),
        'Je veux un CV moderne pour un poste en comptabilité.',
      );
      final submitBtn = find.byKey(const Key('submit-service-request-button'));
      await tester.scrollUntilVisible(
        submitBtn,
        200,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.pumpAndSettle();
      await tester.tap(submitBtn);
      await tester.pumpAndSettle();

      expect(find.byType(PaymentScreen), findsOneWidget);
      expect(find.text('CV Professionnel'), findsWidgets);
      await tester.scrollUntilVisible(
        find.text('Paiement en ligne sécurisé'),
        200,
        scrollable: find.byType(Scrollable).last,
      );
      await tester.pumpAndSettle();
      expect(find.text('Paiement en ligne sécurisé'), findsOneWidget);
    },
  );
}

final _user = AuthenticatedUser(
  id: 8,
  name: 'Awa Traoré',
  email: 'awa@example.com',
);

const _service = ServiceListing(
  id: 5,
  title: 'Site vitrine',
  slug: 'site-vitrine',
  description: 'Création de site.',
  price: null,
  category: CatalogCategory(id: 1, name: 'Web', slug: 'web'),
);

const _requestData = {
  'id': 42,
  'description': 'Je souhaite créer un site vitrine.',
  'status': 'en_attente',
  'created_at': '2026-11-30T12:00:00.000000Z',
  'service': {'id': 5, 'title': 'Site vitrine', 'slug': 'site-vitrine'},
};
