import 'dart:convert';

import 'package:edc_mobile/screens/course_content_screen.dart';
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

  testWidgets('displays course tabs and updates live completion progress', (
    tester,
  ) async {
    final api = CourseContentApi(
      client: MockClient((request) async {
        if (request.method == 'POST' &&
            request.url.path.endsWith('/cours/10/complete')) {
          return http.Response(
            jsonEncode({
              'data': {'course_resource_id': 10, 'completed': true},
            }),
            200,
          );
        }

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
                'completed_count': 0,
                'total_count': 3,
                'percent': 0,
              },
              'resources': [
                {
                  'id': 9,
                  'section': 'cours',
                  'title': 'Chapitre 1 : Bases de Word',
                  'description': 'Cours complet.',
                  'content_html': '<h1>Bases</h1><p>Bienvenue.</p>',
                  'duration': '10 min',
                  'video_provider': 'youtube',
                  'video_id': 'abcDEF123_-',
                  'resource_url': null,
                  'file_url': null,
                  'completed': false,
                },
                {
                  'id': 10,
                  'section': 'lecon',
                  'title': 'Leçon 1 : Découvrir Word',
                  'description': 'Introduction à Word.',
                  'duration': '15 min',
                  'video_provider': 'youtube',
                  'video_id': 'dQw4w9WgXcQ',
                  'resource_url': null,
                  'file_url': null,
                  'completed': false,
                },
                {
                  'id': 11,
                  'section': 'ressource',
                  'title': 'Support PDF Word',
                  'description': 'Fiche récapitulative.',
                  'duration': null,
                  'video_provider': null,
                  'video_id': null,
                  'resource_url': null,
                  'file_url': 'https://excellencedc.alwaysdata.net/word.pdf',
                  'completed': false,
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
        home: CourseContentScreen(
          formationId: 1,
          formationTitle: 'Bureautique',
          api: api,
          youtubePlayerBuilder: (videoId, title) => Container(
            key: Key('mock-yt-$videoId'),
            height: 180,
            alignment: Alignment.center,
            child: Text('Lecteur YouTube : $videoId'),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Bureautique'), findsOneWidget);
    expect(find.text('0/3 (0%)'), findsOneWidget);

    // Onglet par défaut = Cours + ordre exact : Cours, Fichiers, Vidéos, Exercices
    final chips = tester
        .widgetList<ChoiceChip>(find.byType(ChoiceChip))
        .map((c) => (c.label as Text).data)
        .toList();
    expect(chips, ['Cours', 'Fichiers', 'Vidéos', 'Exercices']);
    expect(find.text('Chapitre 1 : Bases de Word'), findsOneWidget);
    expect(find.text('Lire le cours'), findsOneWidget);
    expect(find.text('Lire la vidéo'), findsNothing);

    // Basculer vers Fichiers : bouton Lire le fichier (plus de Télécharger)
    await tester.tap(find.text('Fichiers'));
    await tester.pumpAndSettle();
    expect(find.text('Support PDF Word'), findsOneWidget);
    expect(find.text('Lire le fichier'), findsOneWidget);
    expect(find.text('Télécharger le support'), findsNothing);

    // Basculer vers Vidéos : uniquement les boutons vidéo (pas de Lire le cours)
    await tester.tap(find.text('Vidéos'));
    await tester.pumpAndSettle();
    expect(find.text('Chapitre 1 : Bases de Word'), findsOneWidget);
    expect(find.text('Leçon 1 : Découvrir Word'), findsOneWidget);
    expect(find.text('Lire le cours'), findsNothing);
    expect(find.byKey(const Key('play-youtube-10')), findsOneWidget);
    expect(find.byKey(const Key('mock-yt-dQw4w9WgXcQ')), findsNothing);

    await tester.ensureVisible(find.byKey(const Key('play-youtube-10')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('play-youtube-10')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('mock-yt-dQw4w9WgXcQ')), findsOneWidget);
    expect(find.text('Lecteur YouTube : dQw4w9WgXcQ'), findsOneWidget);
    expect(find.text('Fermer la vidéo'), findsOneWidget);

    await tester.ensureVisible(find.byKey(const Key('toggle-complete-10')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('toggle-complete-10')));
    await tester.pumpAndSettle();

    await tester.drag(find.byType(ListView), const Offset(0, 700));
    await tester.pumpAndSettle();
    expect(find.text('1/3 (33%)'), findsOneWidget);
  });
}
