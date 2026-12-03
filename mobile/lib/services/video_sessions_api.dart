import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/video_session_item.dart';
import 'token_storage.dart';

class VideoSessionsApiException implements Exception {
  const VideoSessionsApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class VideoSessionsApi {
  VideoSessionsApi({TokenStorage? tokenStorage, http.Client? client})
    : _tokenStorage = tokenStorage ?? TokenStorage(),
      _client = client ?? http.Client();

  final TokenStorage _tokenStorage;
  final http.Client _client;

  Future<List<VideoSessionItem>> fetchSessions({int? formationId}) async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const VideoSessionsApiException(
        'Connectez-vous pour consulter vos séances de visioconférence.',
      );
    }

    final query = formationId != null ? '?formation_id=$formationId' : '';
    final uri = Uri.parse('${ApiConfig.baseUrl}/visioconferences$query');

    late final http.Response response;
    try {
      response = await _client
          .get(
            uri,
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const VideoSessionsApiException(
        'Vérifiez votre connexion internet.',
      );
    } on http.ClientException {
      throw const VideoSessionsApiException(
        'Vérifiez votre connexion internet.',
      );
    }

    final Map<String, dynamic> decoded;
    try {
      final raw = jsonDecode(response.body);
      if (raw is! Map<String, dynamic>) {
        throw const FormatException();
      }
      decoded = raw;
    } on FormatException {
      throw const VideoSessionsApiException(
        'Le serveur a renvoyé une réponse invalide.',
      );
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw VideoSessionsApiException(
        (decoded['message'] as String?) ??
            'Impossible de charger les visioconférences.',
        statusCode: response.statusCode,
      );
    }

    final data = decoded['data'];
    if (data is! List<dynamic>) {
      return const [];
    }

    return data
        .whereType<Map<String, dynamic>>()
        .map(VideoSessionItem.fromJson)
        .toList();
  }
}
