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
  });
}
