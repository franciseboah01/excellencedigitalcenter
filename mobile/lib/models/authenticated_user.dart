class AuthenticatedUser {
  const AuthenticatedUser({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    this.createdAt,
  });

  final int id;
  final String name;
  final String email;
  final String? phone;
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
      createdAt: json['created_at'] is String
          ? DateTime.tryParse(json['created_at'] as String)
          : null,
    );
  }
}
