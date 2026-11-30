import 'package:flutter/material.dart';

import '../models/catalog_item.dart';
import '../services/formation_enrollments_api.dart';
import '../services/token_storage.dart';

class FormationDetailsScreen extends StatefulWidget {
  const FormationDetailsScreen({
    super.key,
    required this.formation,
    required this.api,
    required this.isAuthenticated,
  });

  final FormationListing formation;
  final FormationEnrollmentsApi api;
  final bool isAuthenticated;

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
      await widget.api.enroll(widget.formation.id);
      if (!mounted) return;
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
      appBar: AppBar(title: const Text('Détail de la formation')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            Text(
              formation.title,
              style: Theme.of(context).textTheme.headlineSmall
                  ?.copyWith(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            Text(
              '${formation.module.name} · ${formation.duration}',
              style: TextStyle(color: Colors.blueGrey.shade200),
            ),
            const SizedBox(height: 20),
            Text(
              formation.description,
              style: Theme.of(context).textTheme.bodyLarge,
            ),
            const SizedBox(height: 24),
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
            const SizedBox(height: 28),
            if (_errorMessage != null) ...[
              Text(
                _errorMessage!,
                style: const TextStyle(color: Color(0xFFFF9B9B)),
                textAlign: TextAlign.center,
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
                    ? 'Demander mon inscription'
                    : 'Se connecter pour s’inscrire',
              ),
            ),
            const SizedBox(height: 12),
            Text(
              widget.isAuthenticated
                  ? 'Votre inscription sera soumise à validation par l’administration. Le paiement et l’accès aux ressources ne sont pas inclus dans cette étape.'
                  : 'Connectez-vous depuis le catalogue pour envoyer une demande d’inscription.',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.labelMedium
                  ?.copyWith(color: Colors.blueGrey.shade300),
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
        Icon(icon, color: const Color(0xFF00D4FF)),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: Theme.of(context).textTheme.labelMedium),
              Text(value, style: Theme.of(context).textTheme.titleMedium),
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
