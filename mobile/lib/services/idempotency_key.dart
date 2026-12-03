import 'dart:math';

class IdempotencyKey {
  static final Random _random = Random.secure();

  /// Génère un identifiant UUID v4 aléatoire par soumission.
  static String generate() {
    final bytes = List<int>.generate(16, (_) => _random.nextInt(256));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    String hex(int value) => value.toRadixString(16).padLeft(2, '0');
    final h = bytes.map(hex).toList();

    return '${h.sublist(0, 4).join()}-'
        '${h.sublist(4, 6).join()}-'
        '${h.sublist(6, 8).join()}-'
        '${h.sublist(8, 10).join()}-'
        '${h.sublist(10, 16).join()}';
  }
}
