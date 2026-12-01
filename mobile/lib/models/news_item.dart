class AnnouncementItem {
  const AnnouncementItem({
    required this.id,
    required this.title,
    required this.body,
    required this.type,
    this.actionUrl,
    this.publishedAt,
  });

  final int id;
  final String title;
  final String body;
  final String type;
  final String? actionUrl;
  final DateTime? publishedAt;

  factory AnnouncementItem.fromJson(Map<String, dynamic> json) {
    final rawDate = json['published_at'];
    final rawUrl = json['action_url'];
    return AnnouncementItem(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      body: json['body'] as String? ?? '',
      type: json['type'] as String? ?? 'actualite',
      actionUrl: rawUrl is String && rawUrl.trim().isNotEmpty
          ? rawUrl.trim()
          : null,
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
    this.actionUrl,
    this.createdAt,
  });

  final int id;
  final String title;
  final String body;
  final String category;
  final String? actionUrl;
  final DateTime? createdAt;

  factory ClientNotificationItem.fromJson(Map<String, dynamic> json) {
    final rawDate = json['created_at'];
    final rawUrl = json['action_url'];
    return ClientNotificationItem(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      body: json['body'] as String? ?? '',
      category: json['category'] as String? ?? 'general',
      actionUrl: rawUrl is String && rawUrl.trim().isNotEmpty
          ? rawUrl.trim()
          : null,
      createdAt: rawDate is String ? DateTime.tryParse(rawDate) : null,
    );
  }
}

class ChatMessageItem {
  const ChatMessageItem({
    required this.id,
    required this.body,
    required this.isFromAdmin,
    this.readAt,
    this.createdAt,
  });

  final int id;
  final String body;
  final bool isFromAdmin;
  final DateTime? readAt;
  final DateTime? createdAt;

  factory ChatMessageItem.fromJson(Map<String, dynamic> json) {
    final rawCreated = json['created_at'];
    final rawRead = json['read_at'];
    return ChatMessageItem(
      id: (json['id'] as num).toInt(),
      body: json['body'] as String? ?? '',
      isFromAdmin: json['is_from_admin'] == true,
      readAt: rawRead is String ? DateTime.tryParse(rawRead) : null,
      createdAt: rawCreated is String ? DateTime.tryParse(rawCreated) : null,
    );
  }
}
