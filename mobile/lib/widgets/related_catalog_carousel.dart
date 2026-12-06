import 'package:flutter/material.dart';

import '../models/catalog_item.dart';
import '../theme/edc_theme.dart';
import 'edc_cached_image.dart';

class RelatedFormationsCarousel extends StatelessWidget {
  const RelatedFormationsCarousel({
    super.key,
    required this.currentFormation,
    required this.allFormations,
    required this.onSelect,
  });

  final FormationListing currentFormation;
  final List<FormationListing> allFormations;
  final ValueChanged<FormationListing> onSelect;

  List<FormationListing> _buildSuggestions() {
    final others = allFormations
        .where((f) => f.id != currentFormation.id)
        .toList();
    final sameModule = others
        .where((f) => f.module.id == currentFormation.module.id)
        .toList();
    final rest = others
        .where((f) => f.module.id != currentFormation.module.id)
        .toList();
    return [...sameModule, ...rest].take(8).toList();
  }

  @override
  Widget build(BuildContext context) {
    final suggestions = _buildSuggestions();
    if (suggestions.isEmpty) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SizedBox(height: 24),
        const Text(
          'Ces formations pourraient vous intéresser',
          style: TextStyle(
            color: EdcColors.deepBlue,
            fontWeight: FontWeight.w800,
            fontSize: 16,
          ),
        ),
        const SizedBox(height: 12),
        SizedBox(
          height: 222,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: suggestions.length,
            separatorBuilder: (_, _) => const SizedBox(width: 12),
            itemBuilder: (context, index) {
              final item = suggestions[index];
              return _SuggestionCard(
                key: Key('related-formation-${item.id}'),
                imageUrl: item.imageUrl,
                fallbackIcon: Icons.school_rounded,
                title: item.title,
                subtitle: item.duration,
                priceLabel: '${_formatPrice(item.price)} FCFA',
                originalPriceLabel: item.hasPromo
                    ? '${_formatPrice(item.originalPrice!)} FCFA'
                    : null,
                discountPercent: item.hasPromo ? item.discountPercent : null,
                onTap: () => onSelect(item),
              );
            },
          ),
        ),
      ],
    );
  }
}

class RelatedServicesCarousel extends StatelessWidget {
  const RelatedServicesCarousel({
    super.key,
    required this.currentService,
    required this.allServices,
    required this.onSelect,
  });

  final ServiceListing currentService;
  final List<ServiceListing> allServices;
  final ValueChanged<ServiceListing> onSelect;

  List<ServiceListing> _buildSuggestions() {
    final others = allServices
        .where((s) => s.id != currentService.id)
        .toList();
    final sameCategory = others
        .where((s) => s.category.id == currentService.category.id)
        .toList();
    final rest = others
        .where((s) => s.category.id != currentService.category.id)
        .toList();
    return [...sameCategory, ...rest].take(8).toList();
  }

  @override
  Widget build(BuildContext context) {
    final suggestions = _buildSuggestions();
    if (suggestions.isEmpty) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SizedBox(height: 24),
        const Text(
          'Autres services qui pourraient vous plaire',
          style: TextStyle(
            color: EdcColors.deepBlue,
            fontWeight: FontWeight.w800,
            fontSize: 16,
          ),
        ),
        const SizedBox(height: 12),
        SizedBox(
          height: 222,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: suggestions.length,
            separatorBuilder: (_, _) => const SizedBox(width: 12),
            itemBuilder: (context, index) {
              final item = suggestions[index];
              final icon = switch (item.icon) {
                'computer' => Icons.computer_rounded,
                'palette' => Icons.palette_rounded,
                'code' => Icons.code_rounded,
                _ => Icons.support_agent_rounded,
              };
              return _SuggestionCard(
                key: Key('related-service-${item.id}'),
                imageUrl: item.imageUrl,
                fallbackIcon: icon,
                title: item.title,
                subtitle: item.category.name,
                priceLabel: item.price == null
                    ? 'Sur devis'
                    : '${_formatPrice(item.price!)} FCFA',
                originalPriceLabel: item.hasPromo
                    ? '${_formatPrice(item.originalPrice!)} FCFA'
                    : null,
                discountPercent: item.hasPromo ? item.discountPercent : null,
                onTap: () => onSelect(item),
              );
            },
          ),
        ),
      ],
    );
  }
}

class _SuggestionCard extends StatelessWidget {
  const _SuggestionCard({
    super.key,
    required this.imageUrl,
    required this.fallbackIcon,
    required this.title,
    required this.subtitle,
    required this.priceLabel,
    required this.onTap,
    this.originalPriceLabel,
    this.discountPercent,
  });

  final String? imageUrl;
  final IconData fallbackIcon;
  final String title;
  final String subtitle;
  final String priceLabel;
  final String? originalPriceLabel;
  final int? discountPercent;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final hasImage = imageUrl != null && imageUrl!.isNotEmpty;

    return SizedBox(
      width: 164,
      child: Card(
        margin: EdgeInsets.zero,
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              SizedBox(
                height: 86,
                child: hasImage
                    ? EdcCachedImage(
                        url: imageUrl!,
                        fit: BoxFit.cover,
                        alignment: Alignment.center,
                        cacheWidth: 400,
                        placeholder: Container(color: const Color(0xFFEFF4FF)),
                        errorBuilder: (_) => _fallbackBanner(),
                      )
                    : _fallbackBanner(),
              ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(10, 8, 10, 8),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        title,
                        textAlign: TextAlign.center,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: EdcColors.textPrimary,
                          fontWeight: FontWeight.w800,
                          fontSize: 13,
                          height: 1.18,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        subtitle,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: EdcColors.textMuted,
                          fontSize: 11,
                        ),
                      ),
                      const SizedBox(height: 5),
                      if (discountPercent != null) ...[
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 7,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: EdcColors.accentYellow,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            '-$discountPercent% PROMO',
                            style: const TextStyle(
                              color: EdcColors.deepBlue,
                              fontWeight: FontWeight.w900,
                              fontSize: 9.5,
                            ),
                          ),
                        ),
                        const SizedBox(height: 2),
                      ],
                      if (originalPriceLabel != null)
                        Text(
                          originalPriceLabel!,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: EdcColors.textMuted,
                            decoration: TextDecoration.lineThrough,
                            fontSize: 10.5,
                          ),
                        ),
                      Text(
                        priceLabel,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: EdcColors.primaryBlue,
                          fontWeight: FontWeight.w900,
                          fontSize: 12.5,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _fallbackBanner() {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [
            EdcColors.primaryBlue.withValues(alpha: 0.12),
            EdcColors.primaryBlue.withValues(alpha: 0.05),
          ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      alignment: Alignment.center,
      child: Container(
        width: 44,
        height: 44,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
        ),
        child: Icon(fallbackIcon, color: EdcColors.primaryBlue, size: 24),
      ),
    );
  }
}

String _formatPrice(int price) {
  return price.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
}
