import 'package:flutter/material.dart';

import '../models/authenticated_user.dart';
import '../models/catalog_item.dart';
import '../services/catalog_api.dart';
import '../services/formation_enrollments_api.dart';
import '../services/service_requests_api.dart';
import '../theme/edc_theme.dart';
import 'formation_details_screen.dart';
import 'service_request_form_screen.dart';
import 'service_requests_screen.dart';

class CatalogScreen extends StatefulWidget {
  const CatalogScreen({
    super.key,
    required this.api,
    this.initialTab = 0,
    this.user,
    this.onLogout,
  }) : assert(initialTab == 0 || initialTab == 1);

  final CatalogApi api;
  final int initialTab;
  final AuthenticatedUser? user;
  final VoidCallback? onLogout;

  @override
  State<CatalogScreen> createState() => _CatalogScreenState();
}

class _CatalogScreenState extends State<CatalogScreen> {
  List<ServiceListing> _services = [];
  List<FormationListing> _formations = [];
  String? _errorMessage;
  int? _selectedCategoryId;
  late int _selectedTab;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _selectedTab = widget.initialTab;
    _loadCatalog();
  }

  Future<void> _loadCatalog() async {
    if (!_isLoading) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final results = await Future.wait([
        widget.api.fetchServices(),
        widget.api.fetchFormations(),
      ]);
      if (!mounted) return;
      setState(() {
        _services = results[0] as List<ServiceListing>;
        _formations = results[1] as List<FormationListing>;
        _isLoading = false;
        _errorMessage = null;
      });
    } on CatalogApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = error.message;
      });
    } on FormatException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = error.message;
      });
    } on TypeError {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = 'Le serveur a renvoyé un catalogue invalide.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final isServices = _selectedTab == 0;

    return Scaffold(
      appBar: AppBar(title: const Text('EDC · Catalogue')),
      body: _buildBody(isServices),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedTab,
        onDestinationSelected: (index) {
          setState(() {
            _selectedTab = index;
            _selectedCategoryId = null;
          });
        },
        destinations: const [
          NavigationDestination(
            key: Key('catalog-services-tab'),
            icon: Icon(Icons.work_outline),
            selectedIcon: Icon(Icons.work),
            label: 'Services',
          ),
          NavigationDestination(
            key: Key('catalog-formations-tab'),
            icon: Icon(Icons.school_outlined),
            selectedIcon: Icon(Icons.school),
            label: 'Formations',
          ),
        ],
      ),
    );
  }

  Widget _buildBody(bool isServices) {
    final title = isServices ? 'Nos services' : 'Nos formations';
    final subtitle = isServices
        ? 'Des solutions numériques pour vos projets.'
        : 'Développez vos compétences avec EDC.';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(20, 20, 20, 12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: Theme.of(context).textTheme.headlineSmall
                    ?.copyWith(fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 4),
              Text(subtitle, style: TextStyle(color: Colors.blueGrey.shade200)),
            ],
          ),
        ),
        if (_isLoading)
          const Expanded(child: Center(child: CircularProgressIndicator()))
        else if (_errorMessage != null)
          Expanded(child: _buildError())
        else
          Expanded(child: _buildListings(isServices)),
      ],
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
              key: const Key('catalog-retry-button'),
              onPressed: _loadCatalog,
              icon: const Icon(Icons.refresh),
              label: const Text('Réessayer'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildListings(bool isServices) {
    final categories = isServices
        ? _services.map((service) => service.category).toList()
        : _formations.map((formation) => formation.module).toList();
    final uniqueCategories = <int, CatalogCategory>{
      for (final category in categories) category.id: category,
    }.values.toList();

    final filteredServices = _services
        .where(
          (service) =>
              _selectedCategoryId == null ||
              service.category.id == _selectedCategoryId,
        )
        .toList();
    final filteredFormations = _formations
        .where(
          (formation) =>
              _selectedCategoryId == null ||
              formation.module.id == _selectedCategoryId,
        )
        .toList();
    final itemCount = isServices
        ? filteredServices.length
        : filteredFormations.length;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (uniqueCategories.isNotEmpty)
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
            child: Row(
              children: [
                _categoryChip(null, 'Tout'),
                for (final category in uniqueCategories)
                  _categoryChip(category.id, category.name),
              ],
            ),
          ),
        Expanded(
          child: itemCount == 0
              ? _buildEmptyState(isServices)
              : ListView.separated(
                  padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
                  itemCount: itemCount,
                  separatorBuilder: (_, _) => const SizedBox(height: 12),
                  itemBuilder: (context, index) => isServices
                      ? _ServiceCard(
                          service: filteredServices[index],
                          onRequest: () =>
                              _startServiceRequest(filteredServices[index]),
                        )
                      : _FormationCard(
                          formation: filteredFormations[index],
                          onDetails: () =>
                              _openFormationDetails(filteredFormations[index]),
                        ),
                ),
        ),
      ],
    );
  }

  Widget _categoryChip(int? categoryId, String label) {
    final selected = _selectedCategoryId == categoryId;
    return Builder(
      builder: (chipContext) {
        return Padding(
          padding: const EdgeInsets.only(right: 8),
          child: ChoiceChip(
            label: Text(
              label,
              style: TextStyle(
                color: selected ? Colors.white : EdcColors.deepBlue,
                fontWeight: FontWeight.w600,
              ),
            ),
            selected: selected,
            selectedColor: EdcColors.primaryBlue,
            backgroundColor: Colors.white,
            showCheckmark: false,
            onSelected: (_) {
              setState(() => _selectedCategoryId = categoryId);
              Scrollable.ensureVisible(
                chipContext,
                alignment: 0.35,
                duration: const Duration(milliseconds: 280),
                curve: Curves.easeOutCubic,
              );
            },
          ),
        );
      },
    );
  }

  Future<void> _startServiceRequest(ServiceListing service) async {
    if (widget.user == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: const Text('Connectez-vous pour envoyer une demande.'),
          action: SnackBarAction(
            label: 'Connexion',
            onPressed: () => Navigator.of(context).maybePop(),
          ),
        ),
      );
      return;
    }

    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => ServiceRequestFormScreen(
          service: service,
          api: ServiceRequestsApi(),
          allServices: _services,
        ),
      ),
    );

    if (!mounted || submitted != true) return;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Votre demande a bien été envoyée.')),
    );

    if (widget.user case final user?) {
      await Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => ServiceRequestsScreen(
            user: user,
            api: ServiceRequestsApi(),
            catalogApi: widget.api,
            onLogout: widget.onLogout ?? () {},
            initialShowPaidTab: false,
          ),
        ),
      );
    }
  }

  Future<void> _openFormationDetails(FormationListing formation) async {
    final enrolled = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => FormationDetailsScreen(
          formation: formation,
          api: FormationEnrollmentsApi(),
          isAuthenticated: widget.user != null,
          initialPhone: widget.user?.phone,
          allFormations: _formations,
        ),
      ),
    );

    if (!mounted || enrolled != true) return;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Inscription enregistrée. Retrouvez-la dans Mes formations.'),
      ),
    );
  }

  Widget _buildEmptyState(bool isServices) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              isServices ? Icons.work_outline : Icons.school_outlined,
              size: 44,
              color: Colors.blueGrey.shade300,
            ),
            const SizedBox(height: 16),
            Text(
              isServices
                  ? 'Aucun service disponible pour le moment.'
                  : 'Aucune formation disponible pour le moment.',
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),
            Text(
              'Revenez bientôt pour découvrir les nouveautés.',
              textAlign: TextAlign.center,
              style: TextStyle(color: Colors.blueGrey.shade300),
            ),
          ],
        ),
      ),
    );
  }
}

