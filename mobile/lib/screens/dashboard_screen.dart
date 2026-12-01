import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/authenticated_user.dart';
import '../models/catalog_item.dart';
import '../models/contact_info.dart';
import '../services/catalog_api.dart';
import '../services/formation_enrollments_api.dart';
import '../services/service_requests_api.dart';
import '../theme/edc_theme.dart';
import 'formation_details_screen.dart';
import 'my_formations_screen.dart';
import 'service_request_form_screen.dart';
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
  int _selectedTab = 0;
  List<ServiceListing> _services = [];
  List<FormationListing> _formations = [];
  ContactInfo _contactInfo = const ContactInfo();
  String? _catalogError;
  bool _isLoadingCatalog = true;
  int? _selectedFormationModuleId;
  int? _selectedServiceCategoryId;
  String _formationSearch = '';
  int _newsFilterIndex = 0;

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
        widget.api.fetchContactInfo(),
      ]);
      if (!mounted) return;
      setState(() {
        _services = results[0] as List<ServiceListing>;
        _formations = results[1] as List<FormationListing>;
        _contactInfo = results[2] as ContactInfo;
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

  void _selectTab(int index) {
    setState(() {
      _selectedTab = index;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: _buildAppBar(),
      body: IndexedStack(
        index: _selectedTab,
        children: [
          _buildHomeTab(context),
          _buildFormationsTab(context),
          _buildServicesTab(context),
          _buildNewsTab(context),
          _buildProfileTab(context),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedTab,
        onDestinationSelected: _selectTab,
        destinations: const [
          NavigationDestination(
            key: Key('nav-home-tab'),
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home),
            label: 'Accueil',
          ),
          NavigationDestination(
            key: Key('nav-formations-tab'),
            icon: Icon(Icons.school_outlined),
            selectedIcon: Icon(Icons.school),
            label: 'Formations',
          ),
          NavigationDestination(
            key: Key('nav-services-tab'),
            icon: Icon(Icons.grid_view_outlined),
            selectedIcon: Icon(Icons.grid_view_rounded),
            label: 'Services',
          ),
          NavigationDestination(
            key: Key('nav-news-tab'),
            icon: Icon(Icons.notifications_outlined),
            selectedIcon: Icon(Icons.notifications),
            label: 'Actualités',
          ),
          NavigationDestination(
            key: Key('nav-profile-tab'),
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person),
            label: 'Profil',
          ),
        ],
      ),
    );
  }

  PreferredSizeWidget _buildAppBar() {
    if (_selectedTab == 0) {
      return AppBar(
        backgroundColor: Colors.white,
        foregroundColor: EdcColors.deepBlue,
        centerTitle: false,
        title: const Row(
          children: [
            EdcLogoBadge(size: 36, fontSize: 13, borderRadius: 10),
            SizedBox(width: 10),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Excellence',
                  style: TextStyle(
                    color: EdcColors.deepBlue,
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    height: 1.05,
                  ),
                ),
                Text(
                  'Digital Center',
                  style: TextStyle(
                    color: EdcColors.primaryBlue,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    height: 1.05,
                  ),
                ),
              ],
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Actualités et notifications',
            onPressed: () => _selectTab(3),
            icon: const Icon(
              Icons.notifications_outlined,
              color: EdcColors.deepBlue,
            ),
          ),
        ],
      );
    }

    final title = switch (_selectedTab) {
      1 => 'Formations',
      2 => 'Nos Services',
      3 => 'Actualités',
      _ => 'Profil / Contact',
    };

    return AppBar(
      title: Text(title),
      actions: [
        if (_selectedTab == 1 || _selectedTab == 2 || _selectedTab == 4)
          IconButton(
            tooltip: 'Actualiser',
            onPressed: _loadCatalogSummary,
            icon: const Icon(Icons.refresh),
          ),
      ],
    );
  }

  Widget _buildHomeTab(BuildContext context) {
    final firstName = widget.user.name.trim().split(' ').first;

    return RefreshIndicator(
      onRefresh: _loadCatalogSummary,
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 720),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(18, 14, 18, 28),
            children: [
              _buildHeroBanner(),
              const SizedBox(height: 20),
              Text(
                'Bonjour, $firstName',
                style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                  color: EdcColors.textPrimary,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'Bienvenue sur votre espace EDC',
                style: TextStyle(color: EdcColors.textMuted, fontSize: 14.5),
              ),
              const SizedBox(height: 18),
              if (_isLoadingCatalog)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 20),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (_catalogError != null)
                _buildCatalogError()
              else
                _buildHomeShortcutGrid(),
              const SizedBox(height: 22),
              Text(
                'Mon espace apprenant',
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                  color: EdcColors.deepBlue,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 12),
              _QuickActionTile(
                key: const Key('dashboard-my-formations-button'),
                icon: Icons.school_rounded,
                iconBg: EdcColors.primaryBlue.withValues(alpha: 0.12),
                iconColor: EdcColors.primaryBlue,
                title: 'Mes formations',
                subtitle: 'Suivez vos demandes d’inscription et leur statut',
                onTap: _openMyFormations,
              ),
              const SizedBox(height: 10),
              _QuickActionTile(
                key: const Key('dashboard-service-requests-button'),
                icon: Icons.receipt_long_rounded,
                iconBg: EdcColors.accentYellow.withValues(alpha: 0.25),
                iconColor: EdcColors.deepBlue,
                title: 'Mes demandes de services',
                subtitle: 'Consultez le suivi de vos demandes numériques',
                onTap: _openServiceRequests,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildHeroBanner() {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: EdcColors.primaryGradient,
        borderRadius: BorderRadius.circular(22),
        boxShadow: [
          BoxShadow(
            color: EdcColors.primaryBlue.withValues(alpha: 0.24),
            blurRadius: 18,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Développez vos compétences numériques',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    height: 1.25,
                  ),
                ),
                const SizedBox(height: 14),
                FilledButton(
                  onPressed: () => _selectTab(1),
                  style: FilledButton.styleFrom(
                    backgroundColor: EdcColors.accentYellow,
                    foregroundColor: EdcColors.deepBlue,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 18,
                      vertical: 10,
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(24),
                    ),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        'Découvrir',
                        style: TextStyle(fontWeight: FontWeight.w800),
                      ),
                      SizedBox(width: 6),
                      Icon(Icons.arrow_forward, size: 17),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Container(
            width: 72,
            height: 72,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(20),
            ),
            child: const Icon(
              Icons.laptop_mac_rounded,
              color: EdcColors.accentYellow,
              size: 40,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHomeShortcutGrid() {
    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: _ColorTile(
                key: const Key('dashboard-formations-summary'),
                backgroundColor: EdcColors.primaryBlue,
                foregroundColor: Colors.white,
                icon: Icons.school_rounded,
                title: 'Nos formations',
                count: '${_formations.length}',
                onTap: () => _selectTab(1),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _ColorTile(
                key: const Key('dashboard-services-summary'),
                backgroundColor: EdcColors.accentYellow,
                foregroundColor: EdcColors.deepBlue,
                icon: Icons.work_rounded,
                title: 'Nos services',
                count: '${_services.length}',
                onTap: () => _selectTab(2),
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: _ColorTile(
                backgroundColor: EdcColors.brightBlue,
                foregroundColor: Colors.white,
                icon: Icons.newspaper_rounded,
                title: 'Actualités',
                onTap: () => _selectTab(3),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _ColorTile(
                backgroundColor: EdcColors.deepBlue,
                foregroundColor: Colors.white,
                icon: Icons.phone_in_talk_rounded,
                title: 'Contact',
                onTap: () => _selectTab(4),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildCatalogError() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.cloud_off_outlined, color: EdcColors.danger),
                const SizedBox(width: 10),
                Expanded(child: Text(_catalogError!)),
              ],
            ),
            const SizedBox(height: 10),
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

  Widget _buildFormationsTab(BuildContext context) {
    if (_isLoadingCatalog) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_catalogError != null) {
      return _buildCenteredError();
    }

    final modules = <int, CatalogCategory>{
      for (final f in _formations) f.module.id: f.module,
    }.values.toList();

    final query = _formationSearch.trim().toLowerCase();
    final filtered = _formations.where((formation) {
      final matchesModule =
          _selectedFormationModuleId == null ||
          formation.module.id == _selectedFormationModuleId;
      final matchesSearch =
          query.isEmpty ||
          formation.title.toLowerCase().contains(query) ||
          formation.description.toLowerCase().contains(query) ||
          formation.module.name.toLowerCase().contains(query);
      return matchesModule && matchesSearch;
    }).toList();

    return RefreshIndicator(
      onRefresh: _loadCatalogSummary,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Nos formations',
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    color: EdcColors.deepBlue,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  onChanged: (value) =>
                      setState(() => _formationSearch = value),
                  decoration: const InputDecoration(
                    hintText: 'Rechercher une formation...',
                    prefixIcon: Icon(
                      Icons.search,
                      color: EdcColors.primaryBlue,
                    ),
                  ),
                ),
              ],
            ),
          ),
          if (modules.isNotEmpty)
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
              child: Row(
                children: [
                  _filterChip(
                    label: 'Tout',
                    selected: _selectedFormationModuleId == null,
                    onTap: () =>
                        setState(() => _selectedFormationModuleId = null),
                  ),
                  for (final module in modules)
                    _filterChip(
                      label: module.name,
                      selected: _selectedFormationModuleId == module.id,
                      onTap: () => setState(
                        () => _selectedFormationModuleId = module.id,
                      ),
                    ),
                ],
              ),
            ),
          Expanded(
            child: filtered.isEmpty
                ? _buildEmptyListing(
                    icon: Icons.school_outlined,
                    message: 'Aucune formation disponible pour le moment.',
                  )
                : ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                    itemCount: filtered.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 12),
                    itemBuilder: (context, index) {
                      final formation = filtered[index];
                      return _FormationRowCard(
                        formation: formation,
                        onTap: () => _openFormationDetails(formation),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }

  Widget _buildServicesTab(BuildContext context) {
    if (_isLoadingCatalog) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_catalogError != null) {
      return _buildCenteredError();
    }

    final categories = <int, CatalogCategory>{
      for (final s in _services) s.category.id: s.category,
    }.values.toList();

    final filtered = _services
        .where(
          (service) =>
              _selectedServiceCategoryId == null ||
              service.category.id == _selectedServiceCategoryId,
        )
        .toList();

    return RefreshIndicator(
      onRefresh: _loadCatalogSummary,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          if (categories.isNotEmpty) ...[
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _filterChip(
                    label: 'Tout',
                    selected: _selectedServiceCategoryId == null,
                    onTap: () =>
                        setState(() => _selectedServiceCategoryId = null),
                  ),
                  for (final category in categories)
                    _filterChip(
                      label: category.name,
                      selected: _selectedServiceCategoryId == category.id,
                      onTap: () => setState(
                        () => _selectedServiceCategoryId = category.id,
                      ),
                    ),
                ],
              ),
            ),
            const SizedBox(height: 12),
          ],
          if (filtered.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 48),
              child: _buildEmptyListing(
                icon: Icons.work_outline,
                message: 'Aucun service disponible pour le moment.',
              ),
            )
          else
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: filtered.length,
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 2,
                mainAxisSpacing: 12,
                crossAxisSpacing: 12,
                childAspectRatio: 0.86,
              ),
              itemBuilder: (context, index) {
                final service = filtered[index];
                return _ServiceGridCard(
                  service: service,
                  onTap: () => _startServiceRequest(service),
                );
              },
            ),
          const SizedBox(height: 18),
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: EdcColors.primaryGradient,
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Un accompagnement personnalisé pour vos projets numériques.',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 12),
                FilledButton.icon(
                  onPressed: _openServiceRequests,
                  style: FilledButton.styleFrom(
                    backgroundColor: EdcColors.accentYellow,
                    foregroundColor: EdcColors.deepBlue,
                  ),
                  icon: const Icon(Icons.receipt_long_rounded, size: 18),
                  label: const Text(
                    'Voir mes demandes',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildNewsTab(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
      children: [
        Row(
          children: [
            _filterChip(
              label: 'Actualités',
              selected: _newsFilterIndex == 0,
              onTap: () => setState(() => _newsFilterIndex = 0),
            ),
            _filterChip(
              label: 'Notifications',
              selected: _newsFilterIndex == 1,
              onTap: () => setState(() => _newsFilterIndex = 1),
            ),
          ],
        ),
        const SizedBox(height: 16),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              children: [
                Container(
                  width: 64,
                  height: 64,
                  decoration: BoxDecoration(
                    color: EdcColors.primaryBlue.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(18),
                  ),
                  child: Icon(
                    _newsFilterIndex == 0
                        ? Icons.campaign_outlined
                        : Icons.notifications_none_rounded,
                    color: EdcColors.primaryBlue,
                    size: 34,
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  _newsFilterIndex == 0
                      ? 'Aucune actualité publiée pour le moment'
                      : 'Aucune notification pour le moment',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: EdcColors.deepBlue,
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  _newsFilterIndex == 0
                      ? 'Les annonces, webinaires et nouvelles sessions EDC apparaîtront ici dès leur publication.'
                      : 'Vous recevrez ici les confirmations d’inscription, messages et alertes de suivi EDC.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: EdcColors.textMuted,
                    height: 1.45,
                  ),
                ),
                const SizedBox(height: 18),
                OutlinedButton.icon(
                  onPressed: () => _selectTab(1),
                  icon: const Icon(Icons.school_outlined),
                  label: const Text('Explorer les formations'),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildProfileTab(BuildContext context) {
    final contact = _contactInfo;

    return RefreshIndicator(
      onRefresh: _loadCatalogSummary,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Row(
                children: [
                  const EdcLogoBadge(size: 56, fontSize: 19, borderRadius: 15),
                  const SizedBox(width: 14),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Excellence',
                          style: TextStyle(
                            color: EdcColors.deepBlue,
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            height: 1.15,
                          ),
                        ),
                        Text(
                          'Digital Center',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            color: EdcColors.primaryBlue,
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            height: 1.15,
                          ),
                        ),
                        SizedBox(height: 4),
                        Text(
                          'Former • Créer • Réussir',
                          style: TextStyle(
                            color: EdcColors.textMuted,
                            fontWeight: FontWeight.w600,
                            fontSize: 12.5,
                          ),
                        ),
                      ],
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
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Informations du compte',
                    style: TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                  const SizedBox(height: 14),
                  _AccountLine(
                    icon: Icons.person_outline,
                    label: widget.user.name,
                  ),
                  const SizedBox(height: 10),
                  _AccountLine(
                    icon: Icons.email_outlined,
                    label: widget.user.email,
                  ),
                  if (widget.user.createdAt case final createdAt?) ...[
                    const SizedBox(height: 10),
                    _AccountLine(
                      icon: Icons.calendar_today_outlined,
                      label: 'Membre depuis ${_formatDate(createdAt)}',
                    ),
                  ],
                ],
              ),
            ),
          ),
          const SizedBox(height: 14),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Contacter EDC',
                    style: TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                  const SizedBox(height: 12),
                  if (contact.isEmpty)
                    const Text(
                      'Les coordonnées de contact EDC seront bientôt disponibles.',
                      style: TextStyle(color: EdcColors.textMuted),
                    )
                  else ...[
                    if (contact.address case final address?) ...[
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFEE2E2),
                          borderRadius: BorderRadius.circular(14),
                        ),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.location_on_rounded,
                              color: Color(0xFFDC2626),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Localisation',
                                    style: TextStyle(
                                      color: Color(0xFF991B1B),
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  Text(
                                    address,
                                    style: const TextStyle(
                                      color: EdcColors.textPrimary,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 10),
                    ],
                    if (contact.email case final email?) ...[
                      _AccountLine(icon: Icons.mail_outline, label: email),
                      const SizedBox(height: 12),
                    ],
                    if (contact.whatsapp != null || contact.phone != null)
                      Row(
                        children: [
                          if (contact.whatsapp case final whatsapp?)
                            Expanded(
                              child: FilledButton.icon(
                                key: const Key('contact-whatsapp-button'),
                                onPressed: () => _openWhatsApp(whatsapp),
                                style: FilledButton.styleFrom(
                                  backgroundColor: const Color(0xFF16A34A),
                                  foregroundColor: Colors.white,
                                  minimumSize: const Size(0, 48),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                ),
                                icon: const Icon(Icons.chat_rounded, size: 19),
                                label: const Text(
                                  'WhatsApp',
                                  style: TextStyle(fontWeight: FontWeight.w700),
                                ),
                              ),
                            ),
                          if (contact.whatsapp != null && contact.phone != null)
                            const SizedBox(width: 10),
                          if (contact.phone case final phone?)
                            Expanded(
                              child: FilledButton.icon(
                                key: const Key('contact-call-button'),
                                onPressed: () => _callPhone(phone),
                                style: FilledButton.styleFrom(
                                  backgroundColor: EdcColors.primaryBlue,
                                  foregroundColor: Colors.white,
                                  minimumSize: const Size(0, 48),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                ),
                                icon: const Icon(Icons.phone_rounded, size: 19),
                                label: const Text(
                                  'Appeler',
                                  style: TextStyle(fontWeight: FontWeight.w700),
                                ),
                              ),
                            ),
                        ],
                      ),
                  ],
                ],
              ),
            ),
          ),
          const SizedBox(height: 18),
          OutlinedButton.icon(
            key: const Key('profile-logout-button'),
            onPressed: widget.onLogout,
            style: OutlinedButton.styleFrom(
              foregroundColor: EdcColors.danger,
              side: const BorderSide(color: EdcColors.danger),
              minimumSize: const Size.fromHeight(50),
            ),
            icon: const Icon(Icons.logout),
            label: const Text('Se déconnecter'),
          ),
        ],
      ),
    );
  }

  Future<void> _openWhatsApp(String rawNumber) async {
    final digits = rawNumber.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) return;

    final uri = Uri.parse('https://wa.me/$digits');
    final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Impossible d’ouvrir WhatsApp ($rawNumber).')),
      );
    }
  }

  Future<void> _callPhone(String rawNumber) async {
    final cleaned = rawNumber.replaceAll(RegExp(r'[^0-9+]'), '');
    if (cleaned.isEmpty) return;

    final uri = Uri(scheme: 'tel', path: cleaned);
    final launched = await launchUrl(uri);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Impossible de lancer l’appel ($rawNumber).')),
      );
    }
  }

  Widget _buildCenteredError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.cloud_off_outlined,
              size: 42,
              color: EdcColors.textMuted,
            ),
            const SizedBox(height: 14),
            Text(_catalogError!, textAlign: TextAlign.center),
            const SizedBox(height: 14),
            OutlinedButton.icon(
              onPressed: _loadCatalogSummary,
              icon: const Icon(Icons.refresh),
              label: const Text('Réessayer'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmptyListing({required IconData icon, required String message}) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 46, color: EdcColors.textMuted),
            const SizedBox(height: 14),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: EdcColors.textPrimary,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 6),
            const Text(
              'Revenez bientôt pour découvrir les nouveautés.',
              textAlign: TextAlign.center,
              style: TextStyle(color: EdcColors.textMuted),
            ),
          ],
        ),
      ),
    );
  }

  Widget _filterChip({
    required String label,
    required bool selected,
    required VoidCallback onTap,
  }) {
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
        onSelected: (_) => onTap(),
      ),
    );
  }

  Future<void> _openFormationDetails(FormationListing formation) async {
    final enrolled = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => FormationDetailsScreen(
          formation: formation,
          api: FormationEnrollmentsApi(),
          isAuthenticated: true,
        ),
      ),
    );

    if (!mounted || enrolled != true) return;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Votre demande d’inscription a bien été envoyée.'),
      ),
    );
  }

  Future<void> _startServiceRequest(ServiceListing service) async {
    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => ServiceRequestFormScreen(
          service: service,
          api: ServiceRequestsApi(),
        ),
      ),
    );

    if (!mounted || submitted != true) return;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Votre demande a bien été envoyée.')),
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

