import 'package:edc_mobile/main.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  testWidgets('shows the sign-in form and can open registration', (
    tester,
  ) async {
    await tester.pumpWidget(const MainApp());
    await tester.pumpAndSettle();

    expect(find.text('Bienvenue !'), findsOneWidget);
    expect(find.byKey(const Key('email-field')), findsOneWidget);
    expect(find.byKey(const Key('password-field')), findsOneWidget);
    expect(find.byKey(const Key('browse-catalog-button')), findsNothing);
    expect(find.text('Découvrir les services et formations'), findsNothing);

    await tester.ensureVisible(find.byKey(const Key('auth-mode-toggle')));
    await tester.tap(find.byKey(const Key('auth-mode-toggle')));
    await tester.pumpAndSettle();

    expect(find.text('Créer un compte'), findsOneWidget);
    expect(find.byKey(const Key('name-field')), findsOneWidget);
    expect(
      find.byKey(const Key('password-confirmation-field')),
      findsOneWidget,
    );
    expect(find.byKey(const Key('read-cgu-tile')), findsOneWidget);
    expect(find.byKey(const Key('read-privacy-tile')), findsOneWidget);
  });

  testWidgets(
    'registration requires reading both CGU and privacy policy to unlock checkbox',
    (tester) async {
      // Utiliser une taille mobile réaliste pour garantir le défilement des textes légaux
      tester.view.physicalSize = const Size(390, 680);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);

      await tester.pumpWidget(const MainApp());
      await tester.pumpAndSettle();

      await tester.ensureVisible(find.byKey(const Key('auth-mode-toggle')));
      await tester.tap(find.byKey(const Key('auth-mode-toggle')));
      await tester.pumpAndSettle();

      // Saisir un nom pour vérifier qu'il est conservé pendant la lecture des documents
      await tester.enterText(
        find.byKey(const Key('name-field')),
        'Amina Traoré',
      );

      // Tenter de cocher la case avant lecture : elle doit rester décochée
      final checkboxFinder = find.byKey(const Key('accept-terms-checkbox'));
      await tester.ensureVisible(checkboxFinder);
      await tester.tap(checkboxFinder);
      await tester.pumpAndSettle();

      expect(
        tester.widget<CheckboxListTile>(checkboxFinder).value,
        isFalse,
      );
      expect(
        find.text(
          'Veuillez d’abord lire les CGU et la Politique de confidentialité ci-dessus.',
        ),
        findsOneWidget,
      );

      // Lire les CGU : bouton désactivé tant qu'on n'a pas défilé jusqu'en bas
      await tester.ensureVisible(find.byKey(const Key('read-cgu-tile')));
      await tester.tap(find.byKey(const Key('read-cgu-tile')));
      await tester.pumpAndSettle();

      final confirmBtnFinder = find.byKey(
        const Key('legal-confirm-read-button'),
      );
      expect(confirmBtnFinder, findsOneWidget);
      expect(
        tester.widget<ElevatedButton>(confirmBtnFinder).onPressed,
        isNull,
      );

      // Scroller jusqu'en bas du document
      for (var i = 0; i < 4; i++) {
        await tester.drag(
          find.byKey(const Key('legal-document-scroll')),
          const Offset(0, -1000),
        );
        await tester.pumpAndSettle();
      }

      expect(
        tester.widget<ElevatedButton>(confirmBtnFinder).onPressed,
        isNotNull,
      );
      await tester.tap(confirmBtnFinder);
      await tester.pumpAndSettle();

      // CGU marquées "✓ Lu", mais Politique encore "À lire" => case toujours verrouillée
      expect(find.text('✓ Lu'), findsOneWidget);
      expect(find.text('À lire'), findsOneWidget);

      // Lire la Politique de confidentialité
      await tester.ensureVisible(find.byKey(const Key('read-privacy-tile')));
      await tester.tap(find.byKey(const Key('read-privacy-tile')));
      await tester.pumpAndSettle();

      expect(
        tester.widget<ElevatedButton>(confirmBtnFinder).onPressed,
        isNull,
      );
      for (var i = 0; i < 4; i++) {
        await tester.drag(
          find.byKey(const Key('legal-document-scroll')),
          const Offset(0, -1000),
        );
        await tester.pumpAndSettle();
      }

      await tester.tap(confirmBtnFinder);
      await tester.pumpAndSettle();

      // Les 2 documents sont lus : le nom saisi est intact et la case se coche
      expect(find.text('✓ Lu'), findsNWidgets(2));
      expect(find.text('Amina Traoré'), findsOneWidget);

      await tester.ensureVisible(checkboxFinder);
      await tester.tap(checkboxFinder);
      await tester.pumpAndSettle();

      expect(
        tester.widget<CheckboxListTile>(checkboxFinder).value,
        isTrue,
      );
    },
  );
}
