class CourseQuizGate {
  const CourseQuizGate({
    this.requireCourseCompletion = false,
    this.requiredScope = 'cours',
    this.minReadSeconds = 0,
    this.sequentialCourses = false,
    this.quizUnlocked = true,
    this.lockMessage,
    this.requiredCompletedCount = 0,
    this.requiredTotalCount = 0,
  });

  final bool requireCourseCompletion;
  final String requiredScope;
  final int minReadSeconds;
  final bool sequentialCourses;
  final bool quizUnlocked;
  final String? lockMessage;
  final int requiredCompletedCount;
  final int requiredTotalCount;

  factory CourseQuizGate.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return const CourseQuizGate();
    }
    final rawMsg = json['lock_message'];
    return CourseQuizGate(
      requireCourseCompletion: json['require_course_completion'] == true,
      requiredScope: (json['required_scope'] as String?) ?? 'cours',
      minReadSeconds: (json['min_read_seconds'] as num?)?.toInt() ?? 0,
      sequentialCourses: json['sequential_courses'] == true,
      quizUnlocked: json.containsKey('quiz_unlocked')
          ? json['quiz_unlocked'] == true
          : true,
      lockMessage: rawMsg is String && rawMsg.trim().isNotEmpty
          ? rawMsg.trim()
          : null,
      requiredCompletedCount:
          (json['required_completed_count'] as num?)?.toInt() ?? 0,
      requiredTotalCount:
          (json['required_total_count'] as num?)?.toInt() ?? 0,
    );
  }
}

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
    this.isRequired = false,
    this.isLocked = false,
    this.lockMessage,
    this.minReadSeconds = 0,
    this.remainingReadSeconds = 0,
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
  final bool isRequired;
  final bool isLocked;
  final String? lockMessage;
  final int minReadSeconds;
  final int remainingReadSeconds;

  bool get isYoutubeVideo =>
      videoProvider == 'youtube' && videoId != null && videoId!.isNotEmpty;

  bool get isVimeoVideo =>
      videoProvider == 'vimeo' && videoId != null && videoId!.isNotEmpty;

  String? get vimeoUrl => isVimeoVideo ? 'https://vimeo.com/$videoId' : null;

  CourseResourceItem copyWith({
    bool? completed,
    bool? isLocked,
    int? remainingReadSeconds,
  }) {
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
      isRequired: isRequired,
      isLocked: isLocked ?? this.isLocked,
      lockMessage: lockMessage,
      minReadSeconds: minReadSeconds,
      remainingReadSeconds: remainingReadSeconds ?? this.remainingReadSeconds,
    );
  }

  factory CourseResourceItem.fromJson(Map<String, dynamic> json) {
    String? clean(dynamic value) {
      if (value is! String) return null;
      final trimmed = value.trim();
      return trimmed.isEmpty ? null : trimmed;
    }

    final section = json['section'] as String? ?? 'lecon';
    final minRead = (json['min_read_seconds'] as num?)?.toInt() ?? 0;

    return CourseResourceItem(
      id: (json['id'] as num).toInt(),
      section: section,
      title: json['title'] as String? ?? '',
      description: clean(json['description']),
      contentHtml: clean(json['content_html']),
      duration: clean(json['duration']),
      videoProvider: clean(json['video_provider']),
      videoId: clean(json['video_id']),
      resourceUrl: clean(json['resource_url']),
      fileUrl: clean(json['file_url']),
      completed: json['completed'] == true,
      isRequired: json.containsKey('is_required')
          ? json['is_required'] == true
          : section == 'cours',
      isLocked: json['is_locked'] == true,
      lockMessage: clean(json['lock_message']),
      minReadSeconds: minRead,
      remainingReadSeconds:
          (json['remaining_read_seconds'] as num?)?.toInt() ?? minRead,
    );
  }
}

class CourseContentData {
  const CourseContentData({
    required this.formationId,
    required this.formationTitle,
    required this.resources,
    this.quizGate = const CourseQuizGate(),
  });

  final int formationId;
  final String formationTitle;
  final List<CourseResourceItem> resources;
  final CourseQuizGate quizGate;

  int get totalCount => resources.length;

  int get completedCount => resources.where((item) => item.completed).length;

  int get progressPercent =>
      totalCount == 0 ? 0 : ((completedCount / totalCount) * 100).round();

  factory CourseContentData.fromJson(Map<String, dynamic> json) {
    final formation = json['formation'] as Map<String, dynamic>? ?? const {};
    final rawResources = json['resources'] as List<dynamic>? ?? const [];
    final rawGate = json['quiz_gate'];

    return CourseContentData(
      formationId: (formation['id'] as num?)?.toInt() ?? 0,
      formationTitle: formation['title'] as String? ?? '',
      resources: rawResources
          .whereType<Map<String, dynamic>>()
          .map(CourseResourceItem.fromJson)
          .toList(),
      quizGate: rawGate is Map<String, dynamic>
          ? CourseQuizGate.fromJson(rawGate)
          : const CourseQuizGate(),
    );
  }
}
