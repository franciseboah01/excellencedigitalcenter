class PaymentConfig {
  const PaymentConfig({
    this.providerName = 'Wave',
    this.baseUrl,
    this.feePercent = 0,
    this.instructions,
  });

  final String providerName;
  final String? baseUrl;
  final double feePercent;
  final String? instructions;

  bool get isConfigured => baseUrl != null && baseUrl!.trim().isNotEmpty;

  /// Calcule les frais et le total arrondi au multiple de 5 FCFA supérieur (sans décimale).
  ({int netAmount, int feeAmount, int totalAmount}) calculateAmounts(
    int netAmount,
  ) {
    if (netAmount <= 0) {
      return (netAmount: 0, feeAmount: 0, totalAmount: 0);
    }

    if (feePercent <= 0) {
      final rounded = ((netAmount / 5).ceil()) * 5;
      return (
        netAmount: netAmount,
        feeAmount: rounded - netAmount,
        totalAmount: rounded,
      );
    }

    final rawTotal = netAmount * (1 + (feePercent / 100));
    final totalAmount = (((rawTotal - 0.000001) / 5).ceil()) * 5;
    final feeAmount = totalAmount > netAmount ? totalAmount - netAmount : 0;

    return (
      netAmount: netAmount,
      feeAmount: feeAmount,
      totalAmount: totalAmount,
    );
  }

  Uri? buildPaymentUri(int totalAmount) {
    final base = baseUrl?.trim();
    if (base == null || base.isEmpty) return null;
    final separator = base.contains('?') ? '&' : '?';
    return Uri.tryParse('$base${separator}amount=$totalAmount');
  }

  factory PaymentConfig.fromJson(Map<String, dynamic> json) {
    String? clean(dynamic value) {
      if (value is! String) return null;
      final trimmed = value.trim();
      return trimmed.isEmpty ? null : trimmed;
    }

    final rawFee = json['fee_percent'];
    final fee = rawFee is num
        ? rawFee.toDouble()
        : double.tryParse(rawFee?.toString() ?? '') ?? 0.0;

    return PaymentConfig(
      providerName: clean(json['provider_name']) ?? 'Wave',
      baseUrl: clean(json['base_url']),
      feePercent: fee < 0 ? 0.0 : fee,
      instructions: clean(json['instructions']),
    );
  }
}

class PaymentSummary {
  const PaymentSummary({
    this.totalPrice,
    this.minPaymentAmount,
    this.paidAmount = 0,
    this.remainingAmount,
    this.isFullyPaid = false,
  });

  final int? totalPrice;
  final int? minPaymentAmount;
  final int paidAmount;
  final int? remainingAmount;
  final bool isFullyPaid;

  factory PaymentSummary.fromJson(Map<String, dynamic> json) {
    return PaymentSummary(
      totalPrice: (json['total_price'] as num?)?.toInt(),
      minPaymentAmount: (json['min_payment_amount'] as num?)?.toInt(),
      paidAmount: (json['paid_amount'] as num?)?.toInt() ?? 0,
      remainingAmount: (json['remaining_amount'] as num?)?.toInt(),
      isFullyPaid: json['is_fully_paid'] == true,
    );
  }
}

class PaymentRecordItem {
  const PaymentRecordItem({
    required this.id,
    required this.targetType,
    required this.targetTitle,
    required this.type,
    required this.amount,
    required this.feeAmount,
    required this.totalAmount,
    required this.status,
    this.provider,
    this.proofUrl,
    this.clientNote,
    this.adminNote,
    this.createdAt,
  });

  final int id;
  final String targetType;
  final String targetTitle;
  final String type;
  final int amount;
  final int feeAmount;
  final int totalAmount;
  final String status;
  final String? provider;
  final String? proofUrl;
  final String? clientNote;
  final String? adminNote;
  final DateTime? createdAt;

  factory PaymentRecordItem.fromJson(Map<String, dynamic> json) {
    final rawDate = json['created_at'];
    final rawProof = json['proof_url'];
    return PaymentRecordItem(
      id: (json['id'] as num).toInt(),
      targetType: json['target_type'] as String? ?? 'formation',
      targetTitle: json['target_title'] as String? ?? 'Paiement EDC',
      type: json['type'] as String? ?? 'partiel',
      amount: (json['amount'] as num?)?.toInt() ?? 0,
      feeAmount: (json['fee_amount'] as num?)?.toInt() ?? 0,
      totalAmount: (json['total_amount'] as num?)?.toInt() ?? 0,
      status: json['status'] as String? ?? 'en_attente',
      provider: json['provider'] as String?,
      proofUrl: rawProof is String && rawProof.trim().isNotEmpty
          ? rawProof.trim()
          : null,
      clientNote: json['client_note'] as String?,
      adminNote: json['admin_note'] as String?,
      createdAt: rawDate is String ? DateTime.tryParse(rawDate) : null,
    );
  }
}
