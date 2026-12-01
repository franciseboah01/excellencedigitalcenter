class ContactInfo {
  const ContactInfo({
    this.whatsapp,
    this.phone,
    this.email,
    this.address,
  });

  final String? whatsapp;
  final String? phone;
  final String? email;
  final String? address;

  bool get isEmpty =>
      whatsapp == null && phone == null && email == null && address == null;

  factory ContactInfo.fromJson(Map<String, dynamic> json) {
    String? clean(dynamic value) {
      if (value is! String) return null;
      final trimmed = value.trim();
      return trimmed.isEmpty ? null : trimmed;
    }

    return ContactInfo(
      whatsapp: clean(json['whatsapp']),
      phone: clean(json['phone']),
      email: clean(json['email']),
      address: clean(json['address']),
    );
  }
}
