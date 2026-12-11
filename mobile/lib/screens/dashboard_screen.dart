import 'dart:async';

import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';

import '../config/app_version.dart';
import '../models/authenticated_user.dart';
import '../models/catalog_item.dart';
import '../models/contact_info.dart';
import '../models/formation_enrollment.dart';
import '../models/home_banner.dart';
import '../models/news_item.dart';
import '../services/auth_api.dart';
import '../services/catalog_api.dart';
import '../services/course_content_api.dart';
import '../services/formation_enrollments_api.dart';
import '../services/payment_api.dart';
import '../services/push_notifications_service.dart';
import '../services/quiz_api.dart';
import '../services/service_requests_api.dart';
import '../services/video_sessions_api.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_cached_image.dart';
import '../widgets/edc_loading_widget.dart';
import '../widgets/in_app_update_dialog.dart';
import 'certificates_screen.dart';
import 'course_content_screen.dart';
import 'edit_profile_screen.dart';
import 'formation_details_screen.dart';
import 'my_formations_screen.dart';
import 'payment_history_screen.dart';
import 'service_request_form_screen.dart';
import 'service_requests_screen.dart';
import 'video_sessions_screen.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({
    super.key,
    required this.user,
    required this.api,
    required this.onLogout,
    this.enableAutoRefresh = true,
  });

  final AuthenticatedUser user;
  final CatalogApi api;
  final VoidCallback onLogout;
  final bool enableAutoRefresh;

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  static const _seenAnnouncementKey = 'edc_seen_announcement_id';
  static const _readNotificationsKeyPrefix = 'edc_read_notification_ids_';
  static const _seenMessageKey = 'edc_seen_message_id';

  late AuthenticatedUser _currentUser;
  int _selectedTab = 0;
  List<ServiceListing> _services = [];
  List<FormationListing> _formations = [];
  List<HomeBannerItem> _banners = [];
  List<AnnouncementItem> _announcements = [];
  List<ClientNotificationItem> _notifications = [];
  List<ChatMessageItem> _messages = [];
  List<FormationEnrollment> _enrollments = [];
  ContactInfo _contactInfo = const ContactInfo();
  String? _catalogError;
  String? _coursesError;
  bool _isLoadingCatalog = true;
  bool _isLoadingCourses = false;
  int? _selectedFormationModuleId;
  int? _selectedServiceCategoryId;
  String _formationSearch = '';
  String _serviceSearch = '';
  int _newsFilterIndex = 0;

  int _lastSeenAnnouncementId = 0;
  Set<int> _readNotificationIds = <int>{};
  int _lastSeenMessageId = 0;

  final _messageController = TextEditingController();
  final _chatScrollController = ScrollController();
  VoidCallback? _chatModalRefresh;
  VoidCallback? _newsModalRefresh;
  bool _isRefreshingActivity = false;
  bool _isNewsModalOpen = false;
  bool _isChatModalOpen = false;
  bool _isSendingMessage = false;
  Timer? _refreshTimer;

  @override
  void initState() {
    super.initState();
    _currentUser = widget.user;
    _initAndLoad();
    PushNotificationsService.instance.onNotificationOpened = (payload) {
      if (!mounted) return;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        unawaited(_handleOpenedPushNotification(payload));
      });
      WidgetsBinding.instance.ensureVisualUpdate();
    };
    PushNotificationsService.instance.consumePendingNotificationOpen();
    if (widget.enableAutoRefresh) {
      PushNotificationsService.instance.onForegroundNotification =
          (title, body) {
            if (!mounted) return;
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text('$title — $body'),
                behavior: SnackBarBehavior.floating,
              ),
            );
            _refreshActivitySilently();
          };
      unawaited(PushNotificationsService.instance.syncDeviceToken());
      _refreshTimer = Timer.periodic(
        const Duration(seconds: 30),
        (_) => _refreshActivitySilently(),
      );
    }
  }

  @override
  void dispose() {
    PushNotificationsService.instance.onForegroundNotification = null;
    PushNotificationsService.instance.onNotificationOpened = null;
    _refreshTimer?.cancel();
    _chatModalRefresh = null;
    _newsModalRefresh = null;
    _chatScrollController.dispose();
    _messageController.dispose();
    super.dispose();
  }

  Future<void> _initAndLoad() async {
    await _loadSeenMarkers();
    await _loadCatalogSummary();
  }

  String get _readNotificationsKey =>
      '$_readNotificationsKeyPrefix${_currentUser.id}';

  String get _userSeenAnnouncementKey =>
      '${_seenAnnouncementKey}_${_currentUser.id}';

  String get _userSeenMessageKey => '${_seenMessageKey}_${_currentUser.id}';

  Future<void> _loadSeenMarkers() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final storedIds = prefs.getStringList(_readNotificationsKey) ?? const [];
      final parsedIds = storedIds
          .map(int.tryParse)
          .whereType<int>()
          .toSet();
      if (!mounted) return;
      setState(() {
        _lastSeenAnnouncementId =
            prefs.getInt(_userSeenAnnouncementKey) ??
            prefs.getInt(_seenAnnouncementKey) ??
            0;
        _readNotificationIds = parsedIds;
        _lastSeenMessageId =
            prefs.getInt(_userSeenMessageKey) ??
            prefs.getInt(_seenMessageKey) ??
            0;
      });
    } catch (_) {
      // Ignore en cas de stockage indisponible.
    }
  }

  Future<void> _markAllNotificationsAsRead() async {
    if (_notifications.isEmpty) return;
    final allIds = <int>{
      ..._readNotificationIds,
      ..._notifications.map((n) => n.id),
    };
    if (mounted) {
      setState(() => _readNotificationIds = allIds);
    }
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setStringList(
        _readNotificationsKey,
        allIds.map((id) => id.toString()).toList(),
      );
    } catch (_) {
      // Ignore en cas de stockage indisponible.
    }
  }

  Future<void> _markNotificationAsRead(int notificationId) async {
    if (_readNotificationIds.contains(notificationId)) {
      return;
    }
    final updated = <int>{..._readNotificationIds, notificationId};
    if (mounted) {
      setState(() => _readNotificationIds = updated);
    }
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setStringList(
        _readNotificationsKey,
        updated.map((id) => id.toString()).toList(),
      );
    } catch (_) {
      // Ignore en cas de stockage indisponible.
    }
  }

  Future<void> _markSubTabAsRead(int subTab) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      if (subTab == 0 && _announcements.isNotEmpty) {
        final maxId = _announcements
            .map((e) => e.id)
            .reduce((a, b) => a > b ? a : b);
        if (maxId > _lastSeenAnnouncementId) {
          await prefs.setInt(_userSeenAnnouncementKey, maxId);
          if (mounted) setState(() => _lastSeenAnnouncementId = maxId);
        }
      } else if (subTab == 2) {
        final adminMessages = _messages.where((m) => m.isFromAdmin).toList();
        if (adminMessages.isNotEmpty) {
          final maxId = adminMessages
              .map((e) => e.id)
              .reduce((a, b) => a > b ? a : b);
          if (maxId > _lastSeenMessageId) {
            await prefs.setInt(_userSeenMessageKey, maxId);
            if (mounted) setState(() => _lastSeenMessageId = maxId);
          }
        }
        await widget.api.markMessagesRead();
      }
    } catch (_) {
      // Ignore en cas de stockage indisponible.
    }
  }

  bool _isUpdateNotificationAlreadyInstalled(ClientNotificationItem notif) {
    if (notif.category != 'update') return false;
    final version = AppVersion.extractVersion('${notif.title} ${notif.body}');
    return version != null && AppVersion.isAlreadyInstalled(version);
  }

  int get _unreadAnnouncementsCount =>
      _announcements.where((a) => a.id > _lastSeenAnnouncementId).length;

  int get _unreadNotificationsCount => _notifications
      .where(
        (n) =>
            !_readNotificationIds.contains(n.id) &&
            !_isUpdateNotificationAlreadyInstalled(n),
      )
      .length;

  int get _unreadMessagesCount => _messages
      .where((m) => m.isFromAdmin && m.id > _lastSeenMessageId)
      .length;

  int get _unreadNewsAndNotificationsCount =>
      _unreadAnnouncementsCount + _unreadNotificationsCount;

  Future<void> _loadEnrollmentsSafely() async {
    if (!mounted) return;
    setState(() {
      _isLoadingCourses = true;
      _coursesError = null;
    });
    try {
      final list = await FormationEnrollmentsApi().fetchMine();
      if (!mounted) return;
      setState(() {
        _enrollments = list;
        _isLoadingCourses = false;
        _coursesError = null;
      });
    } on FormationEnrollmentApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoadingCourses = false;
        _coursesError = error.message;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoadingCourses = false;
        _coursesError = 'Vérifiez votre connexion internet puis réessayez.';
      });
    }
  }

  Future<void> _refreshActivitySilently() async {
    if (!mounted) return;
    _isRefreshingActivity = true;
    _newsModalRefresh?.call();
    try {
      final results = await Future.wait([
        widget.api.fetchAnnouncements(),
        widget.api.fetchNotifications(),
        widget.api.fetchMessages(),
      ]);
      if (!mounted) return;
      setState(() {
        _announcements = results[0] as List<AnnouncementItem>;
        _notifications = results[1] as List<ClientNotificationItem>;
        _messages = results[2] as List<ChatMessageItem>;
        _isRefreshingActivity = false;
      });
      _newsModalRefresh?.call();
      if (_chatModalRefresh != null) {
        _chatModalRefresh?.call();
        await _markSubTabAsRead(2);
      }
    } catch (_) {
      if (!mounted) return;
      _isRefreshingActivity = false;
      _newsModalRefresh?.call();
    }
  }

  Future<void> _handleOpenedPushNotification(
    OpenedPushNotification payload,
  ) async {
    if (!mounted) return;
    final refreshFuture = _refreshActivitySilently();
    final category = payload.category;

    if (category == 'message') {
      if (!_isChatModalOpen) {
        unawaited(_openChatScreen());
      }
      await refreshFuture;
      return;
    }

    final targetSubTab = category == 'actualite' ? 0 : 1;
    unawaited(_openNewsAndNotifications(initialSubTab: targetSubTab));
    await refreshFuture;
    if (!mounted) return;

    if (targetSubTab == 1 && payload.hasReadableContent) {
      final normalizedTitle = (payload.title ?? '').trim().toLowerCase();
      final normalizedBody = (payload.body ?? '').trim().toLowerCase();
      final existsInList = _notifications.any((item) {
        final sameTitle =
            normalizedTitle.isNotEmpty &&
            item.title.trim().toLowerCase() == normalizedTitle;
        final sameBody =
            normalizedBody.isNotEmpty &&
            item.body.trim().toLowerCase() == normalizedBody;
        return sameTitle || sameBody;
      });
      if (!existsInList) {
        await showDialog<void>(
          context: context,
          builder: (dialogContext) => AlertDialog(
            title: Text(payload.title ?? 'Notification EDC'),
            content: Text(payload.body ?? ''),
            actions: [
              FilledButton(
                onPressed: () => Navigator.of(dialogContext).pop(),
                child: const Text('Fermer'),
              ),
            ],
          ),
        );
      }
    }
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
        widget.api.fetchAnnouncements(),
        widget.api.fetchNotifications(),
        widget.api.fetchMessages(),
        widget.api.fetchBanners(),
      ]);
      if (!mounted) return;
      setState(() {
        _services = results[0] as List<ServiceListing>;
        _formations = results[1] as List<FormationListing>;
        _contactInfo = results[2] as ContactInfo;
        _announcements = results[3] as List<AnnouncementItem>;
        _notifications = results[4] as List<ClientNotificationItem>;
        _messages = results[5] as List<ChatMessageItem>;
        _banners = results[6] as List<HomeBannerItem>;
        _isLoadingCatalog = false;
        _catalogError = null;
      });
      _newsModalRefresh?.call();
      _chatModalRefresh?.call();
      unawaited(_loadEnrollmentsSafely());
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
    if (index == 3 && _enrollments.isEmpty && !_isLoadingCourses) {
      unawaited(_loadEnrollmentsSafely());
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: _buildAppBar(),
      body: IndexedStack(
        index: _selectedTab,
        children: [
          TickerMode(enabled: _selectedTab == 0, child: _buildHomeTab(context)),
          TickerMode(
            enabled: _selectedTab == 1,
            child: _buildFormationsTab(context),
          ),
          TickerMode(
            enabled: _selectedTab == 2,
            child: _buildServicesTab(context),
          ),
          TickerMode(
            enabled: _selectedTab == 3,
            child: _buildMyCoursesTab(context),
          ),
          TickerMode(
            enabled: _selectedTab == 4,
            child: _buildProfileTab(context),
          ),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedTab,
        onDestinationSelected: _selectTab,
        destinations: [
          const NavigationDestination(
            key: Key('nav-home-tab'),
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home),
            label: 'Accueil',
          ),
          const NavigationDestination(
            key: Key('nav-formations-tab'),
            icon: Icon(Icons.school_outlined),
            selectedIcon: Icon(Icons.school),
            label: 'Formations',
          ),
          const NavigationDestination(
            key: Key('nav-services-tab'),
            icon: Icon(Icons.grid_view_outlined),
            selectedIcon: Icon(Icons.grid_view_rounded),
            label: 'Services',
          ),
          const NavigationDestination(
            key: Key('nav-courses-tab'),
            icon: Icon(Icons.menu_book_outlined),
            selectedIcon: Icon(Icons.menu_book_rounded),
            label: 'Mes cours',
          ),
          NavigationDestination(
            key: const Key('nav-profile-tab'),
            icon: _BadgeIcon(
              icon: Icons.person_outline,
              count: _unreadMessagesCount,
            ),
            selectedIcon: _BadgeIcon(
              icon: Icons.person,
              count: _unreadMessagesCount,
            ),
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
            key: const Key('home-notification-bell'),
            tooltip: 'Actualités et notifications',
            onPressed: () {
              final targetSubTab = _unreadNotificationsCount > 0 ? 1 : 0;
              _openNewsAndNotifications(initialSubTab: targetSubTab);
            },
            icon: _BadgeIcon(
              icon: Icons.notifications_outlined,
              color: EdcColors.deepBlue,
              count: _unreadNewsAndNotificationsCount,
            ),
          ),
        ],
      );
    }

    final title = switch (_selectedTab) {
      1 => 'Nos Formations',
      2 => 'Nos Services',
      3 => 'Mes cours',
      _ => 'Profil / Contact',
    };

    return AppBar(
      title: Text(title),
      actions: [
        IconButton(
          tooltip: 'Actualiser',
          onPressed: _selectedTab == 3
              ? _loadEnrollmentsSafely
              : _loadCatalogSummary,
          icon: const Icon(Icons.refresh),
        ),
      ],
    );
  }

  String _formatFirstName(String fullName) {
    final raw = fullName.trim().split(RegExp(r'\s+')).first;
    if (raw.isEmpty) return '';
    if (raw == raw.toUpperCase() && raw.length > 1) {
      return raw[0].toUpperCase() + raw.substring(1).toLowerCase();
    }
    return raw;
  }

  Widget _buildHomeTab(BuildContext context) {
    final firstName = _formatFirstName(_currentUser.name);
    final activeCourse = _enrollments
        .where((e) => e.accessGranted)
        .firstOrNull;

    return RefreshIndicator(
      onRefresh: () async {
        await Future.wait([_loadCatalogSummary(), _loadEnrollmentsSafely()]);
      },
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 720),
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Flexible(
                              child: Text(
                                'Bonjour, $firstName',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: Theme.of(context)
                                    .textTheme
                                    .titleLarge
                                    ?.copyWith(
                                      color: EdcColors.textPrimary,
                                      fontWeight: FontWeight.w900,
                                    ),
                              ),
                            ),
                            const SizedBox(width: 6),
                            const Text('👋', style: TextStyle(fontSize: 20)),
                          ],
                        ),
                        const SizedBox(height: 2),
                        const Text(
                          'Prêt à avancer aujourd’hui ?',
                          style: TextStyle(
                            color: EdcColors.textMuted,
                            fontSize: 13.5,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 5,
                    ),
                    decoration: BoxDecoration(
                      color: EdcColors.primaryBlue.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: const Text(
                      'Espace EDC',
                      style: TextStyle(
                        color: EdcColors.primaryBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 11.5,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              _buildHeroBanner(),
              if (activeCourse != null) ...[
                const SizedBox(height: 14),
                _buildContinueFormationCard(activeCourse),
              ],
              const SizedBox(height: 16),
              if (_isLoadingCatalog)
                const EdcAnimatedLoader(
                  message: 'Chargement de votre espace EDC...',
                  compact: true,
                )
              else if (_catalogError != null)
                _buildCatalogError()
              else
                _buildHomeShortcutGrid(),
              const SizedBox(height: 18),
              Text(
                'Mon espace apprenant',
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                  color: EdcColors.deepBlue,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: _CompactSpaceCard(
                      key: const Key('dashboard-my-formations-button'),
                      icon: Icons.school_rounded,
                      iconBg: EdcColors.primaryBlue.withValues(alpha: 0.12),
                      iconColor: EdcColors.primaryBlue,
                      title: 'Mes formations',
                      onTap: _openMyFormations,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _CompactSpaceCard(
                      key: const Key('dashboard-service-requests-button'),
                      icon: Icons.receipt_long_rounded,
                      iconBg: EdcColors.accentYellow.withValues(alpha: 0.28),
                      iconColor: EdcColors.deepBlue,
                      title: 'Mes demandes',
                      onTap: _openServiceRequests,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: _CompactSpaceCard(
                      key: const Key('dashboard-certificates-button'),
                      icon: Icons.workspace_premium_rounded,
                      iconBg: EdcColors.success.withValues(alpha: 0.14),
                      iconColor: EdcColors.success,
                      title: 'Certificats',
                      onTap: _openCertificates,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _CompactSpaceCard(
                      key: const Key('dashboard-video-sessions-button'),
                      icon: Icons.videocam_rounded,
                      iconBg: EdcColors.primaryBlue.withValues(alpha: 0.12),
                      iconColor: EdcColors.primaryBlue,
                      title: 'Visioconférences',
                      onTap: _openVideoSessions,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildContinueFormationCard(FormationEnrollment enrollment) {
    return Container(
      key: const Key('dashboard-continue-formation-card'),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: EdcColors.primaryBlue.withValues(alpha: 0.25),
        ),
        boxShadow: [
          BoxShadow(
            color: EdcColors.deepBlue.withValues(alpha: 0.06),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.play_circle_filled_rounded,
                size: 16,
                color: EdcColors.primaryBlue,
              ),
              const SizedBox(width: 6),
              const Text(
                'CONTINUER MA FORMATION',
                style: TextStyle(
                  color: EdcColors.primaryBlue,
                  fontWeight: FontWeight.w800,
                  fontSize: 11,
                  letterSpacing: 0.6,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            enrollment.formation.title,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              color: EdcColors.textPrimary,
              fontWeight: FontWeight.w800,
              fontSize: 15.5,
            ),
          ),
          if (enrollment.formation.module.name.isNotEmpty) ...[
            const SizedBox(height: 2),
            Text(
              enrollment.formation.module.name,
              style: const TextStyle(
                color: EdcColors.textMuted,
                fontSize: 12.5,
              ),
            ),
          ],
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: () {
                Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => CourseContentScreen(
                      formationId: enrollment.formation.id,
                      formationTitle: enrollment.formation.title,
                      api: CourseContentApi(),
                    ),
                  ),
                );
              },
              style: FilledButton.styleFrom(
                backgroundColor: EdcColors.accentYellow,
                foregroundColor: EdcColors.deepBlue,
                minimumSize: const Size.fromHeight(42),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              icon: const Icon(Icons.menu_book_rounded, size: 18),
              label: const Text(
                'Reprendre mon cours →',
                style: TextStyle(fontWeight: FontWeight.w800),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _onBannerTap(HomeBannerItem banner) async {
    if (banner.targetType == 'formation' && banner.formationId != null) {
      final match = _formations
          .where((f) => f.id == banner.formationId)
          .firstOrNull;
      if (match != null) {
        await _openFormationDetails(match);
      } else {
        _selectTab(1);
      }
      return;
    }

    if (banner.targetType == 'service' && banner.serviceId != null) {
      final match = _services
          .where((s) => s.id == banner.serviceId)
          .firstOrNull;
      if (match != null) {
        await _startServiceRequest(match);
      } else {
        _selectTab(2);
      }
      return;
    }

    if (banner.actionUrl != null && banner.actionUrl!.isNotEmpty) {
      final uri = Uri.tryParse(banner.actionUrl!);
      if (uri != null) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      }
      return;
    }

    _selectTab(1);
  }

  Widget _buildHeroBanner() {
    if (_banners.isNotEmpty) {
      return _DynamicBannerCarousel(
        banners: _banners,
        onTap: _onBannerTap,
        enableAutoScroll: widget.enableAutoRefresh,
      );
    }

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
                title: 'Formations',
                subtitle: 'Voir le catalogue',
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
                title: 'Services',
                subtitle: 'Devis & prestations',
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
                subtitle: 'Annonces & alertes',
                onTap: () => _openNewsAndNotifications(initialSubTab: 0),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _ColorTile(
                backgroundColor: EdcColors.deepBlue,
                foregroundColor: Colors.white,
                icon: Icons.phone_in_talk_rounded,
                title: 'Contacter EDC',
                subtitle: 'WhatsApp & Chat',
                onTap: () => _selectTab(4),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildCatalogError() {
    return EdcOfflineState(
      onRetry: _loadCatalogSummary,
      subtitle: _catalogError ?? 'Vérifiez votre connexion internet.',
      retryButtonKey: const Key('dashboard-retry-button'),
    );
  }

  Widget _buildFormationsTab(BuildContext context) {
    if (_isLoadingCatalog) {
      return const EdcAnimatedLoader(
        message: 'Chargement des formations...',
      );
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
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          _buildTopShortcutButton(
            key: const Key('formations-tab-my-formations-button'),
            icon: Icons.school_rounded,
            label: 'Voir mes formations',
            onPressed: _openMyFormations,
          ),
          const SizedBox(height: 12),
          TextField(
            onChanged: (value) => setState(() => _formationSearch = value),
            decoration: const InputDecoration(
              hintText: 'Rechercher une formation...',
              prefixIcon: Icon(Icons.search, color: EdcColors.primaryBlue),
            ),
          ),
          if (modules.isNotEmpty) ...[
            const SizedBox(height: 12),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _AutoScrollChip(
                    label: 'Tout',
                    selected: _selectedFormationModuleId == null,
                    onTap: () =>
                        setState(() => _selectedFormationModuleId = null),
                  ),
                  for (final module in modules)
                    _AutoScrollChip(
                      label: module.name,
                      selected: _selectedFormationModuleId == module.id,
                      onTap: () => setState(
                        () => _selectedFormationModuleId = module.id,
                      ),
                    ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 14),
          if (filtered.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 40),
              child: _buildEmptyListing(
                icon: Icons.school_outlined,
                message: 'Aucune formation disponible pour le moment.',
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
                mainAxisExtent: 238,
              ),
              itemBuilder: (context, index) {
                final formation = filtered[index];
                return _FormationGridCard(
                  formation: formation,
                  onTap: () => _openFormationDetails(formation),
                );
              },
            ),
        ],
      ),
    );
  }

  Widget _buildServicesTab(BuildContext context) {
    if (_isLoadingCatalog) {
      return const EdcAnimatedLoader(
        message: 'Chargement des services...',
      );
    }
    if (_catalogError != null) {
      return _buildCenteredError();
    }

    final categories = <int, CatalogCategory>{
      for (final s in _services) s.category.id: s.category,
    }.values.toList();

    final query = _serviceSearch.trim().toLowerCase();
    final filtered = _services.where((service) {
      final matchesCategory =
          _selectedServiceCategoryId == null ||
          service.category.id == _selectedServiceCategoryId;
      final matchesSearch =
          query.isEmpty ||
          service.title.toLowerCase().contains(query) ||
          service.description.toLowerCase().contains(query) ||
          service.category.name.toLowerCase().contains(query);
      return matchesCategory && matchesSearch;
    }).toList();

    return RefreshIndicator(
      onRefresh: _loadCatalogSummary,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          _buildTopShortcutButton(
            key: const Key('services-tab-my-requests-button'),
            icon: Icons.receipt_long_rounded,
            label: 'Voir mes demandes',
            onPressed: _openServiceRequests,
          ),
          const SizedBox(height: 12),
          TextField(
            onChanged: (value) => setState(() => _serviceSearch = value),
            decoration: const InputDecoration(
              hintText: 'Rechercher un service...',
              prefixIcon: Icon(Icons.search, color: EdcColors.primaryBlue),
            ),
          ),
          if (categories.isNotEmpty) ...[
            const SizedBox(height: 12),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _AutoScrollChip(
                    label: 'Tout',
                    selected: _selectedServiceCategoryId == null,
                    onTap: () =>
                        setState(() => _selectedServiceCategoryId = null),
                  ),
                  for (final category in categories)
                    _AutoScrollChip(
                      label: category.name,
                      selected: _selectedServiceCategoryId == category.id,
                      onTap: () => setState(
                        () => _selectedServiceCategoryId = category.id,
                      ),
                    ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 14),
          if (filtered.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 40),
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
                mainAxisExtent: 238,
              ),
              itemBuilder: (context, index) {
                final service = filtered[index];
                return _ServiceGridCard(
                  service: service,
                  onTap: () => _startServiceRequest(service),
                );
              },
            ),
        ],
      ),
    );
  }

  Widget _buildTopShortcutButton({
    Key? key,
    required IconData icon,
    required String label,
    required VoidCallback onPressed,
  }) {
    return FilledButton.icon(
      key: key,
      onPressed: onPressed,
      style: FilledButton.styleFrom(
        backgroundColor: EdcColors.accentYellow,
        foregroundColor: EdcColors.deepBlue,
        minimumSize: const Size.fromHeight(46),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      ),
      icon: Icon(icon, size: 20),
      label: Text(
        label,
        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
      ),
    );
  }

  Widget _buildMyCoursesTab(BuildContext context) {
    final accessibleCourses = _enrollments
        .where((e) => e.accessGranted)
        .toList();

    if (_isLoadingCourses && _enrollments.isEmpty) {
      return const EdcAnimatedLoader(message: 'Chargement de vos cours...');
    }

    if (_coursesError != null && _enrollments.isEmpty) {
      return RefreshIndicator(
        onRefresh: _loadEnrollmentsSafely,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
          children: [
            EdcOfflineState(
              onRetry: _loadEnrollmentsSafely,
              subtitle: _coursesError!,
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _loadEnrollmentsSafely,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          _buildTopShortcutButton(
            icon: Icons.school_rounded,
            label: 'Voir toutes mes formations',
            onPressed: _openMyFormations,
          ),
          const SizedBox(height: 16),
          if (accessibleCourses.isEmpty)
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
                      child: const Icon(
                        Icons.menu_book_rounded,
                        color: EdcColors.primaryBlue,
                        size: 34,
                      ),
                    ),
                    const SizedBox(height: 14),
                    const Text(
                      'Aucun cours débloqué pour le moment',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: EdcColors.deepBlue,
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Inscrivez-vous à une formation et effectuez un premier paiement pour accéder immédiatement aux cours, ressources et quiz.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: EdcColors.textMuted, height: 1.45),
                    ),
                    const SizedBox(height: 16),
                    FilledButton.icon(
                      onPressed: () => _selectTab(1),
                      style: FilledButton.styleFrom(
                        backgroundColor: EdcColors.primaryBlue,
                        foregroundColor: Colors.white,
                      ),
                      icon: const Icon(Icons.explore_outlined, size: 18),
                      label: const Text('Découvrir les formations'),
                    ),
                  ],
                ),
              ),
            )
          else
            for (final enrollment in accessibleCourses) ...[
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  enrollment.formation.title,
                                  style: const TextStyle(
                                    color: EdcColors.textPrimary,
                                    fontSize: 15.5,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  '${enrollment.formation.module.name} · ${enrollment.formation.duration}',
                                  style: const TextStyle(
                                    color: EdcColors.textMuted,
                                    fontSize: 13,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 9,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: const Color(0xFFECFDF5),
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: const Text(
                              '✓ Accès actif',
                              style: TextStyle(
                                color: Color(0xFF047857),
                                fontWeight: FontWeight.w700,
                                fontSize: 11.5,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      Material(
                        color: Colors.transparent,
                        borderRadius: BorderRadius.circular(14),
                        clipBehavior: Clip.antiAlias,
                        child: Ink(
                          decoration: const BoxDecoration(
                            gradient: EdcColors.primaryGradient,
                          ),
                          child: InkWell(
                            onTap: () {
                              Navigator.of(context).push(
                                MaterialPageRoute<void>(
                                  builder: (_) => CourseContentScreen(
                                    formationId: enrollment.formation.id,
                                    formationTitle: enrollment.formation.title,
                                    api: CourseContentApi(),
                                  ),
                                ),
                              );
                            },
                            child: const Padding(
                              padding: EdgeInsets.symmetric(
                                horizontal: 16,
                                vertical: 13,
                              ),
                              child: Row(
                                children: [
                                  Icon(
                                    Icons.menu_book_rounded,
                                    color: Colors.white,
                                    size: 20,
                                  ),
                                  SizedBox(width: 10),
                                  Expanded(
                                    child: Text(
                                      'Accéder aux cours',
                                      style: TextStyle(
                                        color: Colors.white,
                                        fontWeight: FontWeight.w800,
                                        fontSize: 15,
                                      ),
                                    ),
                                  ),
                                  Icon(
                                    Icons.arrow_forward_rounded,
                                    color: Colors.white,
                                    size: 19,
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 12),
            ],
        ],
      ),
    );
  }

  Future<void> _openNewsAndNotifications({int initialSubTab = 0}) async {
    final targetTab = initialSubTab == 1 ? 1 : 0;
    if (_isNewsModalOpen) {
      setState(() => _newsFilterIndex = targetTab);
      _newsModalRefresh?.call();
      if (targetTab == 0) {
        unawaited(_markSubTabAsRead(0));
      }
      return;
    }

    _isNewsModalOpen = true;
    _newsFilterIndex = targetTab;
    if (_newsFilterIndex == 0) {
      unawaited(_markSubTabAsRead(0));
    }
    if (!_isRefreshingActivity) {
      unawaited(_refreshActivitySilently());
    }

    try {
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(
          builder: (pageContext) => StatefulBuilder(
            builder: (ctx, setModalState) {
              _newsModalRefresh = () {
                if (ctx.mounted) setModalState(() {});
              };
              final annLabel = _unreadAnnouncementsCount > 0
                  ? 'Actualités ($_unreadAnnouncementsCount)'
                  : 'Actualités';
              final notifLabel = _unreadNotificationsCount > 0
                  ? 'Notifications ($_unreadNotificationsCount)'
                  : 'Notifications';

              return Scaffold(
                backgroundColor: EdcColors.background,
                appBar: AppBar(
                  title: const Text('Actualités & Notifications'),
                  actions: [
                    IconButton(
                      tooltip: 'Actualiser',
                      onPressed: () async {
                        await _loadCatalogSummary();
                        if (ctx.mounted) setModalState(() {});
                      },
                      icon: const Icon(Icons.refresh),
                    ),
                  ],
                ),
                body: Column(
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
                      child: Row(
                        children: [
                          Expanded(
                            child: _AutoScrollChip(
                              label: annLabel,
                              selected: _newsFilterIndex == 0,
                              onTap: () {
                                setState(() => _newsFilterIndex = 0);
                                setModalState(() {});
                                unawaited(_markSubTabAsRead(0));
                              },
                            ),
                          ),
                          Expanded(
                            child: _AutoScrollChip(
                              label: notifLabel,
                              selected: _newsFilterIndex == 1,
                              onTap: () {
                                setState(() => _newsFilterIndex = 1);
                                setModalState(() {});
                              },
                            ),
                          ),
                        ],
                      ),
                    ),
                    Expanded(
                      child: RefreshIndicator(
                        onRefresh: () async {
                          await _loadCatalogSummary();
                          if (ctx.mounted) setModalState(() {});
                        },
                        child: ListView(
                          padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
                          children: [
                            if (_newsFilterIndex == 0)
                              _buildAnnouncementsList()
                            else
                              _buildNotificationsList(
                                modalContext: pageContext,
                                onAfterTap: () {
                                  if (ctx.mounted) setModalState(() {});
                                },
                              ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              );
            },
          ),
        ),
      );
    } finally {
      _newsModalRefresh = null;
      _isNewsModalOpen = false;
    }
  }

  Future<void> _openChatScreen() async {
    if (_isChatModalOpen) return;
    _isChatModalOpen = true;
    unawaited(_markSubTabAsRead(2));

    try {
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(
          builder: (pageContext) => StatefulBuilder(
            builder: (ctx, setModalState) {
              _chatModalRefresh = () {
                if (ctx.mounted) setModalState(() {});
              };
              return Scaffold(
                backgroundColor: EdcColors.background,
                appBar: AppBar(
                  title: const Text('Chat avec EDC'),
                  actions: [
                    IconButton(
                      tooltip: 'Actualiser',
                      onPressed: () async {
                        await _refreshActivitySilently();
                        if (ctx.mounted) setModalState(() {});
                      },
                      icon: const Icon(Icons.refresh),
                    ),
                  ],
                ),
                body: _buildMessagesView(
                  onMessageSent: () {
                    if (ctx.mounted) setModalState(() {});
                  },
                ),
              );
            },
          ),
        ),
      );
    } finally {
      _chatModalRefresh = null;
      _isChatModalOpen = false;
    }
  }

  Widget _buildAnnouncementsList() {
    if ((_isLoadingCatalog || _isRefreshingActivity) &&
        _announcements.isEmpty) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 48),
        child: Column(
          children: [
            CircularProgressIndicator(color: EdcColors.primaryBlue),
            SizedBox(height: 14),
            Text(
              'Chargement des actualités…',
              style: TextStyle(color: EdcColors.textMuted),
            ),
          ],
        ),
      );
    }
    if (_catalogError != null && _announcements.isEmpty) {
      return EdcOfflineState(
        onRetry: _loadCatalogSummary,
        subtitle: _catalogError!,
      );
    }
    if (_announcements.isEmpty) {
      return Card(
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
                child: const Icon(
                  Icons.campaign_outlined,
                  color: EdcColors.primaryBlue,
                  size: 34,
                ),
              ),
              const SizedBox(height: 16),
              const Text(
                'Aucune actualité publiée pour le moment',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: EdcColors.deepBlue,
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Les annonces, webinaires et nouvelles sessions EDC apparaîtront ici dès leur publication.',
                textAlign: TextAlign.center,
                style: TextStyle(color: EdcColors.textMuted, height: 1.45),
              ),
            ],
          ),
        ),
      );
    }

    return Column(
      children: [
        for (final item in _announcements) ...[
          Builder(
            builder: (context) {
              final url = _extractUrl(item.actionUrl, item.body);
              return Card(
                child: InkWell(
                  onTap: url != null ? () => _openExternalLink(url) : null,
                  borderRadius: BorderRadius.circular(16),
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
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
                                item.type.toUpperCase(),
                                style: const TextStyle(
                                  color: EdcColors.primaryBlue,
                                  fontSize: 11,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
                            const Spacer(),
                            if (item.publishedAt case final date?)
                              Text(
                                _formatDate(date),
                                style: const TextStyle(
                                  color: EdcColors.textMuted,
                                  fontSize: 12,
                                ),
                              ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Text(
                          item.title,
                          style: const TextStyle(
                            color: EdcColors.deepBlue,
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          item.body,
                          style: const TextStyle(
                            color: EdcColors.textPrimary,
                            height: 1.45,
                          ),
                        ),
                        if (url != null) ...[
                          const SizedBox(height: 12),
                          Align(
                            alignment: Alignment.centerLeft,
                            child: TextButton.icon(
                              onPressed: () => _openExternalLink(url),
                              icon: const Icon(Icons.open_in_new, size: 17),
                              label: const Text('Ouvrir le lien'),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
              );
            },
          ),
          const SizedBox(height: 12),
        ],
      ],
    );
  }

  Widget _buildNotificationsList({
    BuildContext? modalContext,
    VoidCallback? onAfterTap,
  }) {
    if ((_isLoadingCatalog || _isRefreshingActivity) &&
        _notifications.isEmpty) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 48),
        child: Column(
          children: [
            CircularProgressIndicator(color: EdcColors.primaryBlue),
            SizedBox(height: 14),
            Text(
              'Chargement de vos notifications…',
              style: TextStyle(color: EdcColors.textMuted),
            ),
          ],
        ),
      );
    }
    if (_catalogError != null && _notifications.isEmpty) {
      return EdcOfflineState(
        onRetry: _loadCatalogSummary,
        subtitle: _catalogError!,
      );
    }
    if (_notifications.isEmpty) {
      return Card(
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
                child: const Icon(
                  Icons.notifications_none_rounded,
                  color: EdcColors.primaryBlue,
                  size: 34,
                ),
              ),
              const SizedBox(height: 16),
              const Text(
                'Aucune notification pour le moment',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: EdcColors.deepBlue,
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Vous recevrez ici les alertes de nouvelles formations, services et mises à jour de vos demandes.',
                textAlign: TextAlign.center,
                style: TextStyle(color: EdcColors.textMuted, height: 1.45),
              ),
            ],
          ),
        ),
      );
    }

    return Column(
      children: [
        if (_unreadNotificationsCount > 0) ...[
          Align(
            alignment: Alignment.centerRight,
            child: TextButton.icon(
              key: const Key('mark-all-notifications-read-button'),
              onPressed: () async {
                await _markAllNotificationsAsRead();
                onAfterTap?.call();
              },
              icon: const Icon(Icons.done_all_rounded, size: 17),
              label: const Text(
                'Tout marquer comme lu',
                style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
              ),
            ),
          ),
          const SizedBox(height: 4),
        ],
        for (final notif in _notifications) ...[
          Builder(
            builder: (context) {
              final url = _extractUrl(notif.actionUrl, notif.body);
              final isUpdateInstalled =
                  _isUpdateNotificationAlreadyInstalled(notif);
              final isUnread =
                  !_readNotificationIds.contains(notif.id) &&
                  !isUpdateInstalled;
              return Card(
                key: Key('notification-card-${notif.id}'),
                color: isUnread ? const Color(0xFFEFF6FF) : Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(16),
                  side: BorderSide(
                    color: isUnread
                        ? EdcColors.primaryBlue.withValues(alpha: 0.35)
                        : EdcColors.border,
                  ),
                ),
                child: InkWell(
                  onTap: () {
                    _handleNotificationTap(
                      notif,
                      url,
                      modalContext: modalContext,
                    );
                    onAfterTap?.call();
                  },
                  borderRadius: BorderRadius.circular(16),
                  child: Padding(
                    padding: const EdgeInsets.all(15),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          width: 44,
                          height: 44,
                          decoration: BoxDecoration(
                            color: _notificationColor(
                              notif.category,
                            ).withValues(alpha: isUnread ? 0.18 : 0.10),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Icon(
                            _notificationIcon(notif.category),
                            color: _notificationColor(notif.category),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  if (isUnread) ...[
                                    Container(
                                      width: 8,
                                      height: 8,
                                      margin: const EdgeInsets.only(right: 6),
                                      decoration: const BoxDecoration(
                                        color: EdcColors.primaryBlue,
                                        shape: BoxShape.circle,
                                      ),
                                    ),
                                  ],
                                  Expanded(
                                    child: Text(
                                      notif.title,
                                      style: TextStyle(
                                        color: EdcColors.textPrimary,
                                        fontWeight: isUnread
                                            ? FontWeight.w800
                                            : FontWeight.w500,
                                        fontSize: 14.5,
                                      ),
                                    ),
                                  ),
                                  if (notif.createdAt case final date?)
                                    Text(
                                      _formatDate(date),
                                      style: TextStyle(
                                        color: isUnread
                                            ? EdcColors.primaryBlue
                                            : EdcColors.textMuted,
                                        fontWeight: isUnread
                                            ? FontWeight.w700
                                            : FontWeight.w400,
                                        fontSize: 11.5,
                                      ),
                                    ),
                                ],
                              ),
                              const SizedBox(height: 4),
                              Text(
                                notif.body,
                                style: TextStyle(
                                  color: isUnread
                                      ? EdcColors.textPrimary
                                      : EdcColors.textMuted,
                                  fontWeight: isUnread
                                      ? FontWeight.w600
                                      : FontWeight.w400,
                                  height: 1.4,
                                ),
                              ),
                              if (isUpdateInstalled) ...[
                                const SizedBox(height: 8),
                                Container(
                                  key: Key(
                                    'notification-update-installed-${notif.id}',
                                  ),
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 10,
                                    vertical: 4,
                                  ),
                                  decoration: BoxDecoration(
                                    color: EdcColors.success.withValues(
                                      alpha: 0.12,
                                    ),
                                    borderRadius: BorderRadius.circular(999),
                                  ),
                                  child: const Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Icon(
                                        Icons.check_circle_rounded,
                                        size: 14,
                                        color: EdcColors.success,
                                      ),
                                      SizedBox(width: 5),
                                      Text(
                                        'Déjà installée (v${AppVersion.current})',
                                        style: TextStyle(
                                          color: Color(0xFF047857),
                                          fontWeight: FontWeight.w700,
                                          fontSize: 12,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ] else if (notif.category == 'update' &&
                                  url != null) ...[
                                const SizedBox(height: 8),
                                const Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(
                                      Icons.system_update_rounded,
                                      size: 15,
                                      color: EdcColors.primaryBlue,
                                    ),
                                    SizedBox(width: 5),
                                    Text(
                                      'Installer la mise à jour',
                                      style: TextStyle(
                                        color: EdcColors.primaryBlue,
                                        fontWeight: FontWeight.w700,
                                        fontSize: 12.5,
                                      ),
                                    ),
                                  ],
                                ),
                              ] else if (url != null) ...[
                                const SizedBox(height: 8),
                                const Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(
                                      Icons.open_in_new,
                                      size: 15,
                                      color: EdcColors.primaryBlue,
                                    ),
                                    SizedBox(width: 4),
                                    Text(
                                      'Ouvrir le lien',
                                      style: TextStyle(
                                        color: EdcColors.primaryBlue,
                                        fontWeight: FontWeight.w700,
                                        fontSize: 12.5,
                                      ),
                                    ),
                                  ],
                                ),
                              ] else if (notif.category == 'message') ...[
                                const SizedBox(height: 8),
                                const Text(
                                  'Ouvrir la messagerie →',
                                  style: TextStyle(
                                    color: EdcColors.primaryBlue,
                                    fontWeight: FontWeight.w700,
                                    fontSize: 12.5,
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            },
          ),
          const SizedBox(height: 10),
        ],
      ],
    );
  }

  Widget _buildMessagesView({VoidCallback? onMessageSent}) {
    return Column(
      children: [
        Expanded(
          child: RefreshIndicator(
            onRefresh: _refreshActivitySilently,
            child: _messages.isEmpty
                ? ListView(
                    padding: const EdgeInsets.all(24),
                    children: [
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Column(
                            children: [
                              Container(
                                width: 64,
                                height: 64,
                                decoration: BoxDecoration(
                                  color: EdcColors.primaryBlue.withValues(
                                    alpha: 0.1,
                                  ),
                                  borderRadius: BorderRadius.circular(18),
                                ),
                                child: const Icon(
                                  Icons.forum_outlined,
                                  color: EdcColors.primaryBlue,
                                  size: 32,
                                ),
                              ),
                              const SizedBox(height: 14),
                              const Text(
                                'Discuter avec l’équipe EDC',
                                style: TextStyle(
                                  color: EdcColors.deepBlue,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 16,
                                ),
                              ),
                              const SizedBox(height: 6),
                              const Text(
                                'Envoyez un message ci-dessous, un administrateur vous répondra directement ici.',
                                textAlign: TextAlign.center,
                                style: TextStyle(color: EdcColors.textMuted),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  )
                : ListView.separated(
                    controller: _chatScrollController,
                    reverse: true,
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 16),
                    itemCount: _messages.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (context, index) {
                      final msg = _messages[_messages.length - 1 - index];
                      final url = _extractUrl(null, msg.body);
                      final align = msg.isFromAdmin
                          ? Alignment.centerLeft
                          : Alignment.centerRight;

                      return Align(
                        alignment: align,
                        child: ConstrainedBox(
                          constraints: BoxConstraints(
                            maxWidth: MediaQuery.of(context).size.width * 0.78,
                          ),
                          child: InkWell(
                            onTap: url != null
                                ? () => _openExternalLink(url)
                                : null,
                            borderRadius: BorderRadius.circular(16),
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 14,
                                vertical: 11,
                              ),
                              decoration: BoxDecoration(
                                color: msg.isFromAdmin
                                    ? Colors.white
                                    : EdcColors.primaryBlue,
                                borderRadius: BorderRadius.circular(16),
                                border: msg.isFromAdmin
                                    ? Border.all(color: EdcColors.border)
                                    : null,
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  if (msg.isFromAdmin) ...[
                                    const Text(
                                      'EDC · Administration',
                                      style: TextStyle(
                                        color: EdcColors.primaryBlue,
                                        fontWeight: FontWeight.w800,
                                        fontSize: 11.5,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                  ],
                                  Text(
                                    msg.body,
                                    style: TextStyle(
                                      color: msg.isFromAdmin
                                          ? EdcColors.textPrimary
                                          : Colors.white,
                                      height: 1.4,
                                    ),
                                  ),
                                  if (url != null) ...[
                                    const SizedBox(height: 6),
                                    Text(
                                      'Ouvrir le lien ↗',
                                      style: TextStyle(
                                        color: msg.isFromAdmin
                                            ? EdcColors.primaryBlue
                                            : EdcColors.accentYellow,
                                        fontWeight: FontWeight.w700,
                                        fontSize: 12,
                                      ),
                                    ),
                                  ],
                                  if (msg.createdAt case final date?) ...[
                                    const SizedBox(height: 4),
                                    Text(
                                      _formatDateTime(date),
                                      style: TextStyle(
                                        color: msg.isFromAdmin
                                            ? EdcColors.textMuted
                                            : Colors.white70,
                                        fontSize: 10.5,
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          ),
                        ),
                      );
                    },
                  ),
          ),
        ),
        Container(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 14),
          decoration: const BoxDecoration(
            color: Colors.white,
            border: Border(top: BorderSide(color: EdcColors.border)),
          ),
          child: Row(
            children: [
              Expanded(
                child: TextField(
                  key: const Key('chat-message-input'),
                  controller: _messageController,
                  textCapitalization: TextCapitalization.sentences,
                  minLines: 1,
                  maxLines: 3,
                  decoration: const InputDecoration(
                    hintText: 'Écrire un message à EDC...',
                    contentPadding: EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 11,
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              IconButton.filled(
                key: const Key('chat-send-button'),
                onPressed: _isSendingMessage
                    ? null
                    : () async {
                        await _sendChatMessage();
                        onMessageSent?.call();
                      },
                style: IconButton.styleFrom(
                  backgroundColor: EdcColors.primaryBlue,
                  foregroundColor: Colors.white,
                  minimumSize: const Size(48, 48),
                ),
                icon: _isSendingMessage
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.send_rounded),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Future<void> _sendChatMessage() async {
    final text = _messageController.text.trim();
    if (text.isEmpty) return;

    setState(() => _isSendingMessage = true);
    try {
      final created = await widget.api.sendMessage(text);
      if (!mounted) return;
      _messageController.clear();
      setState(() {
        _messages = [..._messages, created];
        _isSendingMessage = false;
      });
      if (_chatScrollController.hasClients) {
        unawaited(
          _chatScrollController.animateTo(
            0,
            duration: const Duration(milliseconds: 220),
            curve: Curves.easeOut,
          ),
        );
      }
    } on CatalogApiException catch (error) {
      if (!mounted) return;
      setState(() => _isSendingMessage = false);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.message)));
    }
  }

  void _handleNotificationTap(
    ClientNotificationItem notif,
    String? url, {
    BuildContext? modalContext,
  }) {
    unawaited(_markNotificationAsRead(notif.id));

    if (notif.category == 'update' && url != null) {
      unawaited(_handleUpdateNotificationTap(notif, url));
      return;
    }

    if (url != null) {
      _openExternalLink(url);
      return;
    }

    switch (notif.category) {
      case 'message':
        _openChatScreen();
      case 'paiement':
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => PaymentHistoryScreen(api: PaymentApi()),
          ),
        );
      case 'inscription':
        _openMyFormations();
      case 'demande':
        _openServiceRequests();
      case 'formation':
        if (modalContext != null && modalContext.mounted) {
          Navigator.of(modalContext).pop();
        }
        _selectTab(1);
      case 'service':
        if (modalContext != null && modalContext.mounted) {
          Navigator.of(modalContext).pop();
        }
        _selectTab(2);
      default:
        break;
    }
  }

  String? _extractUrl(String? explicitUrl, String body) {
    if (explicitUrl != null && explicitUrl.isNotEmpty) {
      return explicitUrl;
    }
    final match = RegExp(r'https?://[^\s<>"]+').firstMatch(body);
    return match?.group(0);
  }

  Future<void> _openExternalLink(String rawUrl) async {
    final uri = Uri.tryParse(rawUrl);
    if (uri == null) return;

    final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Impossible d’ouvrir le lien : $rawUrl')),
      );
    }
  }

  Future<void> _handleUpdateNotificationTap(
    ClientNotificationItem notif,
    String fallbackUrl,
  ) async {
    final policy = await AuthApi().fetchVersionPolicy();
    if (!mounted) return;

    final notifVersion = AppVersion.extractVersion(
      '${notif.title} ${notif.body}',
    );
    final latestVersion = policy?.latestAppVersion ?? notifVersion;
    final effectiveUrl =
        (policy != null && policy.updateUrl.trim().isNotEmpty)
        ? policy.updateUrl.trim()
        : fallbackUrl;

    if (latestVersion != null && AppVersion.isAlreadyInstalled(latestVersion)) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Votre application EDC est déjà à jour (v${AppVersion.current}).',
          ),
        ),
      );
      return;
    }

    await startInAppOrExternalUpdate(
      context,
      versionLabel: latestVersion ?? 'nouvelle',
      updateUrl: effectiveUrl,
      barrierDismissible: true,
    );
  }

  IconData _notificationIcon(String category) {
    return switch (category) {
      'formation' => Icons.school_rounded,
      'service' => Icons.work_rounded,
      'inscription' => Icons.check_circle_rounded,
      'demande' => Icons.receipt_long_rounded,
      'paiement' => Icons.payments_rounded,
      'update' => Icons.system_update_rounded,
      'annonce' => Icons.campaign_rounded,
      'message' => Icons.forum_rounded,
      _ => Icons.notifications_rounded,
    };
  }

  Color _notificationColor(String category) {
    return switch (category) {
      'formation' => EdcColors.primaryBlue,
      'service' => const Color(0xFFD97706),
      'inscription' => const Color(0xFF059669),
      'paiement' => EdcColors.success,
      'update' => EdcColors.primaryBlue,
      'demande' => EdcColors.brightBlue,
      'annonce' => const Color(0xFF7C3AED),
      'message' => const Color(0xFF0284C7),
      _ => EdcColors.deepBlue,
    };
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
                  Row(
                    children: [
                      const Expanded(
                        child: Text(
                          'Informations du compte',
                          style: TextStyle(
                            color: EdcColors.deepBlue,
                            fontWeight: FontWeight.w800,
                            fontSize: 15,
                          ),
                        ),
                      ),
                      Tooltip(
                        message: 'Modifier mon profil',
                        child: Material(
                          color: const Color(0xFFEFF6FF),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                            side: const BorderSide(color: Color(0xFFBFDBFE)),
                          ),
                          child: InkWell(
                            key: const Key('edit-profile-button'),
                            onTap: _openEditProfile,
                            borderRadius: BorderRadius.circular(10),
                            child: const Padding(
                              padding: EdgeInsets.all(8),
                              child: Icon(
                                Icons.edit_outlined,
                                size: 18,
                                color: EdcColors.primaryBlue,
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  _AccountLine(
                    icon: Icons.person_outline,
                    label: _currentUser.name,
                  ),
                  const SizedBox(height: 10),
                  _AccountLine(
                    icon: Icons.email_outlined,
                    label: _currentUser.email,
                  ),
                  const SizedBox(height: 10),
                  _AccountLine(
                    icon: Icons.phone_outlined,
                    label: _currentUser.phone ?? 'Téléphone non renseigné',
                  ),
                  if (_currentUser.createdAt case final createdAt?) ...[
                    const SizedBox(height: 10),
                    _AccountLine(
                      icon: Icons.calendar_today_outlined,
                      label: 'Membre depuis ${_formatDate(createdAt)}',
                    ),
                  ],
                  const SizedBox(height: 16),
                  OutlinedButton.icon(
                    key: const Key('profile-payment-history-button'),
                    onPressed: () {
                      Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) =>
                              PaymentHistoryScreen(api: PaymentApi()),
                        ),
                      );
                    },
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size.fromHeight(44),
                    ),
                    icon: const Icon(Icons.payments_outlined, size: 19),
                    label: const Text('Historique des paiements'),
                  ),
                  const SizedBox(height: 10),
                  OutlinedButton.icon(
                    key: const Key('profile-news-button'),
                    onPressed: () => _openNewsAndNotifications(
                      initialSubTab: _unreadNotificationsCount > 0 ? 1 : 0,
                    ),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size.fromHeight(44),
                    ),
                    icon: _BadgeIcon(
                      icon: Icons.newspaper_outlined,
                      color: EdcColors.primaryBlue,
                      count: _unreadNewsAndNotificationsCount,
                    ),
                    label: const Text('Actualités & Notifications'),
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
                    if (contact.whatsapp != null || contact.phone != null)
                      const SizedBox(height: 10),
                    Row(
                      children: [
                        if (contact.email case final email?) ...[
                          Expanded(
                            child: FilledButton.icon(
                              key: const Key('contact-email-button'),
                              onPressed: () => _openEmail(email),
                              style: FilledButton.styleFrom(
                                backgroundColor: EdcColors.deepBlue,
                                foregroundColor: Colors.white,
                                minimumSize: const Size(0, 48),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                              icon: const Icon(
                                Icons.mail_outline_rounded,
                                size: 19,
                              ),
                              label: const Text(
                                'E-mail',
                                style: TextStyle(fontWeight: FontWeight.w700),
                              ),
                            ),
                          ),
                          const SizedBox(width: 10),
                        ],
                        Expanded(
                          child: FilledButton.icon(
                            key: const Key('contact-chat-button'),
                            onPressed: _openChatScreen,
                            style: FilledButton.styleFrom(
                              backgroundColor: EdcColors.accentYellow,
                              foregroundColor: EdcColors.deepBlue,
                              minimumSize: const Size(0, 48),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                            ),
                            icon: _BadgeIcon(
                              icon: Icons.forum_rounded,
                              color: EdcColors.deepBlue,
                              count: _unreadMessagesCount,
                            ),
                            label: const Text(
                              'Chat',
                              style: TextStyle(fontWeight: FontWeight.w800),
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

  Future<void> _openEditProfile() async {
    final result = await Navigator.of(context).push<Object?>(
      MaterialPageRoute<Object?>(
        builder: (_) =>
            EditProfileScreen(user: _currentUser, api: AuthApi()),
      ),
    );

    if (!mounted || result == null) return;
    if (result == 'deleted') {
      widget.onLogout();
      return;
    }
    if (result is! AuthenticatedUser) return;
    setState(() => _currentUser = result);
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Votre profil a bien été mis à jour.')),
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

  Future<void> _openEmail(String rawEmail) async {
    final cleaned = rawEmail.trim();
    if (cleaned.isEmpty) return;

    final uri = Uri(scheme: 'mailto', path: cleaned);
    final launched = await launchUrl(uri);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Impossible d’ouvrir l’application mail ($cleaned).'),
        ),
      );
    }
  }

  Widget _buildCenteredError() {
    return EdcOfflineState(
      onRetry: _loadCatalogSummary,
      subtitle: _catalogError ?? 'Vérifiez votre connexion internet.',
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

  Future<void> _openFormationDetails(FormationListing formation) async {
    FormationEnrollment? existing;
    for (final item in _enrollments) {
      if (item.formation.id == formation.id) {
        existing = item;
        break;
      }
    }

    final changed = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => FormationDetailsScreen(
          formation: formation,
          api: FormationEnrollmentsApi(),
          isAuthenticated: true,
          initialPhone: _currentUser.phone,
          existingEnrollment: existing,
          allFormations: _formations,
        ),
      ),
    );

    if (!mounted || changed != true) return;
    unawaited(_loadEnrollmentsSafely());

    if (existing == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Inscription enregistrée. Retrouvez-la dans Mes formations.',
          ),
        ),
      );
    }
  }

  Future<void> _startServiceRequest(ServiceListing service) async {
    final submitted = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => ServiceRequestFormScreen(
          service: service,
          api: ServiceRequestsApi(),
          allServices: _services,
          initialPhone: _currentUser.phone,
        ),
      ),
    );

    if (!mounted || submitted != true) return;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Votre demande a bien été envoyée.')),
    );
    _openServiceRequests(initialShowPaidTab: false);
  }

  void _openServiceRequests({bool? initialShowPaidTab}) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => ServiceRequestsScreen(
          user: _currentUser,
          api: ServiceRequestsApi(),
          catalogApi: widget.api,
          onLogout: widget.onLogout,
          initialShowPaidTab: initialShowPaidTab,
        ),
      ),
    );
  }

  Future<void> _openMyFormations() async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => MyFormationsScreen(
          user: _currentUser,
          api: FormationEnrollmentsApi(),
          catalogApi: widget.api,
          onLogout: widget.onLogout,
        ),
      ),
    );
    if (mounted) {
      unawaited(_loadEnrollmentsSafely());
    }
  }

  void _openCertificates() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => CertificatesScreen(api: QuizApi()),
      ),
    );
  }

  void _openVideoSessions() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => VideoSessionsScreen(api: VideoSessionsApi()),
      ),
    );
  }
}

class _BadgeIcon extends StatelessWidget {
  const _BadgeIcon({required this.icon, required this.count, this.color});

  final IconData icon;
  final int count;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return Stack(
      clipBehavior: Clip.none,
      children: [
        Icon(icon, color: color),
        if (count > 0)
          Positioned(
            right: -6,
            top: -5,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
              constraints: const BoxConstraints(minWidth: 17, minHeight: 17),
              decoration: BoxDecoration(
                color: EdcColors.danger,
                borderRadius: BorderRadius.circular(10),
              ),
              alignment: Alignment.center,
              child: Text(
                count > 99 ? '99+' : '$count',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 10,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ),
      ],
    );
  }
}

class _AutoScrollChip extends StatelessWidget {
  const _AutoScrollChip({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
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
          onTap();
          Scrollable.ensureVisible(
            context,
            alignment: 0.35,
            duration: const Duration(milliseconds: 280),
            curve: Curves.easeOutCubic,
          );
        },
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
    this.subtitle,
    this.count,
  });

  final Color backgroundColor;
  final Color foregroundColor;
  final IconData icon;
  final String title;
  final String? subtitle;
  final String? count;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 108,
      child: Material(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(18),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(18),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: foregroundColor.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Icon(icon, color: foregroundColor, size: 22),
                    ),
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
                            fontSize: 12.5,
                          ),
                        ),
                      ),
                  ],
                ),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: foregroundColor,
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        height: 1.15,
                      ),
                    ),
                    if (subtitle != null) ...[
                      const SizedBox(height: 2),
                      Text(
                        subtitle!,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          color: foregroundColor.withValues(alpha: 0.82),
                          fontSize: 11.5,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _CompactSpaceCard extends StatelessWidget {
  const _CompactSpaceCard({
    super.key,
    required this.icon,
    required this.iconBg,
    required this.iconColor,
    required this.title,
    required this.onTap,
  });

  final IconData icon;
  final Color iconBg;
  final Color iconColor;
  final String title;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: EdgeInsets.zero,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 13),
          child: Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: iconBg,
                  borderRadius: BorderRadius.circular(11),
                ),
                child: Icon(icon, color: iconColor, size: 20),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: EdcColors.textPrimary,
                    fontWeight: FontWeight.w700,
                    fontSize: 13,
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

class _FormationGridCard extends StatelessWidget {
  const _FormationGridCard({required this.formation, required this.onTap});

  final FormationListing formation;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final imageUrl = formation.imageUrl;
    final hasImage = imageUrl != null && imageUrl.isNotEmpty;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        key: Key('formation-details-${formation.id}'),
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SizedBox(
              height: 92,
              child: hasImage
                  ? EdcCachedImage(
                      url: imageUrl,
                      fit: BoxFit.cover,
                      alignment: Alignment.center,
                      cacheWidth: 480,
                      placeholder: Container(color: const Color(0xFFEFF4FF)),
                      errorBuilder: (_) =>
                          _fallbackBanner(Icons.school_rounded),
                    )
                  : _fallbackBanner(Icons.school_rounded),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(10, 10, 10, 8),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(
                      formation.title,
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: EdcColors.textPrimary,
                        fontWeight: FontWeight.w800,
                        fontSize: 13.5,
                        height: 1.2,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      formation.duration,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: EdcColors.textMuted,
                        fontSize: 11.5,
                      ),
                    ),
                    const SizedBox(height: 6),
                    if (formation.hasPromo) ...[
                      _promoPill(formation.discountPercent!),
                      const SizedBox(height: 3),
                      Text(
                        '${_formatPrice(formation.originalPrice!)} FCFA',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: EdcColors.textMuted,
                          decoration: TextDecoration.lineThrough,
                          fontSize: 11,
                        ),
                      ),
                    ],
                    Text(
                      '${_formatPrice(formation.price)} FCFA',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: EdcColors.primaryBlue,
                        fontWeight: FontWeight.w900,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _promoPill(int discountPercent) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(
        color: EdcColors.accentYellow,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        '-$discountPercent% PROMO',
        style: const TextStyle(
          color: EdcColors.deepBlue,
          fontWeight: FontWeight.w900,
          fontSize: 10,
        ),
      ),
    );
  }

  Widget _fallbackBanner(IconData iconData) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [
            EdcColors.primaryBlue.withValues(alpha: 0.12),
            EdcColors.primaryBlue.withValues(alpha: 0.05),
          ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      alignment: Alignment.center,
      child: Container(
        width: 50,
        height: 50,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(
              color: EdcColors.primaryBlue.withValues(alpha: 0.12),
              blurRadius: 8,
            ),
          ],
        ),
        child: Icon(iconData, color: EdcColors.primaryBlue, size: 28),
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
    final imageUrl = service.imageUrl;
    final hasImage = imageUrl != null && imageUrl.isNotEmpty;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        key: Key('request-service-${service.id}'),
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SizedBox(
              height: 92,
              child: hasImage
                  ? EdcCachedImage(
                      url: imageUrl,
                      fit: BoxFit.cover,
                      alignment: Alignment.center,
                      cacheWidth: 480,
                      placeholder: Container(color: const Color(0xFFEFF4FF)),
                      errorBuilder: (_) => _fallbackBanner(icon),
                    )
                  : _fallbackBanner(icon),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(10, 10, 10, 8),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(
                      service.title,
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: EdcColors.textPrimary,
                        fontWeight: FontWeight.w800,
                        fontSize: 13.5,
                        height: 1.2,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      service.category.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: EdcColors.textMuted,
                        fontSize: 11.5,
                      ),
                    ),
                    const SizedBox(height: 6),
                    if (service.hasPromo) ...[
                      _promoPill(service.discountPercent!),
                      const SizedBox(height: 3),
                      Text(
                        '${_formatPrice(service.originalPrice!)} FCFA',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: EdcColors.textMuted,
                          decoration: TextDecoration.lineThrough,
                          fontSize: 11,
                        ),
                      ),
                    ],
                    Text(
                      service.price == null
                          ? 'Sur devis'
                          : '${_formatPrice(service.price!)} FCFA',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: EdcColors.primaryBlue,
                        fontWeight: FontWeight.w900,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _promoPill(int discountPercent) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(
        color: EdcColors.accentYellow,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        '-$discountPercent% PROMO',
        style: const TextStyle(
          color: EdcColors.deepBlue,
          fontWeight: FontWeight.w900,
          fontSize: 10,
        ),
      ),
    );
  }

  Widget _fallbackBanner(IconData iconData) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [
            EdcColors.primaryBlue.withValues(alpha: 0.12),
            EdcColors.primaryBlue.withValues(alpha: 0.05),
          ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      alignment: Alignment.center,
      child: Container(
        width: 50,
        height: 50,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(
              color: EdcColors.primaryBlue.withValues(alpha: 0.12),
              blurRadius: 8,
            ),
          ],
        ),
        child: Icon(iconData, color: EdcColors.primaryBlue, size: 28),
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

