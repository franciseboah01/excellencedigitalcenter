import 'dart:convert';

import 'package:edc_mobile/models/payment_models.dart';
import 'package:edc_mobile/screens/payment_screen.dart';
import 'package:edc_mobile/services/payment_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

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
}
