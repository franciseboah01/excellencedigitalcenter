import 'package:file_picker/file_picker.dart';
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

  String? _attachmentPath;
  String? _attachmentName;
  String? _errorMessage;
  bool _isSubmitting = false;

  @override
  void dispose() {
    _descriptionController.dispose();
    super.dispose();
  }

  Future<void> _pickAttachment() async {
    final files = await FilePicker.pickFiles(
      type: FileType.custom,
      allowedExtensions: const ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
    );
    if (files.isEmpty || !mounted) return;
    final file = files.first;
    if (file.path == null || file.path!.isEmpty) return;

    setState(() {
      _attachmentPath = file.path;
      _attachmentName = file.name;
      _errorMessage = null;
    });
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
        attachmentPath: _attachmentPath,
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
      backgroundColor: EdcColors.background,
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
              'Décrivez votre besoin. Vous pouvez joindre une image ou un fichier PDF si utile.',
              style: TextStyle(color: EdcColors.textMuted),
            ),
            const SizedBox(height: 20),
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
            const SizedBox(height: 12),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text(
                      'Pièce jointe (optionnel)',
                      style: TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w700,
                        fontSize: 14,
                      ),
                    ),
                    const SizedBox(height: 6),
                    const Text(
                      'Formats acceptés : JPG, PNG, WebP ou PDF (max 8 Mo).',
                      style: TextStyle(
                        color: EdcColors.textMuted,
                        fontSize: 12,
                      ),
                    ),
                    const SizedBox(height: 10),
                    if (_attachmentName != null)
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 10,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.attach_file,
                              color: EdcColors.primaryBlue,
                              size: 18,
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                _attachmentName!,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(
                                  color: EdcColors.deepBlue,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                            IconButton(
                              tooltip: 'Retirer la pièce jointe',
                              onPressed: _isSubmitting
                                  ? null
                                  : () => setState(() {
                                      _attachmentPath = null;
                                      _attachmentName = null;
                                    }),
                              icon: const Icon(
                                Icons.close,
                                size: 18,
                                color: EdcColors.danger,
                              ),
                            ),
                          ],
                        ),
                      )
                    else
                      OutlinedButton.icon(
                        key: const Key('service-request-attachment-button'),
                        onPressed: _isSubmitting ? null : _pickAttachment,
                        icon: const Icon(Icons.attach_file),
                        label: const Text('Joindre une image ou un PDF'),
                      ),
                  ],
                ),
              ),
            ),
            if (_errorMessage != null) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: EdcColors.danger.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  _errorMessage!,
                  style: const TextStyle(color: EdcColors.danger),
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
              style: Theme.of(
                context,
              ).textTheme.labelMedium?.copyWith(color: EdcColors.textMuted),
            ),
          ],
        ),
      ),
    );
  }
}
