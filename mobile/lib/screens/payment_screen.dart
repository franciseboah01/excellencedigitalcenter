import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/payment_models.dart';
import '../services/payment_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';

typedef PaymentUrlLauncher = Future<bool> Function(Uri uri, LaunchMode mode);

class PaymentScreen extends StatefulWidget {
  const PaymentScreen({
    super.key,
    required this.targetType,
    required this.targetId,
    required this.targetTitle,
    required this.summary,
    required this.api,
    this.initialPhone,
    this.urlLauncher,
    this.chariowRetryDelay = const Duration(seconds: 2),
  });

  final String targetType; // 'formation' or 'service'
  final int targetId;
  final String targetTitle;
  final PaymentSummary summary;
  final PaymentApi api;
  final String? initialPhone;
  final PaymentUrlLauncher? urlLauncher;
  final Duration chariowRetryDelay;

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen>
    with WidgetsBindingObserver {
  final _amountController = TextEditingController();
  final _phoneController = TextEditingController();
  final _noteController = TextEditingController();
  final _picker = ImagePicker();

  PaymentConfig _config = const PaymentConfig();
  bool _isLoadingConfig = true;
  bool _payFull = true;
  bool _isInitiating = false;
  bool _isInitiatingChariow = false;
  bool _isCheckingChariowStatus = false;
  bool _isCancellingPending = false;
  bool _awaitingChariowReturn = false;
  int? _pendingChariowPaymentId;
  bool _isSubmitting = false;
  bool _hasChanges = false;
  PendingPaymentInfo? _pendingPayment;
  XFile? _proofFile;
  Uint8List? _proofBytes;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _pendingPayment = widget.summary.latestPendingPayment;
    final initialPhone =
        _pendingPayment?.payerPhone ?? widget.initialPhone ?? '';
    if (initialPhone.trim().isNotEmpty) {
      _phoneController.text = initialPhone.trim();
    }

    final remaining = widget.summary.effectivePayableAmount;
    if (remaining != null && remaining > 0) {
      _amountController.text = remaining.toString();
    } else {
      _payFull = false;
    }
    _loadConfig();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _amountController.dispose();
    _phoneController.dispose();
    _noteController.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed &&
        _awaitingChariowReturn &&
        !_isCheckingChariowStatus) {
      _awaitingChariowReturn = false;
      unawaited(_verifyChariowPaymentOnReturn());
    }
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

  int? get _payableRemaining => widget.summary.effectivePayableAmount;

  int get _enteredNetAmount {
    if (_payFull && _payableRemaining != null) {
      return _payableRemaining!;
    }
    return int.tryParse(_amountController.text.replaceAll(' ', '')) ?? 0;
  }

  int? get _effectiveMinPayment {
    final min = widget.summary.minPaymentAmount;
    if (min == null || min <= 0) return null;
    final remaining = _payableRemaining;
    if (remaining != null && remaining < min) return remaining;
    return min;
  }

  String? get _amountValidationError {
    final net = _enteredNetAmount;
    final remaining = _payableRemaining;
    if (remaining != null && net > remaining) {
      return 'Le montant ne peut pas dépasser le solde restant (${_formatMoney(remaining)} FCFA).';
    }
    final minAllowed = _effectiveMinPayment;
    if (!_payFull && minAllowed != null && net > 0 && net < minAllowed) {
      return 'Le montant minimum à payer est de ${_formatMoney(minAllowed)} FCFA.';
    }
    return null;
  }

  String? get _phoneValidationError {
    final digits = _phoneController.text.replaceAll(RegExp(r'[^0-9+]'), '');
    if (digits.isEmpty) {
      return null;
    }
    if (digits.length < 8) {
      return 'Indiquez un numéro ${_config.providerName} valide (au moins 8 chiffres).';
    }
    return null;
  }

  bool get _isPhoneValid {
    final digits = _phoneController.text.replaceAll(RegExp(r'[^0-9+]'), '');
    return digits.length >= 8;
  }

  bool get _isAmountValid {
    final net = _enteredNetAmount;
    if (net < 5) return false;
    return _amountValidationError == null;
  }

  bool get _hasPendingWithoutProof =>
      _pendingPayment != null && !_pendingPayment!.hasProof;