String _formatDateTime(DateTime date) {
  final localDate = date.toLocal();
  final day = localDate.day.toString().padLeft(2, '0');
  final month = localDate.month.toString().padLeft(2, '0');
  final hour = localDate.hour.toString().padLeft(2, '0');
  final minute = localDate.minute.toString().padLeft(2, '0');
  return '$day/$month/${localDate.year} $hour:$minute';
}

String _formatPrice(int price) {
  return price.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
}

class _DynamicBannerCarousel extends StatefulWidget {
  const _DynamicBannerCarousel({
    required this.banners,
    required this.onTap,
    required this.enableAutoScroll,
  });

  final List<HomeBannerItem> banners;
  final Future<void> Function(HomeBannerItem banner) onTap;
  final bool enableAutoScroll;

  @override
  State<_DynamicBannerCarousel> createState() => _DynamicBannerCarouselState();
}

class _DynamicBannerCarouselState extends State<_DynamicBannerCarousel> {
  late final PageController _controller;
  Timer? _autoScrollTimer;
  int _currentIndex = 0;

  @override
  void initState() {
    super.initState();
    _controller = PageController();
    _startAutoScroll();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _precacheBannerImages();
  }

  @override
  void didUpdateWidget(covariant _DynamicBannerCarousel oldWidget) {
    super.didUpdateWidget(oldWidget);
    _precacheBannerImages();
    if (oldWidget.banners.length != widget.banners.length) {
      if (_currentIndex >= widget.banners.length) {
        _currentIndex = 0;
      }
      _startAutoScroll();
    }
  }

