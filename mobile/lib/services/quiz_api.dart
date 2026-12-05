import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/quiz_models.dart';
import 'token_storage.dart';

class QuizApiException implements Exception {
  const QuizApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

class QuizApi {
  QuizApi({http.Client? client, TokenStorage? tokenStorage})
    : _client = client ?? http.Client(),
      _tokenStorage = tokenStorage ?? TokenStorage();

  final http.Client _client;
  final TokenStorage _tokenStorage;

  Future<QuizData> fetchFormationQuiz(int formationId, {int? quizId}) async {
    final token = await _readToken();
    final query = quizId != null ? '?quiz_id=$quizId' : '';

    late final http.Response response;
    try {
      response = await _client
          .get(
            Uri.parse(
              '${ApiConfig.baseUrl}/formations/$formationId/quiz$query',
            ),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const QuizApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const QuizApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw QuizApiException(
        message is String ? message : 'Quiz indisponible pour cette formation.',
      );
    }

    final data = decoded['data'];
    if (data is! Map<String, dynamic>) {
      throw const QuizApiException('Réponse du quiz invalide.');
    }

    return QuizData.fromJson(data);
  }

  Future<QuizSubmitResult> submitQuiz(
    int quizId,
    Map<int, int> answers,
  ) async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .post(
            Uri.parse('${ApiConfig.baseUrl}/quiz/$quizId/submit'),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer $token',
            },
            body: jsonEncode({
              'answers': {
                for (final entry in answers.entries)
                  entry.key.toString(): entry.value,
              },
            }),
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const QuizApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const QuizApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw QuizApiException(
        message is String ? message : 'Impossible de soumettre le quiz.',
      );
    }

    final data = decoded['data'];
    if (data is! Map<String, dynamic>) {
      throw const QuizApiException('Résultat du quiz invalide.');
    }

    return QuizSubmitResult.fromJson(data);
  }

  Future<List<CertificateItem>> fetchCertificates() async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/certificats'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const QuizApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const QuizApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw QuizApiException(
        message is String ? message : 'Impossible de charger vos certificats.',
      );
    }

    final data = decoded['data'];
    if (data is! List<dynamic>) {
      throw const QuizApiException('Liste des certificats invalide.');
    }

    return data
        .whereType<Map<String, dynamic>>()
        .map(CertificateItem.fromJson)
        .toList();
  }

  Future<String> _readToken() async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const QuizApiException(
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
      throw const QuizApiException('Le serveur a renvoyé une réponse invalide.');
    }
    throw const QuizApiException('Le serveur a renvoyé une réponse invalide.');
  }
}
