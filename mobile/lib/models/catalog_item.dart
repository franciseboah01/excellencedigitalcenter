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
    this.discountPercent,
    this.promoEndsAt,
    this.imageUrl,
  });

  final int id;
  final String title;
  final String slug;
  final String description;
  final int price;
  final int? originalPrice;
  final int? discountPercent;
  final DateTime? promoEndsAt;
  final String duration;
  final String? imageUrl;
  final CatalogCategory module;

  bool get hasPromo =>
      discountPercent != null &&
      discountPercent! > 0 &&
      originalPrice != null &&
      originalPrice! > price;

  factory FormationListing.fromJson(Map<String, dynamic> json) {
    final module = json['module'];
    if (module is! Map<String, dynamic>) {
      throw const FormatException('Module de formation absent.');
    }

    return FormationListing(
      id: json['id'] as int,
      title: json['title'] as String,
      slug: json['slug'] as String,
      description: json['description'] as String,
      price: json['price'] as int,
      originalPrice: json['original_price'] as int?,
      discountPercent: json['discount_percent'] as int?,
      promoEndsAt: json['promo_ends_at'] is String
          ? DateTime.tryParse(json['promo_ends_at'] as String)
          : null,
      duration: json['duration'] as String,
      imageUrl: json['image_url'] as String?,
      module: CatalogCategory.fromJson(module),
    );
  }
}
