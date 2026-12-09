import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/authenticated_user.dart';
import '../models/catalog_item.dart';
import '../models/payment_models.dart';
import '../models/service_request_entry.dart';
import '../services/catalog_api.dart';
import '../services/payment_api.dart';
import '../services/service_requests_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_loading_widget.dart';
import 'catalog_screen.dart';
import 'payment_screen.dart';
import 'service_request_form_screen.dart';

class ServiceRequestsScreen extends StatefulWidget {
  const ServiceRequestsScreen({
    super.key,
    required this.user,
    required this.api,
    required this.onLogout,
    required this.catalogApi,
    this.initialShowPaidTab,
  });

  final AuthenticatedUser user;
  final ServiceRequestsApi api;
  final VoidCallback onLogout;
  final CatalogApi catalogApi;
  final bool? initialShowPaidTab;

  @override
  State<ServiceRequestsScreen> createState() => _ServiceRequestsScreenState();
}

class _ServiceRequestsScreenState extends State<ServiceRequestsScreen> {
  List<ServiceRequestEntry> _requests = [];
  List<ServiceListing> _catalogServices = [];
  String? _errorMessage;
  bool _isLoading = true;
  bool _showPaidTab = true;
  bool _userSelectedTab = false;
  final Set<int> _cancellingIds = <int>{};

  @override
  void initState() {
    super.initState();
    if (widget.initialShowPaidTab != null) {
      _showPaidTab = widget.initialShowPaidTab!;
      _userSelectedTab = true;
    }
    _loadRequests();
  }

