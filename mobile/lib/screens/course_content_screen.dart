import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/course_content.dart';
import '../services/course_content_api.dart';
import '../services/quiz_api.dart';
import '../services/token_storage.dart';
import '../services/video_sessions_api.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_youtube_player.dart';
import 'course_reader_screen.dart';
import 'quiz_screen.dart';
import 'video_sessions_screen.dart';

class CourseContentScreen extends StatefulWidget {
  const CourseContentScreen({
    super.key,
    required this.formationId,
    required this.formationTitle,
    required this.api,
    this.youtubePlayerBuilder,
  });

  final int formationId;
  final String formationTitle;
  final CourseContentApi api;
  final Widget Function(String videoId, String title)? youtubePlayerBuilder;

  @override
  State<CourseContentScreen> createState() => _CourseContentScreenState();
}

class _CourseContentScreenState extends State<CourseContentScreen> {
  CourseContentData? _course;
  String? _errorMessage;
  bool _isLoading = true;
  int _selectedSectionIndex = 0;
  int? _activeVideoResourceId;
  final Set<int> _togglingIds = {};

  static const _sections = [
    (code: 'cours', label: 'Cours', icon: Icons.menu_book_rounded),
    (
      code: 'ressource',
      label: 'Fichiers',
      icon: Icons.description_outlined,
    ),
    (code: 'lecon', label: 'Vidéos', icon: Icons.play_circle_outline_rounded),
    (code: 'exercice', label: 'Exercices', icon: Icons.assignment_outlined),
  ];

  final ScrollController _tabsScrollController = ScrollController();
  late final List<GlobalKey> _tabKeys = List.generate(
    _sections.length,
    (_) => GlobalKey(),
  );

  @override
  void initState() {
    super.initState();
    _loadCourse();
  }

  @override
  void dispose() {
    _tabsScrollController.dispose();
    super.dispose();
  }

  void _selectSection(int index) {
    setState(() {
      _selectedSectionIndex = index;
      _activeVideoResourceId = null;
    });

    WidgetsBinding.instance.addPostFrameCallback((_) {
      final ctx = _tabKeys[index].currentContext;
      if (ctx != null) {
        Scrollable.ensureVisible(
          ctx,
          duration: const Duration(milliseconds: 240),
          curve: Curves.easeOut,
          alignment: 0.5,
        );
      }
    });
  }

