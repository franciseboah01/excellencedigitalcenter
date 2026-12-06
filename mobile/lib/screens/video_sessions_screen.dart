import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/video_session_item.dart';
import '../services/token_storage.dart';
import '../services/video_sessions_api.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_loading_widget.dart';

class VideoSessionsScreen extends StatefulWidget {
  const VideoSessionsScreen({
    super.key,
    required this.api,
    this.formationId,
    this.formationTitle,
  });

  final VideoSessionsApi api;
  final int? formationId;
  final String? formationTitle;

  @override
  State<VideoSessionsScreen> createState() => _VideoSessionsScreenState();
}

class _VideoSessionsScreenState extends State<VideoSessionsScreen> {
  List<VideoSessionItem> _sessions = [];
  String? _errorMessage;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadSessions();
  }

  Future<void> _loadSessions() async {
    if (!_isLoading) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final sessions = await widget.api.fetchSessions(
        formationId: widget.formationId,
      );
      if (!mounted) return;
      setState(() {
        _sessions = sessions;
        _isLoading = false;
        _errorMessage = null;
      });
    } on VideoSessionsApiException catch (error) {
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

  Future<void> _joinSession(VideoSessionItem session) async {
    final uri = Uri.tryParse(session.meetingUrl);
    if (uri == null) return;
    final opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!opened && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Impossible d’ouvrir le lien de la visioconférence.'),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final title = widget.formationTitle != null
        ? 'Visio · ${widget.formationTitle}'
        : 'Visioconférences';

    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: Text(title)),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? _buildError()
          : _sessions.isEmpty
          ? _buildEmpty()
          : _buildList(),
    );
  }

  Widget _buildList() {
    final upcoming = _sessions.where((item) => !item.isPast).toList();
    final past = _sessions.where((item) => item.isPast).toList();

    return RefreshIndicator(
      onRefresh: _loadSessions,
      child: ListView(
        padding: const EdgeInsets.all(18),
        children: [
          if (upcoming.isNotEmpty) ...[
            const Text(
              'Prochaines séances',
              style: TextStyle(
                color: EdcColors.textPrimary,
                fontSize: 16,
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 10),
            ...upcoming.map(
              (session) => Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _VideoSessionCard(
                  session: session,
                  onJoin: () => _joinSession(session),
                ),
              ),
            ),
          ],
          if (past.isNotEmpty) ...[
            if (upcoming.isNotEmpty) const SizedBox(height: 8),
            const Text(
              'Séances passées',
              style: TextStyle(
                color: EdcColors.textMuted,
                fontSize: 15,
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 10),
            ...past.map(
              (session) => Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _VideoSessionCard(
                  session: session,
                  onJoin: () => _joinSession(session),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildError() {
    if (isEdcOfflineError(_errorMessage)) {
      return EdcOfflineState(
        onRetry: _loadSessions,
        subtitle: _errorMessage!,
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
              size: 42,
              color: EdcColors.textMuted,
            ),
            const SizedBox(height: 14),
            Text(_errorMessage!, textAlign: TextAlign.center),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: _loadSessions,
              icon: const Icon(Icons.refresh),
              label: const Text('Réessayer'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmpty() {
    return RefreshIndicator(
      onRefresh: _loadSessions,
      child: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          const SizedBox(height: 48),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(
                    Icons.videocam_outlined,
                    size: 48,
                    color: EdcColors.primaryBlue,
                  ),
                  const SizedBox(height: 14),
                  Text(
                    'Aucune visioconférence programmée',
                    textAlign: TextAlign.center,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w800,
                      color: EdcColors.deepBlue,
                    ),
                  ),
                  const SizedBox(height: 8),
                  const Text(
                    'Les séances en direct de vos formations payées apparaîtront ici automatiquement.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: EdcColors.textMuted),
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

class _VideoSessionCard extends StatelessWidget {
  const _VideoSessionCard({required this.session, required this.onJoin});

  final VideoSessionItem session;
  final VoidCallback onJoin;

  @override
  Widget build(BuildContext context) {
    final badgeColor = session.isLive
        ? EdcColors.success
        : session.isPast
        ? EdcColors.textMuted
        : EdcColors.primaryBlue;
    final badgeLabel = session.isLive
        ? 'En direct'
        : session.isPast
        ? 'Terminée'
        : 'À venir';

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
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
                    color: badgeColor.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    badgeLabel,
                    style: TextStyle(
                      color: badgeColor,
                      fontWeight: FontWeight.w800,
                      fontSize: 12,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    session.platformLabel,
                    style: const TextStyle(
                      color: EdcColors.primaryBlue,
                      fontWeight: FontWeight.w700,
                      fontSize: 12,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              session.title,
              style: const TextStyle(
                color: EdcColors.textPrimary,
                fontSize: 16,
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              session.formationTitle,
              style: const TextStyle(
                color: EdcColors.primaryBlue,
                fontWeight: FontWeight.w600,
                fontSize: 13,
              ),
            ),
            if (session.scheduledAt case final dt?) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(
                    Icons.event_outlined,
                    size: 16,
                    color: EdcColors.textMuted,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    '${_formatDateTime(dt)} · ${session.durationMinutes} min',
                    style: const TextStyle(
                      color: EdcColors.textMuted,
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ],
            if (session.description case final desc?
                when desc.trim().isNotEmpty) ...[
              const SizedBox(height: 10),
              Text(
                desc,
                style: const TextStyle(
                  color: EdcColors.textPrimary,
                  fontSize: 13.5,
                ),
              ),
            ],
            if (!session.isPast && session.meetingUrl.isNotEmpty) ...[
              const SizedBox(height: 14),
              FilledButton.icon(
                key: Key('join-video-session-${session.id}'),
                onPressed: onJoin,
                style: FilledButton.styleFrom(
                  backgroundColor: session.isLive
                      ? EdcColors.success
                      : EdcColors.primaryBlue,
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(44),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                icon: const Icon(Icons.videocam_rounded, size: 18),
                label: Text(
                  session.isLive
                      ? 'Rejoindre maintenant'
                      : 'Ouvrir le lien de la séance',
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

String _formatDateTime(DateTime dt) {
  final local = dt.toLocal();
  final d = local.day.toString().padLeft(2, '0');
  final m = local.month.toString().padLeft(2, '0');
  final h = local.hour.toString().padLeft(2, '0');
  final min = local.minute.toString().padLeft(2, '0');
  return '$d/$m/${local.year} à $h:$min';
}
