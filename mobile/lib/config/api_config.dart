import 'package:flutter/foundation.dart';

class ApiConfig {
  static const _configuredBaseUrl = String.fromEnvironment('API_BASE_URL');

  static String get baseUrl => resolveBaseUrl(
        configuredUrl: _configuredBaseUrl,
        isRelease: kReleaseMode,
        isWeb: kIsWeb,
      );

  @visibleForTesting
  static String resolveBaseUrl({
    required String configuredUrl,
    required bool isRelease,
    required bool isWeb,
  }) {
    final trimmed = configuredUrl.trim();

    if (isRelease) {
      if (trimmed.isEmpty || !trimmed.startsWith('https://')) {
        throw StateError(
          'API_BASE_URL est obligatoire en mode release et doit utiliser HTTPS '
          '(ex: --dart-define=API_BASE_URL=https://excellencedc.alwaysdata.net/api/v1).',
        );
      }

      return trimmed;
    }

    if (trimmed.isNotEmpty) {
      return trimmed;
    }

    return isWeb
        ? 'http://127.0.0.1:8000/api/v1'
        : 'http://10.0.2.2:8000/api/v1';
  }
}
