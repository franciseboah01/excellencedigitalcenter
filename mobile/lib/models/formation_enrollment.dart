import 'catalog_item.dart';

class FormationEnrollment {
  const FormationEnrollment({
    required this.id,
    required this.status,
    required this.createdAt,
    required this.formation,
    required this.accessGranted,
    required this.accessReason,
  });

  final int id;
  final String status;
  final DateTime createdAt;
  final FormationListing formation;
  final bool accessGranted;
  final String? accessReason;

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

    return FormationEnrollment(
      id: json['id'] as int,
      status: json['status'] as String,
      createdAt: createdAt,
      formation: FormationListing.fromJson(formation),
      accessGranted: access['granted'] as bool,
      accessReason: accessReason as String?,
    );
  }
}
