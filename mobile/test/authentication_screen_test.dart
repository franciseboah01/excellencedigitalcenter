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
    expect(find.byKey(const Key('read-cgu-link')), findsOneWidget);
    expect(find.byKey(const Key('read-privacy-link')), findsOneWidget);
    expect(find.byKey(const Key('read-cgu-tile')), findsNothing);
    expect(find.byKey(const Key('read-privacy-tile')), findsNothing);
  });

  testWidgets(
    'registration has inline clickable CGU/privacy links and freely checkable consent checkbox',
    (tester) async {
      await tester.pumpWidget(const MainApp());
      await tester.pumpAndSettle();

      await tester.ensureVisible(find.byKey(const Key('auth-mode-toggle')));
      await tester.tap(find.byKey(const Key('auth-mode-toggle')));
      await tester.pumpAndSettle();

      // Saisir un nom pour vérifier qu'il est conservé pendant la consultation des documents
      await tester.enterText(
        find.byKey(const Key('name-field')),
        'Amina Traoré',
      );

      // La case peut être cochée directement sans blocage préalable
      final checkboxFinder = find.byKey(const Key('accept-terms-checkbox'));
      await tester.ensureVisible(checkboxFinder);
      await tester.tap(checkboxFinder);
      await tester.pumpAndSettle();

      expect(tester.widget<Checkbox>(checkboxFinder).value, isTrue);

      // Le lien inline CGU ouvre l'écran des CGU dans l'app
      await tester.ensureVisible(find.byKey(const Key('read-cgu-link')));
      await tester.tap(find.byKey(const Key('read-cgu-link')));
      await tester.pumpAndSettle();

      final confirmBtnFinder = find.byKey(
        const Key('legal-confirm-read-button'),
      );
      expect(confirmBtnFinder, findsOneWidget);
      expect(
        tester.widget<ElevatedButton>(confirmBtnFinder).onPressed,
        isNotNull,
      );
      await tester.tap(confirmBtnFinder);
      await tester.pumpAndSettle();

      // Le lien inline Politique de confidentialité ouvre aussi le document et conserve le formulaire
      await tester.ensureVisible(find.byKey(const Key('read-privacy-link')));
      await tester.tap(find.byKey(const Key('read-privacy-link')));
      await tester.pumpAndSettle();

      expect(confirmBtnFinder, findsOneWidget);
      await tester.tap(confirmBtnFinder);
      await tester.pumpAndSettle();

      expect(find.text('Amina Traoré'), findsOneWidget);
      expect(tester.widget<Checkbox>(checkboxFinder).value, isTrue);
    },
  );
}
