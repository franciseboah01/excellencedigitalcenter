import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/payment_models.dart';
import '../services/payment_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_loading_widget.dart';

class PaymentHistoryScreen extends StatefulWidget {
  const PaymentHistoryScreen({super.key, required this.api});

  final PaymentApi api;

  @override
  State<PaymentHistoryScreen> createState() => _PaymentHistoryScreenState();
}

class _PaymentHistoryScreenState extends State<PaymentHistoryScreen> {
  List<PaymentRecordItem> _payments = [];
  String? _errorMessage;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadPayments();
  }

  Future<void> _loadPayments() async {
    if (!_isLoading) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final items = await widget.api.fetchMyPayments();
      if (!mounted) return;
      setState(() {
        _payments = items;
        _isLoading = false;
      });
    } on PaymentApiException catch (error) {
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
      appBar: AppBar(title: const Text('Historique des paiements')),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? (isEdcOfflineError(_errorMessage)
                ? EdcOfflineState(
                    onRetry: _loadPayments,
                    subtitle: _errorMessage!,
                  )
                : Center(
                    child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(_errorMessage!, textAlign: TextAlign.center),
                          const SizedBox(height: 14),
                          OutlinedButton.icon(
                            onPressed: _loadPayments,
                            icon: const Icon(Icons.refresh),
                            label: const Text('Réessayer'),
                          ),
                        ],
                      ),
                    ),
                  ))
          : _payments.isEmpty
          ? const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text(
                  'Vous n’avez encore effectué aucun paiement.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: EdcColors.textMuted),
                ),
              ),
            )
          : RefreshIndicator(
              onRefresh: _loadPayments,
              child: ListView.separated(
                padding: const EdgeInsets.all(18),
                itemCount: _payments.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (context, index) {
                  final item = _payments[index];
                  final status = _statusInfo(item.status);
                  return Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  item.targetTitle,
                                  style: const TextStyle(
                                    color: EdcColors.deepBlue,
                                    fontWeight: FontWeight.w800,
                                    fontSize: 15.5,
                                  ),
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: status.color.withValues(alpha: 0.14),
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: Text(
                                  status.label,
                                  style: TextStyle(
                                    color: status.color,
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Text(
                            'Montant crédité : ${_formatMoney(item.amount)} FCFA',
                            style: const TextStyle(
                              color: EdcColors.textPrimary,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          if (item.feeAmount > 0)
                            Text(
                              'Frais : ${_formatMoney(item.feeAmount)} FCFA · Total payé : ${_formatMoney(item.totalAmount)} FCFA',
                              style: const TextStyle(
                                color: EdcColors.textMuted,
                                fontSize: 12.5,
                              ),
                            ),
                          if (item.provider != null ||
                              item.receiptNumber != null) ...[
                            const SizedBox(height: 4),
                            Text(
                              [
                                if (item.provider case final prov?)
                                  'Moyen : ${_formatProviderLabel(prov)}',
                                if (item.receiptNumber case final rec?)
                                  'Reçu : $rec',
                              ].join(' · '),
                              style: const TextStyle(
                                color: EdcColors.textMuted,
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                          if (item.adminNote case final rawNote?) ...[
                            const SizedBox(height: 6),
                            Text(
                              item.status == 'echoue' || item.status == 'rejete'
                                  ? 'Motif : $rawNote'
                                  : _cleanAdminNoteForClient(rawNote),
                              style: TextStyle(
                                color:
                                    item.status == 'echoue' ||
                                        item.status == 'rejete'
                                    ? EdcColors.danger
                                    : (item.status == 'paye'
                                          ? const Color(0xFF047857)
                                          : EdcColors.textMuted),
                                fontSize: 12.5,
                                fontWeight: item.status == 'paye'
                                    ? FontWeight.w600
                                    : FontWeight.w400,
                              ),
                            ),
                          ],
                          if (item.createdAt case final date?) ...[
                            const SizedBox(height: 6),
                            Text(
                              'Envoyé le ${date.toLocal().day.toString().padLeft(2, '0')}/${date.toLocal().month.toString().padLeft(2, '0')}/${date.toLocal().year}',
                              style: const TextStyle(
                                color: EdcColors.textMuted,
                                fontSize: 12,
                              ),
                            ),
                          ],
                          if (item.receiptUrl != null ||
                              item.proofUrl != null) ...[
                            const SizedBox(height: 12),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: [
                                if (item.receiptUrl case final receiptUrl?)
                                  FilledButton.icon(
                                    key: Key('download-receipt-${item.id}'),
                                    onPressed: () =>
                                        _openReceipt(context, receiptUrl),
                                    style: FilledButton.styleFrom(
                                      backgroundColor: EdcColors.primaryBlue,
                                      foregroundColor: Colors.white,
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                    ),
                                    icon: const Icon(
                                      Icons.receipt_long_rounded,
                                      size: 18,
                                    ),
                                    label: const Text(
                                      'Télécharger le reçu',
                                      style: TextStyle(
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                  ),
                                if (item.proofUrl case final proofUrl?)
                                  OutlinedButton.icon(
                                    onPressed: () =>
                                        _showProofDialog(context, proofUrl),
                                    icon: const Icon(
                                      Icons.image_outlined,
                                      size: 18,
                                    ),
                                    label: const Text('Capture'),
                                  ),
                              ],
                            ),
                          ],
                        ],
                      ),
                    ),
                  );
                },
              ),
            ),
    );
  }

  Future<void> _openReceipt(BuildContext context, String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null) return;
    final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!launched && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Impossible d’ouvrir le reçu de paiement.'),
        ),
      );
    }
  }

  void _showProofDialog(BuildContext context, String url) {
    showDialog<void>(
      context: context,
      builder: (dialogContext) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 8, 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text(
                    'Capture de paiement',
                    style: TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.of(dialogContext).pop(),
                    icon: const Icon(Icons.close),
                  ),
                ],
              ),
            ),
            Flexible(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 0, 12, 16),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: Image.network(
                    url,
                    fit: BoxFit.contain,
                    errorBuilder: (_, _, _) => const Padding(
                      padding: EdgeInsets.all(24),
                      child: Text('Impossible d’afficher la capture.'),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  ({Color color, String label}) _statusInfo(String status) {
    return switch (status) {
      'paye' => (color: EdcColors.success, label: 'Validé'),
      'echoue' || 'rejete' => (color: EdcColors.danger, label: 'Refusé'),
      'rembourse' => (color: const Color(0xFF7C3AED), label: 'Remboursé'),
      _ => (color: EdcColors.warning, label: 'En attente'),
    };
  }
}

String _formatMoney(int value) {
  return value.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
}

String _formatProviderLabel(String provider) {
  final trimmed = provider.trim();
  if (trimmed.isEmpty) return 'Paiement en ligne';
  if (trimmed.toLowerCase() == 'chariow') {
    return 'Paiement en ligne';
  }
  return '${trimmed[0].toUpperCase()}${trimmed.substring(1)}';
}

String _cleanAdminNoteForClient(String note) {
  if (note.toLowerCase().contains('chariow pulse')) {
    return note
        .replaceAll(
          RegExp(r'\s*via\s+Chariow\s+Pulse', caseSensitive: false),
          '',
        )
        .trim();
  }
  return note;
}