class _ServiceCard extends StatelessWidget {
  const _ServiceCard({required this.service, required this.onRequest});

  final ServiceListing service;
  final VoidCallback onRequest;

  @override
  Widget build(BuildContext context) {
    return _CatalogCard(
      title: service.title,
      description: service.description,
      category: service.category.name,
      price: service.price == null ? 'Sur devis' : _formatPrice(service.price!),
      icon: switch (service.icon) {
        'computer' => Icons.computer,
        'palette' => Icons.palette_outlined,
        'code' => Icons.code,
        _ => Icons.auto_awesome_outlined,
      },
      action: OutlinedButton.icon(
        key: Key('request-service-${service.id}'),
        onPressed: onRequest,
        icon: const Icon(Icons.send_outlined),
        label: const Text('Demander ce service'),
      ),
    );
  }
}

class _FormationCard extends StatelessWidget {
  const _FormationCard({required this.formation, required this.onDetails});

  final FormationListing formation;
  final VoidCallback onDetails;

  @override
  Widget build(BuildContext context) {
    return _CatalogCard(
      title: formation.title,
      description: formation.description,
      category: '${formation.module.name} · ${formation.duration}',
      price: _formatPrice(formation.price),
      icon: Icons.school_outlined,
      action: OutlinedButton.icon(
        key: Key('formation-details-${formation.id}'),
        onPressed: onDetails,
        icon: const Icon(Icons.info_outline),
        label: const Text('Détail et inscription'),
      ),
    );
  }
}

class _CatalogCard extends StatelessWidget {
  const _CatalogCard({
    required this.title,
    required this.description,
    required this.category,
    required this.price,
    required this.icon,
    this.action,
  });

  final String title;
  final String description;
  final String category;
  final String price;
  final IconData icon;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              height: 48,
              width: 48,
              decoration: BoxDecoration(
                color: EdcColors.primaryBlue.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Icon(icon, color: EdcColors.primaryBlue),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    category.toUpperCase(),
                    style: Theme.of(context).textTheme.labelSmall?.copyWith(
                      color: EdcColors.primaryBlue,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.6,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    title,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      color: EdcColors.textPrimary,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    description,
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: EdcColors.textMuted),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    price,
                    style: const TextStyle(
                      color: Color(0xFF059669),
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  if (action != null) ...[
                    const SizedBox(height: 12),
                    Align(alignment: Alignment.centerRight, child: action!),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

String _formatPrice(int price) {
  final groupedPrice = price.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
  return '$groupedPrice FCFA';
}
