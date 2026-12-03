class HomeBannerItem {
  const HomeBannerItem({
    required this.id,
    required this.title,
    required this.ctaLabel,
    required this.targetType,
    this.subtitle,
    this.imageUrl,
    this.formationId,
    this.serviceId,
    this.actionUrl,
    this.discountPercent,
    this.originalPrice,
    this.discountedPrice,
    this.endsAt,
  });

  final int id;
  final String title;
  final String? subtitle;
  final String ctaLabel;
  final String? imageUrl;
  final String targetType;
  final int? formationId;
  final int? serviceId;
  final String? actionUrl;
  final int? discountPercent;
  final int? originalPrice;
  final int? discountedPrice;
  final DateTime? endsAt;

  bool get hasDiscount => discountPercent != null && discountPercent! > 0;

  factory HomeBannerItem.fromJson(Map<String, dynamic> json) {
    return HomeBannerItem(
      id: json['id'] as int,
      title: (json['title'] as String?) ?? 'Offre EDC',
      subtitle: json['subtitle'] as String?,
      ctaLabel: (json['cta_label'] as String?) ?? 'Découvrir',
      imageUrl: json['image_url'] as String?,
      targetType: (json['target_type'] as String?) ?? 'formation',
      formationId: json['formation_id'] as int?,
      serviceId: json['service_id'] as int?,
      actionUrl: json['action_url'] as String?,
      discountPercent: json['discount_percent'] as int?,
      originalPrice: json['original_price'] as int?,
      discountedPrice: json['discounted_price'] as int?,
      endsAt: json['ends_at'] is String
          ? DateTime.tryParse(json['ends_at'] as String)
          : null,
    );
  }
}