  void _precacheBannerImages() {
    for (final banner in widget.banners) {
      final url = banner.imageUrl;
      if (url != null && url.isNotEmpty) {
        EdcImageCache.prewarm(url);
      }
    }
  }

  void _startAutoScroll() {
    _autoScrollTimer?.cancel();
    if (!widget.enableAutoScroll || widget.banners.length <= 1) {
      return;
    }
    _autoScrollTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      if (!mounted || !_controller.hasClients || widget.banners.length <= 1) {
        return;
      }
      final next = (_currentIndex + 1) % widget.banners.length;
      _controller.animateToPage(
        next,
        duration: const Duration(milliseconds: 420),
        curve: Curves.easeInOut,
      );
    });
  }

  @override
  void dispose() {
    _autoScrollTimer?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        SizedBox(
          height: 204,
          child: PageView.builder(
            controller: _controller,
            allowImplicitScrolling: true,
            itemCount: widget.banners.length,
            onPageChanged: (index) => setState(() => _currentIndex = index),
            itemBuilder: (context, index) {
              final banner = widget.banners[index];
              return _BannerSlide(
                key: ValueKey('banner-slide-${banner.id}'),
                banner: banner,
                onTap: () => widget.onTap(banner),
              );
            },
          ),
        ),
        if (widget.banners.length > 1)
          Padding(
            padding: const EdgeInsets.only(top: 10),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: List.generate(widget.banners.length, (i) {
                final active = i == _currentIndex;
                return AnimatedContainer(
                  duration: const Duration(milliseconds: 220),
                  margin: const EdgeInsets.symmetric(horizontal: 3),
                  height: 7,
                  width: active ? 22 : 7,
                  decoration: BoxDecoration(
                    color: active
                        ? EdcColors.primaryBlue
                        : EdcColors.primaryBlue.withValues(alpha: 0.25),
                    borderRadius: BorderRadius.circular(10),
                  ),
                );
              }),
            ),
          ),
      ],
    );
  }
}

