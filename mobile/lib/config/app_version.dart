class AppVersion {
  static const String current = '1.1.11';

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

  /// Extrait un numéro de version sémantique X.Y.Z depuis un texte (ex. "Mise à jour EDC v1.1.9").
  static String? extractVersion(String text) {
    final match = RegExp(r'\bv?(\d+\.\d+\.\d+)\b').firstMatch(text);
    return match?.group(1);
  }

  /// Retourne `true` si la version installée est supérieure ou égale à [targetVersion].
  static bool isAlreadyInstalled(String targetVersion, {String? currentVersion}) {
    final installed = currentVersion ?? current;
    if (_parse(installed) == null || _parse(targetVersion) == null) {
      return false;
    }
    return !isOutdated(installed, targetVersion);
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
