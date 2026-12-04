class AuthenticatedUser {
  const AuthenticatedUser({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    this.emailVerified = true,
    this.createdAt,
  });

  final int id;
  final String name;
  final String email;
  final String? phone;
  final bool emailVerified;
  final DateTime? createdAt;

  factory AuthenticatedUser.fromJson(Map<String, dynamic> json) {
    final rawPhone = json['phone'];
    final phone = rawPhone is String && rawPhone.trim().isNotEmpty
        ? rawPhone.trim()
        : null;

    return AuthenticatedUser(
      id: json['id'] as int,
      name: json['name'] as String,
      email: json['email'] as String,
      phone: phone,
      emailVerified: json['email_verified'] is bool
          ? json['email_verified'] as bool
          : true,
      createdAt: json['created_at'] is String
          ? DateTime.tryParse(json['created_at'] as String)
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'email': email,
      'phone': phone,
      'email_verified': emailVerified,
      'created_at': createdAt?.toIso8601String(),
    };
  }
}
