import 'package:edc_mobile/models/catalog_item.dart';
import 'package:edc_mobile/screens/formation_details_screen.dart';
import 'package:edc_mobile/services/formation_enrollments_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets(
    'displays enriched formation details: KPI chips, installments, objectives, prerequisites, locked curriculum and sticky CTA',
    (tester) async {
      final formation = FormationListing.fromJson({
        'id': 12,
        'title': 'Développement Web Pro',
        'slug': 'developpement-web-pro',
        'description': 'Apprenez à créer des sites modernes.',
        'objectives': [
          'Construire des pages responsives',
          'Déployer votre site en ligne',
        ],
        'prerequisites': 'Aucun prérequis technique.',
        'price': 30000,
        'original_price': 35000,
        'min_payment_amount': 10000,
        'discount_percent': 14,
        'duration': '6 semaines',
        'image_url': null,
        'courses_count': 2,
        'quizzes_count': 1,
        'learners_count': 18,
        'curriculum_preview': [
          {
            'title': 'Bases HTML & CSS',
            'section': 'cours',
            'section_label': 'Cours',
            'duration': '30 min',
            'has_video': false,
            'has_file': false,
          },
          {
            'title': 'Mise en ligne',
            'section': 'lecon',
            'section_label': 'Vidéo',
            'duration': '20 min',
            'has_video': true,
            'has_file': false,
          },
        ],
        'module': {'id': 1, 'name': 'Web', 'slug': 'web'},
      });

      await tester.pumpWidget(
        MaterialApp(
          home: FormationDetailsScreen(
            formation: formation,
            api: FormationEnrollmentsApi(),
            isAuthenticated: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Sticky CTA bar is visible immediately without scrolling
      expect(find.byKey(const Key('enroll-formation-button')), findsOneWidget);
      expect(find.text('30 000 FCFA'), findsOneWidget);
      expect(find.text('Dès 10 000 F'), findsOneWidget);

      // KPI chips & installments banner
      expect(find.text('2 chapitres'), findsWidgets);
      expect(find.text('1 quiz'), findsOneWidget);
      expect(find.text('18 apprenants'), findsOneWidget);
      expect(
        find.byKey(const Key('formation-installments-banner')),
        findsOneWidget,
      );

      // Scroll down to objectives & prerequisites
      await tester.scrollUntilVisible(
        find.byKey(const Key('formation-objectives-card')),
        200,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.pumpAndSettle();

      expect(find.text('Ce que vous allez apprendre'), findsOneWidget);
      expect(find.text('Construire des pages responsives'), findsOneWidget);

      // Scroll to prerequisites card
      await tester.scrollUntilVisible(
        find.byKey(const Key('formation-prerequisites-card')),
        200,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.pumpAndSettle();

      expect(find.text('Prérequis & Public cible'), findsOneWidget);
      expect(find.text('Aucun prérequis technique.'), findsOneWidget);

      // Scroll further down to locked curriculum preview
      await tester.scrollUntilVisible(
        find.byKey(const Key('formation-curriculum-card')),
        200,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.pumpAndSettle();

      expect(find.text('Programme de la formation'), findsOneWidget);
      expect(find.text('1. Bases HTML & CSS'), findsOneWidget);
      expect(find.text('2. Mise en ligne'), findsOneWidget);
    },
  );
}
