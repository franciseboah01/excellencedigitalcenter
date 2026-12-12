import 'package:edc_admin/main.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  test('no secret admin path is hardcoded in repository defaults', () {
    expect(kAdminOrigin, 'https://excellencedc.alwaysdata.net');
    expect(kAdminBaseUrl, isEmpty);
  });

  test('sanitizeAdminPath accepts secret slug or official full URL only', () {
    expect(sanitizeAdminPath('  mon-bureau-prive  '), 'mon-bureau-prive');
    expect(sanitizeAdminPath('/mon-bureau-prive/login/'), 'mon-bureau-prive');
    expect(
      sanitizeAdminPath(
        'https://excellencedc.alwaysdata.net/mon-bureau-prive/login',
      ),
      'mon-bureau-prive',
    );
    expect(
      sanitizeAdminPath('https://evil.example.com/mon-bureau-prive'),
      isEmpty,
    );
    expect(
      buildAdminUri('mon-bureau-prive')?.toString(),
      'https://excellencedc.alwaysdata.net/mon-bureau-prive/login',
    );
  });

  testWidgets('displays private setup screen when no admin path is saved', (
    tester,
  ) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const EdcAdminApp());
    await tester.pumpAndSettle();

    expect(find.text('Accès privé EDC Admin'), findsOneWidget);
    expect(find.text('Enregistrer & Ouvrir'), findsOneWidget);
  });
}
