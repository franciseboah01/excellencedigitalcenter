import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/service_request_entry.dart';
import 'idempotency_key.dart';
import 'token_storage.dart';

class ServiceRequestApiException implements Exception {
  const ServiceRequestApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class ServiceRequestsApi {
  ServiceRequestsApi({TokenStorage? tokenStorage, http.Client? client})
    : _tokenStorage = tokenStorage ?? TokenStorage(),
      _client = client ?? http.Client();

  final TokenStorage _tokenStorage;
  final http.Client _client;

  Future<List<ServiceRequestEntry>> fetchMine() async {
    final response = await _request('GET', '/demandes');
    final data = response['data'];
    if (data is! List<dynamic>) {
      throw const ServiceRequestApiException(
        'Le serveur a renvoyé une liste de demandes invalide.',
      );
    }

    try {
      return data
          .map(
            (item) =>
                ServiceRequestEntry.fromJson(item as Map<String, dynamic>),
          )
          .toList();
    } on TypeError {
      throw const ServiceRequestApiException(
        'Le serveur a renvoyé une demande invalide.',
      );
    } on FormatException catch (error) {
      throw ServiceRequestApiException(error.message);
    }
  }

  Future<ServiceRequestEntry> submit({
    required int serviceId,
    required String description,
    String? attachmentPath,
  }) async {
    final Map<String, dynamic> response;
    if (attachmentPath != null && attachmentPath.isNotEmpty) {
      response = await _submitMultipart(
        serviceId: serviceId,
        description: description.trim(),
        attachmentPath: attachmentPath,
      );
    } else {
      response = await _request(
        'POST',
        '/demandes',
        body: {'service_id': serviceId, 'description': description.trim()},
      );
    }
    final data = response['data'];
    if (data is! Map<String, dynamic>) {
      throw const ServiceRequestApiException(
        'Le serveur a renvoyé une demande invalide.',
      );
    }

    try {
      return ServiceRequestEntry.fromJson(data);
    } on TypeError {
      throw const ServiceRequestApiException(
        'Le serveur a renvoyé une demande invalide.',
      );
    } on FormatException catch (error) {
      throw ServiceRequestApiException(error.message);
    }
  }

  Future<void> cancel(int requestId) async {
    await _request('DELETE', '/demandes/$requestId');
  }

  Future<Map<String, dynamic>> _submitMultipart({
    required int serviceId,
    required String description,
    required String attachmentPath,
  }) async {
    final token = await _tokenStorage.read();
    if (token == null) {
      throw const ServiceRequestApiException(
        'Connectez-vous pour gérer vos demandes.',
      );
    }

    final uri = Uri.parse('${ApiConfig.baseUrl}/demandes');
    final request = http.MultipartRequest('POST', uri)
      ..headers['Accept'] = 'application/json'
      ..headers['Authorization'] = 'Bearer $token'
      ..headers['Idempotency-Key'] = IdempotencyKey.generate()
      ..fields['service_id'] = serviceId.toString()
      ..fields['description'] = description
      ..files.add(
        await http.MultipartFile.fromPath('attachment', attachmentPath),
      );

    late final http.Response response;
    try {
      final streamed = await _client
          .send(request)
          .timeout(const Duration(seconds: 30));
      response = await http.Response.fromStream(streamed);
    } on TimeoutException {
      throw const ServiceRequestApiException(
        'Vérifiez votre connexion internet.',
      );
    } on http.ClientException {
      throw const ServiceRequestApiException(
        'Vérifiez votre connexion internet.',
      );
    }

    final decoded = _decodeResponse(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ServiceRequestApiException(
        _errorMessage(decoded, response.statusCode),
        statusCode: response.statusCode,
      );
    }

    return decoded;
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    Map<String, Object>? body,
  }) async {
    final token = await _tokenStorage.read();
    if (token == null) {
      throw const ServiceRequestApiException(
        'Connectez-vous pour gérer vos demandes.',
      );
    }

    final headers = <String, String>{
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
      if (body != null) 'Content-Type': 'application/json',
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
        case 'DELETE':
          response = await _client
              .delete(uri, headers: headers)
              .timeout(const Duration(seconds: 15));
        default:
          throw const ServiceRequestApiException(
            'Méthode API non prise en charge.',
          );
      }
    } on TimeoutException {
      throw const ServiceRequestApiException(
        'Vérifiez votre connexion internet.',
      );
    } on http.ClientException {
      throw const ServiceRequestApiException(
        'Vérifiez votre connexion internet.',
      );
    }

    final decoded = _decodeResponse(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ServiceRequestApiException(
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
      throw const ServiceRequestApiException(
        'Le serveur a renvoyé une réponse invalide.',
      );
    }

    throw const ServiceRequestApiException(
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
