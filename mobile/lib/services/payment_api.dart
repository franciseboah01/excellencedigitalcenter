import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import '../models/payment_models.dart';
import 'idempotency_key.dart';
import 'token_storage.dart';

class PaymentApiException implements Exception {
  const PaymentApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

class PaymentApi {
  PaymentApi({http.Client? client, TokenStorage? tokenStorage})
    : _client = client ?? http.Client(),
      _tokenStorage = tokenStorage ?? TokenStorage();

  final http.Client _client;
  final TokenStorage _tokenStorage;

  Future<PaymentConfig> fetchPaymentConfig() async {
    try {
      final response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/config'),
            headers: const {'Accept': 'application/json'},
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode < 200 || response.statusCode >= 300) {
        return const PaymentConfig();
      }

      final decoded = jsonDecode(response.body);
      if (decoded is Map<String, dynamic>) {
        final data = decoded['data'];
        if (data is Map<String, dynamic> &&
            data['payment'] is Map<String, dynamic>) {
          return PaymentConfig.fromJson(
            data['payment'] as Map<String, dynamic>,
          );
        }
      }
    } on TimeoutException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    } on FormatException {
      return const PaymentConfig();
    }

    return const PaymentConfig();
  }

  Future<List<PaymentRecordItem>> fetchMyPayments() async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}/paiements'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw PaymentApiException(
        message is String
            ? message
            : 'Impossible de charger l’historique des paiements.',
      );
    }

    final data = decoded['data'];
    if (data is! List<dynamic>) {
      throw const PaymentApiException('Historique des paiements invalide.');
    }

    return data
        .whereType<Map<String, dynamic>>()
        .map(PaymentRecordItem.fromJson)
        .toList();
  }

  /// Initie un paiement en ligne Chariow (Checkout API prix fixe ou lien Prix libre pour paiement partiel).
  Future<
    ({
      String mode,
      int paymentId,
      String checkoutUrl,
      String? reminderEmail,
    })
  >
  initiateChariowPayment({
    required String targetType,
    required int targetId,
    int? amount,
    String mode = 'auto',
  }) async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .post(
            Uri.parse('${ApiConfig.baseUrl}/paiements/chariow/initier'),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer $token',
            },
            body: jsonEncode({
              'target_type': targetType,
              'target_id': targetId,
              'mode': mode,
              if (amount != null && amount >= 5) 'amount': amount,
            }),
          )
          .timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw PaymentApiException(
        message is String
            ? message
            : 'Impossible d’initier le paiement en ligne.',
      );
    }

    final data = decoded['data'];
    if (data is! Map<String, dynamic>) {
      throw const PaymentApiException(
        'Réponse du service de paiement invalide.',
      );
    }

    final url = data['checkout_url'];
    if (url is! String || url.trim().isEmpty) {
      throw const PaymentApiException(
        'Lien de paiement en ligne indisponible.',
      );
    }

    final rawEmail = data['reminder_email'];

    return (
      mode: (data['mode'] as String?) ?? 'flexible',
      paymentId: (data['payment_id'] as num?)?.toInt() ?? 0,
      checkoutUrl: url.trim(),
      reminderEmail: rawEmail is String && rawEmail.trim().isNotEmpty
          ? rawEmail.trim()
          : null,
    );
  }

  /// Enregistre les informations du paiement (dont le numéro Wave) avant la redirection.
  Future<PendingPaymentInfo> initiatePayment({
    required String targetType,
    required int targetId,
    required int amount,
    required String payerPhone,
    String? clientNote,
  }) async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .post(
            Uri.parse('${ApiConfig.baseUrl}/paiements/initier'),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer $token',
            },
            body: jsonEncode({
              'target_type': targetType,
              'target_id': targetId,
              'amount': amount,
              'payer_phone': payerPhone.trim(),
              if (clientNote != null && clientNote.trim().isNotEmpty)
                'client_note': clientNote.trim(),
            }),
          )
          .timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw PaymentApiException(
        message is String
            ? message
            : 'Impossible d’enregistrer le paiement avant redirection.',
      );
    }

    final data = decoded['data'];
    if (data is! Map<String, dynamic>) {
      throw const PaymentApiException('Réponse de paiement invalide.');
    }

    return PendingPaymentInfo.fromJson(data);
  }

  /// Annule une intention de paiement en attente sans preuve (ex. Wave) pour changer de montant ou de moyen.
  Future<void> cancelPendingPayment(int paymentId) async {
    final token = await _readToken();

    late final http.Response response;
    try {
      response = await _client
          .delete(
            Uri.parse('${ApiConfig.baseUrl}/paiements/$paymentId'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 15));
    } on TimeoutException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw PaymentApiException(
        message is String
            ? message
            : 'Impossible d’annuler cette tentative de paiement.',
      );
    }
  }

  /// Attache une capture d'écran de preuve à un paiement déjà initié.
  Future<void> attachPaymentProof({
    required int paymentId,
    required String proofFilePath,
    String? clientNote,
  }) async {
    final token = await _readToken();

    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${ApiConfig.baseUrl}/paiements/$paymentId/preuve'),
    );
    request.headers['Accept'] = 'application/json';
    request.headers['Authorization'] = 'Bearer $token';
    if (clientNote != null && clientNote.trim().isNotEmpty) {
      request.fields['client_note'] = clientNote.trim();
    }
    request.files.add(
      await http.MultipartFile.fromPath('proof', proofFilePath),
    );

    late final http.Response response;
    try {
      final streamed = await _client
          .send(request)
          .timeout(const Duration(seconds: 30));
      response = await http.Response.fromStream(streamed);
    } on TimeoutException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw PaymentApiException(
        message is String
            ? message
            : 'Impossible d’envoyer la preuve de paiement.',
      );
    }
  }

  Future<void> submitPaymentProof({
    required String targetType,
    required int targetId,
    required int amount,
    required String proofFilePath,
    String? clientNote,
  }) async {
    final token = await _readToken();

    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${ApiConfig.baseUrl}/paiements'),
    );
    request.headers['Accept'] = 'application/json';
    request.headers['Authorization'] = 'Bearer $token';
    request.headers['Idempotency-Key'] = IdempotencyKey.generate();
    request.fields['target_type'] = targetType;
    request.fields['target_id'] = targetId.toString();
    request.fields['amount'] = amount.toString();
    if (clientNote != null && clientNote.trim().isNotEmpty) {
      request.fields['client_note'] = clientNote.trim();
    }
    request.files.add(
      await http.MultipartFile.fromPath('proof', proofFilePath),
    );

    late final http.Response response;
    try {
      final streamed = await _client
          .send(request)
          .timeout(const Duration(seconds: 30));
      response = await http.Response.fromStream(streamed);
    } on TimeoutException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    } on http.ClientException {
      throw const PaymentApiException('Vérifiez votre connexion internet.');
    }

    final decoded = _decodeJson(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final message = decoded['message'];
      throw PaymentApiException(
        message is String
            ? message
            : 'Impossible d’envoyer la preuve de paiement.',
      );
    }
  }

  Future<String> _readToken() async {
    final token = await _tokenStorage.read();
    if (token == null || token.isEmpty) {
      throw const PaymentApiException(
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
      throw const PaymentApiException(
        'Le serveur a renvoyé une réponse invalide.',
      );
    }
    throw const PaymentApiException(
      'Le serveur a renvoyé une réponse invalide.',
    );
  }
}
