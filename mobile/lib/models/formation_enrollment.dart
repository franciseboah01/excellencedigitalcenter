import 'catalog_item.dart';
import 'payment_models.dart';

class FormationEnrollment {
  const FormationEnrollment({
    required this.id,
    required this.status,
    required this.createdAt,
    required this.formation,
    required this.accessGranted,
    required this.accessReason,
    this.canCancel = false,
    this.expiresAt,
    this.paymentSummary,
  });

  final int id;
  final String status;
  final DateTime createdAt;
  final FormationListing formation;
  final bool accessGranted;
  final String? accessReason;
  final bool canCancel;
  final DateTime? expiresAt;
  final PaymentSummary? paymentSummary;

  factory FormationEnrollment.fromJson(Map<String, dynamic> json) {
    final formation = json['formation'];
    if (formation is! Map<String, dynamic>) {
      throw const FormatException('La formation inscrite est introuvable.');
    }

    final access = json['access'];
    if (access is! Map<String, dynamic> || access['granted'] is! bool) {
      throw const FormatException('Les conditions d’accès sont invalides.');
    }
    final accessReason = access['reason'];
    if (accessReason != null && accessReason is! String) {
      throw const FormatException('La raison du blocage d’accès est invalide.');
    }

    final createdAtValue = json['created_at'];
    if (createdAtValue is! String) {
      throw const FormatException('La date d’inscription est invalide.');
    }

    final createdAt = DateTime.tryParse(createdAtValue);
    if (createdAt == null) {
      throw const FormatException('La date d’inscription est invalide.');
    }

    final rawSummary = json['payment_summary'];
    final parsedFormation = FormationListing.fromJson(formation);
    final summary = rawSummary is Map<String, dynamic>
        ? PaymentSummary.fromJson(rawSummary)
        : PaymentSummary(
            totalPrice: parsedFormation.price,
            paidAmount: access['granted'] == true ? parsedFormation.price : 0,
            remainingAmount:
                access['granted'] == true ? 0 : parsedFormation.price,
            isFullyPaid: access['granted'] == true,
          );
    final rawCanCancel = json['can_cancel'];
    final canCancel = rawCanCancel is bool
        ? rawCanCancel
        : (access['granted'] != true &&
              summary.paidAmount == 0 &&
              summary.pendingAmount == 0);
    final rawExpiresAt = json['expires_at'];
    final expiresAt = rawExpiresAt is String
        ? DateTime.tryParse(rawExpiresAt)
        : null;

    return FormationEnrollment(
      id: json['id'] as int,
      status: json['status'] as String,
      createdAt: createdAt,
      formation: parsedFormation,
      accessGranted: access['granted'] as bool,
      accessReason: accessReason as String?,
      canCancel: canCancel,
      expiresAt: expiresAt,
      paymentSummary: summary,
    );
  }
}
