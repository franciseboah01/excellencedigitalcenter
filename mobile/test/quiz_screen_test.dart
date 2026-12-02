import 'dart:convert';

import 'package:edc_mobile/screens/quiz_screen.dart';
import 'package:edc_mobile/services/quiz_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({'auth_token': 'test-token'});
  });

  testWidgets('completes a quiz and displays score with certificate button', (
    tester,
  ) async {
    final api = QuizApi(
      client: MockClient((request) async {
        if (request.method == 'POST' &&
            request.url.path.endsWith('/quiz/7/submit')) {
          return http.Response(
            jsonEncode({
              'data': {
                'score': 100,
                'correct_count': 1,
                'total_questions': 1,
                'passing_score': 70,
                'passed': true,
                'certificate': {
                  'id': 3,
                  'certificate_code': 'EDC-2026-ABCD1234',
                  'formation_title': 'Bureautique',
                  'module_name': 'Débutant',
                  'printable_url':
                      'https://excellencedc.alwaysdata.net/certificats/EDC-2026-ABCD1234',
                },
              },
            }),
            200,
          );
        }

        return http.Response(
          jsonEncode({
            'data': {
              'id': 7,
              'formation_id': 1,
              'formation_title': 'Bureautique',
              'title': 'Quiz Bureautique',
              'duration_minutes': 10,
              'passing_score': 70,
              'questions': [
                {
                  'id': 100,
                  'question': 'Quel logiciel sert aux présentations ?',
                  'options': ['Word', 'Excel', 'PowerPoint'],
                },
              ],
            },
          }),
          200,
        );
      }),
    );

    await tester.pumpWidget(
      MaterialApp(
        home: QuizScreen(
          formationId: 1,
          formationTitle: 'Bureautique',
          api: api,
          enableTimer: false,
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Question 1 / 1'), findsOneWidget);
    expect(find.text('PowerPoint'), findsOneWidget);

    await tester.tap(find.byKey(const Key('quiz-option-2')));
    await tester.pumpAndSettle();

    await tester.tap(find.byKey(const Key('quiz-next-or-submit-button')));
    await tester.pumpAndSettle();

    expect(find.text('100%'), findsOneWidget);
    expect(find.text('Félicitations ! Quiz réussi'), findsOneWidget);
    expect(find.byKey(const Key('open-certificate-button')), findsOneWidget);
  });
}
