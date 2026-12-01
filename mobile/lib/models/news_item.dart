class AnnouncementItem {
  const AnnouncementItem({
    required this.id,
    required this.title,
    required this.body,
    required this.type,
    this.publishedAt,
  });

  final int id;
  final String title;
  final String body;
  final String type;
  final DateTime? publishedAt;

  factory AnnouncementItem.fromJson(Map<String, dynamic> json) {
    final rawDate = json['published_at'];
    return AnnouncementItem(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      body: json['body'] as String? ?? '',
      type: json['type'] as String? ?? 'actualite',
      publishedAt: rawDate is String ? DateTime.tryParse(rawDate) : null,
    );
  }
}

class ClientNotificationItem {
  const ClientNotificationItem({
    required this.id,
    required this.title,
    required this.body,
    required this.category,
    this.createdAt,
  });

  final int id;
  final String title;
  final String body;
  final String category;
  final DateTime? createdAt;

  factory ClientNotificationItem.fromJson(Map<String, dynamic> json) {
    final rawDate = json['created_at'];
    return ClientNotificationItem(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      body: json['body'] as String? ?? '',
      category: json['category'] as String? ?? 'general',
      createdAt: rawDate is String ? DateTime.tryParse(rawDate) : null,
    );
  }
}