  Future<void> _launchChariowPayment() async {
    if (_isInitiatingChariow || _isInitiating || _isSubmitting) return;
    if (_amountValidationError != null) {
      setState(() => _errorMessage = _amountValidationError);
      return;
    }

    setState(() {
      _isInitiatingChariow = true;
      _errorMessage = null;
    });

    try {
      final res = await widget.api.initiateChariowPayment(
        targetType: widget.targetType,
        targetId: widget.targetId,
        amount: _enteredNetAmount >= 5 ? _enteredNetAmount : null,
        mode: _payFull ? 'auto' : 'flexible',
      );
      if (!mounted) return;
      setState(() {
        _isInitiatingChariow = false;
        _hasChanges = true;
      });

      if (res.mode == 'flexible' && res.reminderEmail != null) {
        final suggestedAmountLine = _enteredNetAmount > 0
            ? 'Montant à saisir : ${_formatMoney(_enteredNetAmount)} FCFA\n'
            : '';
        final proceed = await showDialog<bool>(
          context: context,
          builder: (dialogContext) => AlertDialog(
            title: const Text('Paiement en ligne sécurisé'),
            content: Text(
              'Vous allez être redirigé vers la page de paiement sécurisée.\n\n'
              '$suggestedAmountLine'
              'Utilisez impérativement votre adresse e-mail EDC '
              '(${res.reminderEmail}) afin que votre paiement soit validé automatiquement.',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(dialogContext).pop(false),
                child: const Text('Annuler'),
              ),
              FilledButton(
                onPressed: () => Navigator.of(dialogContext).pop(true),
                child: const Text('Continuer vers le paiement'),
              ),
            ],
          ),
        );
        if (proceed != true || !mounted) return;
      }

      final uri = Uri.tryParse(res.checkoutUrl);
      if (uri != null) {
        _pendingChariowPaymentId = res.paymentId;
        _awaitingChariowReturn = true;
        final launched = await _openChariowInAppTab(uri);
        if (!launched && mounted) {
          _awaitingChariowReturn = false;
          setState(() {
            _errorMessage =
                'Impossible d’ouvrir la page de paiement en ligne sur cet appareil.';
          });
        }
      }
    } on PaymentApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _isInitiatingChariow = false;
        _errorMessage = error.message;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _isInitiatingChariow = false;
        _errorMessage = error.toString();
      });
    }
  }

  Future<bool> _openChariowInAppTab(Uri uri) async {
    final customLauncher = widget.urlLauncher;
    if (customLauncher != null) {
      final openedInApp = await customLauncher(
        uri,
        LaunchMode.inAppBrowserView,
      );
      if (openedInApp) return true;
      return customLauncher(uri, LaunchMode.externalApplication);
    }

    try {
      final openedInApp = await launchUrl(
        uri,
        mode: LaunchMode.inAppBrowserView,
        browserConfiguration: const BrowserConfiguration(showTitle: true),
      );
      if (openedInApp) return true;
    } on PlatformException {
      // Bascule sur le navigateur externe si Chrome Custom Tabs n'est pas disponible.
    }

    return launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  Future<void> _verifyChariowPaymentOnReturn() async {
    final paymentId = _pendingChariowPaymentId;
    if (paymentId == null || !mounted) return;

    setState(() {
      _isCheckingChariowStatus = true;
    });

    try {
      for (var attempt = 0; attempt < 2; attempt++) {
        if (!mounted) return;
        final records = await widget.api.fetchMyPayments();
        final isPaid = records.any(
          (item) => item.id == paymentId && item.status == 'paye',
        );
        if (isPaid) {
          if (!mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text(
                'Paiement en ligne confirmé ! Vos accès sont mis à jour.',
              ),
            ),
          );
          Navigator.of(context).pop(true);
          return;
        }
        if (attempt == 0 && widget.chariowRetryDelay > Duration.zero) {
          await Future<void>.delayed(widget.chariowRetryDelay);
        }
      }
    } catch (_) {
      // L'utilisateur peut continuer sur l'écran ou réessayer si le réseau est lent.
    } finally {
      if (mounted) {
        setState(() {
          _isCheckingChariowStatus = false;
        });
      }
    }
  }

  Future<void> _confirmAndLaunchPayment() async {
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

    final remaining = _payableRemaining;
    if (remaining != null && net > remaining) {
      setState(
        () => _errorMessage =
            'Le montant dépasse le solde restant (${_formatMoney(remaining)} FCFA).',
      );
      return;
    }

    if (!_isPhoneValid) {
      setState(
        () => _errorMessage =
            'Renseignez le numéro de téléphone ${_config.providerName} avant de continuer.',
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

    final phone = _phoneController.text.trim();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Row(
          children: [
            const Icon(Icons.verified_user_outlined, color: EdcColors.primaryBlue),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                'Confirmer le paiement ${_config.providerName}',
                style: const TextStyle(
                  color: EdcColors.deepBlue,
                  fontSize: 17,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ],
        ),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5FF),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: EdcColors.border),
                ),
                child: Column(
                  children: [
                    _SummaryRow(label: 'Objet', value: widget.targetTitle),
                    _SummaryRow(
                      label: 'N° ${_config.providerName}',
                      value: phone,
                    ),
                    _SummaryRow(
                      label: 'Montant EDC',
                      value: '${_formatMoney(amounts.netAmount)} FCFA',
                    ),
                    if (_config.feePercent > 0)
                      _SummaryRow(
                        label: 'Frais (${_config.feePercent}%)',
                        value: '+ ${_formatMoney(amounts.feeAmount)} FCFA',
                      ),
                    const Divider(height: 16),
                    _SummaryRow(
                      label: 'Total à payer',
                      value: '${_formatMoney(amounts.totalAmount)} FCFA',
                      valueColor: EdcColors.primaryBlue,
                      bold: true,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              const Text(
                'Étapes de validation :',
                style: TextStyle(
                  color: EdcColors.deepBlue,
                  fontWeight: FontWeight.w800,
                  fontSize: 13.5,
                ),
              ),
              const SizedBox(height: 8),
              _StepItem(
                number: '1',
                text:
                    'Vos informations de paiement sont enregistrées et vous êtes redirigé vers votre compte ${_config.providerName}.',
              ),
              const SizedBox(height: 6),
              const _StepItem(
                number: '2',
                text:
                    'Effectuez le transfert puis faites une capture d’écran du reçu.',
              ),
              const SizedBox(height: 6),
              const _StepItem(
                number: '3',
                text:
                    'Revenez dans EDC pour envoyer votre capture. Dès vérification par l’administration, votre accès est débloqué.',
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Annuler'),
          ),
          FilledButton.icon(
            key: const Key('confirm-wave-redirect-button'),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: FilledButton.styleFrom(
              backgroundColor: EdcColors.primaryBlue,
              foregroundColor: Colors.white,
            ),
            icon: const Icon(Icons.open_in_new, size: 18),
            label: Text('Ouvrir ${_config.providerName}'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    setState(() {
      _isInitiating = true;
      _errorMessage = null;
    });

    try {
      final pending = await widget.api.initiatePayment(
        targetType: widget.targetType,
        targetId: widget.targetId,
        amount: net,
        payerPhone: phone,
        clientNote: _noteController.text,
      );
      if (!mounted) return;
      setState(() {
        _pendingPayment = pending;
        _hasChanges = true;
        _isInitiating = false;
      });

      final launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              'Paiement enregistré, mais impossible d’ouvrir ${_config.providerName} automatiquement.',
            ),
          ),
        );
      }
    } on PaymentApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isInitiating = false;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.toString();
        _isInitiating = false;
      });
    }
  }

  Future<void> _reopenPaymentLink() async {
    final pending = _pendingPayment;
    if (pending == null) return;
    final uri = _config.buildPaymentUri(pending.totalAmount);
    if (uri == null) return;
    final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Impossible d’ouvrir ${_config.providerName}.'),
        ),
      );
    }
  }

  Future<void> _cancelPendingWaveAttempt() async {
    final pending = _pendingPayment;
    if (pending == null || _isCancellingPending) return;

    setState(() {
      _isCancellingPending = true;
      _errorMessage = null;
    });
    try {
      await widget.api.cancelPendingPayment(pending.id);
      if (!mounted) return;
      setState(() {
        _pendingPayment = null;
        _proofFile = null;
        _proofBytes = null;
        _hasChanges = true;
        _isCancellingPending = false;
      });
    } on PaymentApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isCancellingPending = false;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.toString();
        _isCancellingPending = false;
      });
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
    final pending = _pendingPayment;
    if (pending == null) return;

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
      await widget.api.attachPaymentProof(
        paymentId: pending.id,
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
    final remaining = _payableRemaining;
    final minAllowed = _effectiveMinPayment;
    final pending = _pendingPayment;
    final chariowMin = _config.chariowMinAmount;
    final showChariowCard =
        _config.chariowEnabled &&
        !_hasPendingWithoutProof &&
        (chariowMin <= 0 || remaining == null || remaining >= chariowMin);
    final amountMeetsChariowMin =
        chariowMin <= 0 ||
        _enteredNetAmount <= 0 ||
        _enteredNetAmount >= chariowMin;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (didPop) return;
        Navigator.of(context).pop(_hasChanges);
      },
      child: Scaffold(
        backgroundColor: EdcColors.background,
        appBar: AppBar(
          title: Text(
            _hasPendingWithoutProof ? 'Finaliser le paiement' : 'Paiement',
          ),
        ),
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
                            value:
                                '${_formatMoney(widget.summary.paidAmount)} FCFA',
                            valueColor: EdcColors.success,
                          ),
                          if (widget.summary.pendingAmount > 0)
                            _SummaryRow(
                              label: 'En attente de validation',
                              value:
                                  '${_formatMoney(widget.summary.pendingAmount)} FCFA',
                              valueColor: const Color(0xFFB45309),
                            ),
                          if (remaining != null)
                            _SummaryRow(
                              label: widget.summary.pendingAmount > 0
                                  ? 'Solde restant à payer'
                                  : 'Reste à payer',
                              value: '${_formatMoney(remaining)} FCFA',
                              valueColor: EdcColors.primaryBlue,
                              bold: true,
                            ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),
                  if (_hasPendingWithoutProof && pending != null) ...[
                    // Paiement déjà initié sur Wave : on affiche le récap + la section preuve
                    Card(
                      color: const Color(0xFFFFFBEB),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(18),
                        side: const BorderSide(color: Color(0xFFFDE68A)),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Row(
                              children: [
                                Icon(
                                  Icons.schedule_rounded,
                                  color: Color(0xFFB45309),
                                ),
                                SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    'Paiement en attente de capture',
                                    style: TextStyle(
                                      color: Color(0xFF92400E),
                                      fontWeight: FontWeight.w800,
                                      fontSize: 15,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 10),
                            _SummaryRow(
                              label: 'Montant crédité',
                              value: '${_formatMoney(pending.amount)} FCFA',
                            ),
                            _SummaryRow(
                              label: 'Total ${_config.providerName}',
                              value:
                                  '${_formatMoney(pending.totalAmount)} FCFA',
                              bold: true,
                            ),
                            if (pending.payerPhone case final phone?)
                              _SummaryRow(
                                label: 'Numéro ${_config.providerName}',
                                value: phone,
                              ),
                            const SizedBox(height: 10),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: [
                                OutlinedButton.icon(
                                  onPressed: _config.isConfigured
                                      ? _reopenPaymentLink
                                      : null,
                                  icon: const Icon(Icons.open_in_new, size: 17),
                                  label: Text('Rouvrir ${_config.providerName}'),
                                ),
                                TextButton.icon(
                                  key: const Key('cancel-pending-wave-button'),
                                  onPressed: _isCancellingPending
                                      ? null
                                      : _cancelPendingWaveAttempt,
                                  style: TextButton.styleFrom(
                                    foregroundColor: EdcColors.danger,
                                  ),
                                  icon: _isCancellingPending
                                      ? const SizedBox(
                                          width: 14,
                                          height: 14,
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2,
                                            color: EdcColors.danger,
                                          ),
                                        )
                                      : const Icon(
                                          Icons.swap_horiz_rounded,
                                          size: 18,
                                        ),
                                  label: const Text(
                                    'Changer de montant / moyen',
                                  ),
                                ),
                              ],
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
                            Text(
                              'Importez la capture d’écran du reçu ${_config.providerName} pour validation rapide par l’administration.',
                              style: const TextStyle(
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
                              icon: const Icon(Icons.upload_file_rounded),
                              label: Text(
                                _proofFile == null
                                    ? 'Choisir la capture d’écran'
                                    : 'Changer la capture d’écran',
                              ),
                            ),
                            const SizedBox(height: 12),
                            TextField(
                              controller: _noteController,
                              maxLines: 2,
                              decoration: const InputDecoration(
                                labelText: 'Note complémentaire (facultatif)',
                                hintText: 'Ex. Référence de transaction...',
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    if (_errorMessage != null) ...[
                      const SizedBox(height: 12),
                      _ErrorBox(message: _errorMessage!),
                    ],
                    const SizedBox(height: 16),
                    ElevatedButton.icon(
                      key: const Key('submit-proof-button'),
                      onPressed: _isSubmitting ? null : _submitProof,
                      icon: _isSubmitting
                          ? const SizedBox(
                              height: 18,
                              width: 18,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Icon(Icons.send_rounded),
                      label: const Text('Envoyer la preuve de paiement'),
                    ),
                  ] else ...[
                    // 1. Choix du montant AVANT les moyens de paiement (Chariow / Wave)
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(18),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            const Text(
                              '1. Montant à verser',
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
                                          _amountController.text = remaining
                                              .toString();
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
                                            _amountController.text = minAllowed
                                                .toString();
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
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 14),
                    // 2. Moyen de paiement en ligne Chariow (si éligible au seuil)
                    if (showChariowCard) ...[
                      Card(
                        color: const Color(0xFFEFF6FF),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(18),
                          side: BorderSide(
                            color: EdcColors.primaryBlue.withValues(alpha: 0.3),
                          ),
                        ),
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Row(
                                children: [
                                  const Icon(
                                    Icons.bolt_rounded,
                                    color: EdcColors.primaryBlue,
                                    size: 22,
                                  ),
                                  const SizedBox(width: 8),
                                  const Expanded(
                                    child: Text(
                                      'Paiement en ligne sécurisé',
                                      style: TextStyle(
                                        color: EdcColors.deepBlue,
                                        fontWeight: FontWeight.w800,
                                        fontSize: 15.5,
                                      ),
                                    ),
                                  ),
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 8,
                                      vertical: 4,
                                    ),
                                    decoration: BoxDecoration(
                                      color: EdcColors.success.withValues(
                                        alpha: 0.14,
                                      ),
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: const Text(
                                      'Validation auto',
                                      style: TextStyle(
                                        color: EdcColors.success,
                                        fontWeight: FontWeight.w800,
                                        fontSize: 11,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 8),
                              Text(
                                widget.targetType == 'service'
                                    ? (chariowMin > 0
                                          ? 'Mobile Money (Wave, Orange, MTN, Moov) ou Carte bancaire à partir de ${_formatMoney(chariowMin)} FCFA. Votre paiement de service est validé automatiquement sans capture d’écran.'
                                          : 'Mobile Money (Wave, Orange, MTN, Moov) ou Carte bancaire : votre paiement de service est validé automatiquement sans capture d’écran.')
                                    : (chariowMin > 0
                                          ? 'Mobile Money (Wave, Orange, MTN, Moov) ou Carte bancaire à partir de ${_formatMoney(chariowMin)} FCFA. Vos cours se débloquent automatiquement sans capture d’écran.'
                                          : 'Mobile Money (Wave, Orange, MTN, Moov) ou Carte bancaire. Paiement intégral ou partiel (prix libre) : vos cours se débloquent automatiquement sans capture d’écran.'),
                                style: const TextStyle(
                                  color: EdcColors.textPrimary,
                                  fontSize: 13,
                                  height: 1.4,
                                ),
                              ),
                              if (!amountMeetsChariowMin) ...[
                                const SizedBox(height: 8),
                                Text(
                                  'Disponible à partir de ${_formatMoney(chariowMin)} FCFA — utilisez ${_config.providerName} ci-dessous pour ce montant.',
                                  key: const Key('chariow-min-hint'),
                                  style: const TextStyle(
                                    color: Color(0xFFB45309),
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ],
                              if (_isCheckingChariowStatus) ...[
                                const SizedBox(height: 10),
                                const Row(
                                  key: Key('chariow-checking-banner'),
                                  children: [
                                    SizedBox(
                                      width: 16,
                                      height: 16,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                      ),
                                    ),
                                    SizedBox(width: 8),
                                    Expanded(
                                      child: Text(
                                        'Vérification de votre paiement…',
                                        style: TextStyle(
                                          color: EdcColors.primaryBlue,
                                          fontSize: 12.5,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                              const SizedBox(height: 12),
                              FilledButton.icon(
                                key: const Key('pay-chariow-button'),
                                onPressed:
                                    (_isInitiatingChariow ||
                                        _isCheckingChariowStatus ||
                                        !amountMeetsChariowMin)
                                    ? null
                                    : _launchChariowPayment,
                                style: FilledButton.styleFrom(
                                  backgroundColor: EdcColors.primaryBlue,
                                  foregroundColor: Colors.white,
                                  minimumSize: const Size.fromHeight(46),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                ),
                                icon: _isInitiatingChariow
                                    ? const SizedBox(
                                        width: 18,
                                        height: 18,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          color: Colors.white,
                                        ),
                                      )
                                    : const Icon(
                                        Icons.payment_rounded,
                                        size: 19,
                                      ),
                                label: const Text(
                                  'Payer en ligne maintenant',
                                  style: TextStyle(fontWeight: FontWeight.w800),
                                ),
                              ),
                              if (_pendingChariowPaymentId != null &&
                                  !_isCheckingChariowStatus) ...[
                                const SizedBox(height: 8),
                                OutlinedButton.icon(
                                  key: const Key(
                                    'verify-chariow-manual-button',
                                  ),
                                  onPressed: _verifyChariowPaymentOnReturn,
                                  icon: const Icon(
                                    Icons.refresh_rounded,
                                    size: 17,
                                  ),
                                  label: const Text(
                                    'J’ai payé · Vérifier mon paiement',
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                    ],
                    // 3. Paiement Wave (transfert direct + capture)
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(18),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Text(
                              'Paiement par ${_config.providerName} (capture)',
                              style: const TextStyle(
                                color: EdcColors.deepBlue,
                                fontWeight: FontWeight.w800,
                                fontSize: 15,
                              ),
                            ),
                            const SizedBox(height: 12),
                            TextField(
                              key: const Key('payment-phone-field'),
                              controller: _phoneController,
                              keyboardType: TextInputType.phone,
                              onChanged: (_) => setState(() {
                                _errorMessage = null;
                              }),
                              decoration: InputDecoration(
                                labelText:
                                    'Numéro ${_config.providerName} utilisé pour le paiement',
                                hintText: 'Ex. 07 00 00 00 00',
                                prefixIcon: const Icon(Icons.phone_outlined),
                                errorText: _phoneValidationError,
                              ),
                            ),
                            const Divider(height: 26),
                            _SummaryRow(
                              label: 'Montant EDC',
                              value: '${_formatMoney(amounts.netAmount)} FCFA',
                            ),
                            if (_config.feePercent > 0)
                              _SummaryRow(
                                label:
                                    'Frais ${_config.providerName} (${_config.feePercent}%)',
                                value:
                                    '+ ${_formatMoney(amounts.feeAmount)} FCFA',
                              ),
                            _SummaryRow(
                              label: 'Total à payer (${_config.providerName})',
                              value:
                                  '${_formatMoney(amounts.totalAmount)} FCFA',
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
                            if (_errorMessage != null) ...[
                              const SizedBox(height: 12),
                              _ErrorBox(message: _errorMessage!),
                            ],
                            const SizedBox(height: 14),
                            FilledButton.icon(
                              key: const Key('open-payment-link-button'),
                              onPressed:
                                  (_config.isConfigured &&
                                      _isAmountValid &&
                                      !_isInitiating)
                                  ? _confirmAndLaunchPayment
                                  : null,
                              style: FilledButton.styleFrom(
                                backgroundColor: EdcColors.accentYellow,
                                foregroundColor: EdcColors.deepBlue,
                                minimumSize: const Size.fromHeight(48),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                              icon: _isInitiating
                                  ? const SizedBox(
                                      height: 18,
                                      width: 18,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        color: EdcColors.deepBlue,
                                      ),
                                    )
                                  : const Icon(Icons.open_in_new),
                              label: Text(
                                _config.isConfigured
                                    ? 'Payer ${_formatMoney(amounts.totalAmount)} FCFA sur ${_config.providerName}'
                                    : 'Lien de paiement non configuré',
                                style: const TextStyle(
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                  const SizedBox(height: 16),
                ],
              ),
      ),
    );
  }
}

class _StepItem extends StatelessWidget {
  const _StepItem({required this.number, required this.text});

  final String number;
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
          decoration: const BoxDecoration(
            color: EdcColors.primaryBlue,
            shape: BoxShape.circle,
          ),
          child: Text(
            number,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 12,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            text,
            style: const TextStyle(
              color: EdcColors.textPrimary,
              fontSize: 13,
              height: 1.35,
            ),
          ),
        ),
      ],
    );
  }
}

class _ErrorBox extends StatelessWidget {
  const _ErrorBox({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: EdcColors.danger.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: EdcColors.danger.withValues(alpha: 0.35)),
      ),
      child: Text(
        message,
        style: const TextStyle(color: Color(0xFFB91C1C)),
        textAlign: TextAlign.center,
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
        children: [
          Expanded(
            child: Text(
              label,
              style: const TextStyle(color: EdcColors.textMuted, fontSize: 13.5),
            ),
          ),
          const SizedBox(width: 8),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: TextStyle(
                color: valueColor ?? EdcColors.textPrimary,
                fontWeight: bold ? FontWeight.w800 : FontWeight.w600,
                fontSize: bold ? 15 : 13.5,
              ),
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
