import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/course_content.dart';
import '../services/course_content_api.dart';
import '../services/quiz_api.dart';
import '../services/token_storage.dart';
import '../services/video_sessions_api.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_loading_widget.dart';
import '../widgets/edc_youtube_player.dart';
import 'course_reader_screen.dart';
import 'file_viewer_screen.dart';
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
  final Map<int, int> _videoRemainingSeconds = {};
  final Set<int> _startedVideoIds = {};
  Timer? _videoTimer;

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
    _videoTimer?.cancel();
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

  Future<void> _loadCourse({bool silent = false}) async {
    if (!silent && !_isLoading) {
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
      if (!mounted || silent) return;
      setState(() {
        _isLoading = false;
        _errorMessage = error.message;
      });
    } on TokenStorageException catch (error) {
      if (!mounted || silent) return;
      setState(() {
        _isLoading = false;
        _errorMessage = error.toString();
      });
    }
  }

  Future<int?> _startReading(CourseResourceItem item) async {
    try {
      final res = await widget.api.startReading(item.id);
      return res.remainingReadSeconds;
    } catch (_) {
      return item.remainingReadSeconds > 0
          ? item.remainingReadSeconds
          : item.minReadSeconds;
    }
  }

  Future<bool> _toggleComplete(CourseResourceItem item) async {
    if (_togglingIds.contains(item.id) || _course == null) {
      return item.completed;
    }

    setState(() => _togglingIds.add(item.id));
    try {
      final completed = await widget.api.toggleComplete(item.id);
      if (!mounted) return completed;

      final current = _course!;
      final hadLocked = current.resources.any((r) => r.isLocked);
      final updatedList = current.resources
          .map(
            (r) => r.id == item.id
                ? r.copyWith(completed: completed, remainingReadSeconds: 0)
                : r,
          )
          .toList();

      final newReqCompleted = updatedList
          .where((r) => r.isRequired && r.completed)
          .length;
      final reqTotal = current.quizGate.requiredTotalCount > 0
          ? current.quizGate.requiredTotalCount
          : updatedList.where((r) => r.isRequired).length;
      final quizNowUnlocked =
          !current.quizGate.requireCourseCompletion ||
          reqTotal == 0 ||
          newReqCompleted >= reqTotal;

      setState(() {
        _course = CourseContentData(
          formationId: current.formationId,
          formationTitle: current.formationTitle,
          resources: updatedList,
          quizGate: CourseQuizGate(
            requireCourseCompletion: current.quizGate.requireCourseCompletion,
            requiredScope: current.quizGate.requiredScope,
            minReadSeconds: current.quizGate.minReadSeconds,
            sequentialCourses: current.quizGate.sequentialCourses,
            quizUnlocked: quizNowUnlocked,
            lockMessage: quizNowUnlocked
                ? null
                : 'Terminez tous les cours obligatoires ($newReqCompleted/$reqTotal) avant de passer le quiz.',
            requiredCompletedCount: newReqCompleted,
            requiredTotalCount: reqTotal,
          ),
        );
        _togglingIds.remove(item.id);
      });

      if (completed && hadLocked) {
        await _loadCourse(silent: true);
      }

      return completed;
    } on CourseContentApiException catch (error) {
      if (!mounted) return item.completed;
      setState(() => _togglingIds.remove(item.id));
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.message)));
      rethrow;
    }
  }

  void _startVideoReadingCountdown(CourseResourceItem item) {
    _startedVideoIds.add(item.id);
    if (item.completed || item.minReadSeconds <= 0) return;

    _videoRemainingSeconds.putIfAbsent(
      item.id,
      () => item.remainingReadSeconds > 0
          ? item.remainingReadSeconds
          : item.minReadSeconds,
    );
    _startReading(item).then((remaining) {
      if (!mounted || remaining == null) return;
      setState(() {
        _videoRemainingSeconds[item.id] = remaining;
      });
    });

    _videoTimer?.cancel();
    _videoTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      final currentId = _activeVideoResourceId;
      if (currentId == null) {
        timer.cancel();
        return;
      }
      final rem = _videoRemainingSeconds[currentId] ?? 0;
      if (rem <= 1) {
        setState(() => _videoRemainingSeconds[currentId] = 0);
        timer.cancel();
      } else {
        setState(() => _videoRemainingSeconds[currentId] = rem - 1);
      }
    });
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
        title: Text(widget.formationTitle),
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
    if (isEdcOfflineError(_errorMessage)) {
      return EdcOfflineState(
        onRetry: _loadCourse,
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

  List<CourseResourceItem> _itemsForSection(
    CourseContentData course,
    String sectionCode,
  ) {
    return switch (sectionCode) {
      'cours' =>
        course.resources.where((item) => item.section == 'cours').toList(),
      'ressource' => course.resources
          .where((item) => item.section == 'ressource' || item.fileUrl != null)
          .toList(),
      'lecon' => course.resources
          .where(
            (item) =>
                item.section == 'lecon' ||
                item.isYoutubeVideo ||
                item.isVimeoVideo,
          )
          .toList(),
      'exercice' =>
        course.resources.where((item) => item.section == 'exercice').toList(),
      _ =>
        course.resources.where((item) => item.section == sectionCode).toList(),
    };
  }

  Widget _buildCourseBody() {
    final course = _course!;
    final sectionCode = _sections[_selectedSectionIndex].code;
    final items = _itemsForSection(course, sectionCode);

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
                if (course.quizGate.requireCourseCompletion &&
                    course.quizGate.requiredTotalCount > 0 &&
                    !course.quizGate.quizUnlocked) ...[
                  const SizedBox(height: 10),
                  Text(
                    'Cours obligatoires : ${course.quizGate.requiredCompletedCount}/${course.quizGate.requiredTotalCount} validé(s)',
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                FilledButton.icon(
                  key: const Key('open-course-quiz-button'),
                  onPressed: () {
                    if (!course.quizGate.quizUnlocked) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(
                            course.quizGate.lockMessage ??
                                'Terminez tous les cours obligatoires avant de passer le quiz.',
                          ),
                        ),
                      );
                      return;
                    }
                    Navigator.of(context)
                        .push(
                          MaterialPageRoute<void>(
                            builder: (_) => QuizScreen(
                              formationId: widget.formationId,
                              formationTitle: widget.formationTitle,
                              api: QuizApi(),
                            ),
                          ),
                        )
                        .then((_) {
                          if (mounted) _loadCourse(silent: true);
                        });
                  },
                  style: FilledButton.styleFrom(
                    backgroundColor: course.quizGate.quizUnlocked
                        ? EdcColors.accentYellow
                        : Colors.white.withValues(alpha: 0.22),
                    foregroundColor: course.quizGate.quizUnlocked
                        ? EdcColors.deepBlue
                        : Colors.white,
                    minimumSize: const Size.fromHeight(42),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: Icon(
                    course.quizGate.quizUnlocked
                        ? Icons.quiz_rounded
                        : Icons.lock_outline_rounded,
                    size: 19,
                  ),
                  label: Text(
                    course.quizGate.quizUnlocked
                        ? 'Passer le quiz d’évaluation'
                        : 'Quiz verrouillé (${course.quizGate.requiredCompletedCount}/${course.quizGate.requiredTotalCount} cours)',
                    style: const TextStyle(fontWeight: FontWeight.w800),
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
    final activeTabCode = _sections[_selectedSectionIndex].code;
    final sectionIcon = switch (activeTabCode) {
      'cours' => Icons.menu_book_rounded,
      'ressource' => Icons.picture_as_pdf_rounded,
      'exercice' => Icons.assignment_rounded,
      _ => Icons.play_circle_fill_rounded,
    };

    final hasReader = item.contentHtml != null && item.contentHtml!.isNotEmpty;
    final hasFile = item.fileUrl != null && item.fileUrl!.isNotEmpty;
    final requiresInAppValidation =
        hasReader || (item.isRequired && hasFile);
    final videoRemaining =
        _videoRemainingSeconds[item.id] ?? item.remainingReadSeconds;
    final canCompleteVideo =
        !item.isRequired ||
        item.minReadSeconds == 0 ||
        (_startedVideoIds.contains(item.id) && videoRemaining <= 0);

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
                        : (item.isLocked
                              ? const Color(0xFFF1F5F9)
                              : EdcColors.primaryBlue.withValues(alpha: 0.1)),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    item.completed
                        ? Icons.check_circle_rounded
                        : (item.isLocked
                              ? Icons.lock_outline_rounded
                              : sectionIcon),
                    color: item.completed
                        ? EdcColors.success
                        : (item.isLocked
                              ? EdcColors.textMuted
                              : EdcColors.primaryBlue),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        item.title,
                        style: TextStyle(
                          color: item.isLocked
                              ? EdcColors.textMuted
                              : EdcColors.textPrimary,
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
                if (item.completed)
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 9,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: EdcColors.success.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: const Text(
                      '✓ Terminé',
                      style: TextStyle(
                        color: EdcColors.success,
                        fontWeight: FontWeight.w800,
                        fontSize: 11.5,
                      ),
                    ),
                  )
                else if (item.isLocked)
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 9,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: const Text(
                      'Verrouillé',
                      style: TextStyle(
                        color: EdcColors.textMuted,
                        fontWeight: FontWeight.w700,
                        fontSize: 11.5,
                      ),
                    ),
                  ),
              ],
            ),
            if (item.description case final desc?) ...[
              const SizedBox(height: 10),
              Text(
                desc,
                style: TextStyle(
                  color: item.isLocked
                      ? EdcColors.textMuted
                      : EdcColors.textPrimary,
                  height: 1.45,
                ),
              ),
            ],
            if (item.isLocked) ...[
              const SizedBox(height: 12),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8FAFC),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: EdcColors.border),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.lock_outline_rounded,
                      size: 18,
                      color: EdcColors.textMuted,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        item.lockMessage ??
                            'Terminez d’abord le cours précédent pour débloquer ce cours.',
                        style: const TextStyle(
                          color: EdcColors.textMuted,
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ] else ...[
              if (activeTabCode == 'lecon' &&
                  item.isYoutubeVideo &&
                  _activeVideoResourceId == item.id) ...[
                const SizedBox(height: 14),
                KeyedSubtree(
                  key: Key('youtube-player-${item.id}'),
                  child: widget.youtubePlayerBuilder != null
                      ? widget.youtubePlayerBuilder!(item.videoId!, item.title)
                      : EdcYoutubePlayer(videoId: item.videoId!),
                ),
              ],
              const SizedBox(height: 14),
              ..._buildCardActions(item),
              if (!item.completed && requiresInAppValidation) ...[
                const SizedBox(height: 10),
                Row(
                  children: [
                    const Icon(
                      Icons.verified_user_outlined,
                      size: 15,
                      color: EdcColors.primaryBlue,
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        item.minReadSeconds > 0
                            ? 'Ouvrez ce contenu et lisez jusqu’au bout (min ${_formatDurationShort(item.minReadSeconds)}) pour valider.'
                            : 'Ouvrez ce contenu et lisez jusqu’en bas pour valider.',
                        style: const TextStyle(
                          color: EdcColors.textMuted,
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
              ] else if (!item.completed) ...[
                const Divider(
                  height: 24,
                  thickness: 1,
                  color: Color(0xFFE2E8F0),
                ),
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton.icon(
                    key: Key('toggle-complete-${item.id}'),
                    onPressed: (isBusy || !canCompleteVideo)
                        ? null
                        : () => _toggleComplete(item),
                    style: TextButton.styleFrom(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 4,
                      ),
                      minimumSize: const Size(0, 36),
                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    ),
                    icon: Icon(
                      canCompleteVideo
                          ? Icons.radio_button_unchecked
                          : Icons.timer_outlined,
                      color: canCompleteVideo
                          ? EdcColors.textMuted
                          : EdcColors.primaryBlue,
                      size: 19,
                    ),
                    label: Text(
                      canCompleteVideo
                          ? 'Marquer comme terminé'
                          : (_startedVideoIds.contains(item.id)
                                ? 'Visionnage requis · ${_formatDurationShort(videoRemaining)}'
                                : 'Lancez la vidéo (${_formatDurationShort(item.minReadSeconds)})'),
                      style: TextStyle(
                        color: canCompleteVideo
                            ? EdcColors.deepBlue
                            : EdcColors.textMuted,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ),
              ],
            ],
          ],
        ),
      ),
    );
  }

  String _formatDurationShort(int seconds) {
    final m = (seconds ~/ 60).toString().padLeft(2, '0');
    final s = (seconds % 60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  void _openFileInApp(CourseResourceItem item, String fileUrl) {
    final canCompleteHere =
        item.section == 'ressource' ||
        (item.contentHtml == null || item.contentHtml!.isEmpty);
    Navigator.of(context)
        .push(
          MaterialPageRoute<void>(
            builder: (_) => FileViewerScreen(
              title: item.title,
              fileUrl: fileUrl,
              minReadSeconds: item.minReadSeconds,
              remainingReadSeconds: item.remainingReadSeconds,
              initiallyCompleted: item.completed,
              onStartReading: canCompleteHere
                  ? () => _startReading(item)
                  : null,
              onMarkCompleted: canCompleteHere
                  ? () => _toggleComplete(item)
                  : null,
            ),
          ),
        )
        .then((_) {
          if (mounted) _loadCourse(silent: true);
        });
  }

  List<Widget> _buildCardActions(CourseResourceItem item) {
    final activeTabCode = _sections[_selectedSectionIndex].code;
    final hasReader = item.contentHtml != null && item.contentHtml!.isNotEmpty;
    final hasVideo = item.isYoutubeVideo || item.isVimeoVideo;

    Widget buildReaderButton() {
      return SizedBox(
        width: double.infinity,
        child: FilledButton.icon(
          key: Key('read-course-${item.id}'),
          onPressed: () {
            Navigator.of(context)
                .push(
                  MaterialPageRoute<void>(
                    builder: (_) => CourseReaderScreen(
                      resource: item,
                      onStartReading: () => _startReading(item),
                      onToggleComplete: () => _toggleComplete(item),
                    ),
                  ),
                )
                .then((_) {
                  if (mounted) _loadCourse(silent: true);
                });
          },
          style: FilledButton.styleFrom(
            backgroundColor: EdcColors.primaryBlue,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(44),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
          icon: Icon(
            item.section == 'exercice'
                ? Icons.assignment_rounded
                : Icons.menu_book_rounded,
            size: 18,
          ),
          label: Text(
            item.section == 'exercice' ? 'Ouvrir l’exercice' : 'Lire le cours',
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
        ),
      );
    }

    Widget buildVideoButton() {
      if (item.isYoutubeVideo) {
        final isPlaying = _activeVideoResourceId == item.id;
        return SizedBox(
          width: double.infinity,
          child: FilledButton.icon(
            key: Key('play-youtube-${item.id}'),
            onPressed: () {
              setState(() {
                _activeVideoResourceId = isPlaying ? null : item.id;
              });
              if (!isPlaying) {
                _startVideoReadingCountdown(item);
              }
            },
            style: FilledButton.styleFrom(
              backgroundColor: isPlaying
                  ? EdcColors.deepBlue
                  : EdcColors.primaryBlue,
              foregroundColor: Colors.white,
              minimumSize: const Size.fromHeight(44),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            icon: Icon(
              isPlaying
                  ? Icons.stop_circle_outlined
                  : Icons.play_circle_fill_rounded,
              size: 18,
            ),
            label: Text(
              isPlaying ? 'Fermer la vidéo' : 'Lire la vidéo',
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
          ),
        );
      }

      return SizedBox(
        width: double.infinity,
        child: FilledButton.icon(
          key: Key('open-vimeo-${item.id}'),
          onPressed: () {
            _startVideoReadingCountdown(item);
            _openUrl(item.vimeoUrl!);
          },
          style: FilledButton.styleFrom(
            backgroundColor: EdcColors.primaryBlue,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(44),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
          icon: const Icon(Icons.play_circle_outline_rounded, size: 18),
          label: const Text(
            'Lire sur Vimeo',
            style: TextStyle(fontWeight: FontWeight.w700),
          ),
        ),
      );
    }

    Widget buildReadFileButton(String fileUrl) {
      return SizedBox(
        width: double.infinity,
        child: FilledButton.icon(
          key: Key('read-file-${item.id}'),
          onPressed: () => _openFileInApp(item, fileUrl),
          style: FilledButton.styleFrom(
            backgroundColor: EdcColors.primaryBlue,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(44),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
          icon: const Icon(Icons.visibility_rounded, size: 18),
          label: const Text(
            'Lire le fichier',
            style: TextStyle(fontWeight: FontWeight.w700),
          ),
        ),
      );
    }

    final actions = <Widget>[];

    // Onglet Cours : privilégie le lecteur de cours, avec secours fichier/vidéo si pas de texte HTML
    if (activeTabCode == 'cours') {
      if (hasReader) {
        actions.add(buildReaderButton());
      } else if (item.fileUrl case final fileUrl?) {
        actions.add(buildReadFileButton(fileUrl));
      } else if (hasVideo) {
        actions.add(buildVideoButton());
      }
      return actions;
    }

    // Onglet Vidéos : uniquement le bouton vidéo (pas de bouton Lire le cours ici)
    if (activeTabCode == 'lecon') {
      if (hasVideo) {
        actions.add(buildVideoButton());
      } else if (item.resourceUrl case final url?) {
        actions.add(
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              onPressed: () {
                _startVideoReadingCountdown(item);
                _openUrl(url);
              },
              style: OutlinedButton.styleFrom(
                foregroundColor: EdcColors.primaryBlue,
                side: const BorderSide(
                  color: EdcColors.primaryBlue,
                  width: 1.2,
                ),
                minimumSize: const Size.fromHeight(42),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              icon: const Icon(Icons.open_in_new, size: 17),
              label: const Text(
                'Ouvrir la vidéo',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ),
        );
      }
      return actions;
    }

    // Onglet Fichiers : uniquement le lecteur de fichier intégré (sans bouton télécharger)
    if (activeTabCode == 'ressource') {
      if (item.fileUrl case final fileUrl?) {
        actions.add(buildReadFileButton(fileUrl));
      }
      if (item.resourceUrl case final url?) {
        if (actions.isNotEmpty) actions.add(const SizedBox(height: 8));
        actions.add(
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              onPressed: () => _openUrl(url),
              style: OutlinedButton.styleFrom(
                foregroundColor: EdcColors.primaryBlue,
                side: const BorderSide(
                  color: EdcColors.primaryBlue,
                  width: 1.2,
                ),
                minimumSize: const Size.fromHeight(42),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              icon: const Icon(Icons.open_in_new, size: 17),
              label: const Text(
                'Ouvrir le lien',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ),
        );
      }
      return actions;
    }

    // Onglet Exercices
    if (hasReader) {
      actions.add(buildReaderButton());
    }
    if (item.fileUrl case final fileUrl?) {
      if (actions.isNotEmpty) actions.add(const SizedBox(height: 8));
      actions.add(buildReadFileButton(fileUrl));
    }
    if (item.resourceUrl case final url?) {
      if (actions.isNotEmpty) actions.add(const SizedBox(height: 8));
      actions.add(
        SizedBox(
          width: double.infinity,
          child: OutlinedButton.icon(
            onPressed: () => _openUrl(url),
            style: OutlinedButton.styleFrom(
              foregroundColor: EdcColors.primaryBlue,
              side: const BorderSide(color: EdcColors.primaryBlue, width: 1.2),
              minimumSize: const Size.fromHeight(42),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            icon: const Icon(Icons.open_in_new, size: 17),
            label: const Text(
              'Ouvrir le lien',
              style: TextStyle(fontWeight: FontWeight.w700),
            ),
          ),
        ),
      );
    }

    return actions;
  }
}
