import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

class TokenStorageException implements Exception {
  const TokenStorageException(this.message);

  final String message;

  @override
  String toString() => message;
}

class TokenStorage {
  TokenStorage({FlutterSecureStorage? secureStorage})
    : _secureStorage = secureStorage ?? const FlutterSecureStorage(),
      _hasCustomSecureStorage = secureStorage != null;

  static const _tokenKey = 'auth_token';
  static const _issuedAtKey = 'auth_token_issued_at';

  final FlutterSecureStorage _secureStorage;
  final bool _hasCustomSecureStorage;
  final Map<String, String> _memoryFallback = {};

  bool get _useMemoryFallback =>
      !_hasCustomSecureStorage &&
      ServicesBinding.instance.runtimeType.toString().contains('Test');

  Future<String?> read() async {
    final secureToken = await _readSecure(_tokenKey);
    if (secureToken != null && secureToken.isNotEmpty) {
      return secureToken;
    }

    // Migration transparente depuis l'ancien SharedPreferences vers le stockage sécurisé.
    try {
      final preferences = await SharedPreferences.getInstance();
      final legacyToken = preferences.getString(_tokenKey);
      if (legacyToken != null && legacyToken.isNotEmpty) {
        await write(legacyToken);
        await preferences.remove(_tokenKey);
        return legacyToken;
      }
    } on MissingPluginException {
      // Environnement sans plugin natif.
    } on PlatformException {
      // Ignore les erreurs de lecture legacy si le stockage sécurisé fonctionne.
    }

    return null;
  }

  Future<DateTime?> readIssuedAt() async {
    final raw = await _readSecure(_issuedAtKey);
    if (raw == null || raw.isEmpty) {
      return null;
    }
    return DateTime.tryParse(raw);
  }

  Future<void> write(String token, {DateTime? issuedAt}) async {
    await _writeSecure(_tokenKey, token);
    await _writeSecure(
      _issuedAtKey,
      (issuedAt ?? DateTime.now().toUtc()).toIso8601String(),
    );
  }

  Future<void> clear() async {
    await _deleteSecure(_tokenKey);
    await _deleteSecure(_issuedAtKey);
    try {
      final preferences = await SharedPreferences.getInstance();
      await preferences.remove(_tokenKey);
    } on MissingPluginException {
      // Environnement de test.
    } on PlatformException {
      // Ignore.
    }
  }

  Future<String?> _readSecure(String key) async {
    if (_useMemoryFallback) {
      return _memoryFallback[key];
    }

    try {
      return await _secureStorage.read(key: key);
    } on MissingPluginException {
      return _memoryFallback[key];
    } on PlatformException catch (error) {
      throw TokenStorageException(
        error.message ?? 'Le stockage sécurisé est indisponible.',
      );
    }
  }

  Future<void> _writeSecure(String key, String value) async {
    if (_useMemoryFallback) {
      _memoryFallback[key] = value;
      return;
    }

    try {
      await _secureStorage.write(key: key, value: value);
    } on MissingPluginException {
      _memoryFallback[key] = value;
    } on PlatformException catch (error) {
      throw TokenStorageException(
        error.message ?? 'Le jeton de session n’a pas pu être enregistré.',
      );
    }
  }

  Future<void> _deleteSecure(String key) async {
    if (_useMemoryFallback) {
      _memoryFallback.remove(key);
      return;
    }

    try {
      await _secureStorage.delete(key: key);
    } on MissingPluginException {
      _memoryFallback.remove(key);
    } on PlatformException catch (error) {
      throw TokenStorageException(
        error.message ?? 'Le jeton de session n’a pas pu être supprimé.',
      );
    }
  }
}
