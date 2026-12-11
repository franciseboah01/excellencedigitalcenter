import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';

import '../models/catalog_item.dart';
import '../services/payment_api.dart';
import '../services/service_requests_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_cached_image.dart';
import '../widgets/related_catalog_carousel.dart';
import 'payment_screen.dart';

class ServiceRequestFormScreen extends StatefulWidget {
  const ServiceRequestFormScreen({
    super.key,
    required this.service,
    required this.api,
    this.allServices = const [],
    this.paymentApi,
    this.initialPhone,
  });

  final ServiceListing service;
  final ServiceRequestsApi api;
  final List<ServiceListing> allServices;
  final PaymentApi? paymentApi;
  final String? initialPhone;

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
      final created = await widget.api.submit(
        serviceId: widget.service.id,
        description: _descriptionController.text,
        attachmentPath: _attachmentPath,
      );
      if (!mounted) return;

      final summary = created.paymentSummary;
      final needsImmediatePayment =
          summary != null &&
          !summary.isFullyPaid &&
          (summary.remainingAmount ?? 0) > 0;

      if (needsImmediatePayment) {
        await Navigator.of(context).push<bool>(
          MaterialPageRoute<bool>(
            builder: (_) => PaymentScreen(
              targetType: 'service',
              targetId: created.id,
              targetTitle: widget.service.title,
              summary: summary,
              api: widget.paymentApi ?? PaymentApi(),
              initialPhone: widget.initialPhone,
            ),
          ),
        );
        if (!mounted) return;
      }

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
    final hasFixedPrice = service.price != null && service.price! > 0;

    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Détail & Commande')),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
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
                            cacheWidth: 800,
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
                                service.category.name,
                                style: const TextStyle(
                                  color: EdcColors.primaryBlue,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 12,
                                ),
                              ),
                            ),
                            if (service.hasPromo)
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
                                  '-${service.discountPercent}% PROMO',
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
                          service.title,
                          style: Theme.of(context).textTheme.titleLarge
                              ?.copyWith(
                                color: EdcColors.deepBlue,
                                fontWeight: FontWeight.w800,
                              ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            if (service.hasPromo) ...[
                              Text(
                                '${_formatPrice(service.originalPrice!)} FCFA',
                                style: const TextStyle(
                                  color: EdcColors.textMuted,
                                  decoration: TextDecoration.lineThrough,
                                  fontSize: 12.5,
                                ),
                              ),
                              const SizedBox(width: 8),
                            ],
                            Text(
                              hasFixedPrice
                                  ? '${_formatPrice(service.price!)} FCFA'
                                  : 'Sur devis',
                              style: const TextStyle(
                                color: EdcColors.primaryBlue,
                                fontWeight: FontWeight.w900,
                                fontSize: 17,
                              ),
                            ),
                          ],
                        ),
                        if (service.description.trim().isNotEmpty) ...[
                          const Divider(height: 20),
                          Text(
                            service.description.trim(),
                            key: const Key('service-form-description'),
                            style: const TextStyle(
                              color: EdcColors.textPrimary,
                              fontSize: 14,
                              height: 1.48,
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
              key: const Key('service-steps-card'),
              child: Padding(
                padding: const EdgeInsets.all(15),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Comment ça se passe ?',
                      style: TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 14.5,
                      ),
                    ),
                    const SizedBox(height: 10),
                    const _ServiceStepRow(
                      step: '1',
                      text:
                          'Décrivez votre besoin ci-dessous (avec exemple si utile).',
                    ),
                    const SizedBox(height: 7),
                    _ServiceStepRow(
                      step: '2',
                      text: hasFixedPrice
                          ? 'Passez directement au paiement sécurisé juste après.'
                          : 'L’équipe EDC valide votre devis avant tout paiement.',
                    ),
                    const SizedBox(height: 7),
                    const _ServiceStepRow(
                      step: '3',
                      text:
                          'Suivez l’avancement en temps réel et échangez sur le Chat EDC.',
                    ),
                  ],
                ),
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
            const SizedBox(height: 18),
            ElevatedButton.icon(
              key: const Key('submit-service-request-button'),
              onPressed: _isSubmitting ? null : _submit,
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
                      hasFixedPrice
                          ? Icons.lock_outline_rounded
                          : Icons.send_rounded,
                      size: 19,
                    ),
              label: Text(
                hasFixedPrice
                    ? 'Commander & passer au paiement'
                    : 'Envoyer la demande',
              ),
            ),
            const SizedBox(height: 10),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const Icon(
                  Icons.verified_user_outlined,
                  size: 15,
                  color: EdcColors.success,
                ),
                const SizedBox(width: 6),
                Flexible(
                  child: Text(
                    hasFixedPrice
                        ? 'Paiement sécurisé (Mobile Money / Carte) + reçu PDF officiel.'
                        : 'Votre demande est enregistrée sans engagement : EDC fixe le devis avant paiement.',
                    textAlign: TextAlign.center,
                    style: Theme.of(
                      context,
                    ).textTheme.labelMedium?.copyWith(color: EdcColors.textMuted),
                  ),
                ),
              ],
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
                        paymentApi: widget.paymentApi,
                        initialPhone: widget.initialPhone,
                      ),
                    ),
                  );
                },
              ),
          ],
        ),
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

class _ServiceStepRow extends StatelessWidget {
  const _ServiceStepRow({required this.step, required this.text});

  final String step;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: 22,
          height: 22,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: EdcColors.primaryBlue.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(999),
          ),
          child: Text(
            step,
            style: const TextStyle(
              color: EdcColors.primaryBlue,
              fontWeight: FontWeight.w900,
              fontSize: 12,
            ),
          ),
        ),
        const SizedBox(width: 9),
        Expanded(
          child: Text(
            text,
            style: const TextStyle(
              color: EdcColors.textPrimary,
              fontSize: 13,
              height: 1.38,
            ),
          ),
        ),
      ],
    );
  }
}
