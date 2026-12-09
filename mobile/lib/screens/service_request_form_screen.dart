import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';

import '../models/catalog_item.dart';
import '../services/service_requests_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_cached_image.dart';
import '../widgets/related_catalog_carousel.dart';

class ServiceRequestFormScreen extends StatefulWidget {
  const ServiceRequestFormScreen({
    super.key,
    required this.service,
    required this.api,
    this.allServices = const [],
  });

  final ServiceListing service;
  final ServiceRequestsApi api;
  final List<ServiceListing> allServices;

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

  String _formatPrice(int value) {
    final text = value.toString();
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

  @override
  Widget build(BuildContext context) {
    final service = widget.service;
    final imageUrl = service.imageUrl;
    final hasImage = imageUrl != null && imageUrl.isNotEmpty;

    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Nouvelle demande')),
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
                    height: 155,
                    child: hasImage
                        ? EdcCachedImage(
                            url: imageUrl,
                            fit: BoxFit.cover,
                            alignment: Alignment.center,
                            cacheWidth: 800,
                            placeholder: Container(
                              color: const Color(0xFFEFF4FF),
                            ),
                            errorBuilder: (_) => _buildFallbackHeader(),
                          )
                        : _buildFallbackHeader(),
                  ),
                  Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Text(
                                service.title,
                                style: Theme.of(context).textTheme.titleLarge
                                    ?.copyWith(
                                      color: EdcColors.deepBlue,
                                      fontWeight: FontWeight.w800,
                                    ),
                              ),
                            ),
                            if (service.hasPromo)
                              Container(
                                margin: const EdgeInsets.only(left: 8),
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 3,
                                ),
                                decoration: BoxDecoration(
                                  color: EdcColors.accentYellow,
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  '-${service.discountPercent}% PROMO',
                                  style: const TextStyle(
                                    color: EdcColors.deepBlue,
                                    fontWeight: FontWeight.w900,
                                    fontSize: 10.5,
                                  ),
                                ),
                              ),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            Text(
                              service.category.name,
                              style: const TextStyle(
                                color: EdcColors.textMuted,
                                fontSize: 13,
                              ),
                            ),
                            const Spacer(),
                            if (service.hasPromo) ...[
                              Text(
                                '${_formatPrice(service.originalPrice!)} FCFA',
                                style: const TextStyle(
                                  color: EdcColors.textMuted,
                                  decoration: TextDecoration.lineThrough,
                                  fontSize: 12,
                                ),
                              ),
                              const SizedBox(width: 6),
                            ],
                            Text(
                              service.price == null
                                  ? 'Sur devis'
                                  : '${_formatPrice(service.price!)} FCFA',
                              style: const TextStyle(
                                color: EdcColors.primaryBlue,
                                fontWeight: FontWeight.w900,
                                fontSize: 14.5,
                              ),
                            ),
                          ],
                        ),
                        if (service.description.trim().isNotEmpty) ...[
                          const Divider(height: 18),
                          Text(
                            service.description.trim(),
                            key: const Key('service-form-description'),
                            style: const TextStyle(
                              color: EdcColors.textPrimary,
                              fontSize: 13.5,
                              height: 1.45,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),
            const Text(
              'Décrivez votre besoin',
              style: TextStyle(
                color: EdcColors.deepBlue,
                fontWeight: FontWeight.w800,
                fontSize: 15,
              ),
            ),
            const SizedBox(height: 6),
            const Text(
              'Précisez votre projet, vos objectifs ou le délai souhaité. Vous pouvez aussi joindre un exemple (image ou PDF).',
              style: TextStyle(
                color: EdcColors.textMuted,
                fontSize: 13,
                height: 1.4,
              ),
            ),
            const SizedBox(height: 10),
            Form(
              key: _formKey,
              child: TextFormField(
                key: const Key('service-request-description-field'),
                controller: _descriptionController,
                minLines: 5,
                maxLines: 8,
                maxLength: 5000,
                textCapitalization: TextCapitalization.sentences,
                decoration: InputDecoration(
                  hintText:
                      'Ex. Je souhaite créer une application ou un support professionnel pour mon activité…',
                  hintStyle: const TextStyle(
                    color: EdcColors.textMuted,
                    fontSize: 13.5,
                  ),
                  filled: true,
                  fillColor: Colors.white,
                  contentPadding: const EdgeInsets.all(16),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: const BorderSide(color: EdcColors.border),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: const BorderSide(color: EdcColors.border),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: const BorderSide(
                      color: EdcColors.primaryBlue,
                      width: 1.6,
                    ),
                  ),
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
              service.price != null
                  ? 'Votre demande sera enregistrée et vous pourrez régler ce service juste après dans « Mes demandes ».'
                  : 'Votre demande sera enregistrée en attente de devis. L’administration fixera le tarif avant votre paiement.',
              textAlign: TextAlign.center,
              style: Theme.of(
                context,
              ).textTheme.labelMedium?.copyWith(color: EdcColors.textMuted),
            ),
            if (widget.allServices.isNotEmpty)
              RelatedServicesCarousel(
                currentService: service,
                allServices: widget.allServices,
                onSelect: (selected) {
                  Navigator.of(context).pushReplacement(
                    MaterialPageRoute<bool>(
                      builder: (_) => ServiceRequestFormScreen(
                        service: selected,
                        api: widget.api,
                        allServices: widget.allServices,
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
    final icon = switch (widget.service.icon) {
      'computer' => Icons.computer_rounded,
      'palette' => Icons.palette_rounded,
      'code' => Icons.code_rounded,
      _ => Icons.support_agent_rounded,
    };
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
        child: Icon(icon, color: EdcColors.accentYellow, size: 36),
      ),
    );
  }
}
