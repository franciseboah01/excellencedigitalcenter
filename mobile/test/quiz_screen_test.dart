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

  testWidgets(
    'completes a quiz, hides retry when passed, and displays correction in green/red',
    (tester) async {
      final api = QuizApi(
        client: MockClient((request) async {
          if (request.method == 'POST' &&
              request.url.path.endsWith('/quiz/7/submit')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'score': 50,
                  'correct_count': 1,
                  'total_questions': 2,
                  'passing_score': 50,
                  'passed': true,
                  'can_retry': false,
                  'passed_quizzes_count': 1,
                  'total_quizzes_count': 1,
                  'remaining_quizzes_count': 0,
                  'review': [
                    {
                      'question_id': 100,
                      'question': 'Quel logiciel sert aux présentations ?',
                      'options': ['Word', 'Excel', 'PowerPoint'],
                      'selected_option_index': 2,
                      'correct_option_index': 2,
                      'is_correct': true,
                    },
                    {
                      'question_id': 101,
                      'question': 'Quel logiciel sert aux tableurs ?',
                      'options': ['Word', 'Excel', 'PowerPoint'],
                      'selected_option_index': 0,
                      'correct_option_index': 1,
                      'is_correct': false,
                    },
                  ],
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
                'passing_score': 50,
                'passed': false,
                'can_retry': true,
                'questions': [
                  {
                    'id': 100,
                    'question': 'Quel logiciel sert aux présentations ?',
                    'options': ['Word', 'Excel', 'PowerPoint'],
                  },
                  {
                    'id': 101,
                    'question': 'Quel logiciel sert aux tableurs ?',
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

      expect(find.text('Question 1 / 2'), findsOneWidget);
      await tester.tap(find.byKey(const Key('quiz-option-2')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('quiz-next-or-submit-button')));
      await tester.pumpAndSettle();

      await tester.tap(find.byKey(const Key('quiz-option-0')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('quiz-next-or-submit-button')));
      await tester.pumpAndSettle();

      expect(find.text('50%'), findsOneWidget);
      expect(find.text('Félicitations ! Quiz réussi'), findsOneWidget);
      expect(find.byKey(const Key('open-certificate-button')), findsOneWidget);

      // Aucun bouton "Recommencer" ou "Réessayer" quand le quiz est réussi
      expect(find.text('Recommencer le quiz'), findsNothing);
      expect(find.byKey(const Key('retry-quiz-button')), findsNothing);

      // Cliquer sur "Voir la correction" affiche les réponses vertes et rouges
      final correctionBtn = find.byKey(
        const Key('toggle-quiz-correction-button'),
      );
      expect(correctionBtn, findsOneWidget);
      await tester.ensureVisible(correctionBtn);
      await tester.tap(correctionBtn);
      await tester.pumpAndSettle();

      expect(find.text('Correction détaillée'), findsOneWidget);
      await tester.drag(find.byType(ListView), const Offset(0, -400));
      await tester.pumpAndSettle();
      expect(find.text('✓ Correct'), findsOneWidget);
      await tester.drag(find.byType(ListView), const Offset(0, -400));
      await tester.pumpAndSettle();
      expect(find.text('✗ Incorrect'), findsOneWidget);
      expect(find.text('Bonne réponse'), findsOneWidget);
    },
  );
}