class _ColorTile extends StatelessWidget {
  const _ColorTile({
    super.key,
    required this.backgroundColor,
    required this.foregroundColor,
    required this.icon,
    required this.title,
    required this.onTap,
    this.count,
  });

  final Color backgroundColor;
  final Color foregroundColor;
  final IconData icon;
  final String title;
  final String? count;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: backgroundColor,
      borderRadius: BorderRadius.circular(18),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(18),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Icon(icon, color: foregroundColor, size: 30),
                  if (count != null)
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: foregroundColor.withValues(alpha: 0.16),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        count!,
                        style: TextStyle(
                          color: foregroundColor,
                          fontWeight: FontWeight.w800,
                          fontSize: 13,
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 14),
              Text(
                title,
                style: TextStyle(
                  color: foregroundColor,
                  fontSize: 15.5,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _QuickActionTile extends StatelessWidget {
  const _QuickActionTile({
    super.key,
    required this.icon,
    required this.iconBg,
    required this.iconColor,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final Color iconBg;
  final Color iconColor;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: iconBg,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: iconColor),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        color: EdcColors.textPrimary,
                        fontWeight: FontWeight.w700,
                        fontSize: 15,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      style: const TextStyle(
                        color: EdcColors.textMuted,
                        fontSize: 12.5,
                      ),
                    ),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right, color: EdcColors.textMuted),
            ],
          ),
        ),
      ),
    );
  }
}

