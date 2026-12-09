import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/formation_enrollment.dart';
import 'idempotency_key.dart';
import 'token_storage.dart';

class FormationEnrollmentApiException implements Exception {
  const FormationEnrollmentApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class FormationEnrollmentsApi {
  FormationEnrollmentsApi({TokenStorage? tokenStorage, http.Client? client})
    : _tokenStorage = tokenStorage ?? TokenStorage(),
      _client = client ?? http.Client();

  final TokenStorage _tokenStorage;
  final http.Client _client;

  Future<List<FormationEnrollment>> fetchMine() async {
    final response = await _request('GET');
    final data = response['data'];
    if (data is! List<dynamic>) {
      throw const FormationEnrollmentApiException(
        'Le serveur a renvoyé une liste d’inscriptions invalide.',
      );
    }

    try {
      return data
          .map(
            (item) =>
                FormationEnrollment.fromJson(item as Map<String, dynamic>),
          )
          .toList();
    } on TypeError {
      throw const FormationEnrollmentApiException(
        'Le serveur a renvoyé une inscription invalide.',
      );
    } on FormatException catch (error) {
      throw FormationEnrollmentApiException(error.message);
    }
  }

  Future<FormationEnrollment> enroll(int formationId) async {
    final response = await _request(
      'POST',
      body: {'formation_id': formationId},
    );
    final data = response['data'];
    if (data is! Map<String, dynamic>) {
      throw const FormationEnrollmentApiException(
        'Le serveur a renvoyé une inscription invalide.',
      );
    }

    try {
      return FormationEnrollment.fromJson(data);
    } on TypeError {
      throw const FormationEnrollmentApiException(
        'Le serveur a renvoyé une inscription invalide.',
      );
    } on FormatException catch (error) {
      throw FormationEnrollmentApiException(error.message);
    }
  }

  Future<void> cancel(int enrollmentId) async {
    await _request('DELETE', pathSuffix: '/$enrollmentId');
  }

  Future<Map<String, dynamic>> _request(
    String method, {
    String pathSuffix = '',
    Map<String, Object>? body,
  }) async {
    final token = await _tokenStorage.read();
    if (token == null) {
      throw const FormationEnrollmentApiException(
        'Connectez-vous pour gérer vos inscriptions.',
      );
    }

    final headers = <String, String>{
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
      if (method == 'POST') 'Idempotency-Key': IdempotencyKey.generate(),
      if (body != null) 'Content-Type': 'application/json',
    };
    final uri = Uri.parse(
      '${ApiConfig.baseUrl}/inscriptions-formations$pathSuffix',
    );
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
        case 'DELETE':
          response = await _client
              .delete(uri, headers: headers)
              .timeout(const Duration(seconds: 15));
        default:
          throw const FormationEnrollmentApiException(
            'Méthode API non prise en charge.',
          );
      }
    } on TimeoutException {
      throw const FormationEnrollmentApiException(
        'Vérifiez votre connexion internet.',
      );
    } on http.ClientException {
      throw const FormationEnrollmentApiException(
        'Vérifiez votre connexion internet.',
      );
    }

    final decoded = _decodeResponse(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw FormationEnrollmentApiException(
        _errorMessage(decoded, response.statusCode),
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
      throw const FormationEnrollmentApiException(
        'Le serveur a renvoyé une réponse invalide.',
      );
    }

    throw const FormationEnrollmentApiException(
      'Le serveur a renvoyé une réponse invalide.',
    );
  }

  String _errorMessage(Map<String, dynamic> response, int statusCode) {
    if (statusCode == 401) {
      return 'Votre session a expiré. Reconnectez-vous.';
    }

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
