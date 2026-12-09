import 'payment_models.dart';

class ServiceRequestEntry {
  const ServiceRequestEntry({
    required this.id,
    required this.description,
    required this.status,
    required this.createdAt,
    required this.serviceTitle,
    this.serviceId,
    this.attachmentUrl,
    this.attachmentName,
    this.canCancel = false,
    this.paymentSummary,
  });

  final int id;
  final String description;
  final String status;
  final DateTime createdAt;
  final String serviceTitle;
  final int? serviceId;
  final String? attachmentUrl;
  final String? attachmentName;
  final bool canCancel;
  final PaymentSummary? paymentSummary;

  factory ServiceRequestEntry.fromJson(Map<String, dynamic> json) {
    final service = json['service'];
    if (service is! Map<String, dynamic>) {
      throw const FormatException('Le service de la demande est introuvable.');
    }

    final createdAtValue = json['created_at'];
    if (createdAtValue is! String) {
      throw const FormatException('La date de la demande est invalide.');
    }

    final createdAt = DateTime.tryParse(createdAtValue);
    if (createdAt == null) {
      throw const FormatException('La date de la demande est invalide.');
    }

    final rawSummary = json['payment_summary'];
    final parsedSummary = rawSummary is Map<String, dynamic>
        ? PaymentSummary.fromJson(rawSummary)
        : null;
    final servicePrice = (service['price'] as num?)?.toInt();

    PaymentSummary? effectiveSummary = parsedSummary;
    if ((effectiveSummary == null || effectiveSummary.totalPrice == null) &&
        servicePrice != null &&
        servicePrice > 0) {
      final paid = effectiveSummary?.paidAmount ?? 0;
      final remaining = (servicePrice - paid) < 0 ? 0 : (servicePrice - paid);
      effectiveSummary = PaymentSummary(
        totalPrice: servicePrice,
        paidAmount: paid,
        remainingAmount: remaining,
        minPaymentAmount: effectiveSummary?.minPaymentAmount,
        isFullyPaid: paid >= servicePrice,
      );
    }

    final rawCanCancel = json['can_cancel'];
    final status = json['status'] as String;
    final canCancel = rawCanCancel is bool
        ? rawCanCancel
        : (status != 'termine' &&
              status != 'annule' &&
              (effectiveSummary?.paidAmount ?? 0) == 0 &&
              (effectiveSummary?.pendingAmount ?? 0) == 0);

    return ServiceRequestEntry(
      id: json['id'] as int,
      description: json['description'] as String,
      status: status,
      createdAt: createdAt,
      serviceTitle: service['title'] as String,
      serviceId: (service['id'] as num?)?.toInt(),
      attachmentUrl: json['attachment_url'] as String?,
      attachmentName: json['attachment_name'] as String?,
      canCancel: canCancel,
      paymentSummary: effectiveSummary,
    );
  }
}
