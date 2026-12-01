import 'package:flutter/material.dart';

import '../models/catalog_item.dart';
import '../services/service_requests_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';

class ServiceRequestFormScreen extends StatefulWidget {
  const ServiceRequestFormScreen({
    super.key,
    required this.service,
    required this.api,
  });

  final ServiceListing service;
  final ServiceRequestsApi api;

  @override
  State<ServiceRequestFormScreen> createState() =>
      _ServiceRequestFormScreenState();
}

class _ServiceRequestFormScreenState extends State<ServiceRequestFormScreen> {
  final _formKey = GlobalKey<FormState>();
  final _descriptionController = TextEditingController();

  String? _errorMessage;
  bool _isSubmitting = false;

  @override
  void dispose() {
    _descriptionController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      await widget.api.submit(
        serviceId: widget.service.id,
        description: _descriptionController.text,
      );
      if (!mounted) return;
      Navigator.of(context).pop(true);
    } on ServiceRequestApiException catch (error) {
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
    return Scaffold(
      appBar: AppBar(title: const Text('Nouvelle demande')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            Text(
              widget.service.title,
              style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                color: EdcColors.deepBlue,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 8),
            const Text(
              'Décrivez votre besoin. L’équipe EDC pourra ensuite vous recontacter.',
              style: TextStyle(color: EdcColors.textMuted),
            ),
            const SizedBox(height: 24),
            Form(
              key: _formKey,
              child: TextFormField(
                key: const Key('service-request-description-field'),
                controller: _descriptionController,
                minLines: 5,
                maxLines: 8,
                maxLength: 5000,
                textCapitalization: TextCapitalization.sentences,
                decoration: const InputDecoration(
                  alignLabelWithHint: true,
                  labelText: 'Votre besoin',
                  hintText: 'Expliquez ce que vous souhaitez réaliser...',
                  prefixIcon: Icon(Icons.edit_note),
                ),
                validator: (value) {
                  if (value == null || value.trim().isEmpty) {
                    return 'Décrivez votre besoin.';
                  }
                  if (value.trim().length < 10) {
                    return 'La description doit contenir au moins 10 caractères.';
                  }
                  return null;
                },
              ),
            ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: const Color(0xFFEF4444).withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  _errorMessage!,
                  style: const TextStyle(color: Color(0xFFFF9B9B)),
                ),
              ),
            ],
            const SizedBox(height: 20),
            ElevatedButton(
              key: const Key('submit-service-request-button'),
              onPressed: _isSubmitting ? null : _submit,
              child: _isSubmitting
                  ? const SizedBox(
                      height: 22,
                      width: 22,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Text('Envoyer la demande'),
            ),
            const SizedBox(height: 12),
            Text(
              'Votre demande sera enregistrée en attente de traitement. Le paiement n’est pas inclus dans cette étape.',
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
