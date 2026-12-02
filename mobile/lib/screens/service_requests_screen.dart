import 'package:flutter/material.dart';

import '../models/authenticated_user.dart';
import '../models/payment_models.dart';
import '../models/service_request_entry.dart';
import '../services/catalog_api.dart';
import '../services/payment_api.dart';
import '../services/service_requests_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import 'catalog_screen.dart';
import 'payment_screen.dart';

class ServiceRequestsScreen extends StatefulWidget {
  const ServiceRequestsScreen({
    super.key,
    required this.user,
    required this.api,
    required this.onLogout,
    required this.catalogApi,
  });

  final AuthenticatedUser user;
  final ServiceRequestsApi api;
  final VoidCallback onLogout;
  final CatalogApi catalogApi;

  @override
  State<ServiceRequestsScreen> createState() => _ServiceRequestsScreenState();
}

class _ServiceRequestsScreenState extends State<ServiceRequestsScreen> {
  List<ServiceRequestEntry> _requests = [];
  String? _errorMessage;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadRequests();
  }

  Future<void> _loadRequests() async {
    if (!_isLoading) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final requests = await widget.api.fetchMine();
      if (!mounted) return;
      setState(() {
        _requests = requests;
        _isLoading = false;
        _errorMessage = null;
      });
    } on ServiceRequestApiException catch (error) {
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
      appBar: AppBar(title: const Text('Mes demandes')),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? _buildError()
          : _requests.isEmpty
          ? _buildEmptyState()
          : _buildRequestList(),
      floatingActionButton: FloatingActionButton.extended(
        key: const Key('new-service-request-button'),
        onPressed: _openServiceCatalog,
        icon: const Icon(Icons.add),
        label: const Text('Nouvelle demande'),
      ),
    );
  }

  Widget _buildRequestList() {
    return ListView.separated(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 96),
      itemCount: _requests.length,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (context, index) {
        final request = _requests[index];
        final summary = request.paymentSummary ?? const PaymentSummary();
        final hasKnownPrice =
            summary.totalPrice != null && (summary.remainingAmount ?? 0) > 0;
        final canPay =
            request.status != 'annule' &&
            !summary.isFullyPaid &&
            hasKnownPrice;
        return _ServiceRequestCard(
          request: request,
          onPay: canPay ? () => _openPayment(request, summary) : null,
        );
      },
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.cloud_off_outlined, size: 40),
            const SizedBox(height: 16),
            Text(_errorMessage!, textAlign: TextAlign.center),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              key: const Key('service-requests-retry-button'),
              onPressed: _loadRequests,
              icon: const Icon(Icons.refresh),
              label: const Text('Réessayer'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.inbox_outlined, size: 48),
            const SizedBox(height: 16),
            Text(
              'Vous n’avez pas encore envoyé de demande.',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 8),
            Text(
              'Choisissez un service pour nous décrire votre besoin.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.blueGrey.shade200),
            ),
            const SizedBox(height: 20),
            OutlinedButton.icon(
              onPressed: _openServiceCatalog,
              icon: const Icon(Icons.work_outline),
              label: const Text('Voir les services'),
            ),
          ],
        ),
      ),
    );
  }

  void _openServiceCatalog() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => CatalogScreen(
          api: widget.catalogApi,
          user: widget.user,
          onLogout: widget.onLogout,
        ),
      ),
    );
  }

  Future<void> _openPayment(
    ServiceRequestEntry request,
    PaymentSummary summary,
  ) async {
    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => PaymentScreen(
          targetType: 'service',
          targetId: request.id,
          targetTitle: request.serviceTitle,
          summary: summary,
          api: PaymentApi(),
        ),
      ),
    );

    if (!mounted || submitted != true) return;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text(
          'Preuve de paiement envoyée. En attente de validation par EDC.',
        ),
      ),
    );
    await _loadRequests();
  }
}

class _ServiceRequestCard extends StatelessWidget {
  const _ServiceRequestCard({required this.request, this.onPay});

  final ServiceRequestEntry request;
  final VoidCallback? onPay;

  @override
  Widget build(BuildContext context) {
    final status = _statusDetails(request.status);

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Text(
                    request.serviceTitle,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      color: EdcColors.textPrimary,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 6,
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
            const SizedBox(height: 12),
            Text(
              request.description,
              style: const TextStyle(color: EdcColors.textPrimary),
            ),
            const SizedBox(height: 12),
            Text(
              'Envoyée le ${_formatDate(request.createdAt)}',
              style: const TextStyle(color: EdcColors.textMuted, fontSize: 12.5),
            ),
            if (request.paymentSummary case final summary?) ...[
              if (summary.totalPrice != null || summary.paidAmount > 0) ...[
                const SizedBox(height: 8),
                Text(
                  summary.isFullyPaid
                      ? 'Paiement : Soldé (${_formatPrice(summary.paidAmount)} FCFA)'
                      : summary.remainingAmount != null
                      ? 'Tarif : ${_formatPrice(summary.totalPrice ?? 0)} FCFA · Payé : ${_formatPrice(summary.paidAmount)} FCFA · Reste : ${_formatPrice(summary.remainingAmount!)} FCFA'
                      : 'Payé : ${_formatPrice(summary.paidAmount)} FCFA',
                  style: TextStyle(
                    color: summary.isFullyPaid
                        ? EdcColors.success
                        : EdcColors.primaryBlue,
                    fontWeight: FontWeight.w700,
                    fontSize: 13,
                  ),
                ),
              ] else if (request.status != 'annule') ...[
                const SizedBox(height: 8),
                const Text(
                  'Tarif en attente de confirmation par EDC.',
                  style: TextStyle(
                    color: EdcColors.textMuted,
                    fontWeight: FontWeight.w600,
                    fontSize: 12.5,
                  ),
                ),
              ],
            ],
            if (onPay != null) ...[
              const SizedBox(height: 12),
              FilledButton.icon(
                key: Key('pay-service-request-${request.id}'),
                onPressed: onPay,
                style: FilledButton.styleFrom(
                  backgroundColor: EdcColors.accentYellow,
                  foregroundColor: EdcColors.deepBlue,
                  minimumSize: const Size.fromHeight(42),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                icon: const Icon(Icons.payments_outlined, size: 18),
                label: const Text(
                  'Payer ce service',
                  style: TextStyle(fontWeight: FontWeight.w800),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

({Color color, String label}) _statusDetails(String status) {
  return switch (status) {
    'en_cours' => (color: const Color(0xFF00D4FF), label: 'En cours'),
    'termine' => (color: const Color(0xFF10B981), label: 'Terminée'),
    'annule' => (color: const Color(0xFFEF4444), label: 'Annulée'),
    _ => (color: const Color(0xFFF59E0B), label: 'En attente'),
  };
}

String _formatDate(DateTime date) {
  final localDate = date.toLocal();
  final day = localDate.day.toString().padLeft(2, '0');
  final month = localDate.month.toString().padLeft(2, '0');
  return '$day/$month/${localDate.year}';
}

String _formatPrice(int price) {
  return price.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
}