  bool _isPaid(ServiceRequestEntry request) {
    final summary = request.paymentSummary;
    if (summary == null) return false;
    return summary.isFullyPaid || summary.paidAmount > 0;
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
      List<ServiceListing> catalog = _catalogServices;
      try {
        catalog = await widget.catalogApi.fetchServices();
      } catch (_) {
        // Keep requests view functional even if catalog fetch fails.
      }
      if (!mounted) return;
      final hasPaid = requests.any(_isPaid);
      final hasUnpaid = requests.any((item) => !_isPaid(item));
      setState(() {
        _requests = requests;
        _catalogServices = catalog;
        if (!_userSelectedTab) {
          _showPaidTab = hasPaid || !hasUnpaid;
        }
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
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Mes demandes')),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? _buildError()
          : _buildContent(),
    );
  }

  Widget _buildContent() {
    final paidRequests = _requests.where(_isPaid).toList();
    final unpaidRequests = _requests.where((item) => !_isPaid(item)).toList();
    final activeRequests = _showPaidTab ? paidRequests : unpaidRequests;
    final activeServiceIds = _requests
        .where((item) => item.status != 'annule' && item.serviceId != null)
        .map((item) => item.serviceId!)
        .toSet();
    final otherServices = _catalogServices
        .where((service) => !activeServiceIds.contains(service.id))
        .toList();

    return RefreshIndicator(
      onRefresh: _loadRequests,
      child: ListView(
        padding: const EdgeInsets.all(18),
        children: [
          _buildFilterRow(
            paidCount: paidRequests.length,
            unpaidCount: unpaidRequests.length,
          ),
          const SizedBox(height: 16),
          if (_requests.isEmpty)
            _buildEmptyStateCard()
          else if (activeRequests.isEmpty)
            _buildTabEmptyCard()
          else
            ...activeRequests.map((request) {
              final summary = request.paymentSummary ?? const PaymentSummary();
              final hasKnownPrice =
                  summary.totalPrice != null &&
                  (summary.remainingAmount ?? 0) > 0;
              final canPay =
                  request.status != 'annule' &&
                  !summary.isFullyPaid &&
                  hasKnownPrice;
              final canCancel = !_isPaid(request) && request.canCancel;
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _ServiceRequestCard(
                  request: request,
                  onPay: canPay ? () => _openPayment(request, summary) : null,
                  onCancel: canCancel
                      ? () => _confirmAndCancelRequest(request)
                      : null,
                  isCancelling: _cancellingIds.contains(request.id),
                ),
              );
            }),
          if (otherServices.isNotEmpty) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Autres services disponibles',
                    style: TextStyle(
                      color: EdcColors.textPrimary,
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    '${otherServices.length}',
                    style: const TextStyle(
                      color: EdcColors.primaryBlue,
                      fontWeight: FontWeight.w800,
                      fontSize: 12.5,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            ...otherServices.map(
              (service) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: _AvailableServiceCard(
                  service: service,
                  onTap: () => _openServiceForm(service),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildFilterRow({required int paidCount, required int unpaidCount}) {
    return Row(
      children: [
        Expanded(
          child: FilledButton.icon(
            key: const Key('my-requests-paid-tab'),
            onPressed: () {
              setState(() {
                _showPaidTab = true;
                _userSelectedTab = true;
              });
            },
            style: FilledButton.styleFrom(
              backgroundColor: _showPaidTab
                  ? EdcColors.primaryBlue
                  : Colors.white,
              foregroundColor: _showPaidTab
                  ? Colors.white
                  : EdcColors.textPrimary,
              side: BorderSide(
                color: _showPaidTab ? EdcColors.primaryBlue : EdcColors.border,
              ),
              minimumSize: const Size(0, 46),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            icon: const Icon(Icons.check_circle_outline, size: 17),
            label: Text(
              'Payées ($paidCount)',
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
            ),
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: FilledButton.icon(
            key: const Key('my-requests-unpaid-tab'),
            onPressed: () {
              setState(() {
                _showPaidTab = false;
                _userSelectedTab = true;
              });
            },
            style: FilledButton.styleFrom(
              backgroundColor: !_showPaidTab
                  ? EdcColors.accentYellow
                  : (unpaidCount > 0 ? EdcColors.danger : Colors.white),
              foregroundColor: !_showPaidTab
                  ? EdcColors.deepBlue
                  : (unpaidCount > 0 ? Colors.white : EdcColors.textPrimary),
              side: BorderSide(
                color: !_showPaidTab
                    ? EdcColors.accentYellow
                    : (unpaidCount > 0 ? EdcColors.danger : EdcColors.border),
              ),
              minimumSize: const Size(0, 46),
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            icon: const Icon(Icons.payments_outlined, size: 17),
            label: Text(
              'Non payées ($unpaidCount)',
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildTabEmptyCard() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            Icon(
              _showPaidTab
                  ? Icons.payments_outlined
                  : Icons.check_circle_outline,
              size: 38,
              color: EdcColors.primaryBlue,
            ),
            const SizedBox(height: 10),
            Text(
              _showPaidTab
                  ? 'Aucune demande de service payée pour le moment.'
                  : 'Toutes vos demandes de services ont déjà un paiement enregistré.',
              textAlign: TextAlign.center,
              style: const TextStyle(color: EdcColors.textMuted),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildError() {
    if (isEdcOfflineError(_errorMessage)) {
      return EdcOfflineState(
        onRetry: _loadRequests,
        subtitle: _errorMessage!,
        retryButtonKey: const Key('service-requests-retry-button'),
      );
    }
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.cloud_off_outlined,
              size: 40,
              color: EdcColors.textMuted,
            ),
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

  Widget _buildEmptyStateCard() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.work_outline,
              size: 44,
              color: EdcColors.primaryBlue,
            ),
            const SizedBox(height: 14),
            Text(
              'Vous n’avez pas encore envoyé de demande.',
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 18),
            OutlinedButton.icon(
              key: const Key('service-catalog-button'),
              onPressed: _openServiceCatalog,
              icon: const Icon(Icons.search),
              label: const Text('Voir les services'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openServiceCatalog() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => CatalogScreen(
          api: widget.catalogApi,
          user: widget.user,
          onLogout: widget.onLogout,
        ),
      ),
    );
    if (mounted) {
      await _loadRequests();
    }
  }

  Future<void> _openServiceForm(ServiceListing service) async {
    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) =>
            ServiceRequestFormScreen(service: service, api: widget.api),
      ),
    );
    if (!mounted || submitted != true) return;
    setState(() {
      _showPaidTab = false;
      _userSelectedTab = true;
    });
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Demande de service envoyée avec succès.')),
    );
    await _loadRequests();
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
          initialPhone: widget.user.phone,
        ),
      ),
    );

    if (!mounted || submitted != true) return;
    await _loadRequests();
  }

  Future<void> _confirmAndCancelRequest(ServiceRequestEntry request) async {
    if (_cancellingIds.contains(request.id)) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Annuler cette demande ?'),
        content: Text(
          'Votre demande non payée pour « ${request.serviceTitle} » sera retirée. '
          'Vous pourrez soumettre une nouvelle demande à tout moment.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: const Text('Conserver'),
          ),
          FilledButton(
            key: const Key('confirm-cancel-service-request-button'),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            style: FilledButton.styleFrom(
              backgroundColor: EdcColors.danger,
              foregroundColor: Colors.white,
            ),
            child: const Text('Oui, annuler'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    setState(() => _cancellingIds.add(request.id));
    try {
      await widget.api.cancel(request.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Demande de service annulée.')),
      );
      await _loadRequests();
    } on ServiceRequestApiException catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.message)));
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.toString())));
    } finally {
      if (mounted) {
        setState(() => _cancellingIds.remove(request.id));
      }
    }
  }
}

class _AvailableServiceCard extends StatelessWidget {
  const _AvailableServiceCard({required this.service, required this.onTap});

  final ServiceListing service;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      service.title,
                      style: const TextStyle(
                        color: EdcColors.textPrimary,
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      service.category.name,
                      style: const TextStyle(
                        color: EdcColors.textMuted,
                        fontSize: 12.5,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      service.price != null && service.price! > 0
                          ? '${_formatPrice(service.price!)} FCFA'
                          : 'Sur devis',
                      style: const TextStyle(
                        color: EdcColors.primaryBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 8,
                ),
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Text(
                  'Demander',
                  style: TextStyle(
                    color: EdcColors.primaryBlue,
                    fontWeight: FontWeight.w700,
                    fontSize: 12.5,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ServiceRequestCard extends StatelessWidget {
  const _ServiceRequestCard({
    required this.request,
    this.onPay,
    this.onCancel,
    this.isCancelling = false,
  });

  final ServiceRequestEntry request;
  final VoidCallback? onPay;
  final VoidCallback? onCancel;
  final bool isCancelling;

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
                    style: const TextStyle(
                      color: EdcColors.textPrimary,
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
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
            const SizedBox(height: 10),
            Text(
              request.description,
              style: const TextStyle(color: EdcColors.textPrimary),
            ),
            if (request.attachmentUrl case final url?) ...[
              const SizedBox(height: 8),
              InkWell(
                onTap: () {
                  final uri = Uri.tryParse(url);
                  if (uri != null) {
                    launchUrl(uri, mode: LaunchMode.externalApplication);
                  }
                },
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.attach_file,
                      size: 16,
                      color: EdcColors.primaryBlue,
                    ),
                    const SizedBox(width: 4),
                    Flexible(
                      child: Text(
                        request.attachmentName ?? 'Voir la pièce jointe',
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: EdcColors.primaryBlue,
                          fontWeight: FontWeight.w600,
                          fontSize: 13,
                          decoration: TextDecoration.underline,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 10),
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
                if (summary.latestPendingPayment case final pending?) ...[
                  const SizedBox(height: 4),
                  Text(
                    pending.hasProof
                        ? 'Paiement de ${_formatPrice(pending.amount)} FCFA en cours de vérification.'
                        : 'Paiement de ${_formatPrice(pending.amount)} FCFA initié : envoyez la capture de preuve.',
                    style: const TextStyle(
                      color: Color(0xFFB45309),
                      fontWeight: FontWeight.w600,
                      fontSize: 12.5,
                    ),
                  ),
                ],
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
              const SizedBox(height: 14),
              Builder(
                builder: (context) {
                  final action = request.paymentSummary?.resolveActionState(
                    defaultLabel: 'Payer ce service',
                  );
                  if (action == null) return const SizedBox.shrink();
                  final isSendProof = action.kind == PaymentActionKind.sendProof;
                  final isVerifying = action.kind == PaymentActionKind.verifying;
                  final isRetry = action.kind == PaymentActionKind.retry;
                  final summary = request.paymentSummary;
                  final payableNow =
                      summary?.latestPendingPayment?.amount ??
                      summary?.effectivePayableAmount ??
                      summary?.remainingAmount;
                  final buttonLabel = () {
                    if (isSendProof && payableNow != null && payableNow > 0) {
                      return 'Envoyer la preuve (${_formatPrice(payableNow)} F)';
                    }
                    if ((action.kind == PaymentActionKind.pay ||
                            action.kind == PaymentActionKind.payBalance) &&
                        payableNow != null &&
                        payableNow > 0) {
                      return '${action.label} (${_formatPrice(payableNow)} F)';
                    }
                    return action.label;
                  }();

                  if (isSendProof) {
                    return OutlinedButton.icon(
                      key: Key('pay-service-request-${request.id}'),
                      onPressed: onPay,
                      style: OutlinedButton.styleFrom(
                        backgroundColor: const Color(0xFFFFFBEB),
                        foregroundColor: const Color(0xFF92400E),
                        side: const BorderSide(color: Color(0xFFFCD34D)),
                        minimumSize: const Size.fromHeight(44),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      icon: const Icon(Icons.upload_file_rounded, size: 18),
                      label: Text(
                        buttonLabel,
                        style: const TextStyle(fontWeight: FontWeight.w800),
                      ),
                    );
                  }

                  return FilledButton.icon(
                    key: Key('pay-service-request-${request.id}'),
                    onPressed: action.clickable ? onPay : null,
                    style: FilledButton.styleFrom(
                      backgroundColor: isRetry
                          ? const Color(0xFFDC2626)
                          : EdcColors.accentYellow,
                      foregroundColor: isRetry
                          ? Colors.white
                          : EdcColors.deepBlue,
                      disabledBackgroundColor: const Color(0xFFE2E8F0),
                      disabledForegroundColor: EdcColors.textMuted,
                      minimumSize: const Size.fromHeight(44),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    icon: Icon(
                      isVerifying
                          ? Icons.hourglass_top_rounded
                          : isRetry
                          ? Icons.refresh_rounded
                          : Icons.payments_outlined,
                      size: 18,
                    ),
                    label: Text(
                      buttonLabel,
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                  );
                },
              ),
            ],
            if (onCancel != null) ...[
              const SizedBox(height: 8),
              OutlinedButton.icon(
                key: Key('cancel-service-request-${request.id}'),
                onPressed: isCancelling ? null : onCancel,
                style: OutlinedButton.styleFrom(
                  foregroundColor: EdcColors.danger,
                  side: BorderSide(
                    color: EdcColors.danger.withValues(alpha: 0.45),
                  ),
                  minimumSize: const Size.fromHeight(40),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                icon: isCancelling
                    ? const SizedBox(
                        width: 15,
                        height: 15,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: EdcColors.danger,
                        ),
                      )
                    : const Icon(Icons.close_rounded, size: 17),
                label: const Text(
                  'Annuler la demande',
                  style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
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
    'en_cours' => (color: EdcColors.primaryBlue, label: 'En cours'),
    'termine' => (color: const Color(0xFF059669), label: 'Terminée'),
    'annule' => (color: EdcColors.danger, label: 'Annulée'),
    _ => (color: const Color(0xFFD97706), label: 'En attente'),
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