  Future<void> _loadCourse() async {
    if (!_isLoading) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final course = await widget.api.fetchCourse(widget.formationId);
      if (!mounted) return;
      setState(() {
        _course = course;
        _isLoading = false;
        _errorMessage = null;
      });
    } on CourseContentApiException catch (error) {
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

  Future<void> _toggleComplete(CourseResourceItem item) async {
    if (_togglingIds.contains(item.id) || _course == null) return;

    setState(() => _togglingIds.add(item.id));
    try {
      final completed = await widget.api.toggleComplete(item.id);
      if (!mounted) return;
      final updatedList = _course!.resources
          .map((r) => r.id == item.id ? r.copyWith(completed: completed) : r)
          .toList();
      setState(() {
        _course = CourseContentData(
          formationId: _course!.formationId,
          formationTitle: _course!.formationTitle,
          resources: updatedList,
        );
        _togglingIds.remove(item.id);
      });
    } on CourseContentApiException catch (error) {
      if (!mounted) return;
      setState(() => _togglingIds.remove(item.id));
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.message)));
    }
  }

  Future<void> _openUrl(String rawUrl) async {
    final uri = Uri.tryParse(rawUrl);
    if (uri == null) return;

    final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Impossible d’ouvrir le lien : $rawUrl')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(
        title: Text('Cours : ${widget.formationTitle}'),
        actions: [
          IconButton(
            tooltip: 'Visioconférences',
            onPressed: () {
              Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => VideoSessionsScreen(
                    api: VideoSessionsApi(),
                    formationId: widget.formationId,
                    formationTitle: widget.formationTitle,
                  ),
                ),
              );
            },
            icon: const Icon(Icons.videocam_outlined),
          ),
          IconButton(
            tooltip: 'Actualiser',
            onPressed: _loadCourse,
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? _buildError()
          : _buildCourseBody(),
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.lock_outline_rounded,
              size: 46,
              color: EdcColors.textMuted,
            ),
            const SizedBox(height: 14),
            Text(_errorMessage!, textAlign: TextAlign.center),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: _loadCourse,
              icon: const Icon(Icons.refresh),
              label: const Text('Réessayer'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCourseBody() {
    final course = _course!;
    final sectionCode = _sections[_selectedSectionIndex].code;
    final items = course.resources
        .where((item) => item.section == sectionCode)
        .toList();

    return RefreshIndicator(
      onRefresh: _loadCourse,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: EdcColors.primaryGradient,
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Votre progression',
                      style: TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.w800,
                        fontSize: 15.5,
                      ),
                    ),
                    Text(
                      '${course.completedCount}/${course.totalCount} (${course.progressPercent}%)',
                      style: const TextStyle(
                        color: EdcColors.accentYellow,
                        fontWeight: FontWeight.w800,
                        fontSize: 14,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: LinearProgressIndicator(
                    value: course.totalCount == 0
                        ? 0
                        : course.completedCount / course.totalCount,
                    minHeight: 8,
                    backgroundColor: Colors.white.withValues(alpha: 0.22),
                    valueColor: const AlwaysStoppedAnimation<Color>(
                      EdcColors.accentYellow,
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  key: const Key('open-course-quiz-button'),
                  onPressed: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => QuizScreen(
                          formationId: widget.formationId,
                          formationTitle: widget.formationTitle,
                          api: QuizApi(),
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
                  icon: const Icon(Icons.quiz_rounded, size: 19),
                  label: const Text(
                    'Passer le quiz d’évaluation',
                    style: TextStyle(fontWeight: FontWeight.w800),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          SingleChildScrollView(
            controller: _tabsScrollController,
            scrollDirection: Axis.horizontal,
            physics: const BouncingScrollPhysics(),
            child: Row(
              children: [
                for (var i = 0; i < _sections.length; i++) ...[
                  Container(
                    key: _tabKeys[i],
                    child: ChoiceChip(
                      label: Text(
                        _sections[i].label,
                        style: TextStyle(
                          color: _selectedSectionIndex == i
                              ? Colors.white
                              : EdcColors.deepBlue,
                          fontWeight: FontWeight.w700,
                          fontSize: 13,
                        ),
                      ),
                      selected: _selectedSectionIndex == i,
                      selectedColor: EdcColors.primaryBlue,
                      backgroundColor: Colors.white,
                      showCheckmark: false,
                      onSelected: (_) => _selectSection(i),
                    ),
                  ),
                  if (i < _sections.length - 1) const SizedBox(width: 8),
                ],
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (items.isEmpty)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  children: [
                    Icon(
                      _sections[_selectedSectionIndex].icon,
                      size: 42,
                      color: EdcColors.textMuted,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      'Aucun contenu dans « ${_sections[_selectedSectionIndex].label} » pour le moment.',
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: EdcColors.textMuted),
                    ),
                  ],
                ),
              ),
            )
          else
            for (final item in items) ...[
              _buildResourceCard(item),
              const SizedBox(height: 12),
            ],
        ],
      ),
    );
  }

  Widget _buildResourceCard(CourseResourceItem item) {
    final isBusy = _togglingIds.contains(item.id);
    final sectionIcon = switch (item.section) {
      'cours' => Icons.menu_book_rounded,
      'ressource' => Icons.picture_as_pdf_rounded,
      'exercice' => Icons.assignment_rounded,
      _ => Icons.play_circle_fill_rounded,
    };

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: item.completed
                        ? EdcColors.success.withValues(alpha: 0.14)
                        : EdcColors.primaryBlue.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    item.completed ? Icons.check_circle_rounded : sectionIcon,
                    color: item.completed
                        ? EdcColors.success
                        : EdcColors.primaryBlue,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        item.title,
                        style: const TextStyle(
                          color: EdcColors.textPrimary,
                          fontWeight: FontWeight.w800,
                          fontSize: 15.5,
                        ),
                      ),
                      if (item.duration case final duration?) ...[
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            const Icon(
                              Icons.schedule_outlined,
                              size: 14,
                              color: EdcColors.textMuted,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              'Durée : $duration',
                              style: const TextStyle(
                                color: EdcColors.textMuted,
                                fontSize: 12.5,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
            if (item.description case final desc?) ...[
              const SizedBox(height: 10),
              Text(
                desc,
                style: const TextStyle(
                  color: EdcColors.textPrimary,
                  height: 1.45,
                ),
              ),
            ],
            if (item.isYoutubeVideo && _activeVideoResourceId == item.id) ...[
              const SizedBox(height: 14),
              KeyedSubtree(
                key: Key('youtube-player-${item.id}'),
                child: widget.youtubePlayerBuilder != null
                    ? widget.youtubePlayerBuilder!(item.videoId!, item.title)
                    : EdcYoutubePlayer(videoId: item.videoId!),
              ),
            ],
            const SizedBox(height: 14),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                if (item.isYoutubeVideo)
                  FilledButton.icon(
                    key: Key('play-youtube-${item.id}'),
                    onPressed: () {
                      setState(() {
                        _activeVideoResourceId =
                            _activeVideoResourceId == item.id ? null : item.id;
                      });
                    },
                    style: FilledButton.styleFrom(
                      backgroundColor: _activeVideoResourceId == item.id
                          ? EdcColors.deepBlue
                          : EdcColors.primaryBlue,
                      foregroundColor: Colors.white,
                    ),
                    icon: Icon(
                      _activeVideoResourceId == item.id
                          ? Icons.stop_circle_outlined
                          : Icons.play_circle_fill_rounded,
                      size: 18,
                    ),
                    label: Text(
                      _activeVideoResourceId == item.id
                          ? 'Fermer la vidéo'
                          : 'Lire la vidéo',
                    ),
                  ),
                if (item.vimeoUrl case final vimeoUrl?)
                  FilledButton.icon(
                    key: Key('open-vimeo-${item.id}'),
                    onPressed: () => _openUrl(vimeoUrl),
                    style: FilledButton.styleFrom(
                      backgroundColor: EdcColors.primaryBlue,
                      foregroundColor: Colors.white,
                    ),
                    icon: const Icon(Icons.play_circle_outline_rounded, size: 18),
                    label: const Text('Lire sur Vimeo'),
                  ),
                if (item.contentHtml != null && item.contentHtml!.isNotEmpty)
                  FilledButton.icon(
                    key: Key('read-course-${item.id}'),
                    onPressed: () {
                      Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => CourseReaderScreen(
                            resource: item,
                            onToggleComplete: () async {
                              await _toggleComplete(item);
                              final updated = _course?.resources
                                  .where((r) => r.id == item.id)
                                  .firstOrNull;
                              return updated?.completed ?? !item.completed;
                            },
                          ),
                        ),
                      );
                    },
                    style: FilledButton.styleFrom(
                      backgroundColor: EdcColors.primaryBlue,
                      foregroundColor: Colors.white,
                    ),
                    icon: Icon(
                      item.section == 'exercice'
                          ? Icons.assignment_rounded
                          : Icons.menu_book_rounded,
                      size: 18,
                    ),
                    label: Text(
                      item.section == 'exercice'
                          ? 'Ouvrir l’exercice'
                          : 'Lire le cours',
                    ),
                  ),
                if (item.fileUrl case final fileUrl?)
                  FilledButton.icon(
                    onPressed: () => _openUrl(fileUrl),
                    style: FilledButton.styleFrom(
                      backgroundColor: EdcColors.primaryBlue,
                      foregroundColor: Colors.white,
                    ),
                    icon: const Icon(Icons.download_rounded, size: 18),
                    label: const Text('Télécharger le support'),
                  ),
                if (item.resourceUrl case final url?)
                  OutlinedButton.icon(
                    onPressed: () => _openUrl(url),
                    icon: const Icon(Icons.open_in_new, size: 17),
                    label: Text(
                      item.section == 'lecon'
                          ? 'Ouvrir la vidéo / lien'
                          : 'Ouvrir le lien',
                    ),
                  ),
                TextButton.icon(
                  key: Key('toggle-complete-${item.id}'),
                  onPressed: isBusy ? null : () => _toggleComplete(item),
                  icon: Icon(
                    item.completed
                        ? Icons.check_circle_rounded
                        : Icons.radio_button_unchecked,
                    color: item.completed
                        ? EdcColors.success
                        : EdcColors.textMuted,
                    size: 19,
                  ),
                  label: Text(
                    item.completed ? 'Terminé' : 'Marquer comme terminé',
                    style: TextStyle(
                      color: item.completed
                          ? EdcColors.success
                          : EdcColors.deepBlue,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
