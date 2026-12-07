class AppVersion {
  static const String current = '1.1.4';

  /// Retourne `true` si [currentVersion] est strictement inférieure à [minimumVersion].
  static bool isOutdated(String currentVersion, String minimumVersion) {
    final currentParts = _parse(currentVersion);
    final minParts = _parse(minimumVersion);
    if (currentParts == null || minParts == null) {
      return false;
    }

    for (var i = 0; i < 3; i++) {
      if (currentParts[i] < minParts[i]) return true;
      if (currentParts[i] > minParts[i]) return false;
    }

    return false;
  }

  static List<int>? _parse(String raw) {
    final cleaned = raw.trim().split('+').first.split('-').first;
    final parts = cleaned.split('.');
    if (parts.length != 3) return null;
    final numbers = <int>[];
    for (final part in parts) {
      final parsed = int.tryParse(part);
      if (parsed == null) return null;
      numbers.add(parsed);
    }
    return numbers;
  }
}
