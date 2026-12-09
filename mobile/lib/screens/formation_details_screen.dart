import 'package:flutter/material.dart';

import '../models/catalog_item.dart';
import '../models/formation_enrollment.dart';
import '../services/course_content_api.dart';
import '../services/formation_enrollments_api.dart';
import '../services/payment_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_cached_image.dart';
import '../widgets/related_catalog_carousel.dart';
import 'course_content_screen.dart';
import 'payment_screen.dart';

class FormationDetailsScreen extends StatefulWidget {
  const FormationDetailsScreen({
    super.key,
    required this.formation,
    required this.api,
    required this.isAuthenticated,
    this.initialPhone,
    this.paymentApi,
    this.existingEnrollment,
    this.allFormations = const [],
  });

  final FormationListing formation;
  final FormationEnrollmentsApi api;
  final bool isAuthenticated;
  final String? initialPhone;
  final PaymentApi? paymentApi;
  final FormationEnrollment? existingEnrollment;
  final List<FormationListing> allFormations;

  @override
  State<FormationDetailsScreen> createState() => _FormationDetailsScreenState();
}

class _FormationDetailsScreenState extends State<FormationDetailsScreen> {
  String? _errorMessage;
  bool _isSubmitting = false;

  Future<void> _enroll() async {
    if (!widget.isAuthenticated) {
      Navigator.of(context).pop();
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      final enrollment = await widget.api.enroll(widget.formation.id);
      if (!mounted) return;

      final summary = enrollment.paymentSummary;
      final needsPayment =
          summary != null &&
          !summary.isFullyPaid &&
          (summary.remainingAmount ?? 0) > 0;

      if (needsPayment) {
        await Navigator.of(context).push<bool>(
          MaterialPageRoute<bool>(
            builder: (_) => PaymentScreen(
              targetType: 'formation',
              targetId: enrollment.id,
              targetTitle: widget.formation.title,
              summary: summary,
              api: widget.paymentApi ?? PaymentApi(),
              initialPhone: widget.initialPhone,
            ),
          ),
        );
        if (!mounted) return;
      }

      Navigator.of(context).pop(true);
    } on FormationEnrollmentApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isSubmitting = false;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.toString();
        _isSubmitting = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final formation = widget.formation;
    final imageUrl = formation.imageUrl;
    final hasImage = imageUrl != null && imageUrl.isNotEmpty;

    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Détail de la formation')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(18),
          children: [
            Card(
              clipBehavior: Clip.antiAlias,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SizedBox(
                    height: 170,
                    child: hasImage
                        ? EdcCachedImage(
                            url: imageUrl,
                            fit: BoxFit.cover,
                            alignment: Alignment.center,
                            cacheWidth: 960,
                            placeholder: Container(
                              color: const Color(0xFFEFF4FF),
                            ),
                            errorBuilder: (_) => _buildFallbackHeader(),
                          )
                        : _buildFallbackHeader(),
                  ),
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Wrap(
                          spacing: 8,
                          runSpacing: 6,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: EdcColors.primaryBlue.withValues(
                                  alpha: 0.1,
                                ),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Text(
                                formation.module.name,
                                style: const TextStyle(
                                  color: EdcColors.primaryBlue,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 12,
                                ),
                              ),
                            ),
                            if (formation.hasPromo)
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 9,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: EdcColors.accentYellow,
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: Text(
                                  '-${formation.discountPercent}% PROMO',
                                  style: const TextStyle(
                                    color: EdcColors.deepBlue,
                                    fontWeight: FontWeight.w900,
                                    fontSize: 11,
                                  ),
                                ),
                              ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Text(
                          formation.title,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(
                                color: EdcColors.deepBlue,
                                fontWeight: FontWeight.w800,
                                height: 1.2,
                              ),
                        ),
                        const SizedBox(height: 10),
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Icon(
                              Icons.schedule_outlined,
                              size: 16,
                              color: EdcColors.textMuted,
                            ),
                            const SizedBox(width: 5),
                            Expanded(
                              child: Text(
                                formation.duration,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: EdcColors.textMuted,
                                  fontWeight: FontWeight.w600,
                                  fontSize: 13.5,
                                ),
                              ),
                            ),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                if (formation.hasPromo)
                                  Text(
                                    '${_formatPrice(formation.originalPrice!)} FCFA',
                                    style: const TextStyle(
                                      color: EdcColors.textMuted,
                                      decoration: TextDecoration.lineThrough,
                                      fontSize: 12,
                                    ),
                                  ),
                                Text(
                                  '${_formatPrice(formation.price)} FCFA',
                                  style: const TextStyle(
                                    color: EdcColors.primaryBlue,
                                    fontWeight: FontWeight.w900,
                                    fontSize: 16,
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Présentation',
                      style: TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 16,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      formation.description,
                      style: const TextStyle(
                        color: EdcColors.textPrimary,
                        height: 1.5,
                        fontSize: 15,
                      ),
                    ),
                    const Divider(height: 28),
                    _FormationDetailRow(
                      label: 'Module',
                      value: formation.module.name,
                      icon: Icons.school_outlined,
                    ),
                    const SizedBox(height: 14),
                    _FormationDetailRow(
                      label: 'Durée',
                      value: formation.duration,
                      icon: Icons.schedule_outlined,
                    ),
                    const SizedBox(height: 14),
                    _FormationDetailRow(
                      label: 'Tarif indicatif',
                      value: '${_formatPrice(formation.price)} FCFA',
                      icon: Icons.payments_outlined,
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 22),
            if (_errorMessage != null) ...[
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: EdcColors.danger.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: EdcColors.danger.withValues(alpha: 0.35),
                  ),
                ),
                child: Text(
                  _errorMessage!,
                  style: const TextStyle(color: Color(0xFFB91C1C)),
                  textAlign: TextAlign.center,
                ),
              ),
              const SizedBox(height: 12),
            ],
            if (widget.existingEnrollment case final existing?) ...[
              if (existing.accessGranted)
                ElevatedButton.icon(
                  key: const Key('open-enrolled-course-button'),
                  onPressed: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => CourseContentScreen(
                          formationId: formation.id,
                          formationTitle: formation.title,
                          api: CourseContentApi(),
                        ),
                      ),
                    );
                  },
                  icon: const Icon(Icons.menu_book_rounded),
                  label: const Text('Accéder aux cours'),
                )
              else
                ElevatedButton.icon(
                  key: const Key('pay-enrolled-formation-button'),
                  onPressed: () async {
                    final summary = existing.paymentSummary;
                    if (summary == null) return;
                    final changed = await Navigator.of(context).push<bool>(
                      MaterialPageRoute<bool>(
                        builder: (_) => PaymentScreen(
                          targetType: 'formation',
                          targetId: existing.id,
                          targetTitle: formation.title,
                          summary: summary,
                          api: widget.paymentApi ?? PaymentApi(),
                          initialPhone: widget.initialPhone,
                        ),
                      ),
                    );
                    if (!context.mounted) return;
                    if (changed == true) {
                      Navigator.of(context).pop(true);
                    }
                  },
                  icon: const Icon(Icons.payments_outlined),
                  label: const Text('Finaliser le paiement'),
                ),
            ] else
              ElevatedButton.icon(
                key: const Key('enroll-formation-button'),
                onPressed: _isSubmitting ? null : _enroll,
                icon: _isSubmitting
                    ? const SizedBox(
                        height: 20,
                        width: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Icon(
                        widget.isAuthenticated ? Icons.how_to_reg : Icons.login,
                      ),
                label: Text(
                  widget.isAuthenticated
                      ? 'S’inscrire'
                      : 'Se connecter pour s’inscrire',
                ),
              ),
            const SizedBox(height: 12),
            Text(
              widget.existingEnrollment != null
                  ? (widget.existingEnrollment!.accessGranted
                        ? 'Vous êtes déjà inscrit et avez accès à cette formation.'
                        : 'Vous êtes déjà inscrit : finalisez votre premier paiement pour débloquer l’accès aux cours.')
                  : (widget.isAuthenticated
                        ? 'Votre inscription est validée automatiquement : passez au paiement pour débloquer les cours (toute inscription restée non payée expire après 3 jours).'
                        : 'Connectez-vous pour vous inscrire à cette formation.'),
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: EdcColors.textMuted,
                fontSize: 12.5,
              ),
            ),
            if (widget.allFormations.isNotEmpty)
              RelatedFormationsCarousel(
                currentFormation: formation,
                allFormations: widget.allFormations,
                onSelect: (selected) {
                  Navigator.of(context).pushReplacement(
                    MaterialPageRoute<bool>(
                      builder: (_) => FormationDetailsScreen(
                        formation: selected,
                        api: widget.api,
                        isAuthenticated: widget.isAuthenticated,
                        initialPhone: widget.initialPhone,
                        paymentApi: widget.paymentApi,
                        allFormations: widget.allFormations,
                      ),
                    ),
                  );
                },
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildFallbackHeader() {
    return Container(
      decoration: const BoxDecoration(gradient: EdcColors.primaryGradient),
      alignment: Alignment.center,
      child: Container(
        width: 64,
        height: 64,
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.16),
          borderRadius: BorderRadius.circular(18),
        ),
        child: const Icon(
          Icons.school_rounded,
          color: EdcColors.accentYellow,
          size: 36,
        ),
      ),
    );
  }
}

class _FormationDetailRow extends StatelessWidget {
  const _FormationDetailRow({
    required this.label,
    required this.value,
    required this.icon,
  });

  final String label;
  final String value;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(
          width: 40,
          height: 40,
          decoration: BoxDecoration(
            color: EdcColors.primaryBlue.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Icon(icon, color: EdcColors.primaryBlue, size: 21),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: const TextStyle(
                  color: EdcColors.textMuted,
                  fontSize: 12.5,
                ),
              ),
              Text(
                value,
                style: const TextStyle(
                  color: EdcColors.textPrimary,
                  fontWeight: FontWeight.w700,
                  fontSize: 15,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

String _formatPrice(int price) {
  return price.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
}
