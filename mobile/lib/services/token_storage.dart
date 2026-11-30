import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

class TokenStorageException implements Exception {
  const TokenStorageException(this.message);

  final String message;

  @override
  String toString() => message;
}

class TokenStorage {
  static const _tokenKey = 'auth_token';

  Future<String?> read() async {
    final preferences = await _getPreferences();
    return preferences.getString(_tokenKey);
  }

  Future<void> write(String token) async {
    final preferences = await _getPreferences();
    if (!await preferences.setString(_tokenKey, token)) {
      throw const TokenStorageException(
        'Le jeton de session n’a pas pu être enregistré.',
      );
    }
  }

  Future<void> clear() async {
    final preferences = await _getPreferences();
    if (!await preferences.remove(_tokenKey)) {
      throw const TokenStorageException(
        'Le jeton de session n’a pas pu être supprimé.',
      );
    }
  }

  Future<SharedPreferences> _getPreferences() async {
    try {
      return await SharedPreferences.getInstance();
    } on PlatformException catch (error) {
      throw TokenStorageException(
        error.message ?? 'Le stockage local est indisponible.',
      );
    }
  }
}
