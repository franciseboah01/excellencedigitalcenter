class VideoSessionItem {
  const VideoSessionItem({
    required this.id,
    required this.formationId,
    required this.formationTitle,
    required this.title,
    required this.platform,
    required this.platformLabel,
    required this.meetingUrl,
    required this.scheduledAt,
    required this.durationMinutes,
    required this.isLive,
    required this.isPast,
    this.description,
  });

  final int id;
  final int formationId;
  final String formationTitle;
  final String title;
  final String? description;
  final String platform;
  final String platformLabel;
  final String meetingUrl;
  final DateTime? scheduledAt;
  final int durationMinutes;
  final bool isLive;
  final bool isPast;

  factory VideoSessionItem.fromJson(Map<String, dynamic> json) {
    return VideoSessionItem(
      id: (json['id'] as num).toInt(),
      formationId: (json['formation_id'] as num).toInt(),
      formationTitle: (json['formation_title'] as String?) ?? 'Formation EDC',
      title: (json['title'] as String?) ?? 'Séance visio',
      description: json['description'] as String?,
      platform: (json['platform'] as String?) ?? 'google_meet',
      platformLabel: (json['platform_label'] as String?) ?? 'Visioconférence',
      meetingUrl: (json['meeting_url'] as String?) ?? '',
      scheduledAt: json['scheduled_at'] is String
          ? DateTime.tryParse(json['scheduled_at'] as String)
          : null,
      durationMinutes: (json['duration_minutes'] as num?)?.toInt() ?? 60,
      isLive: json['is_live'] == true,
      isPast: json['is_past'] == true,
    );
  }
}
