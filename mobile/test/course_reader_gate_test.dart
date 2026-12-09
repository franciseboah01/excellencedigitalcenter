import 'dart:convert';

import 'package:edc_mobile/models/course_content.dart';
import 'package:edc_mobile/screens/course_content_screen.dart';
import 'package:edc_mobile/screens/course_reader_screen.dart';
import 'package:edc_mobile/services/course_content_api.dart';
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
    'locks quiz and sequential course 2 until courses are read, while completed courses allow free re-reading',
    (tester) async {
      final api = CourseContentApi(
        client: MockClient((request) async {
          return http.Response(
            jsonEncode({
              'data': {
                'formation': {
                  'id': 1,
                  'title': 'Bureautique',
                  'duration': '3 semaines',
                  'module_name': 'Débutant',
                },
                'progress': {
                  'completed_count': 1,
                  'total_count': 3,
                  'percent': 33,
                  'required_completed_count': 1,
                  'required_total_count': 3,
                  'required_percent': 33,
                },
                'quiz_gate': {
                  'require_course_completion': true,
                  'required_scope': 'cours',
                  'min_read_seconds': 180,
                  'sequential_courses': true,
                  'quiz_unlocked': false,
                  'lock_message':
                      'Terminez tous les cours obligatoires (1/3) avant de passer le quiz.',
                  'required_completed_count': 1,
                  'required_total_count': 3,
                },
                'resources': [
                  {
                    'id': 1,
                    'section': 'cours',
                    'title': 'Chapitre 1 : Terminé',
                    'content_html': '<p>Chapitre 1 validé.</p>',
                    'completed': true,
                    'is_required': true,
                    'is_locked': false,
                    'min_read_seconds': 0,
                    'remaining_read_seconds': 0,
                  },
                  {
                    'id': 2,
                    'section': 'cours',
                    'title': 'Chapitre 2 : En cours',
                    'content_html': '<p>Contenu du chapitre 2.</p>',
                    'completed': false,
                    'is_required': true,
                    'is_locked': false,
                    'min_read_seconds': 180,
                    'remaining_read_seconds': 180,
                  },
                  {
                    'id': 3,
                    'section': 'cours',
                    'title': 'Chapitre 3 : Verrouillé',
                    'content_html': null,
                    'completed': false,
                    'is_required': true,
                    'is_locked': true,
                    'lock_message':
                        'Terminez d’abord « Chapitre 2 : En cours » pour débloquer ce cours.',
                    'min_read_seconds': 180,
                    'remaining_read_seconds': 180,
                  },
                ],
              },
            }),
            200,
            headers: {'content-type': 'application/json; charset=utf-8'},
          );
        }),
      );

      await tester.pumpWidget(
        MaterialApp(
          home: CourseContentScreen(
            formationId: 1,
            formationTitle: 'Bureautique',
            api: api,
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Quiz verrouillé (1/3 cours)
      expect(find.text('Quiz verrouillé (1/3 cours)'), findsOneWidget);
      await tester.tap(find.byKey(const Key('open-course-quiz-button')));
      await tester.pumpAndSettle();
      expect(
        find.text(
          'Terminez tous les cours obligatoires (1/3) avant de passer le quiz.',
        ),
        findsOneWidget,
      );

      // Aucune case rapide "Marquer comme terminé" sur les cours textuels
      expect(find.byKey(const Key('toggle-complete-2')), findsNothing);
      expect(find.byKey(const Key('toggle-complete-3')), findsNothing);

      // Chapitre 1 terminé -> badge "✓ Terminé"
      expect(find.text('✓ Terminé'), findsOneWidget);

      // Faire défiler pour voir Chapitre 3 verrouillé -> badge "Verrouillé" + message
      await tester.drag(find.byType(ListView), const Offset(0, -450));
      await tester.pumpAndSettle();

      expect(find.text('Verrouillé'), findsOneWidget);
      expect(
        find.text(
          'Terminez d’abord « Chapitre 2 : En cours » pour débloquer ce cours.',
        ),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'CourseReaderScreen enforces scroll & countdown when unread, and frees re-reading once completed',
    (tester) async {
      // 1. Cours non terminé avec contenu long + timer 2s
      final longParagraphs = List.generate(
        18,
        (i) => '<p>Paragraphe pédagogique numéro ${i + 1} sur Word.</p>',
      ).join();

      const completedCallCount = 0;
      var calls = completedCallCount;

      final unreadResource = CourseResourceItem(
        id: 2,
        section: 'cours',
        title: 'Chapitre 2 : Mise en forme',
        contentHtml: '<h1>Introduction</h1>$longParagraphs',
        completed: false,
        isRequired: true,
        minReadSeconds: 2,
        remainingReadSeconds: 2,
      );

      await tester.pumpWidget(
        MaterialApp(
          home: CourseReaderScreen(
            resource: unreadResource,
            onStartReading: () async => 2,
            onToggleComplete: () async {
              calls++;
              return true;
            },
          ),
        ),
      );
      await tester.pump();

      final btnFinder = find.byKey(const Key('reader-toggle-complete-button'));
      expect(btnFinder, findsOneWidget);
      // En haut de page + temps restant 2s => bouton désactivé
      expect(tester.widget<FilledButton>(btnFinder).onPressed, isNull);
      expect(find.textContaining('Lecture requise'), findsOneWidget);

      // Attendre les 2 secondes du chrono, sans scroller en bas => toujours désactivé ("Défilez jusqu'en bas")
      await tester.pump(const Duration(seconds: 3));
      expect(tester.widget<FilledButton>(btnFinder).onPressed, isNull);
      expect(find.text('Défilez jusqu’en bas pour valider'), findsOneWidget);

      // Scroller jusqu'en bas => bouton actif ("J'ai terminé ce cours")
      for (var i = 0; i < 6; i++) {
        await tester.drag(
          find.byKey(const Key('reader-scroll-view')),
          const Offset(0, -1000),
        );
        await tester.pumpAndSettle();
      }

      expect(tester.widget<FilledButton>(btnFinder).onPressed, isNotNull);
      expect(find.text('J’ai terminé ce cours'), findsOneWidget);

      await tester.tap(btnFinder);
      await tester.pumpAndSettle();
      expect(calls, 1);
      expect(find.byKey(const Key('reader-completed-badge')), findsOneWidget);
      expect(find.text('Cours terminé · Relecture libre'), findsOneWidget);

      // 2. Rouvrir le cours déjà terminé => relecture libre sans verrou ni chrono
      final completedResource = unreadResource.copyWith(completed: true);
      await tester.pumpWidget(
        MaterialApp(
          home: CourseReaderScreen(
            resource: completedResource,
            onToggleComplete: () async => true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('reader-completed-badge')), findsOneWidget);
      expect(find.text('Cours terminé · Relecture libre'), findsOneWidget);
      expect(find.byKey(const Key('reader-reading-progress')), findsNothing);
    },
  );

  testWidgets(
    'required video with min_read_seconds displays its video completion button without deadlock',
    (tester) async {
      final api = CourseContentApi(
        client: MockClient((request) async {
          if (request.method == 'GET' && request.url.path.endsWith('/cours')) {
            return http.Response(
              jsonEncode({
                'data': {
                  'formation': {
                    'id': 7,
                    'title': 'Montage Vidéo',
                    'module': 'Intermédiaire',
                  },
                  'progress': {
                    'total': 1,
                    'completed': 0,
                    'percentage': 0,
                    'required_total': 1,
                    'required_completed': 0,
                    'quiz_unlocked': false,
                    'min_read_seconds': 180,
                    'sequential_courses': true,
                  },
                  'resources': [
                    {
                      'id': 55,
                      'section': 'lecon',
                      'title': 'Vidéo 1 : Interface',
                      'description': 'Découverte de l’interface.',
                      'video_provider': 'youtube',
                      'video_id': 'dQw4w9WgXcQ',
                      'completed': false,
                      'is_required': true,
                      'is_locked': false,
                      'min_read_seconds': 180,
                      'remaining_read_seconds': 180,
                    },
                  ],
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
          home: CourseContentScreen(
            formationId: 7,
            formationTitle: 'Montage Vidéo',
            api: api,
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Basculer sur l'onglet Vidéos
      await tester.tap(find.text('Vidéos'));
      await tester.pumpAndSettle();

      expect(find.byKey(const Key('play-youtube-55')), findsOneWidget);
      expect(find.byKey(const Key('toggle-complete-55')), findsOneWidget);
      expect(find.textContaining('Lancez la vidéo'), findsOneWidget);
    },
  );
}