class _BannerSlide extends StatefulWidget {
  const _BannerSlide({super.key, required this.banner, required this.onTap});

  final HomeBannerItem banner;
  final VoidCallback onTap;

  @override
  State<_BannerSlide> createState() => _BannerSlideState();
}

class _BannerSlideState extends State<_BannerSlide>
    with AutomaticKeepAliveClientMixin {
  @override
  bool get wantKeepAlive => true;

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final banner = widget.banner;
    final hasImage = banner.imageUrl != null && banner.imageUrl!.isNotEmpty;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 2),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(22),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          key: Key('home-banner-${banner.id}'),
          onTap: widget.onTap,
          child: Stack(
            fit: StackFit.expand,
            children: [
              // Fond dégradé bleu EDC permanent pour éviter tout flash gris
              Container(
                decoration: const BoxDecoration(
                  gradient: EdcColors.primaryGradient,
                ),
              ),
              if (hasImage)
                EdcCachedImage(
                  url: banner.imageUrl!,
                  fit: BoxFit.cover,
                  alignment: Alignment.center,
                  cacheWidth: 960,
                  errorBuilder: (_) => const SizedBox.shrink(),
                ),
              if (hasImage)
                Container(
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      begin: Alignment.centerLeft,
                      end: Alignment.centerRight,
                      colors: [
                        EdcColors.deepBlue.withValues(alpha: 0.88),
                        EdcColors.deepBlue.withValues(alpha: 0.35),
                      ],
                    ),
                  ),
                ),
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    FractionallySizedBox(
                      widthFactor: hasImage ? 0.62 : 1.0,
                      alignment: Alignment.centerLeft,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (banner.hasDiscount)
                            Container(
                              margin: const EdgeInsets.only(bottom: 5),
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 3,
                              ),
                              decoration: BoxDecoration(
                                color: EdcColors.accentYellow,
                                borderRadius: BorderRadius.circular(14),
                              ),
                              child: Text(
                                'PROMO -${banner.discountPercent}%',
                                style: const TextStyle(
                                  color: EdcColors.deepBlue,
                                  fontWeight: FontWeight.w900,
                                  fontSize: 11,
                                ),
                              ),
                            ),
                          Text(
                            banner.title,
                            maxLines: 3,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              height: 1.15,
                            ),
                          ),
                          if (banner.subtitle != null &&
                              banner.subtitle!.isNotEmpty)
                            Padding(
                              padding: const EdgeInsets.only(top: 4),
                              child: Text(
                                banner.subtitle!,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  color: Colors.white.withValues(alpha: 0.92),
                                  fontSize: 11.5,
                                  height: 1.15,
                                ),
                              ),
                            ),
                        ],
                      ),
                    ),
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 14,
                            vertical: 7,
                          ),
                          decoration: BoxDecoration(
                            color: EdcColors.accentYellow,
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                banner.ctaLabel,
                                style: const TextStyle(
                                  color: EdcColors.deepBlue,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 12.5,
                                ),
                              ),
                              const SizedBox(width: 4),
                              const Icon(
                                Icons.arrow_forward,
                                size: 15,
                                color: EdcColors.deepBlue,
                              ),
                            ],
                          ),
                        ),
                        if (banner.hasDiscount &&
                            banner.originalPrice != null &&
                            banner.discountedPrice != null) ...[
                          const SizedBox(width: 8),
                          Flexible(
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 9,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: EdcColors.deepBlue.withValues(
                                  alpha: 0.78,
                                ),
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    '${_formatPrice(banner.originalPrice!)} F',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      color: Colors.white.withValues(
                                        alpha: 0.78,
                                      ),
                                      decoration: TextDecoration.lineThrough,
                                      decorationColor: Colors.white,
                                      fontSize: 10.5,
                                    ),
                                  ),
                                  Text(
                                    '${_formatPrice(banner.discountedPrice!)} F',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      color: EdcColors.accentYellow,
                                      fontWeight: FontWeight.w900,
                                      fontSize: 13,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
