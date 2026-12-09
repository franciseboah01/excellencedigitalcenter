import 'package:flutter/material.dart';

import '../models/authenticated_user.dart';
import '../models/catalog_item.dart';
import '../models/formation_enrollment.dart';
import '../models/payment_models.dart';
import '../services/catalog_api.dart';
import '../services/course_content_api.dart';
import '../services/formation_enrollments_api.dart';
import '../services/payment_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_loading_widget.dart';
import 'catalog_screen.dart';
import 'course_content_screen.dart';
import 'formation_details_screen.dart';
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
  List<FormationListing> _catalogFormations = [];
  String? _errorMessage;
  bool _isLoading = true;
  bool _showPaidTab = true;
  bool _userSelectedTab = false;
  final Set<int> _cancellingIds = <int>{};

  @override
  void initState() {
    super.initState();
    _loadEnrollments();
  }

  bool _isPaid(FormationEnrollment enrollment) {
    return enrollment.accessGranted ||
        (enrollment.paymentSummary?.paidAmount ?? 0) > 0;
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
      List<FormationListing> catalog = _catalogFormations;
      try {
        catalog = await widget.catalogApi.fetchFormations();
      } catch (_) {
        // Keep enrollment view functional even if catalog fetch fails.
      }
      if (!mounted) return;
      final hasPaid = enrollments.any(_isPaid);
      final hasUnpaid = enrollments.any((item) => !_isPaid(item));
      setState(() {
        _enrollments = enrollments;
        _catalogFormations = catalog;
        if (!_userSelectedTab) {
          _showPaidTab = hasPaid || !hasUnpaid;
        }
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
          : _buildContent(),
    );
  }

  Widget _buildContent() {
    final paidEnrollments = _enrollments.where(_isPaid).toList();
    final unpaidEnrollments = _enrollments
        .where((item) => !_isPaid(item))
        .toList();
    final activeEnrollments = _showPaidTab
        ? paidEnrollments
        : unpaidEnrollments;
    final enrolledIds = _enrollments.map((item) => item.formation.id).toSet();
    final unenrolledFormations = _catalogFormations
        .where((formation) => !enrolledIds.contains(formation.id))
        .toList();

    return RefreshIndicator(
      onRefresh: _loadEnrollments,
      child: ListView(
        padding: const EdgeInsets.all(18),
        children: [
          _buildFilterRow(
            paidCount: paidEnrollments.length,
            unpaidCount: unpaidEnrollments.length,
          ),
          const SizedBox(height: 16),
          if (_enrollments.isEmpty)
            _buildEmptyStateCard()
          else if (activeEnrollments.isEmpty)
            _buildTabEmptyCard()
          else
            ...activeEnrollments.map((enrollment) {
              final summary = enrollment.paymentSummary;
              final canPay =
                  enrollment.status == 'validee' &&
                  summary != null &&
                  !summary.isFullyPaid &&
                  (summary.remainingAmount ?? 0) > 0;
              final canCancel = !_isPaid(enrollment) && enrollment.canCancel;
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _EnrollmentCard(
                  enrollment: enrollment,
                  onOpenCourse: enrollment.accessGranted
                      ? () => _openCourse(enrollment)
                      : null,
                  onPay: canPay ? () => _openPayment(enrollment, summary) : null,
                  onCancel: canCancel
                      ? () => _confirmAndCancelEnrollment(enrollment)
                      : null,
                  isCancelling: _cancellingIds.contains(enrollment.id),
                ),
              );
            }),
          if (unenrolledFormations.isNotEmpty) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Autres formations disponibles',
                    style: TextStyle(
                      color: EdcColors.textPrimary,
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    '${unenrolledFormations.length}',
                    style: const TextStyle(
                      color: EdcColors.primaryBlue,
                      fontWeight: FontWeight.w800,
                      fontSize: 12.5,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            ...unenrolledFormations.map(
              (formation) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: _UnenrolledFormationCard(
                  formation: formation,
                  onTap: () => _openFormationDetails(formation),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildFilterRow({required int paidCount, required int unpaidCount}) {
    return Row(
      children: [
        Expanded(
          child: FilledButton.icon(
            key: const Key('my-formations-paid-tab'),
            onPressed: () {
              setState(() {
                _showPaidTab = true;
                _userSelectedTab = true;
              });
            },
            style: FilledButton.styleFrom(
              backgroundColor: _showPaidTab
                  ? EdcColors.primaryBlue
                  : Colors.white,
              foregroundColor: _showPaidTab
                  ? Colors.white
                  : EdcColors.textPrimary,
              side: BorderSide(
                color: _showPaidTab ? EdcColors.primaryBlue : EdcColors.border,
              ),
              minimumSize: const Size(0, 46),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            icon: const Icon(Icons.play_lesson_rounded, size: 17),
            label: Text(
              'Payées ($paidCount)',
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
            ),
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: FilledButton.icon(
            key: const Key('my-formations-unpaid-tab'),
            onPressed: () {
              setState(() {
                _showPaidTab = false;
                _userSelectedTab = true;
              });
            },
            style: FilledButton.styleFrom(
              backgroundColor: !_showPaidTab
                  ? EdcColors.accentYellow
                  : (unpaidCount > 0 ? EdcColors.danger : Colors.white),
              foregroundColor: !_showPaidTab
                  ? EdcColors.deepBlue
                  : (unpaidCount > 0 ? Colors.white : EdcColors.textPrimary),
              side: BorderSide(
                color: !_showPaidTab
                    ? EdcColors.accentYellow
                    : (unpaidCount > 0 ? EdcColors.danger : EdcColors.border),
              ),
              minimumSize: const Size(0, 46),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            icon: const Icon(Icons.payments_outlined, size: 17),
            label: Text(
              'Non payées ($unpaidCount)',
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildTabEmptyCard() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            Icon(
              _showPaidTab
                  ? Icons.play_lesson_outlined
                  : Icons.check_circle_outline,
              size: 38,
              color: EdcColors.primaryBlue,
            ),
            const SizedBox(height: 10),
            Text(
              _showPaidTab
                  ? 'Aucune formation payée pour le moment. Effectuez un premier paiement pour accéder aux cours.'
                  : 'Toutes vos formations inscrites ont déjà un paiement enregistré.',
              textAlign: TextAlign.center,
              style: const TextStyle(color: EdcColors.textMuted),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildError() {
    if (isEdcOfflineError(_errorMessage)) {
      return EdcOfflineState(
        onRetry: _loadEnrollments,
        subtitle: _errorMessage!,
        retryButtonKey: const Key('my-formations-retry-button'),
      );
    }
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

  Widget _buildEmptyStateCard() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.school_outlined,
              size: 44,
              color: EdcColors.primaryBlue,
            ),
            const SizedBox(height: 14),
            Text(
              'Vous n’avez pas encore demandé d’inscription.',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 18),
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

  Future<void> _openFormationDetails(FormationListing formation) async {
    final enrolled = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => FormationDetailsScreen(
          formation: formation,
          api: widget.api,
          isAuthenticated: true,
          initialPhone: widget.user.phone,
        ),
      ),
    );
    if (!mounted) return;
    if (enrolled == true) {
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
    final changed = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => PaymentScreen(
          targetType: 'formation',
          targetId: enrollment.id,
          targetTitle: enrollment.formation.title,
          summary: summary,
          api: PaymentApi(),
          initialPhone: widget.user.phone,
        ),
      ),
    );

    if (!mounted || changed != true) return;
    await _loadEnrollments();
  }

  Future<void> _confirmAndCancelEnrollment(
    FormationEnrollment enrollment,
  ) async {
    if (_cancellingIds.contains(enrollment.id)) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Annuler cette inscription ?'),
        content: Text(
          'L’inscription non payée à « ${enrollment.formation.title} » sera retirée de votre liste. '
          'Vous pourrez vous réinscrire à tout moment depuis le catalogue.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Conserver'),
          ),
          FilledButton(
            key: const Key('confirm-cancel-enrollment-button'),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: FilledButton.styleFrom(
              backgroundColor: EdcColors.danger,
              foregroundColor: Colors.white,
            ),
            child: const Text('Oui, annuler'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    setState(() => _cancellingIds.add(enrollment.id));
    try {
      await widget.api.cancel(enrollment.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Inscription annulée. La formation reste disponible dans le catalogue.',
          ),
        ),
      );
      await _loadEnrollments();
    } on FormationEnrollmentApiException catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.message)));
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.toString())));
    } finally {
      if (mounted) {
        setState(() => _cancellingIds.remove(enrollment.id));
      }
    }
  }
}

class _UnenrolledFormationCard extends StatelessWidget {
  const _UnenrolledFormationCard({
    required this.formation,
    required this.onTap,
  });

  final FormationListing formation;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      formation.title,
                      style: const TextStyle(
                        color: EdcColors.textPrimary,
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${formation.module.name} · ${formation.duration}',
                      style: const TextStyle(
                        color: EdcColors.textMuted,
                        fontSize: 12.5,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      '${_formatPrice(formation.price)} FCFA',
                      style: const TextStyle(
                        color: EdcColors.primaryBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 8,
                ),
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Text(
                  'S’inscrire',
                  style: TextStyle(
                    color: EdcColors.primaryBlue,
                    fontWeight: FontWeight.w700,
                    fontSize: 12.5,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _EnrollmentCard extends StatelessWidget {
  const _EnrollmentCard({
    required this.enrollment,
    this.onOpenCourse,
    this.onPay,
    this.onCancel,
    this.isCancelling = false,
  });

  final FormationEnrollment enrollment;
  final VoidCallback? onOpenCourse;
  final VoidCallback? onPay;
  final VoidCallback? onCancel;
  final bool isCancelling;

  @override
  Widget build(BuildContext context) {
    final status = _statusDetails(enrollment.status);
    final access = _accessDetails(
      enrollment.accessGranted,
      enrollment.accessReason,
    );
    final summary = enrollment.paymentSummary;
    final action = summary?.resolveActionState();
    final showPayButton = onPay != null && action != null;
    final createdAt = enrollment.createdAt.toLocal();
    final date =
        '${createdAt.day.toString().padLeft(2, '0')}/'
        '${createdAt.month.toString().padLeft(2, '0')}/${createdAt.year}';

    final isSendProof = action?.kind == PaymentActionKind.sendProof;
    final isVerifying = action?.kind == PaymentActionKind.verifying;
    final isRetry = action?.kind == PaymentActionKind.retry;
    final payableNow =
        summary?.latestPendingPayment?.amount ??
        summary?.effectivePayableAmount ??
        summary?.remainingAmount;

    String secondaryButtonLabel() {
      if (action == null) return '';
      if (isSendProof && payableNow != null && payableNow > 0) {
        return 'Envoyer la preuve de paiement (${_formatPrice(payableNow)} F)';
      }
      if (action.kind == PaymentActionKind.payBalance &&
          payableNow != null &&
          payableNow > 0) {
        return 'Payer le solde (${_formatPrice(payableNow)} F)';
      }
      if (action.kind == PaymentActionKind.pay &&
          payableNow != null &&
          payableNow > 0) {
        return 'Payer la formation (${_formatPrice(payableNow)} F)';
      }
      return action.label;
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // En-tête : titre + module/durée à gauche, badge d'état compact à droite
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        enrollment.formation.title,
                        style: const TextStyle(
                          color: EdcColors.textPrimary,
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          height: 1.25,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '${enrollment.formation.module.name} · ${enrollment.formation.duration}',
                        style: const TextStyle(
                          color: EdcColors.textMuted,
                          fontSize: 13,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 10),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: enrollment.accessGranted
                        ? const Color(0xFFECFDF5)
                        : status.color.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        enrollment.accessGranted
                            ? Icons.check_circle_rounded
                            : status.icon,
                        size: 14,
                        color: enrollment.accessGranted
                            ? const Color(0xFF047857)
                            : status.color,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        enrollment.accessGranted ? 'Accès actif' : status.label,
                        style: TextStyle(
                          color: enrollment.accessGranted
                              ? const Color(0xFF047857)
                              : status.color,
                          fontWeight: FontWeight.w700,
                          fontSize: 11.5,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            if (!enrollment.accessGranted) ...[
              const SizedBox(height: 10),
              Text(
                access.label,
                style: TextStyle(
                  color: access.color,
                  fontWeight: FontWeight.w600,
                  fontSize: 13,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                'Inscrit le $date',
                style: const TextStyle(
                  color: EdcColors.textMuted,
                  fontSize: 12,
                ),
              ),
              if (enrollment.expiresAt case final expiresAt?) ...[
                const SizedBox(height: 6),
                Builder(
                  builder: (context) {
                    final localExp = expiresAt.toLocal();
                    final expDate =
                        '${localExp.day.toString().padLeft(2, '0')}/'
                        '${localExp.month.toString().padLeft(2, '0')}';
                    final hoursLeft = expiresAt
                        .difference(DateTime.now())
                        .inHours;
                    final countdownLabel = hoursLeft <= 0
                        ? 'expire très bientôt'
                        : hoursLeft < 24
                        ? 'dans ${hoursLeft}h'
                        : 'dans ${(hoursLeft / 24).ceil()} j';
                    return Row(
                      key: Key('enrollment-expiry-${enrollment.id}'),
                      children: [
                        const Icon(
                          Icons.timer_outlined,
                          size: 14,
                          color: Color(0xFFB45309),
                        ),
                        const SizedBox(width: 5),
                        Expanded(
                          child: Text(
                            'Non payée : expire le $expDate ($countdownLabel)',
                            style: const TextStyle(
                              color: Color(0xFFB45309),
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ],
                    );
                  },
                ),
              ],
            ],
            // Bouton principal mis en avant : Accéder aux cours (icône livre, sans icône play)
            if (onOpenCourse != null) ...[
              const SizedBox(height: 14),
              Material(
                color: Colors.transparent,
                borderRadius: BorderRadius.circular(14),
                clipBehavior: Clip.antiAlias,
                child: Ink(
                  decoration: const BoxDecoration(
                    gradient: EdcColors.primaryGradient,
                  ),
                  child: InkWell(
                    key: Key('open-course-${enrollment.formation.id}'),
                    onTap: onOpenCourse,
                    child: const Padding(
                      padding: EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 13,
                      ),
                      child: Row(
                        children: [
                          Icon(
                            Icons.menu_book_rounded,
                            color: Colors.white,
                            size: 20,
                          ),
                          SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              'Accéder aux cours',
                              style: TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.w800,
                                fontSize: 15,
                              ),
                            ),
                          ),
                          Icon(
                            Icons.arrow_forward_rounded,
                            color: Colors.white,
                            size: 19,
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ],
            // Zone paiement secondaire (séparée par un filet fin)
            if (summary != null) ...[
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Divider(height: 1, color: EdcColors.border),
              ),
              if (summary.isFullyPaid)
                Row(
                  children: [
                    const Icon(
                      Icons.verified_rounded,
                      size: 16,
                      color: EdcColors.success,
                    ),
                    const SizedBox(width: 6),
                    Text(
                      'Paiement soldé (${_formatPrice(summary.paidAmount)} FCFA)',
                      style: const TextStyle(
                        color: EdcColors.success,
                        fontWeight: FontWeight.w700,
                        fontSize: 13,
                      ),
                    ),
                  ],
                )
              else
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'Payé : ${_formatPrice(summary.paidAmount)} FCFA',
                      style: const TextStyle(
                        color: EdcColors.success,
                        fontWeight: FontWeight.w700,
                        fontSize: 13,
                      ),
                    ),
                    Text(
                      'Reste : ${_formatPrice(summary.remainingAmount ?? 0)} FCFA',
                      style: const TextStyle(
                        color: EdcColors.primaryBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              if (summary.latestPendingPayment case final pending?) ...[
                const SizedBox(height: 6),
                Text(
                  pending.hasProof
                      ? 'Paiement de ${_formatPrice(pending.amount)} FCFA en cours de vérification.'
                      : 'Paiement de ${_formatPrice(pending.amount)} FCFA initié : envoyez la capture de preuve.',
                  style: const TextStyle(
                    color: Color(0xFFB45309),
                    fontWeight: FontWeight.w600,
                    fontSize: 12.5,
                  ),
                ),
              ],
            ],
            // Bouton paiement secondaire pleine largeur (jamais tronqué)
            if (showPayButton) ...[
              const SizedBox(height: 10),
              if (isSendProof)
                OutlinedButton.icon(
                  key: Key('pay-enrollment-${enrollment.id}'),
                  onPressed: onPay,
                  style: OutlinedButton.styleFrom(
                    backgroundColor: const Color(0xFFFFFBEB),
                    foregroundColor: const Color(0xFF92400E),
                    side: const BorderSide(color: Color(0xFFFCD34D)),
                    minimumSize: const Size.fromHeight(44),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Icon(Icons.upload_file_rounded, size: 18),
                  label: Text(
                    secondaryButtonLabel(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 13,
                    ),
                  ),
                )
              else
                FilledButton.icon(
                  key: Key('pay-enrollment-${enrollment.id}'),
                  onPressed: action.clickable ? onPay : null,
                  style: FilledButton.styleFrom(
                    backgroundColor: isRetry
                        ? const Color(0xFFDC2626)
                        : EdcColors.accentYellow,
                    foregroundColor: isRetry
                        ? Colors.white
                        : EdcColors.deepBlue,
                    disabledBackgroundColor: const Color(0xFFE2E8F0),
                    disabledForegroundColor: EdcColors.textMuted,
                    minimumSize: const Size.fromHeight(44),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: Icon(
                    isVerifying
                        ? Icons.hourglass_top_rounded
                        : isRetry
                        ? Icons.refresh_rounded
                        : Icons.payments_outlined,
                    size: 18,
                  ),
                  label: Text(
                    secondaryButtonLabel(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 13.5,
                    ),
                  ),
                ),
            ],
            if (onCancel != null) ...[
              const SizedBox(height: 8),
              OutlinedButton.icon(
                key: Key('cancel-enrollment-${enrollment.id}'),
                onPressed: isCancelling ? null : onCancel,
                style: OutlinedButton.styleFrom(
                  foregroundColor: EdcColors.danger,
                  side: BorderSide(
                    color: EdcColors.danger.withValues(alpha: 0.45),
                  ),
                  minimumSize: const Size.fromHeight(40),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                icon: isCancelling
                    ? const SizedBox(
                        width: 15,
                        height: 15,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: EdcColors.danger,
                        ),
                      )
                    : const Icon(Icons.close_rounded, size: 17),
                label: const Text(
                  'Annuler l’inscription',
                  style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                ),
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
      label: 'Accès bloqué : premier paiement confirmé requis.',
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
