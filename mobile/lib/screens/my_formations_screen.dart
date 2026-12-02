import 'package:flutter/material.dart';

import '../models/authenticated_user.dart';
import '../models/formation_enrollment.dart';
import '../models/payment_models.dart';
import '../services/catalog_api.dart';
import '../services/course_content_api.dart';
import '../services/formation_enrollments_api.dart';
import '../services/payment_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import 'catalog_screen.dart';
import 'course_content_screen.dart';
import 'payment_screen.dart';

class MyFormationsScreen extends StatefulWidget {
  const MyFormationsScreen({
    super.key,
    required this.user,
    required this.api,
    required this.catalogApi,
    required this.onLogout,
  });

  final AuthenticatedUser user;
  final FormationEnrollmentsApi api;
  final CatalogApi catalogApi;
  final VoidCallback onLogout;

  @override
  State<MyFormationsScreen> createState() => _MyFormationsScreenState();
}

class _MyFormationsScreenState extends State<MyFormationsScreen> {
  List<FormationEnrollment> _enrollments = [];
  String? _errorMessage;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadEnrollments();
  }

  Future<void> _loadEnrollments() async {
    if (!_isLoading) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final enrollments = await widget.api.fetchMine();
      if (!mounted) return;
      setState(() {
        _enrollments = enrollments;
        _isLoading = false;
        _errorMessage = null;
      });
    } on FormationEnrollmentApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = error.message;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = error.toString();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Mes formations')),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? _buildError()
          : _enrollments.isEmpty
          ? _buildEmptyState()
          : _buildEnrollmentList(),
    );
  }

  Widget _buildEnrollmentList() {
    return ListView.separated(
      padding: const EdgeInsets.all(18),
      itemCount: _enrollments.length,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (context, index) {
        final enrollment = _enrollments[index];
        final summary = enrollment.paymentSummary;
        final canPay =
            enrollment.status == 'validee' &&
            summary != null &&
            !summary.isFullyPaid &&
            (summary.remainingAmount ?? 0) > 0;
        return _EnrollmentCard(
          enrollment: enrollment,
          onOpenCourse: enrollment.accessGranted
              ? () => _openCourse(enrollment)
              : null,
          onPay: canPay ? () => _openPayment(enrollment, summary) : null,
        );
      },
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.cloud_off_outlined,
              size: 40,
              color: EdcColors.textMuted,
            ),
            const SizedBox(height: 16),
            Text(_errorMessage!, textAlign: TextAlign.center),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              key: const Key('my-formations-retry-button'),
              onPressed: _loadEnrollments,
              icon: const Icon(Icons.refresh),
              label: const Text('Réessayer'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.school_outlined,
              size: 48,
              color: EdcColors.primaryBlue,
            ),
            const SizedBox(height: 16),
            Text(
              'Vous n’avez pas encore demandé d’inscription.',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 20),
            OutlinedButton.icon(
              key: const Key('formation-catalog-button'),
              onPressed: _openFormationCatalog,
              icon: const Icon(Icons.search),
              label: const Text('Découvrir les formations'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openFormationCatalog() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => CatalogScreen(
          api: widget.catalogApi,
          initialTab: 1,
          user: widget.user,
          onLogout: widget.onLogout,
        ),
      ),
    );
    if (mounted) {
      await _loadEnrollments();
    }
  }

  void _openCourse(FormationEnrollment enrollment) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => CourseContentScreen(
          formationId: enrollment.formation.id,
          formationTitle: enrollment.formation.title,
          api: CourseContentApi(),
        ),
      ),
    );
  }

  Future<void> _openPayment(
    FormationEnrollment enrollment,
    PaymentSummary summary,
  ) async {
    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => PaymentScreen(
          targetType: 'formation',
          targetId: enrollment.id,
          targetTitle: enrollment.formation.title,
          summary: summary,
          api: PaymentApi(),
        ),
      ),
    );

    if (!mounted || submitted != true) return;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text(
          'Preuve de paiement envoyée. En attente de validation par EDC.',
        ),
      ),
    );
    await _loadEnrollments();
  }
}

class _EnrollmentCard extends StatelessWidget {
  const _EnrollmentCard({
    required this.enrollment,
    this.onOpenCourse,
    this.onPay,
  });

  final FormationEnrollment enrollment;
  final VoidCallback? onOpenCourse;
  final VoidCallback? onPay;

