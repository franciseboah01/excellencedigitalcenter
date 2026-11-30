import 'package:flutter/material.dart';

import '../models/authenticated_user.dart';
import '../models/catalog_item.dart';
import '../services/catalog_api.dart';
import '../services/formation_enrollments_api.dart';
import '../services/service_requests_api.dart';
import 'catalog_screen.dart';
import 'my_formations_screen.dart';
import 'service_requests_screen.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({
    super.key,
    required this.user,
    required this.api,
    required this.onLogout,
  });

  final AuthenticatedUser user;
  final CatalogApi api;
  final VoidCallback onLogout;

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  int? _serviceCount;
  int? _formationCount;
  String? _catalogError;
  bool _isLoadingCatalog = true;

  @override
  void initState() {
    super.initState();
    _loadCatalogSummary();
  }

  Future<void> _loadCatalogSummary() async {
    if (!_isLoadingCatalog) {
      setState(() {
        _isLoadingCatalog = true;
        _catalogError = null;
      });
    }

    try {
      final results = await Future.wait([
        widget.api.fetchServices(),
        widget.api.fetchFormations(),
      ]);
      if (!mounted) return;
      setState(() {
        _serviceCount = (results[0] as List<ServiceListing>).length;
        _formationCount = (results[1] as List<FormationListing>).length;
        _isLoadingCatalog = false;
        _catalogError = null;
      });
    } on CatalogApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoadingCatalog = false;
        _catalogError = error.message;
      });
    } on FormatException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoadingCatalog = false;
        _catalogError = error.message;
      });
    } on TypeError {
      if (!mounted) return;
      setState(() {
        _isLoadingCatalog = false;
        _catalogError = 'Le serveur a renvoyé un catalogue invalide.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final firstName = widget.user.name.trim().split(' ').first;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Mon espace EDC'),
        actions: [
          IconButton(
            key: const Key('dashboard-logout-button'),
            tooltip: 'Se déconnecter',
            onPressed: widget.onLogout,
            icon: const Icon(Icons.logout),
          ),
        ],
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 720),
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              Text(
                'Bonjour, $firstName',
                style: Theme.of(context).textTheme.headlineMedium
                    ?.copyWith(fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              Text(
                'Bienvenue dans votre espace Excellence Digital Center.',
                style: TextStyle(color: Colors.blueGrey.shade200),
              ),
              const SizedBox(height: 24),
              _buildAccountCard(context),
              const SizedBox(height: 24),
              Text(
                'Découvrir EDC',
                style: Theme.of(context).textTheme.titleLarge
                    ?.copyWith(fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 12),
              if (_isLoadingCatalog)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 24),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (_catalogError != null)
                _buildCatalogError()
              else
                _buildCatalogSummary(context),
              const SizedBox(height: 24),
              OutlinedButton.icon(
                key: const Key('dashboard-my-formations-button'),
                onPressed: _openMyFormations,
                icon: const Icon(Icons.school_outlined),
                label: const Text('Mes formations'),
              ),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                key: const Key('dashboard-service-requests-button'),
                onPressed: _openServiceRequests,
                icon: const Icon(Icons.receipt_long_outlined),
                label: const Text('Mes demandes de services'),
              ),
              const SizedBox(height: 24),
              Card(
                color: const Color(0xFF1A1A2E),
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(
                        Icons.auto_stories_outlined,
                        color: Color(0xFF00D4FF),
                      ),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Votre parcours de formation',
                              style: Theme.of(context).textTheme.titleMedium
                                  ?.copyWith(fontWeight: FontWeight.bold),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              'Vos demandes d’inscription sont consultables dans « Mes formations ». La progression pédagogique et les certificats arriveront dans une version ultérieure.',
                              style: TextStyle(color: Colors.blueGrey.shade200),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildAccountCard(BuildContext context) {
    return Card(
      color: const Color(0xFF1A1A2E),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Mon compte',
              style: Theme.of(context).textTheme.titleMedium
                  ?.copyWith(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            _AccountDetail(icon: Icons.person_outline, label: widget.user.name),
            const SizedBox(height: 12),
            _AccountDetail(
              icon: Icons.email_outlined,
              label: widget.user.email,
            ),
            const SizedBox(height: 12),
            _AccountDetail(
              icon: Icons.badge_outlined,
              label: 'Compte client #${widget.user.id}',
            ),
            if (widget.user.createdAt case final createdAt?) ...[
              const SizedBox(height: 12),
              _AccountDetail(
                icon: Icons.calendar_today_outlined,
                label: 'Membre depuis ${_formatDate(createdAt)}',
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildCatalogSummary(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: _CatalogSummaryCard(
            key: const Key('dashboard-services-summary'),
            title: 'Services',
            count: _serviceCount!,
            icon: Icons.work_outline,
            onTap: () => _openCatalog(0),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _CatalogSummaryCard(
            key: const Key('dashboard-formations-summary'),
            title: 'Formations',
            count: _formationCount!,
            icon: Icons.school_outlined,
            onTap: () => _openCatalog(1),
          ),
        ),
      ],
    );
  }

  Widget _buildCatalogError() {
    return Card(
      color: const Color(0xFF1A1A2E),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(_catalogError!),
            const SizedBox(height: 8),
            TextButton.icon(
              key: const Key('dashboard-retry-button'),
              onPressed: _loadCatalogSummary,
              icon: const Icon(Icons.refresh),
              label: const Text('Réessayer'),
            ),
          ],
        ),
      ),
    );
  }

  void _openCatalog(int tab) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => CatalogScreen(
          api: widget.api,
          initialTab: tab,
          user: widget.user,
          onLogout: widget.onLogout,
        ),
      ),
    );
  }

  void _openServiceRequests() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => ServiceRequestsScreen(
          user: widget.user,
          api: ServiceRequestsApi(),
          catalogApi: widget.api,
          onLogout: widget.onLogout,
        ),
      ),
    );
  }

  void _openMyFormations() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => MyFormationsScreen(
          user: widget.user,
          api: FormationEnrollmentsApi(),
          catalogApi: widget.api,
          onLogout: widget.onLogout,
        ),
      ),
    );
  }
}

class _AccountDetail extends StatelessWidget {
  const _AccountDetail({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(icon, size: 20, color: const Color(0xFF8C84FF)),
        const SizedBox(width: 12),
        Expanded(child: Text(label)),
      ],
    );
  }
}

class _CatalogSummaryCard extends StatelessWidget {
  const _CatalogSummaryCard({
    super.key,
    required this.title,
    required this.count,
    required this.icon,
    required this.onTap,
  });

  final String title;
  final int count;
  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      color: const Color(0xFF1A1A2E),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(icon, color: const Color(0xFF00D4FF)),
              const SizedBox(height: 12),
              Text(
                '$count',
                style: Theme.of(context).textTheme.headlineSmall
                    ?.copyWith(fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 4),
              Text('$title disponibles'),
            ],
          ),
        ),
      ),
    );
  }
}

String _formatDate(DateTime date) {
  final localDate = date.toLocal();
  final day = localDate.day.toString().padLeft(2, '0');
  final month = localDate.month.toString().padLeft(2, '0');
  return '$day/$month/${localDate.year}';
}
