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

class QuizReviewItem {
  const QuizReviewItem({
    required this.questionId,
    required this.question,
    required this.options,
    required this.correctOptionIndex,
    required this.isCorrect,
    this.selectedOptionIndex,
  });

  final int questionId;
  final String question;
  final List<String> options;
  final int? selectedOptionIndex;
  final int correctOptionIndex;
  final bool isCorrect;

  factory QuizReviewItem.fromJson(Map<String, dynamic> json) {
    final rawOptions = json['options'] as List<dynamic>? ?? const [];
    return QuizReviewItem(
      questionId: (json['question_id'] as num).toInt(),
      question: json['question'] as String? ?? '',
      options: rawOptions.map((o) => o.toString()).toList(),
      selectedOptionIndex: (json['selected_option_index'] as num?)?.toInt(),
      correctOptionIndex: (json['correct_option_index'] as num).toInt(),
      isCorrect: json['is_correct'] == true,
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
    this.attemptsCount = 0,
    this.canRetry = true,
  });

  final int id;
  final String title;
  final String? description;
  final int durationMinutes;
  final int passingScore;
  final int questionsCount;
  final bool passed;
  final int? bestScore;
  final int attemptsCount;
  final bool canRetry;

  factory QuizSummaryItem.fromJson(Map<String, dynamic> json) {
    final passed = json['passed'] == true;
    return QuizSummaryItem(
      id: (json['id'] as num).toInt(),
      title: json['title'] as String? ?? '',
      description: json['description'] is String
          ? json['description'] as String
          : null,
      durationMinutes: (json['duration_minutes'] as num?)?.toInt() ?? 15,
      passingScore: (json['passing_score'] as num?)?.toInt() ?? 70,
      questionsCount: (json['questions_count'] as num?)?.toInt() ?? 0,
      passed: passed,
      bestScore: (json['best_score'] as num?)?.toInt(),
      attemptsCount: (json['attempts_count'] as num?)?.toInt() ?? 0,
      canRetry: json.containsKey('can_retry')
          ? json['can_retry'] == true
          : !passed,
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
    this.passed = false,
    this.canRetry = true,
    this.passedQuizzesCount = 0,
    this.totalQuizzesCount = 1,
    this.remainingQuizzesCount = 0,
    this.latestAttempt,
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
  final bool passed;
  final bool canRetry;
  final int passedQuizzesCount;
  final int totalQuizzesCount;
  final int remainingQuizzesCount;
  final QuizSubmitResult? latestAttempt;
  final List<QuizQuestionItem> questions;
  final CertificateItem? certificate;
  final List<QuizSummaryItem> availableQuizzes;

  factory QuizData.fromJson(Map<String, dynamic> json) {
    final rawQuestions = json['questions'] as List<dynamic>? ?? const [];
    final rawCert = json['certificate'];
    final rawAvailable = json['available_quizzes'] as List<dynamic>? ?? const [];
    final rawLatest = json['latest_attempt'];
    final certificate = rawCert is Map<String, dynamic>
        ? CertificateItem.fromJson(rawCert)
        : null;
    final passed = json['passed'] == true;
    final passedQuizzesCount =
        (json['passed_quizzes_count'] as num?)?.toInt() ?? 0;
    final totalQuizzesCount =
        (json['total_quizzes_count'] as num?)?.toInt() ??
        (rawAvailable.isNotEmpty ? rawAvailable.length : 1);
    final remainingQuizzesCount =
        (json['remaining_quizzes_count'] as num?)?.toInt() ?? 0;

    QuizSubmitResult? latestAttempt;
    if (rawLatest is Map<String, dynamic>) {
      latestAttempt = QuizSubmitResult.fromJson({
        ...rawLatest,
        'passing_score':
            rawLatest['passing_score'] ?? json['passing_score'] ?? 70,
        'certificate': rawCert,
        'passed_quizzes_count': passedQuizzesCount,
        'total_quizzes_count': totalQuizzesCount,
        'remaining_quizzes_count': remainingQuizzesCount,
      });
    }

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
      passed: passed,
      canRetry: json.containsKey('can_retry')
          ? json['can_retry'] == true
          : !passed,
      passedQuizzesCount: passedQuizzesCount,
      totalQuizzesCount: totalQuizzesCount,
      remainingQuizzesCount: remainingQuizzesCount,
      latestAttempt: latestAttempt,
      questions: rawQuestions
          .whereType<Map<String, dynamic>>()
          .map(QuizQuestionItem.fromJson)
          .toList(),
      certificate: certificate,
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
    this.canRetry = false,
    this.review = const [],
    this.passedQuizzesCount = 0,
    this.totalQuizzesCount = 1,
    this.remainingQuizzesCount = 0,
    this.certificate,
    this.certificateBlockedReason,
    this.remainingAmount = 0,
  });

  final int score;
  final int correctCount;
  final int totalQuestions;
  final int passingScore;
  final bool passed;
  final bool canRetry;
  final List<QuizReviewItem> review;
  final int passedQuizzesCount;
  final int totalQuizzesCount;
  final int remainingQuizzesCount;
  final CertificateItem? certificate;
  final String? certificateBlockedReason;
  final int remainingAmount;

  factory QuizSubmitResult.fromJson(Map<String, dynamic> json) {
    final rawCert = json['certificate'];
    final rawReview = json['review'] as List<dynamic>? ?? const [];
    final passed = json['passed'] == true;

    return QuizSubmitResult(
      score: (json['score'] as num).toInt(),
      correctCount: (json['correct_count'] as num).toInt(),
      totalQuestions: (json['total_questions'] as num).toInt(),
      passingScore: (json['passing_score'] as num?)?.toInt() ?? 70,
      passed: passed,
      canRetry: json.containsKey('can_retry')
          ? json['can_retry'] == true
          : !passed,
      review: rawReview
          .whereType<Map<String, dynamic>>()
          .map(QuizReviewItem.fromJson)
          .toList(),
      passedQuizzesCount:
          (json['passed_quizzes_count'] as num?)?.toInt() ?? 0,
      totalQuizzesCount: (json['total_quizzes_count'] as num?)?.toInt() ?? 1,
      remainingQuizzesCount:
          (json['remaining_quizzes_count'] as num?)?.toInt() ?? 0,
      certificate: rawCert is Map<String, dynamic>
          ? CertificateItem.fromJson(rawCert)
          : null,
      certificateBlockedReason: json['certificate_blocked_reason'] as String?,
      remainingAmount: (json['remaining_amount'] as num?)?.toInt() ?? 0,
    );
  }
}
