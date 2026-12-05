class QuizQuestionItem {
  const QuizQuestionItem({
    required this.id,
    required this.question,
    required this.options,
  });

  final int id;
  final String question;
  final List<String> options;

  factory QuizQuestionItem.fromJson(Map<String, dynamic> json) {
    final rawOptions = json['options'] as List<dynamic>? ?? const [];
    return QuizQuestionItem(
      id: (json['id'] as num).toInt(),
      question: json['question'] as String? ?? '',
      options: rawOptions.map((o) => o.toString()).toList(),
    );
  }
}

class CertificateItem {
  const CertificateItem({
    required this.id,
    required this.certificateCode,
    required this.formationTitle,
    required this.moduleName,
    required this.printableUrl,
    this.issuedAt,
  });

  final int id;
  final String certificateCode;
  final String formationTitle;
  final String moduleName;
  final String printableUrl;
  final DateTime? issuedAt;

  factory CertificateItem.fromJson(Map<String, dynamic> json) {
    final rawDate = json['issued_at'];
    return CertificateItem(
      id: (json['id'] as num).toInt(),
      certificateCode: json['certificate_code'] as String? ?? '',
      formationTitle: json['formation_title'] as String? ?? '',
      moduleName: json['module_name'] as String? ?? '',
      printableUrl: json['printable_url'] as String? ?? '',
      issuedAt: rawDate is String ? DateTime.tryParse(rawDate) : null,
    );
  }
}

class QuizSummaryItem {
  const QuizSummaryItem({
    required this.id,
    required this.title,
    required this.durationMinutes,
    required this.passingScore,
    required this.questionsCount,
    required this.passed,
    this.description,
    this.bestScore,
  });

  final int id;
  final String title;
  final String? description;
  final int durationMinutes;
  final int passingScore;
  final int questionsCount;
  final bool passed;
  final int? bestScore;

  factory QuizSummaryItem.fromJson(Map<String, dynamic> json) {
    return QuizSummaryItem(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      description: json['description'] is String
          ? json['description'] as String
          : null,
      durationMinutes: (json['duration_minutes'] as num?)?.toInt() ?? 15,
      passingScore: (json['passing_score'] as num?)?.toInt() ?? 70,
      questionsCount: (json['questions_count'] as num?)?.toInt() ?? 0,
      passed: json['passed'] == true,
      bestScore: (json['best_score'] as num?)?.toInt(),
    );
  }
}

class QuizData {
  const QuizData({
    required this.id,
    required this.formationId,
    required this.formationTitle,
    required this.title,
    required this.durationMinutes,
    required this.passingScore,
    required this.questions,
    this.description,
    this.certificate,
    this.availableQuizzes = const [],
  });

  final int id;
  final int formationId;
  final String formationTitle;
  final String title;
  final String? description;
  final int durationMinutes;
  final int passingScore;
  final List<QuizQuestionItem> questions;
  final CertificateItem? certificate;
  final List<QuizSummaryItem> availableQuizzes;

  factory QuizData.fromJson(Map<String, dynamic> json) {
    final rawQuestions = json['questions'] as List<dynamic>? ?? const [];
    final rawCert = json['certificate'];
    final rawAvailable = json['available_quizzes'] as List<dynamic>? ?? const [];

    return QuizData(
      id: (json['id'] as num).toInt(),
      formationId: (json['formation_id'] as num).toInt(),
      formationTitle: json['formation_title'] as String? ?? '',
      title: json['title'] as String? ?? '',
      description: json['description'] is String
          ? json['description'] as String
          : null,
      durationMinutes: (json['duration_minutes'] as num?)?.toInt() ?? 15,
      passingScore: (json['passing_score'] as num?)?.toInt() ?? 70,
      questions: rawQuestions
          .whereType<Map<String, dynamic>>()
          .map(QuizQuestionItem.fromJson)
          .toList(),
      certificate: rawCert is Map<String, dynamic>
          ? CertificateItem.fromJson(rawCert)
          : null,
      availableQuizzes: rawAvailable
          .whereType<Map<String, dynamic>>()
          .map(QuizSummaryItem.fromJson)
          .toList(),
    );
  }
}

class QuizSubmitResult {
  const QuizSubmitResult({
    required this.score,
    required this.correctCount,
    required this.totalQuestions,
    required this.passingScore,
    required this.passed,
    this.certificate,
    this.certificateBlockedReason,
    this.remainingAmount = 0,
  });

  final int score;
  final int correctCount;
  final int totalQuestions;
  final int passingScore;
  final bool passed;
  final CertificateItem? certificate;
  final String? certificateBlockedReason;
  final int remainingAmount;

  factory QuizSubmitResult.fromJson(Map<String, dynamic> json) {
    final rawCert = json['certificate'];
    return QuizSubmitResult(
      score: (json['score'] as num).toInt(),
      correctCount: (json['correct_count'] as num).toInt(),
      totalQuestions: (json['total_questions'] as num).toInt(),
      passingScore: (json['passing_score'] as num?)?.toInt() ?? 70,
      passed: json['passed'] == true,
      certificate: rawCert is Map<String, dynamic>
          ? CertificateItem.fromJson(rawCert)
          : null,
      certificateBlockedReason: json['certificate_blocked_reason'] as String?,
      remainingAmount: (json['remaining_amount'] as num?)?.toInt() ?? 0,
    );
  }
}
