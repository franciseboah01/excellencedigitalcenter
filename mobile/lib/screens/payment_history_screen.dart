import 'package:flutter/material.dart';

import '../models/payment_models.dart';
import '../services/payment_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';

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
          ? Center(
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
            )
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
                          if (item.adminNote case final note?) ...[
                            const SizedBox(height: 6),
                            Text(
                              'Note administration : $note',
                              style: const TextStyle(
                                color: EdcColors.danger,
                                fontSize: 12.5,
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
                        ],
                      ),
                    ),
                  );
                },
              ),
            ),
    );
  }

  ({Color color, String label}) _statusInfo(String status) {
    return switch (status) {
      'paye' => (color: EdcColors.success, label: 'Validé'),
      'echoue' => (color: EdcColors.danger, label: 'Refusé'),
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
