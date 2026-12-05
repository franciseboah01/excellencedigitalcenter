class CourseResourceItem {
  const CourseResourceItem({
    required this.id,
    required this.section,
    required this.title,
    required this.completed,
    this.description,
    this.contentHtml,
    this.duration,
    this.videoProvider,
    this.videoId,
    this.resourceUrl,
    this.fileUrl,
  });

  final int id;
  final String section;
  final String title;
  final String? description;
  final String? contentHtml;
  final String? duration;
  final String? videoProvider;
  final String? videoId;
  final String? resourceUrl;
  final String? fileUrl;
  final bool completed;

  bool get isYoutubeVideo =>
      videoProvider == 'youtube' && videoId != null && videoId!.isNotEmpty;

  bool get isVimeoVideo =>
      videoProvider == 'vimeo' && videoId != null && videoId!.isNotEmpty;

  String? get vimeoUrl => isVimeoVideo ? 'https://vimeo.com/$videoId' : null;

  CourseResourceItem copyWith({bool? completed}) {
    return CourseResourceItem(
      id: id,
      section: section,
      title: title,
      description: description,
      contentHtml: contentHtml,
      duration: duration,
      videoProvider: videoProvider,
      videoId: videoId,
      resourceUrl: resourceUrl,
      fileUrl: fileUrl,
      completed: completed ?? this.completed,
    );
  }

  factory CourseResourceItem.fromJson(Map<String, dynamic> json) {
    String? clean(dynamic value) {
      if (value is! String) return null;
      final trimmed = value.trim();
      return trimmed.isEmpty ? null : trimmed;
    }

    return CourseResourceItem(
      id: (json['id'] as num).toInt(),
      section: json['section'] as String? ?? 'lecon',
      title: json['title'] as String? ?? '',
      description: clean(json['description']),
      contentHtml: clean(json['content_html']),
      duration: clean(json['duration']),
      videoProvider: clean(json['video_provider']),
      videoId: clean(json['video_id']),
      resourceUrl: clean(json['resource_url']),
      fileUrl: clean(json['file_url']),
      completed: json['completed'] == true,
    );
  }
}

class CourseContentData {
  const CourseContentData({
    required this.formationId,
    required this.formationTitle,
    required this.resources,
  });

  final int formationId;
  final String formationTitle;
  final List<CourseResourceItem> resources;

  int get totalCount => resources.length;

  int get completedCount => resources.where((item) => item.completed).length;

  int get progressPercent =>
      totalCount == 0 ? 0 : ((completedCount / totalCount) * 100).round();

  factory CourseContentData.fromJson(Map<String, dynamic> json) {
    final formation = json['formation'] as Map<String, dynamic>? ?? const {};
    final rawResources = json['resources'] as List<dynamic>? ?? const [];

    return CourseContentData(
      formationId: (formation['id'] as num?)?.toInt() ?? 0,
      formationTitle: formation['title'] as String? ?? '',
      resources: rawResources
          .whereType<Map<String, dynamic>>()
          .map(CourseResourceItem.fromJson)
          .toList(),
    );
  }
}