  @override
  Widget build(BuildContext context) {
    final status = _statusDetails(enrollment.status);
    final access = _accessDetails(
      enrollment.accessGranted,
      enrollment.accessReason,
    );
    final createdAt = enrollment.createdAt.toLocal();
    final date =
        '${createdAt.day.toString().padLeft(2, '0')}/'
        '${createdAt.month.toString().padLeft(2, '0')}/${createdAt.year}';

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              enrollment.formation.title,
              style: const TextStyle(
                color: EdcColors.textPrimary,
                fontSize: 16,
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              '${enrollment.formation.module.name} · ${enrollment.formation.duration}',
              style: const TextStyle(color: EdcColors.textMuted),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Icon(status.icon, size: 18, color: status.color),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    status.label,
                    style: TextStyle(
                      color: status.color,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              access.label,
              style: TextStyle(
                color: access.color,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              'Demande envoyée le $date',
              style: const TextStyle(color: EdcColors.textMuted, fontSize: 12.5),
            ),
            if (enrollment.paymentSummary case final summary?) ...[
              const SizedBox(height: 8),
              Text(
                summary.isFullyPaid
                    ? 'Paiement : Soldé (${_formatPrice(summary.paidAmount)} FCFA)'
                    : 'Payé : ${_formatPrice(summary.paidAmount)} FCFA · Reste : ${_formatPrice(summary.remainingAmount ?? 0)} FCFA',
                style: TextStyle(
                  color: summary.isFullyPaid
                      ? EdcColors.success
                      : EdcColors.primaryBlue,
                  fontWeight: FontWeight.w700,
                  fontSize: 13,
                ),
              ),
            ],
            if (onOpenCourse != null || onPay != null) ...[
              const SizedBox(height: 14),
              Row(
                children: [
                  if (onOpenCourse != null)
                    Expanded(
                      child: FilledButton.icon(
                        key: Key('open-course-${enrollment.formation.id}'),
                        onPressed: onOpenCourse,
                        style: FilledButton.styleFrom(
                          backgroundColor: EdcColors.primaryBlue,
                          foregroundColor: Colors.white,
                          minimumSize: const Size(0, 44),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        icon: const Icon(Icons.play_lesson_rounded, size: 18),
                        label: const Text(
                          'Cours',
                          style: TextStyle(fontWeight: FontWeight.w700),
                        ),
                      ),
                    ),
                  if (onOpenCourse != null && onPay != null)
                    const SizedBox(width: 10),
                  if (onPay != null)
                    Expanded(
                      child: FilledButton.icon(
                        key: Key('pay-enrollment-${enrollment.id}'),
                        onPressed: onPay,
                        style: FilledButton.styleFrom(
                          backgroundColor: EdcColors.accentYellow,
                          foregroundColor: EdcColors.deepBlue,
                          minimumSize: const Size(0, 44),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        icon: const Icon(Icons.payments_outlined, size: 18),
                        label: const Text(
                          'Payer',
                          style: TextStyle(fontWeight: FontWeight.w800),
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

({Color color, String label}) _accessDetails(bool granted, String? reason) {
  if (granted) {
    return (
      color: const Color(0xFF059669),
      label: 'Conditions d’accès remplies.',
    );
  }

  return switch (reason) {
    'inscription_non_validee' => (
      color: const Color(0xFFD97706),
      label: 'Accès bloqué : inscription non validée.',
    ),
    'paiement_requis' => (
      color: const Color(0xFFD97706),
      label: 'Accès bloqué : paiement intégral confirmé requis.',
    ),
    'formation_indisponible' => (
      color: EdcColors.danger,
      label: 'Accès bloqué : formation indisponible.',
    ),
    _ => (color: EdcColors.textMuted, label: 'Accès non disponible.'),
  };
}

({Color color, IconData icon, String label}) _statusDetails(String status) {
  return switch (status) {
    'validee' => (
      color: const Color(0xFF059669),
      icon: Icons.check_circle_outline,
      label: 'Inscription validée',
    ),
    'refusee' => (
      color: EdcColors.danger,
      icon: Icons.cancel_outlined,
      label: 'Inscription refusée',
    ),
    'en_attente' => (
      color: const Color(0xFFD97706),
      icon: Icons.hourglass_empty,
      label: 'En attente de validation',
    ),
    _ => (
      color: EdcColors.textMuted,
      icon: Icons.help_outline,
      label: 'Statut inconnu',
    ),
  };
}

String _formatPrice(int price) {
  return price.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
}
