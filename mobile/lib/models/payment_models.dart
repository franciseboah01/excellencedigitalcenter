class PaymentConfig {
  const PaymentConfig({
    this.providerName = 'Wave',
    this.baseUrl,
    this.feePercent = 0,
    this.instructions,
    this.chariowEnabled = false,
    this.chariowFlexibleUrl,
    this.chariowMinAmount = 0,
    this.unpaidEnrollmentExpiryDays = 3,
  });

  final String providerName;
  final String? baseUrl;
  final double feePercent;
  final String? instructions;
  final bool chariowEnabled;
  final String? chariowFlexibleUrl;
  final int chariowMinAmount;
  final int unpaidEnrollmentExpiryDays;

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
      chariowEnabled: json['chariow_enabled'] == true,
      chariowFlexibleUrl: clean(json['chariow_flexible_url']),
      chariowMinAmount: ((json['chariow_min_amount'] as num?)?.toInt() ?? 0)
          .clamp(0, 1000000),
      unpaidEnrollmentExpiryDays:
          ((json['unpaid_enrollment_expiry_days'] as num?)?.toInt() ?? 3)
              .clamp(0, 365),
    );
  }
}

class PendingPaymentInfo {
  const PendingPaymentInfo({
    required this.id,
    required this.amount,
    required this.feeAmount,
    required this.totalAmount,
    this.payerPhone,
    this.hasProof = false,
    this.createdAt,
  });

  final int id;
  final int amount;
  final int feeAmount;
  final int totalAmount;
  final String? payerPhone;
  final bool hasProof;
  final DateTime? createdAt;

  factory PendingPaymentInfo.fromJson(Map<String, dynamic> json) {
    final rawDate = json['created_at'];
    final rawPhone = json['payer_phone'];
    return PendingPaymentInfo(
      id: (json['id'] as num).toInt(),
      amount: (json['amount'] as num?)?.toInt() ?? 0,
      feeAmount: (json['fee_amount'] as num?)?.toInt() ?? 0,
      totalAmount: (json['total_amount'] as num?)?.toInt() ?? 0,
      payerPhone: rawPhone is String && rawPhone.trim().isNotEmpty
          ? rawPhone.trim()
          : null,
      hasProof: json['has_proof'] == true,
      createdAt: rawDate is String ? DateTime.tryParse(rawDate) : null,
    );
  }
}

enum PaymentActionKind {
  pay,
  sendProof,
  verifying,
  payBalance,
  retry,
}

class PaymentActionState {
  const PaymentActionState({
    required this.kind,
    required this.label,
    required this.clickable,
  });

  final PaymentActionKind kind;
  final String label;
  final bool clickable;
}

class PaymentSummary {
  const PaymentSummary({
    this.totalPrice,
    this.minPaymentAmount,
    this.paidAmount = 0,
    this.remainingAmount,
    this.payableAmount,
    this.isFullyPaid = false,
    this.pendingAmount = 0,
    this.hasAnyPayment = false,
    this.hasRejectedPayment = false,
    this.latestPendingPayment,
  });

  final int? totalPrice;
  final int? minPaymentAmount;
  final int paidAmount;
  final int? remainingAmount;
  final int? payableAmount;
  final bool isFullyPaid;
  final int pendingAmount;
  final bool hasAnyPayment;
  final bool hasRejectedPayment;
  final PendingPaymentInfo? latestPendingPayment;

  /// Solde réellement payable en tenant compte des paiements déjà soumis en attente de validation.
  int? get effectivePayableAmount {
    if (payableAmount != null) return payableAmount;
    if (remainingAmount == null) return null;
    final rem = remainingAmount! - pendingAmount;
    return rem < 0 ? 0 : rem;
  }

  /// Détermine le libellé et l'état du bouton de paiement selon l'historique précédent.
  PaymentActionState resolveActionState({String defaultLabel = 'Payer'}) {
    final pending = latestPendingPayment;
    if (pending != null) {
      if (!pending.hasProof) {
        return const PaymentActionState(
          kind: PaymentActionKind.sendProof,
          label: 'Envoyer la preuve',
          clickable: true,
        );
      }

      final rem = remainingAmount ?? 0;
      if (pendingAmount >= rem && rem > 0) {
        return const PaymentActionState(
          kind: PaymentActionKind.verifying,
          label: 'Paiement en vérification',
          clickable: false,
        );
      }

      return const PaymentActionState(
        kind: PaymentActionKind.payBalance,
        label: 'Payer le solde',
        clickable: true,
      );
    }

    if (hasRejectedPayment) {
      return const PaymentActionState(
        kind: PaymentActionKind.retry,
        label: 'Réessayer le paiement',
        clickable: true,
      );
    }

    if (paidAmount > 0 && (remainingAmount ?? 0) > 0) {
      return const PaymentActionState(
        kind: PaymentActionKind.payBalance,
        label: 'Payer le solde',
        clickable: true,
      );
    }

    return PaymentActionState(
      kind: PaymentActionKind.pay,
      label: defaultLabel,
      clickable: true,
    );
  }

  factory PaymentSummary.fromJson(Map<String, dynamic> json) {
    final rawPending = json['latest_pending_payment'];
    return PaymentSummary(
      totalPrice: (json['total_price'] as num?)?.toInt(),
      minPaymentAmount: (json['min_payment_amount'] as num?)?.toInt(),
      paidAmount: (json['paid_amount'] as num?)?.toInt() ?? 0,
      remainingAmount: (json['remaining_amount'] as num?)?.toInt(),
      payableAmount: (json['payable_amount'] as num?)?.toInt(),
      isFullyPaid: json['is_fully_paid'] == true,
      pendingAmount: (json['pending_amount'] as num?)?.toInt() ?? 0,
      hasAnyPayment: json['has_any_payment'] == true,
      hasRejectedPayment: json['has_rejected_payment'] == true,
      latestPendingPayment: rawPending is Map<String, dynamic>
          ? PendingPaymentInfo.fromJson(rawPending)
          : null,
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
    this.payerPhone,
    this.proofUrl,
    this.receiptUrl,
    this.receiptNumber,
    this.hasProof = false,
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
  final String? payerPhone;
  final String? proofUrl;
  final String? receiptUrl;
  final String? receiptNumber;
  final bool hasProof;
  final String? clientNote;
  final String? adminNote;
  final DateTime? createdAt;

  factory PaymentRecordItem.fromJson(Map<String, dynamic> json) {
    final rawDate = json['created_at'];
    final rawProof = json['proof_url'];
    final rawReceipt = json['receipt_url'];
    final rawReceiptNum = json['receipt_number'];
    final rawPhone = json['payer_phone'];
    final proof = rawProof is String && rawProof.trim().isNotEmpty
        ? rawProof.trim()
        : null;
    final receipt = rawReceipt is String && rawReceipt.trim().isNotEmpty
        ? rawReceipt.trim()
        : null;
    final receiptNum =
        rawReceiptNum is String && rawReceiptNum.trim().isNotEmpty
        ? rawReceiptNum.trim()
        : null;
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
      payerPhone: rawPhone is String && rawPhone.trim().isNotEmpty
          ? rawPhone.trim()
          : null,
      proofUrl: proof,
      receiptUrl: receipt,
      receiptNumber: receiptNum,
      hasProof: json['has_proof'] == true || proof != null,
      clientNote: json['client_note'] as String?,
      adminNote: json['admin_note'] as String?,
      createdAt: rawDate is String ? DateTime.tryParse(rawDate) : null,
    );
  }
}
