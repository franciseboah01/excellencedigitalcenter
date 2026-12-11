class CatalogCategory {
  const CatalogCategory({
    required this.id,
    required this.name,
    required this.slug,
  });

  final int id;
  final String name;
  final String slug;

  factory CatalogCategory.fromJson(Map<String, dynamic> json) {
    return CatalogCategory(
      id: json['id'] as int,
      name: json['name'] as String,
      slug: json['slug'] as String,
    );
  }
}

class ServiceListing {
  const ServiceListing({
    required this.id,
    required this.title,
    required this.slug,
    required this.description,
    required this.price,
    required this.category,
    this.originalPrice,
    this.discountPercent,
    this.promoEndsAt,
    this.icon,
    this.imageUrl,
  });

  final int id;
  final String title;
  final String slug;
  final String description;
  final int? price;
  final int? originalPrice;
  final int? discountPercent;
  final DateTime? promoEndsAt;
  final String? icon;
  final String? imageUrl;
  final CatalogCategory category;

  bool get hasPromo =>
      discountPercent != null &&
      discountPercent! > 0 &&
      originalPrice != null &&
      price != null &&
      originalPrice! > price!;

  factory ServiceListing.fromJson(Map<String, dynamic> json) {
    final category = json['category'];
    if (category is! Map<String, dynamic>) {
      throw const FormatException('Catégorie de service absente.');
    }

    return ServiceListing(
      id: json['id'] as int,
      title: json['title'] as String,
      slug: json['slug'] as String,
      description: json['description'] as String,
      price: json['price'] as int?,
      originalPrice: json['original_price'] as int?,
      discountPercent: json['discount_percent'] as int?,
      promoEndsAt: json['promo_ends_at'] is String
          ? DateTime.tryParse(json['promo_ends_at'] as String)
          : null,
      icon: json['icon'] as String?,
      imageUrl: json['image_url'] as String?,
      category: CatalogCategory.fromJson(category),
    );
  }
}

class CurriculumPreviewItem {
  const CurriculumPreviewItem({
    required this.title,
    required this.section,
    required this.sectionLabel,
    this.duration,
    this.hasVideo = false,
    this.hasFile = false,
  });

  final String title;
  final String section;
  final String sectionLabel;
  final String? duration;
  final bool hasVideo;
  final bool hasFile;

  factory CurriculumPreviewItem.fromJson(Map<String, dynamic> json) {
    return CurriculumPreviewItem(
      title: (json['title'] as String?) ?? '',
      section: (json['section'] as String?) ?? 'cours',
      sectionLabel: (json['section_label'] as String?) ?? 'Cours',
      duration: json['duration'] as String?,
      hasVideo: json['has_video'] as bool? ?? false,
      hasFile: json['has_file'] as bool? ?? false,
    );
  }
}

class FormationListing {
  const FormationListing({
    required this.id,
    required this.title,
    required this.slug,
    required this.description,
    required this.price,
    required this.duration,
    required this.module,
    this.originalPrice,
    this.minPaymentAmount,
    this.discountPercent,
    this.promoEndsAt,
    this.imageUrl,
    this.objectives = const [],
    this.prerequisites,
    this.coursesCount = 0,
    this.quizzesCount = 0,
    this.learnersCount = 0,
    this.curriculumPreview = const [],
  });

  final int id;
  final String title;
  final String slug;
  final String description;
  final int price;
  final int? originalPrice;
  final int? minPaymentAmount;
  final int? discountPercent;
  final DateTime? promoEndsAt;
  final String duration;
  final String? imageUrl;
  final CatalogCategory module;
  final List<String> objectives;
  final String? prerequisites;
  final int coursesCount;
  final int quizzesCount;
  final int learnersCount;
  final List<CurriculumPreviewItem> curriculumPreview;

  bool get hasPromo =>
      discountPercent != null &&
      discountPercent! > 0 &&
      originalPrice != null &&
      originalPrice! > price;

  bool get supportsInstallments =>
      minPaymentAmount != null &&
      minPaymentAmount! > 0 &&
      minPaymentAmount! < price;

  factory FormationListing.fromJson(Map<String, dynamic> json) {
    final module = json['module'];
    if (module is! Map<String, dynamic>) {
      throw const FormatException('Module de formation absent.');
    }

    final rawObjectives = json['objectives'];
    final objectives = rawObjectives is List<dynamic>
        ? rawObjectives
              .whereType<String>()
              .map((item) => item.trim())
              .where((item) => item.isNotEmpty)
              .toList()
        : const <String>[];

    final rawCurriculum = json['curriculum_preview'];
    final curriculum = rawCurriculum is List<dynamic>
        ? rawCurriculum
              .whereType<Map<String, dynamic>>()
              .map(CurriculumPreviewItem.fromJson)
              .where((item) => item.title.isNotEmpty)
              .toList()
        : const <CurriculumPreviewItem>[];

    final rawPrereq = json['prerequisites'];
    final prerequisites = rawPrereq is String && rawPrereq.trim().isNotEmpty
        ? rawPrereq.trim()
        : null;

    return FormationListing(
      id: json['id'] as int,
      title: json['title'] as String,
      slug: json['slug'] as String,
      description: json['description'] as String,
      price: json['price'] as int,
      originalPrice: json['original_price'] as int?,
      minPaymentAmount: json['min_payment_amount'] as int?,
      discountPercent: json['discount_percent'] as int?,
      promoEndsAt: json['promo_ends_at'] is String
          ? DateTime.tryParse(json['promo_ends_at'] as String)
          : null,
      duration: json['duration'] as String,
      imageUrl: json['image_url'] as String?,
      module: CatalogCategory.fromJson(module),
      objectives: objectives,
      prerequisites: prerequisites,
      coursesCount: (json['courses_count'] as int?) ?? curriculum.length,
      quizzesCount: (json['quizzes_count'] as int?) ?? 0,
      learnersCount: (json['learners_count'] as int?) ?? 0,
      curriculumPreview: curriculum,
    );
  }
}
