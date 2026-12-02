import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/payment_models.dart';
import '../services/payment_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';

class PaymentScreen extends StatefulWidget {
  const PaymentScreen({
    super.key,
    required this.targetType,
    required this.targetId,
    required this.targetTitle,
    required this.summary,
    required this.api,
  });

  final String targetType; // 'formation' or 'service'
  final int targetId;
  final String targetTitle;
  final PaymentSummary summary;
  final PaymentApi api;

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  final _amountController = TextEditingController();
  final _noteController = TextEditingController();
  final _picker = ImagePicker();

  PaymentConfig _config = const PaymentConfig();
  bool _isLoadingConfig = true;
  bool _payFull = true;
  bool _isSubmitting = false;
  XFile? _proofFile;
  Uint8List? _proofBytes;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    final remaining = widget.summary.remainingAmount;
    if (remaining != null && remaining > 0) {
      _amountController.text = remaining.toString();
    } else {
      _payFull = false;
    }
    _loadConfig();
  }

  @override
  void dispose() {
    _amountController.dispose();
    _noteController.dispose();
    super.dispose();
  }

  Future<void> _loadConfig() async {
    try {
      final config = await widget.api.fetchPaymentConfig();
      if (!mounted) return;
      setState(() {
        _config = config;
        _isLoadingConfig = false;
      });
    } on PaymentApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isLoadingConfig = false;
      });
    }
  }

  int get _enteredNetAmount {
    if (_payFull && widget.summary.remainingAmount != null) {
      return widget.summary.remainingAmount!;
    }
    return int.tryParse(_amountController.text.replaceAll(' ', '')) ?? 0;
  }

  int? get _effectiveMinPayment {
    final min = widget.summary.minPaymentAmount;
    if (min == null || min <= 0) return null;
    final remaining = widget.summary.remainingAmount;
    if (remaining != null && remaining < min) return remaining;
    return min;
  }

  String? get _amountValidationError {
    final net = _enteredNetAmount;
    final remaining = widget.summary.remainingAmount;
    if (remaining != null && net > remaining) {
      return 'Le montant ne peut pas dépasser le reste à payer (${_formatMoney(remaining)} FCFA).';
    }
    final minAllowed = _effectiveMinPayment;
    if (!_payFull && minAllowed != null && net > 0 && net < minAllowed) {
      return 'Le montant minimum à payer est de ${_formatMoney(minAllowed)} FCFA.';
    }
    return null;
  }

  bool get _isAmountValid {
    final net = _enteredNetAmount;
    if (net < 5) return false;
    return _amountValidationError == null;
  }

  Future<void> _openPaymentApp() async {
    final net = _enteredNetAmount;
    if (net < 5) {
      setState(() => _errorMessage = 'Saisissez un montant valide.');
      return;
    }

    final minAllowed = _effectiveMinPayment;
    if (!_payFull && minAllowed != null && net < minAllowed) {
      setState(
        () => _errorMessage =
            'Le montant minimum à payer est de ${_formatMoney(minAllowed)} FCFA.',
      );
      return;
    }

    final remaining = widget.summary.remainingAmount;
    if (remaining != null && net > remaining) {
      setState(
        () => _errorMessage =
            'Le montant dépasse le reste à payer (${_formatMoney(remaining)} FCFA).',
      );
      return;
    }

    final amounts = _config.calculateAmounts(net);
    final uri = _config.buildPaymentUri(amounts.totalAmount);
    if (uri == null) {
      setState(
        () => _errorMessage =
            'Le lien de paiement n’est pas encore configuré par l’administration.',
      );
      return;
    }

    setState(() => _errorMessage = null);
    final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Impossible d’ouvrir ${_config.providerName}.'),
        ),
      );
    }
  }

  Future<void> _pickProof() async {
    final picked = await _picker.pickImage(
      source: ImageSource.gallery,
      maxWidth: 1280,
      maxHeight: 1280,
      imageQuality: 70,
    );
    if (picked == null || !mounted) return;
    final bytes = await picked.readAsBytes();
    if (!mounted) return;
    setState(() {
      _proofFile = picked;
      _proofBytes = bytes;
      _errorMessage = null;
    });
  }

  Future<void> _submitProof() async {
    final net = _enteredNetAmount;
    if (net < 5) {
      setState(() => _errorMessage = 'Saisissez un montant valide.');
      return;
    }

    final minAllowed = _effectiveMinPayment;
    if (!_payFull && minAllowed != null && net < minAllowed) {
      setState(
        () => _errorMessage =
            'Le montant minimum à payer est de ${_formatMoney(minAllowed)} FCFA.',
      );
      return;
    }

    final remaining = widget.summary.remainingAmount;
    if (remaining != null && net > remaining) {
      setState(
        () => _errorMessage =
            'Le montant dépasse le reste à payer (${_formatMoney(remaining)} FCFA).',
      );
      return;
    }

    if (_proofFile == null) {
      setState(
        () => _errorMessage =
            'Veuillez importer la capture d’écran de preuve de paiement.',
      );
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      await widget.api.submitPaymentProof(
        targetType: widget.targetType,
        targetId: widget.targetId,
        amount: net,
        proofFilePath: _proofFile!.path,
        clientNote: _noteController.text,
      );
      if (!mounted) return;
      Navigator.of(context).pop(true);
    } on PaymentApiException catch (error) {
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
    final amounts = _config.calculateAmounts(_enteredNetAmount);
    final remaining = widget.summary.remainingAmount;
    final minAllowed = _effectiveMinPayment;

    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Paiement')),
      body: _isLoadingConfig
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.all(18),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          widget.targetTitle,
                          style: const TextStyle(
                            color: EdcColors.deepBlue,
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 12),
                        if (widget.summary.totalPrice case final total?)
                          _SummaryRow(
                            label: 'Montant total',
                            value: '${_formatMoney(total)} FCFA',
                          ),
                        _SummaryRow(
                          label: 'Déjà payé (validé)',
                          value: '${_formatMoney(widget.summary.paidAmount)} FCFA',
                          valueColor: EdcColors.success,
                        ),
                        if (remaining != null)
                          _SummaryRow(
                            label: 'Reste à payer',
                            value: '${_formatMoney(remaining)} FCFA',
                            valueColor: EdcColors.primaryBlue,
                            bold: true,
                          ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        const Text(
                          'Montant à verser',
                          style: TextStyle(
                            color: EdcColors.deepBlue,
                            fontWeight: FontWeight.w800,
                            fontSize: 15,
                          ),
                        ),
                        const SizedBox(height: 10),
                        if (remaining != null)
                          Row(
                            children: [
                              Expanded(
                                child: ChoiceChip(
                                  label: const Center(
                                    child: Text('Totalité'),
                                  ),
                                  selected: _payFull,
                                  selectedColor: EdcColors.primaryBlue,
                                  labelStyle: TextStyle(
                                    color: _payFull
                                        ? Colors.white
                                        : EdcColors.deepBlue,
                                    fontWeight: FontWeight.w700,
                                  ),
                                  showCheckmark: false,
                                  onSelected: (_) {
                                    setState(() {
                                      _payFull = true;
                                      _amountController.text =
                                          remaining.toString();
                                      _errorMessage = null;
                                    });
                                  },
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: ChoiceChip(
                                  label: const Center(
                                    child: Text('Payer une partie'),
                                  ),
                                  selected: !_payFull,
                                  selectedColor: EdcColors.primaryBlue,
                                  labelStyle: TextStyle(
                                    color: !_payFull
                                        ? Colors.white
                                        : EdcColors.deepBlue,
                                    fontWeight: FontWeight.w700,
                                  ),
                                  showCheckmark: false,
                                  onSelected: (_) {
                                    setState(() {
                                      _payFull = false;
                                      if (minAllowed != null) {
                                        _amountController.text =
                                            minAllowed.toString();
                                      }
                                      _errorMessage = null;
                                    });
                                  },
                                ),
                              ),
                            ],
                          ),
                        if (!_payFull) ...[
                          const SizedBox(height: 12),
                          TextField(
                            key: const Key('payment-amount-field'),
                            controller: _amountController,
                            keyboardType: TextInputType.number,
                            onChanged: (_) => setState(() {}),
                            decoration: InputDecoration(
                              labelText: 'Montant à créditer (FCFA)',
                              suffixText: 'FCFA',
                              errorText: _amountValidationError,
                              errorMaxLines: 2,
                            ),
                          ),
                          if (minAllowed != null || remaining != null) ...[
                            const SizedBox(height: 6),
                            Text(
                              [
                                if (minAllowed != null)
                                  'Min : ${_formatMoney(minAllowed)} FCFA',
                                if (remaining != null)
                                  'Max : ${_formatMoney(remaining)} FCFA',
                              ].join(' · '),
                              style: const TextStyle(
                                color: EdcColors.textMuted,
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ],
                        const Divider(height: 26),
                        _SummaryRow(
                          label: 'Montant EDC',
                          value: '${_formatMoney(amounts.netAmount)} FCFA',
                        ),
                        if (_config.feePercent > 0)
                          _SummaryRow(
                            label:
                                'Frais ${_config.providerName} (${_config.feePercent}%)',
                            value: '+ ${_formatMoney(amounts.feeAmount)} FCFA',
                          ),
                        _SummaryRow(
                          label: 'Total à payer (${_config.providerName})',
                          value: '${_formatMoney(amounts.totalAmount)} FCFA',
                          valueColor: EdcColors.primaryBlue,
                          bold: true,
                        ),
                        if (_config.instructions case final info?) ...[
                          const SizedBox(height: 10),
                          Text(
                            info,
                            style: const TextStyle(
                              color: EdcColors.textMuted,
                              fontSize: 12.5,
                            ),
                          ),
                        ],
                        const SizedBox(height: 14),
                        FilledButton.icon(
                          key: const Key('open-payment-link-button'),
                          onPressed: (_config.isConfigured && _isAmountValid)
                              ? _openPaymentApp
                              : null,
                          style: FilledButton.styleFrom(
                            backgroundColor: EdcColors.accentYellow,
                            foregroundColor: EdcColors.deepBlue,
                            minimumSize: const Size.fromHeight(48),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          icon: const Icon(Icons.open_in_new),
                          label: Text(
                            _config.isConfigured
                                ? 'Payer ${_formatMoney(amounts.totalAmount)} FCFA sur ${_config.providerName}'
                                : 'Lien de paiement non configuré',
                            style: const TextStyle(fontWeight: FontWeight.w800),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        const Text(
                          'Preuve de paiement (capture d’écran)',
                          style: TextStyle(
                            color: EdcColors.deepBlue,
                            fontWeight: FontWeight.w800,
                            fontSize: 15,
                          ),
                        ),
                        const SizedBox(height: 8),
                        const Text(
                          'Après avoir validé votre paiement, importez la capture d’écran du reçu pour vérification par l’administration.',
                          style: TextStyle(
                            color: EdcColors.textMuted,
                            fontSize: 13,
                          ),
                        ),
                        const SizedBox(height: 12),
                        if (_proofBytes case final bytes?) ...[
                          ClipRRect(
                            borderRadius: BorderRadius.circular(14),
                            child: Container(
                              decoration: BoxDecoration(
                                border: Border.all(color: EdcColors.border),
                                borderRadius: BorderRadius.circular(14),
                              ),
                              child: Image.memory(
                                bytes,
                                height: 220,
                                width: double.infinity,
                                fit: BoxFit.contain,
                              ),
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Image compressée (${(bytes.lengthInBytes / 1024).round()} Ko)',
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              color: EdcColors.textMuted,
                              fontSize: 12,
                            ),
                          ),
                          const SizedBox(height: 10),
                        ],
                        OutlinedButton.icon(
                          key: const Key('pick-proof-button'),
                          onPressed: _isSubmitting ? null : _pickProof,
                          icon: const Icon(Icons.photo_library_outlined),
                          label: Text(
                            _proofFile == null
                                ? 'Choisir la capture d’écran'
                                : 'Changer la capture d’écran',
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: _noteController,
                          decoration: const InputDecoration(
                            labelText: 'Référence ou note (facultatif)',
                          ),
                        ),
                        if (_errorMessage != null) ...[
                          const SizedBox(height: 12),
                          Text(
                            _errorMessage!,
                            style: const TextStyle(color: EdcColors.danger),
                          ),
                        ],
                        const SizedBox(height: 16),
                        ElevatedButton(
                          key: const Key('submit-payment-proof-button'),
                          onPressed: (_isSubmitting || !_isAmountValid)
                              ? null
                              : _submitProof,
                          child: _isSubmitting
                              ? const SizedBox(
                                  height: 22,
                                  width: 22,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Text('Envoyer la preuve de paiement'),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
    );
  }
}

class _SummaryRow extends StatelessWidget {
  const _SummaryRow({
    required this.label,
    required this.value,
    this.valueColor,
    this.bold = false,
  });

  final String label;
  final String value;
  final Color? valueColor;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: TextStyle(
              color: bold ? EdcColors.textPrimary : EdcColors.textMuted,
              fontWeight: bold ? FontWeight.w700 : FontWeight.w500,
            ),
          ),
          Text(
            value,
            style: TextStyle(
              color: valueColor ?? EdcColors.textPrimary,
              fontWeight: bold ? FontWeight.w800 : FontWeight.w700,
              fontSize: bold ? 15.5 : 14,
            ),
          ),
        ],
      ),
    );
  }
}

String _formatMoney(int value) {
  return value.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
}
