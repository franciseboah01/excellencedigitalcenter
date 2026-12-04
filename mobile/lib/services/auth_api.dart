import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/authenticated_user.dart';
import 'token_storage.dart';

class ApiException implements Exception {
  const ApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class AuthApi {
  AuthApi({TokenStorage? tokenStorage, http.Client? client})
    : _tokenStorage = tokenStorage ?? TokenStorage(),
      _client = client ?? http.Client();

  final TokenStorage _tokenStorage;
  final http.Client _client;

  Future<AuthenticatedUser> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    bool acceptedTerms = true,
  }) async {
    final response = await _request(
      'POST',
      '/auth/register',
      body: {
        'name': name.trim(),
        'email': email.trim(),
        'password': password,
        'password_confirmation': passwordConfirmation,
        'accepted_terms': acceptedTerms ? '1' : '0',
      },
    );

    return _saveSession(response);
  }

  Future<AuthenticatedUser> login({
    required String email,
    required String password,
  }) async {
    final response = await _request(
      'POST',
      '/auth/login',
      body: {'email': email.trim(), 'password': password},
    );

    return _saveSession(response);
  }

  Future<AuthenticatedUser?> restoreSession() async {
    final token = await _tokenStorage.read();
    if (token == null) {
      return null;
    }

    try {
      final issuedAt = await _tokenStorage.readIssuedAt();
      final shouldRefresh = issuedAt != null &&
          DateTime.now().toUtc().difference(issuedAt) >=
              const Duration(days: 1);

      if (shouldRefresh) {
        final refreshed = await _request(
          'POST',
          '/auth/refresh',
          body: const {},
          token: token,
        );
        return await _saveSession(refreshed);
      }

      final response = await _request('GET', '/user', token: token);
      return _parseUser(response);
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await _tokenStorage.clear();
        return null;
      }

      rethrow;
    }
  }

  Future<({String minAppVersion, String latestAppVersion, String updateUrl})?>
  fetchVersionPolicy() async {
    try {
      final response = await _request('GET', '/config');
      final data = response['data'];
      if (data is! Map<String, dynamic>) return null;
      final minVersion = data['min_app_version'];
      final latestVersion = data['latest_app_version'];
      final updateUrl = data['update_url'];
      if (minVersion is String && minVersion.isNotEmpty) {
        return (
          minAppVersion: minVersion,
          latestAppVersion:
              latestVersion is String && latestVersion.isNotEmpty
              ? latestVersion
              : minVersion,
          updateUrl: updateUrl is String && updateUrl.isNotEmpty
              ? updateUrl
              : 'https://excellencedc.alwaysdata.net/telecharger',
        );
      }
      return null;
    } catch (_) {
      return null;
    }
  }

  Future<void> deleteAccount({required String password}) async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const ApiException('Votre session a expiré. Reconnectez-vous.');
    }

    await _request(
      'DELETE',
      '/profile',
      body: {'password': password},
      token: token,
    );
    await _tokenStorage.clear();
  }

  Future<AuthenticatedUser> updateProfile({
    String? phone,
    String? currentPassword,
    String? newPassword,
    String? passwordConfirmation,
  }) async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const ApiException('Votre session a expiré. Reconnectez-vous.');
    }

    final body = <String, String>{'phone': phone?.trim() ?? ''};
    if (newPassword != null && newPassword.isNotEmpty) {
      body['current_password'] = currentPassword ?? '';
      body['password'] = newPassword;
      body['password_confirmation'] = passwordConfirmation ?? '';
    }

    final response = await _request(
      'PATCH',
      '/user/profile',
      body: body,
      token: token,
    );

    return _parseUser(response);
  }

  Future<AuthenticatedUser> verifyEmail({required String code}) async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const ApiException('Votre session a expiré. Reconnectez-vous.');
    }

    final response = await _request(
      'POST',
      '/auth/email/verify',
      body: {'code': code.trim()},
      token: token,
    );

    return _parseUser(response);
  }

  Future<String> resendEmailVerification() async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const ApiException('Votre session a expiré. Reconnectez-vous.');
    }

    final response = await _request(
      'POST',
      '/auth/email/resend',
      body: const {},
      token: token,
    );

    return (response['message'] as String?) ??
        'Un nouveau code a été envoyé par e-mail.';
  }

  Future<String> forgotPassword({required String email}) async {
    final response = await _request(
      'POST',
      '/auth/forgot-password',
      body: {'email': email.trim()},
    );

    return (response['message'] as String?) ??
        'Un code de réinitialisation a été envoyé par e-mail.';
  }

  Future<String> resetPassword({
    required String email,
    required String code,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response = await _request(
      'POST',
      '/auth/reset-password',
      body: {
        'email': email.trim(),
        'code': code.trim(),
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );

    return (response['message'] as String?) ??
        'Mot de passe réinitialisé avec succès.';
  }

  Future<void> logout() async {
    final token = await _tokenStorage.read();
    if (token == null) {
      return;
    }

    try {
      await _request('POST', '/auth/logout', token: token);
    } finally {
      await _tokenStorage.clear();
    }
  }

  Future<AuthenticatedUser> _saveSession(Map<String, dynamic> response) async {
    final token = response['token'];
    if (token is! String || token.isEmpty) {
      throw const ApiException('Le serveur n’a pas renvoyé de jeton valide.');
    }

    await _tokenStorage.write(token);
    return _parseUser(response);
  }

  AuthenticatedUser _parseUser(Map<String, dynamic> response) {
    final data = response['data'];
    if (data is! Map<String, dynamic>) {
      throw const ApiException('La réponse du serveur est invalide.');
    }

    try {
      return AuthenticatedUser.fromJson(data);
    } on TypeError {
      throw const ApiException('Les informations du profil sont invalides.');
    }
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    Map<String, String>? body,
    String? token,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      if (body != null) 'Content-Type': 'application/json',
      if (token != null) 'Authorization': 'Bearer $token',
    };

    final uri = Uri.parse('${ApiConfig.baseUrl}$path');
    late final http.Response response;

    try {
      switch (method) {
        case 'GET':
          response = await _client
              .get(uri, headers: headers)
              .timeout(const Duration(seconds: 15));
        case 'POST':
          response = await _client
              .post(uri, headers: headers, body: jsonEncode(body))
              .timeout(const Duration(seconds: 15));
        case 'PATCH':
          response = await _client
              .patch(uri, headers: headers, body: jsonEncode(body))
              .timeout(const Duration(seconds: 15));
        case 'DELETE':
          response = await _client
              .delete(uri, headers: headers, body: jsonEncode(body))
              .timeout(const Duration(seconds: 15));
        default:
          throw const ApiException('Méthode API non prise en charge.');
      }
    } on TimeoutException {
      throw const ApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const ApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeResponse(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        _errorMessage(decoded),
        statusCode: response.statusCode,
      );
    }

    return decoded;
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
    } on FormatException {
      throw const ApiException('Le serveur a renvoyé une réponse invalide.');
    }

    throw const ApiException('Le serveur a renvoyé une réponse invalide.');
  }

  String _errorMessage(Map<String, dynamic> response) {
    final errors = response['errors'];
    if (errors is Map<String, dynamic>) {
      final messages = errors.values
          .whereType<List<dynamic>>()
          .expand((messages) => messages.whereType<String>())
          .toList();
      if (messages.isNotEmpty) {
        return messages.join('\n');
      }
    }

    final message = response['message'];
    if (message is String && message.isNotEmpty) {
      return message;
    }

    return 'Une erreur est survenue. Veuillez réessayer.';
  }
}
