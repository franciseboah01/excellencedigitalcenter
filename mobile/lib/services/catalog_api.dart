import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/catalog_item.dart';
import '../models/contact_info.dart';

class CatalogApiException implements Exception {
  const CatalogApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

class CatalogApi {
  CatalogApi({http.Client? client}) : _client = client ?? http.Client();

  final http.Client _client;

  Future<List<ServiceListing>> fetchServices() async {
    final items = await _fetchItems('services');
    return items.map(ServiceListing.fromJson).toList();
  }

  Future<List<FormationListing>> fetchFormations() async {
    final items = await _fetchItems('formations');
    return items.map(FormationListing.fromJson).toList();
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
