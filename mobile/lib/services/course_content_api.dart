import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/course_content.dart';
import 'token_storage.dart';

class CourseContentApiException implements Exception {
  const CourseContentApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

class CourseContentApi {
  CourseContentApi({http.Client? client, TokenStorage? tokenStorage})
    : _client = client ?? http.Client(),
      _tokenStorage = tokenStorage ?? TokenStorage();

  final http.Client _client;
  final TokenStorage _tokenStorage;

  Future<CourseContentData> fetchCourse(int formationId) async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/formations/$formationId/cours'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const CourseContentApiException(
        'Vérifiez votre connexion internet.',
      );
    } on http.ClientException {
      throw const CourseContentApiException(
        'Vérifiez votre connexion internet.',
      );
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw CourseContentApiException(
        message is String ? message : 'Accès au cours indisponible.',
      );
    }

    final data = decoded['data'];
    if (data is! Map<String, dynamic>) {
      throw const CourseContentApiException('Réponse du cours invalide.');
    }

    return CourseContentData.fromJson(data);
  }

  Future<({int remainingReadSeconds, bool completed})> startReading(
    int resourceId,
  ) async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .post(
            Uri.parse('${ApiConfig.baseUrl}/cours/$resourceId/start'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const CourseContentApiException(
        'Vérifiez votre connexion internet.',
      );
    } on http.ClientException {
      throw const CourseContentApiException(
        'Vérifiez votre connexion internet.',
      );
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw CourseContentApiException(
        message is String ? message : 'Impossible de démarrer la lecture.',
      );
    }

    final data = decoded['data'];
    if (data is Map<String, dynamic>) {
      return (
        remainingReadSeconds:
            (data['remaining_read_seconds'] as num?)?.toInt() ?? 0,
        completed: data['completed'] == true,
      );
    }

    return (remainingReadSeconds: 0, completed: false);
  }

  Future<bool> toggleComplete(int resourceId) async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .post(
            Uri.parse('${ApiConfig.baseUrl}/cours/$resourceId/complete'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const CourseContentApiException(
        'Vérifiez votre connexion internet.',
      );
    } on http.ClientException {
      throw const CourseContentApiException(
        'Vérifiez votre connexion internet.',
      );
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw CourseContentApiException(
        message is String
            ? message
            : 'Impossible de mettre à jour votre progression.',
      );
    }

    final data = decoded['data'];
    if (data is Map<String, dynamic> && data['completed'] is bool) {
      return data['completed'] as bool;
    }

    return false;
  }

  Future<String> _readToken() async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const CourseContentApiException(
        'Votre session a expiré. Reconnectez-vous.',
      );
    }
    return token;
  }

  Map<String, dynamic> _decodeJson(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
    } on FormatException {
      throw const CourseContentApiException(
        'Le serveur a renvoyé une réponse invalide.',
      );
    }
    throw const CourseContentApiException(
      'Le serveur a renvoyé une réponse invalide.',
    );
  }
}
