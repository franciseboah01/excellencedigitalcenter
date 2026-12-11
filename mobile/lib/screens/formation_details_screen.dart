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
    final existing = widget.existingEnrollment;
    final hasAccess = existing?.accessGranted ?? false;

    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Détail de la formation')),
      bottomNavigationBar: _buildStickyCtaBar(context, formation, existing),
      body: SafeArea(
        bottom: false,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(18, 16, 18, 28),
          children: [
            Card(
              clipBehavior: Clip.antiAlias,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SizedBox(
                    height: 185,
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
                        const SizedBox(height: 12),
                        Wrap(
                          spacing: 8,
                          runSpacing: 8,
                          children: [
                            _KpiChip(
                              icon: Icons.schedule_outlined,
                              label: formation.duration,
                            ),
                            if (formation.coursesCount > 0)
                              _KpiChip(
                                icon: Icons.menu_book_outlined,
                                label:
                                    '${formation.coursesCount} chapitre${formation.coursesCount > 1 ? 's' : ''}',
                              ),
                            if (formation.quizzesCount > 0)
                              _KpiChip(
                                icon: Icons.quiz_outlined,
                                label: '${formation.quizzesCount} quiz',
                              ),
                            const _KpiChip(
                              icon: Icons.workspace_premium_outlined,
                              label: 'Certificat QR',
                            ),
                            if (formation.learnersCount >= 5)
                              _KpiChip(
                                icon: Icons.groups_outlined,
                                label: '${formation.learnersCount} apprenants',
                              ),
                          ],
                        ),
                        if (formation.supportsInstallments) ...[
                          const SizedBox(height: 12),
                          Container(
                            key: const Key('formation-installments-banner'),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 9,
                            ),
                            decoration: BoxDecoration(
                              color: EdcColors.success.withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(
                                color: EdcColors.success.withValues(alpha: 0.3),
                              ),
                            ),
                            child: Row(
                              children: [
                                const Icon(
                                  Icons.payments_outlined,
                                  size: 18,
                                  color: EdcColors.success,
                                ),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    'Payable par tranches dès ${_formatPrice(formation.minPaymentAmount!)} FCFA · Accès immédiat dès le 1er versement',
                                    style: const TextStyle(
                                      color: Color(0xFF065F46),
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w700,
                                      height: 1.35,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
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
                        fontSize: 14.5,
                      ),
                    ),
                  ],
                ),
              ),
            ),
            if (formation.objectives.isNotEmpty) ...[
              const SizedBox(height: 14),
              Card(
                key: const Key('formation-objectives-card'),
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Ce que vous allez apprendre',
                        style: TextStyle(
                          color: EdcColors.deepBlue,
                          fontWeight: FontWeight.w800,
                          fontSize: 16,
                        ),
                      ),
                      const SizedBox(height: 10),
                      for (final item in formation.objectives) ...[
                        Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Icon(
                                Icons.check_circle_rounded,
                                size: 18,
                                color: EdcColors.success,
                              ),
                              const SizedBox(width: 9),
                              Expanded(
                                child: Text(
                                  item,
                                  style: const TextStyle(
                                    color: EdcColors.textPrimary,
                                    fontSize: 14,
                                    height: 1.4,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
            if (formation.prerequisites != null) ...[
              const SizedBox(height: 14),
              Card(
                key: const Key('formation-prerequisites-card'),
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Prérequis & Public cible',
                        style: TextStyle(
                          color: EdcColors.deepBlue,
                          fontWeight: FontWeight.w800,
                          fontSize: 16,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        formation.prerequisites!,
                        style: const TextStyle(
                          color: EdcColors.textMuted,
                          fontSize: 14,
                          height: 1.45,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
            if (formation.curriculumPreview.isNotEmpty) ...[
              const SizedBox(height: 14),
              Card(
                key: const Key('formation-curriculum-card'),
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          const Expanded(
                            child: Text(
                              'Programme de la formation',
                              style: TextStyle(
                                color: EdcColors.deepBlue,
                                fontWeight: FontWeight.w800,
                                fontSize: 16,
                              ),
                            ),
                          ),
                          Text(
                            '${formation.coursesCount} chapitre${formation.coursesCount > 1 ? 's' : ''}',
                            style: const TextStyle(
                              color: EdcColors.primaryBlue,
                              fontWeight: FontWeight.w700,
                              fontSize: 12.5,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      for (
                        var i = 0;
                        i < formation.curriculumPreview.length;
                        i++
                      ) ...[
                        _CurriculumPreviewRow(
                          index: i + 1,
                          item: formation.curriculumPreview[i],
                          unlocked: hasAccess,
                        ),
                        if (i < formation.curriculumPreview.length - 1)
                          const SizedBox(height: 8),
                      ],
                      if (formation.quizzesCount > 0) ...[
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            const Icon(
                              Icons.workspace_premium_outlined,
                              size: 17,
                              color: EdcColors.primaryBlue,
                            ),
                            const SizedBox(width: 7),
                            Expanded(
                              child: Text(
                                '+ ${formation.quizzesCount} quiz d’évaluation corrigé${formation.quizzesCount > 1 ? 's' : ''} & certificat officiel EDC',
                                style: const TextStyle(
                                  color: EdcColors.deepBlue,
                                  fontWeight: FontWeight.w700,
                                  fontSize: 12.5,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
            const SizedBox(height: 14),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Ce qui est inclus',
                      style: TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 16,
                      ),
                    ),
                    const SizedBox(height: 10),
                    const _IncludedRow(
                      icon: Icons.bolt_rounded,
                      text:
                          'Accès immédiat aux cours dès le 1er paiement validé',
                    ),
                    const SizedBox(height: 8),
                    const _IncludedRow(
                      icon: Icons.verified_outlined,
                      text:
                          'Certificat officiel avec QR Code vérifiable par les recruteurs',
                    ),
                    const SizedBox(height: 8),
                    const _IncludedRow(
                      icon: Icons.chat_bubble_outline_rounded,
                      text:
                          'Suivi pédagogique via Chat EDC & séances en visioconférence',
                    ),
                    const Divider(height: 22),
                    const Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(
                          Icons.lock_outline_rounded,
                          size: 17,
                          color: EdcColors.success,
                        ),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Paiement 100 % sécurisé · Wave, Orange Money, MTN, Moov ou Carte bancaire.',
                            style: TextStyle(
                              color: EdcColors.textMuted,
                              fontSize: 12.5,
                              height: 1.4,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 14),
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
            ],
            const SizedBox(height: 12),
            Text(
              existing != null
                  ? (existing.accessGranted
                        ? 'Vous êtes déjà inscrit et avez accès à cette formation.'
                        : 'Vous êtes déjà inscrit : finalisez votre premier paiement pour débloquer l’accès aux cours.')
                  : (widget.isAuthenticated
                        ? 'Votre inscription est validée automatiquement : passez au paiement pour débloquer les cours (toute inscription restée non payée expire après 3 jours).'
                        : 'Connectez-vous pour vous inscrire à cette formation.'),
              textAlign: TextAlign.center,
              style: const TextStyle(color: EdcColors.textMuted, fontSize: 12),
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

  Widget _buildStickyCtaBar(
    BuildContext context,
    FormationListing formation,
    FormationEnrollment? existing,
  ) {
    final Widget actionButton;
    if (existing != null) {
      if (existing.accessGranted) {
        actionButton = ElevatedButton.icon(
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
          icon: const Icon(Icons.menu_book_rounded, size: 19),
          label: const Text('Accéder aux cours'),
        );
      } else {
        actionButton = ElevatedButton.icon(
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
          icon: const Icon(Icons.payments_outlined, size: 19),
          label: const Text('Finaliser le paiement'),
        );
      }
    } else {
      actionButton = ElevatedButton.icon(
        key: const Key('enroll-formation-button'),
        onPressed: _isSubmitting ? null : _enroll,
        icon: _isSubmitting
            ? const SizedBox(
                height: 18,
                width: 18,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  color: Colors.white,
                ),
              )
            : Icon(
                widget.isAuthenticated ? Icons.how_to_reg : Icons.login,
                size: 19,
              ),
        label: Text(
          widget.isAuthenticated
              ? 'S’inscrire'
              : 'Se connecter pour s’inscrire',
        ),
      );
    }

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        border: Border(
          top: BorderSide(color: EdcColors.border.withValues(alpha: 0.9)),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 12,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
          child: Row(
            children: [
              Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (formation.hasPromo)
                    Text(
                      '${_formatPrice(formation.originalPrice!)} FCFA',
                      style: const TextStyle(
                        color: EdcColors.textMuted,
                        decoration: TextDecoration.lineThrough,
                        fontSize: 11.5,
                      ),
                    ),
                  Text(
                    '${_formatPrice(formation.price)} FCFA',
                    style: const TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w900,
                      fontSize: 16.5,
                    ),
                  ),
                  if (formation.supportsInstallments)
                    Text(
                      'Dès ${_formatPrice(formation.minPaymentAmount!)} F',
                      style: const TextStyle(
                        color: EdcColors.success,
                        fontWeight: FontWeight.w800,
                        fontSize: 11,
                      ),
                    ),
                ],
              ),
              const SizedBox(width: 14),
              Expanded(child: actionButton),
            ],
          ),
        ),
      ),
    );
  }

  String _formatPrice(int amount) {
    final text = amount.toString();
    final buffer = StringBuffer();
    for (var i = 0; i < text.length; i++) {
      final remaining = text.length - i;
      buffer.write(text[i]);
      if (remaining > 1 && remaining % 3 == 1) {
        buffer.write(' ');
      }
    }
    return buffer.toString();
  }

  Widget _buildFallbackHeader() {
    return Container(
      decoration: const BoxDecoration(gradient: EdcColors.primaryGradient),
      alignment: Alignment.center,
      child: const Icon(Icons.school_outlined, color: Colors.white, size: 52),
    );
  }
}

class _KpiChip extends StatelessWidget {
  const _KpiChip({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: const Color(0xFFEFF6FF),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFDBEAFE)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 15, color: EdcColors.primaryBlue),
          const SizedBox(width: 5),
          Text(
            label,
            style: const TextStyle(
              color: EdcColors.deepBlue,
              fontWeight: FontWeight.w700,
              fontSize: 12,
            ),
          ),
        ],
      ),
    );
  }
}

class _CurriculumPreviewRow extends StatelessWidget {
  const _CurriculumPreviewRow({
    required this.index,
    required this.item,
    required this.unlocked,
  });

  final int index;
  final CurriculumPreviewItem item;
  final bool unlocked;

  @override
  Widget build(BuildContext context) {
    final IconData typeIcon = item.hasVideo
        ? Icons.play_circle_outline_rounded
        : (item.hasFile
              ? Icons.attach_file_rounded
              : Icons.article_outlined);
    final metaParts = <String>[
      item.sectionLabel,
      if (item.duration != null && item.duration!.trim().isNotEmpty)
        item.duration!.trim(),
    ];

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: EdcColors.border),
      ),
      child: Row(
        children: [
          Icon(typeIcon, size: 19, color: EdcColors.primaryBlue),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '$index. ${item.title}',
                  style: const TextStyle(
                    color: EdcColors.deepBlue,
                    fontWeight: FontWeight.w700,
                    fontSize: 13.5,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  metaParts.join(' · '),
                  style: const TextStyle(
                    color: EdcColors.textMuted,
                    fontSize: 11.5,
                  ),
                ),
              ],
            ),
          ),
          Icon(
            unlocked ? Icons.lock_open_rounded : Icons.lock_outline_rounded,
            size: 17,
            color: unlocked ? EdcColors.success : EdcColors.textMuted,
          ),
        ],
      ),
    );
  }
}

class _IncludedRow extends StatelessWidget {
  const _IncludedRow({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 18, color: EdcColors.primaryBlue),
        const SizedBox(width: 9),
        Expanded(
          child: Text(
            text,
            style: const TextStyle(
              color: EdcColors.textPrimary,
              fontSize: 13.5,
              height: 1.4,
            ),
          ),
        ),
      ],
    );
  }
}
