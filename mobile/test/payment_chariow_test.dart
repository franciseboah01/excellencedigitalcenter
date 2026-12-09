import 'dart:convert';

import 'package:edc_mobile/models/payment_models.dart';
import 'package:edc_mobile/screens/payment_history_screen.dart';
import 'package:edc_mobile/screens/payment_screen.dart';
import 'package:edc_mobile/services/payment_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({'auth_token': 'test-token'});
  });

  testWidgets(
    'displays Chariow online payment option and shows flexible email reminder dialog',
    (tester) async {
      final api = PaymentApi(
        client: MockClient((request) async {
          if (request.method == 'GET' && request.url.path.endsWith('/config')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'payment': {
                    'provider_name': 'Wave',
                    'base_url': 'https://pay.wave.com/m/edc',
                    'fee_percent': 1,
                    'chariow_enabled': true,
                    'chariow_flexible_url':
                        'https://edc.mychariow.shop/paiement-libre',
                  },
                },
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          if (request.method == 'POST' &&
              request.url.path.endsWith('/paiements/chariow/initier')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'mode': 'flexible',
                  'payment_id': 42,
                  'checkout_url': 'https://edc.mychariow.shop/paiement-libre',
                  'reminder_email': 'client@excellencedc.com',
                },
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          return http.Response('{}', 404);
        }),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: PaymentScreen(
            targetType: 'formation',
            targetId: 7,
            targetTitle: 'Bureautique',
            summary: const PaymentSummary(
              totalPrice: 25000,
              minPaymentAmount: 10000,
              paidAmount: 0,
              remainingAmount: 25000,
            ),
            api: api,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Paiement en ligne Chariow'), findsOneWidget);
      expect(find.byKey(const Key('pay-chariow-button')), findsOneWidget);

      await tester.tap(find.byKey(const Key('pay-chariow-button')));
      await tester.pumpAndSettle();

      expect(find.text('Paiement Chariow (Prix libre)'), findsOneWidget);
      expect(
        find.textContaining('Montant à saisir : 25 000 FCFA'),
        findsOneWidget,
      );
      expect(find.textContaining('client@excellencedc.com'), findsOneWidget);

      await tester.tap(find.text('Annuler'));
      await tester.pumpAndSettle();
    },
  );

  testWidgets(
    'automatically hides Chariow and falls back to Wave when remaining amount is below chariow_min_amount',
    (tester) async {
      final api = PaymentApi(
        client: MockClient((request) async {
          if (request.method == 'GET' && request.url.path.endsWith('/config')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'payment': {
                    'provider_name': 'Wave',
                    'base_url': 'https://pay.wave.com/m/edc',
                    'fee_percent': 1,
                    'chariow_enabled': true,
                    'chariow_flexible_url':
                        'https://edc.mychariow.shop/paiement-libre',
                    'chariow_min_amount': 5000,
                  },
                },
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          return http.Response('{}', 404);
        }),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: PaymentScreen(
            targetType: 'service',
            targetId: 12,
            targetTitle: 'Correction CV',
            summary: const PaymentSummary(
              totalPrice: 2000,
              paidAmount: 0,
              remainingAmount: 2000,
            ),
            api: api,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Paiement en ligne Chariow'), findsNothing);
      expect(find.byKey(const Key('pay-chariow-button')), findsNothing);
      expect(find.byKey(const Key('open-payment-link-button')), findsOneWidget);
    },
  );

  testWidgets(
    'disables Chariow button with hint when user enters a partial amount below chariow_min_amount',
    (tester) async {
      final api = PaymentApi(
        client: MockClient((request) async {
          if (request.method == 'GET' && request.url.path.endsWith('/config')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'payment': {
                    'provider_name': 'Wave',
                    'base_url': 'https://pay.wave.com/m/edc',
                    'fee_percent': 1,
                    'chariow_enabled': true,
                    'chariow_flexible_url':
                        'https://edc.mychariow.shop/paiement-libre',
                    'chariow_min_amount': 5000,
                  },
                },
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          return http.Response('{}', 404);
        }),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: PaymentScreen(
            targetType: 'formation',
            targetId: 9,
            targetTitle: 'Excel',
            summary: const PaymentSummary(
              totalPrice: 30000,
              paidAmount: 0,
              remainingAmount: 30000,
            ),
            api: api,
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.text('Payer une partie'));
      await tester.pumpAndSettle();

      await tester.enterText(
        find.byKey(const Key('payment-amount-field')),
        '3000',
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('chariow-min-hint')), findsOneWidget);
      final button = tester.widget<FilledButton>(
        find.byKey(const Key('pay-chariow-button')),
      );
      expect(button.onPressed, isNull);
    },
  );

  testWidgets(
    'opens Chariow in an in-app browser tab and closes PaymentScreen automatically when payment is confirmed on resume',
    (tester) async {
      final launchedModes = <LaunchMode>[];
      Uri? launchedUri;
      bool? poppedResult;

      final api = PaymentApi(
        client: MockClient((request) async {
          if (request.method == 'GET' && request.url.path.endsWith('/config')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'payment': {
                    'provider_name': 'Wave',
                    'base_url': 'https://pay.wave.com/m/edc',
                    'fee_percent': 1,
                    'chariow_enabled': true,
                    'chariow_flexible_url':
                        'https://edc.mychariow.shop/paiement-libre',
                    'chariow_min_amount': 5000,
                  },
                },
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          if (request.method == 'POST' &&
              request.url.path.endsWith('/paiements/chariow/initier')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'mode': 'fixed',
                  'payment_id': 77,
                  'checkout_url': 'https://checkout.chariow.com/pay/chk_77',
                  'reminder_email': 'client@excellencedc.com',
                },
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          if (request.method == 'GET' &&
              request.url.path.endsWith('/paiements')) {
            return http.Response(
              jsonEncode({
                'data': [
                  {
                    'id': 77,
                    'target_type': 'formation',
                    'target_title': 'Bureautique',
                    'type': 'total',
                    'amount': 25000,
                    'fee_amount': 0,
                    'total_amount': 25000,
                    'status': 'paye',
                    'provider': 'chariow',
                  },
                ],
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          return http.Response('{}', 404);
        }),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: Builder(
            builder: (context) => Scaffold(
              body: ElevatedButton(
                onPressed: () async {
                  poppedResult = await Navigator.of(context).push<bool>(
                    MaterialPageRoute<bool>(
                      builder: (_) => PaymentScreen(
                        targetType: 'formation',
                        targetId: 7,
                        targetTitle: 'Bureautique',
                        summary: const PaymentSummary(
                          totalPrice: 25000,
                          paidAmount: 0,
                          remainingAmount: 25000,
                        ),
                        api: api,
                        chariowRetryDelay: Duration.zero,
                        urlLauncher: (uri, mode) async {
                          launchedUri = uri;
                          launchedModes.add(mode);
                          return true;
                        },
                      ),
                    ),
                  );
                },
                child: const Text('Ouvrir paiement'),
              ),
            ),
          ),
        ),
      );

      await tester.tap(find.text('Ouvrir paiement'));
      await tester.pumpAndSettle();

      await tester.tap(find.byKey(const Key('pay-chariow-button')));
      await tester.pumpAndSettle();

      expect(launchedUri, Uri.parse('https://checkout.chariow.com/pay/chk_77'));
      expect(launchedModes, [LaunchMode.inAppBrowserView]);

      // Simule la fermeture de l'onglet intégré Chariow et le retour sur EDC
      tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
      await tester.pumpAndSettle();

      expect(poppedResult, isTrue);
      expect(find.text('Ouvrir paiement'), findsOneWidget);
    },
  );

  testWidgets(
    'allows cancelling an unproven pending Wave attempt to switch back to Chariow or edit amount',
    (tester) async {
      String? deletePath;

      final api = PaymentApi(
        client: MockClient((request) async {
          if (request.method == 'GET' && request.url.path.endsWith('/config')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'payment': {
                    'provider_name': 'Wave',
                    'base_url': 'https://pay.wave.com/m/edc',
                    'fee_percent': 1,
                    'chariow_enabled': true,
                    'chariow_flexible_url':
                        'https://edc.mychariow.shop/paiement-libre',
                    'chariow_min_amount': 5000,
                  },
                },
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          if (request.method == 'DELETE') {
            deletePath = request.url.path;
            return http.Response(
              jsonEncode({'message': 'Tentative annulée.'}),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }

          return http.Response('{}', 404);
        }),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: PaymentScreen(
            targetType: 'formation',
            targetId: 7,
            targetTitle: 'Bureautique',
            summary: const PaymentSummary(
              totalPrice: 25000,
              paidAmount: 0,
              remainingAmount: 25000,
              latestPendingPayment: PendingPaymentInfo(
                id: 99,
                amount: 25000,
                feeAmount: 250,
                totalAmount: 25250,
                payerPhone: '0700000000',
                hasProof: false,
              ),
            ),
            api: api,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('pay-chariow-button')), findsNothing);
      expect(
        find.byKey(const Key('cancel-pending-wave-button')),
        findsOneWidget,
      );

      await tester.tap(find.byKey(const Key('cancel-pending-wave-button')));
      await tester.pumpAndSettle();

      expect(deletePath, endsWith('/paiements/99'));
      expect(find.byKey(const Key('pay-chariow-button')), findsOneWidget);
    },
  );

  testWidgets(
    'PaymentHistoryScreen displays Chariow note in success color and handles refunded status',
    (tester) async {
      final api = PaymentApi(
        client: MockClient((request) async {
          if (request.method == 'GET' &&
              request.url.path.endsWith('/paiements')) {
            return http.Response(
              jsonEncode({
                'data': [
                  {
                    'id': 10,
                    'target_type': 'formation',
                    'target_title': 'Excel Pro',
                    'type': 'total',
                    'amount': 25000,
                    'fee_amount': 0,
                    'total_amount': 25000,
                    'status': 'paye',
                    'provider': 'chariow',
                    'receipt_number': 'REC-2026-001',
                    'admin_note': 'Validé automatiquement via Chariow Pulse',
                  },
                  {
                    'id': 11,
                    'target_type': 'service',
                    'target_title': 'Logo',
                    'type': 'total',
                    'amount': 10000,
                    'fee_amount': 0,
                    'total_amount': 10000,
                    'status': 'rembourse',
                    'provider': 'wave',
                  },
                ],
              }),
              200,
              headers: {'content-type': 'application/json; charset=utf-8'},
            );
          }
          return http.Response('{}', 404);
        }),
      );

      await tester.pumpWidget(
        MaterialApp(home: PaymentHistoryScreen(api: api)),
      );
      await tester.pumpAndSettle();

      expect(find.text('Remboursé'), findsOneWidget);
      expect(find.textContaining('Moyen : Chariow'), findsOneWidget);
      expect(find.textContaining('REC-2026-001'), findsOneWidget);

      final chariowNoteText = tester.widget<Text>(
        find.text('Validé automatiquement via Chariow Pulse'),
      );
      expect(chariowNoteText.style?.color, const Color(0xFF047857));
    },
  );
}