class _FormationRowCard extends StatelessWidget {
  const _FormationRowCard({required this.formation, required this.onTap});

  final FormationListing formation;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        key: Key('formation-details-${formation.id}'),
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(15),
          child: Row(
            children: [
              Container(
                width: 52,
                height: 52,
                decoration: BoxDecoration(
                  color: EdcColors.primaryBlue.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Icon(
                  Icons.school_rounded,
                  color: EdcColors.primaryBlue,
                  size: 28,
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      formation.title,
                      style: const TextStyle(
                        color: EdcColors.textPrimary,
                        fontWeight: FontWeight.w700,
                        fontSize: 15.5,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${formation.module.name} · ${formation.duration}',
                      style: const TextStyle(
                        color: EdcColors.textMuted,
                        fontSize: 13,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      '${_formatPrice(formation.price)} FCFA',
                      style: const TextStyle(
                        color: EdcColors.primaryBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 13.5,
                      ),
                    ),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right, color: EdcColors.textMuted),
            ],
          ),
        ),
      ),
    );
  }
}

class _ServiceGridCard extends StatelessWidget {
  const _ServiceGridCard({required this.service, required this.onTap});

  final ServiceListing service;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final icon = switch (service.icon) {
      'computer' => Icons.computer_rounded,
      'palette' => Icons.palette_rounded,
      'code' => Icons.code_rounded,
      _ => Icons.support_agent_rounded,
    };

    return Card(
      child: InkWell(
        key: Key('request-service-${service.id}'),
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: 52,
                height: 52,
                decoration: BoxDecoration(
                  color: EdcColors.primaryBlue.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(15),
                ),
                child: Icon(icon, color: EdcColors.primaryBlue, size: 28),
              ),
              const SizedBox(height: 12),
              Text(
                service.title,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  color: EdcColors.textPrimary,
                  fontWeight: FontWeight.w700,
                  fontSize: 14,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                service.price == null
                    ? 'Sur devis'
                    : '${_formatPrice(service.price!)} FCFA',
                style: const TextStyle(
                  color: EdcColors.primaryBlue,
                  fontWeight: FontWeight.w700,
                  fontSize: 12.5,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _AccountLine extends StatelessWidget {
  const _AccountLine({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(icon, size: 19, color: EdcColors.primaryBlue),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            label,
            style: const TextStyle(color: EdcColors.textPrimary),
          ),
        ),
      ],
    );
  }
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
