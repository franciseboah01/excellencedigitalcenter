import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/catalog_item.dart';
import '../models/contact_info.dart';
import '../models/home_banner.dart';
import '../models/news_item.dart';
import 'token_storage.dart';

class CatalogApiException implements Exception {
  const CatalogApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

class CatalogApi {
  CatalogApi({http.Client? client, TokenStorage? tokenStorage})
    : _client = client ?? http.Client(),
      _tokenStorage = tokenStorage ?? TokenStorage();

  final http.Client _client;
  final TokenStorage _tokenStorage;

  Future<List<ServiceListing>> fetchServices() async {
    final items = await _fetchItems('services');
    return items.map(ServiceListing.fromJson).toList();
  }

  Future<List<FormationListing>> fetchFormations() async {
    final items = await _fetchItems('formations');
    return items.map(FormationListing.fromJson).toList();
  }

  Future<List<HomeBannerItem>> fetchBanners() async {
    try {
      final response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/bannieres'),
            headers: const {'Accept': 'application/json'},
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode < 200 || response.statusCode >= 300) {
        return const [];
      }

      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic> && decoded['data'] is List<dynamic>) {
        return (decoded['data'] as List<dynamic>)
            .whereType<Map<String, dynamic>>()
            .map(HomeBannerItem.fromJson)
            .toList();
      }
    } on TimeoutException {
      return const [];
    } on http.ClientException {
      return const [];
    } on FormatException {
      return const [];
    }

    return const [];
  }

  Future<ContactInfo> fetchContactInfo() async {
    try {
      final response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/config'),
            headers: const {'Accept': 'application/json'},
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode < 200 || response.statusCode >= 300) {
        return const ContactInfo();
      }

      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) {
        final data = decoded['data'];
        if (data is Map<String, dynamic>) {
          final contact = data['contact'];
          if (contact is Map<String, dynamic>) {
            return ContactInfo.fromJson(contact);
          }
        }
      }
    } on TimeoutException {
      return const ContactInfo();
    } on http.ClientException {
      return const ContactInfo();
    } on FormatException {
      return const ContactInfo();
    }

    return const ContactInfo();
  }

  Future<List<AnnouncementItem>> fetchAnnouncements() async {
    try {
      final response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/actualites'),
            headers: const {'Accept': 'application/json'},
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode < 200 || response.statusCode >= 300) {
        return const [];
      }

      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic> && decoded['data'] is List<dynamic>) {
        return (decoded['data'] as List<dynamic>)
            .whereType<Map<String, dynamic>>()
            .map(AnnouncementItem.fromJson)
            .toList();
      }
    } on TimeoutException {
      return const [];
    } on http.ClientException {
      return const [];
    } on FormatException {
      return const [];
    }

    return const [];
  }

  Future<List<ClientNotificationItem>> fetchNotifications() async {
    try {
      final token = await _tokenStorage.read();
      if (token == null || token.isEmpty) {
        return const [];
      }

      final response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/notifications'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode < 200 || response.statusCode >= 300) {
        return const [];
      }

      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic> && decoded['data'] is List<dynamic>) {
        return (decoded['data'] as List<dynamic>)
            .whereType<Map<String, dynamic>>()
            .map(ClientNotificationItem.fromJson)
            .toList();
      }
    } on TimeoutException {
      return const [];
    } on http.ClientException {
      return const [];
    } on FormatException {
      return const [];
    } on TokenStorageException {
      return const [];
    }

    return const [];
  }

  Future<List<ChatMessageItem>> fetchMessages() async {
    try {
      final token = await _tokenStorage.read();
      if (token == null || token.isEmpty) {
        return const [];
      }

      final response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/messages'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode < 200 || response.statusCode >= 300) {
        return const [];
      }

      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic> && decoded['data'] is List<dynamic>) {
        return (decoded['data'] as List<dynamic>)
            .whereType<Map<String, dynamic>>()
            .map(ChatMessageItem.fromJson)
            .toList();
      }
    } on TimeoutException {
      return const [];
    } on http.ClientException {
      return const [];
    } on FormatException {
      return const [];
    } on TokenStorageException {
      return const [];
    }

    return const [];
  }

  Future<ChatMessageItem> sendMessage(String body) async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const CatalogApiException(
        'Votre session a expiré. Reconnectez-vous.',
      );
    }

    late final http.Response response;
    try {
      response = await _client
          .post(
            Uri.parse('${ApiConfig.baseUrl}/messages'),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer $token',
            },
            body: jsonEncode({'body': body.trim()}),
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const CatalogApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const CatalogApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeResponse(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw CatalogApiException(
        message is String ? message : 'Impossible d’envoyer le message.',
      );
    }

    final data = decoded['data'];
    if (data is! Map<String, dynamic>) {
      throw const CatalogApiException('Réponse serveur invalide.');
    }

    return ChatMessageItem.fromJson(data);
  }

  Future<void> markMessagesRead() async {
    try {
      final token = await _tokenStorage.read();
      if (token == null || token.isEmpty) return;

      await _client
          .post(
            Uri.parse('${ApiConfig.baseUrl}/messages/read'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 10));
    } catch (_) {
      // Silencieux : l'état lu reste synchronisé localement.
    }
  }

  Future<List<Map<String, dynamic>>> _fetchItems(String endpoint) async {
    late final http.Response response;

    try {
      response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/$endpoint'),
            headers: const {'Accept': 'application/json'},
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const CatalogApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const CatalogApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeResponse(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw CatalogApiException(
        message is String
            ? message
            : 'Le catalogue est momentanément indisponible.',
      );
    }

    final data = decoded['data'];
    if (data is! List<dynamic>) {
      throw const CatalogApiException(
        'Le serveur a renvoyé un catalogue invalide.',
      );
    }

    return data.map((item) {
      if (item is! Map<String, dynamic>) {
        throw const CatalogApiException(
          'Le serveur a renvoyé un élément de catalogue invalide.',
        );
      }
      return item;
    }).toList();
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
    } on FormatException {
      throw const CatalogApiException(
        'Le serveur a renvoyé une réponse invalide.',
      );
    }

    throw const CatalogApiException(
      'Le serveur a renvoyé une réponse invalide.',
    );
  }
}
