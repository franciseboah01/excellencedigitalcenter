import 'package:edc_mobile/config/app_version.dart';
import 'package:edc_mobile/services/token_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('AppVersion.isOutdated', () {
    test('détecte une version inférieure', () {
      expect(AppVersion.isOutdated('0.8.0', '1.0.0'), isTrue);
      expect(AppVersion.isOutdated('1.0.0', '1.0.1'), isTrue);
      expect(AppVersion.isOutdated('1.2.9', '1.3.0'), isTrue);
    });

    test('accepte une version égale ou supérieure', () {
      expect(AppVersion.isOutdated('1.0.0', '1.0.0'), isFalse);
      expect(AppVersion.isOutdated('1.2.0', '1.0.5'), isFalse);
      expect(AppVersion.isOutdated('2.0.0', '1.9.9'), isFalse);
    });
  });

  group('TokenStorage migration', () {
    test('migre un ancien jeton SharedPreferences et le supprime', () async {
      SharedPreferences.setMockInitialValues({'auth_token': 'legacy-token-123'});
      final storage = TokenStorage();

      final migrated = await storage.read();
      expect(migrated, 'legacy-token-123');

      final prefs = await SharedPreferences.getInstance();
      expect(prefs.getString('auth_token'), isNull);
    });
  });
}
