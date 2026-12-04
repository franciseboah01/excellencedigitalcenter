import 'package:flutter/material.dart';

import '../models/catalog_item.dart';
import '../services/formation_enrollments_api.dart';
import '../services/payment_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_cached_image.dart';
import 'payment_screen.dart';

class FormationDetailsScreen extends StatefulWidget {
  const FormationDetailsScreen({
    super.key,
    required this.formation,
    required this.api,
    required this.isAuthenticated,
    this.initialPhone,
    this.paymentApi,
  });

  final FormationListing formation;
  final FormationEnrollmentsApi api;
  final bool isAuthenticated;
  final String? initialPhone;
  final PaymentApi? paymentApi;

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

    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Détail de la formation')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(18),
          children: [
            if (formation.imageUrl != null && formation.imageUrl!.isNotEmpty) ...[
              ClipRRect(
                borderRadius: BorderRadius.circular(20),
                child: AspectRatio(
                  aspectRatio: 16 / 9,
                  child: EdcCachedImage(
                    url: formation.imageUrl!,
                    fit: BoxFit.cover,
                    alignment: Alignment.center,
                    cacheWidth: 960,
                    placeholder: Container(color: const Color(0xFFEFF4FF)),
                    errorBuilder: (_) => const SizedBox.shrink(),
                  ),
                ),
              ),
              const SizedBox(height: 14),
            ],
            Container(
              padding: const EdgeInsets.all(22),
              decoration: BoxDecoration(
                gradient: EdcColors.primaryGradient,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 5,
                    ),
                    decoration: BoxDecoration(
                      color: EdcColors.accentYellow,
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      formation.module.name,
                      style: const TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 12.5,
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    formation.title,
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 22,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Row(
                    children: [
                      if (formation.hasPromo) ...[
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 3,
                          ),
                          margin: const EdgeInsets.only(right: 8),
                          decoration: BoxDecoration(
                            color: EdcColors.accentYellow,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            '-${formation.discountPercent}%',
                            style: const TextStyle(
                              color: EdcColors.deepBlue,
                              fontWeight: FontWeight.w900,
                              fontSize: 12,
                            ),
                          ),
                        ),
                        Text(
                          '${_formatPrice(formation.originalPrice!)} FCFA',
                          style: TextStyle(
                            color: Colors.white.withValues(alpha: 0.7),
                            decoration: TextDecoration.lineThrough,
                            decorationColor: Colors.white,
                            fontSize: 13,
                          ),
                        ),
                        const SizedBox(width: 8),
                      ],
                      Expanded(
                        child: Text(
                          'Durée : ${formation.duration} · ${_formatPrice(formation.price)} FCFA',
                          style: TextStyle(
                            color: Colors.white.withValues(alpha: 0.95),
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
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
              widget.isAuthenticated
                  ? 'Votre inscription est validée automatiquement : vous passez directement au paiement pour débloquer l’accès aux cours.'
                  : 'Connectez-vous pour vous inscrire à cette formation.',
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: EdcColors.textMuted,
                fontSize: 12.5,
              ),
            ),
          ],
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
