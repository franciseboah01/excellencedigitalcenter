import 'package:edc_mobile/config/api_config.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('ApiConfig.resolveBaseUrl', () {
    test('rejette une URL vide en mode release', () {
      expect(
        () => ApiConfig.resolveBaseUrl(
          configuredUrl: '',
          isRelease: true,
          isWeb: false,
        ),
        throwsA(isA<StateError>()),
      );
    });

    test('rejette une URL HTTP en clair en mode release', () {
      expect(
        () => ApiConfig.resolveBaseUrl(
          configuredUrl: 'http://excellencedc.alwaysdata.net/api/v1',
          isRelease: true,
          isWeb: false,
        ),
        throwsA(isA<StateError>()),
      );
    });

    test('accepte une URL HTTPS en mode release', () {
      final url = ApiConfig.resolveBaseUrl(
        configuredUrl: 'https://excellencedc.alwaysdata.net/api/v1',
        isRelease: true,
        isWeb: false,
      );
      expect(url, 'https://excellencedc.alwaysdata.net/api/v1');
    });

    test('utilise le fallback local uniquement en mode debug', () {
      expect(
        ApiConfig.resolveBaseUrl(
          configuredUrl: '',
          isRelease: false,
          isWeb: false,
        ),
        'http://10.0.2.2:8000/api/v1',
      );
      expect(
        ApiConfig.resolveBaseUrl(
          configuredUrl: '',
          isRelease: false,
          isWeb: true,
        ),
        'http://127.0.0.1:8000/api/v1',
      );
    });
  });
}
