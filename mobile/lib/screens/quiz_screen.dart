import 'dart:async';

import 'package:flutter/material.dart';

import '../models/quiz_models.dart';
import '../services/quiz_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_loading_widget.dart';
import 'certificate_viewer_screen.dart';

class QuizScreen extends StatefulWidget {
  const QuizScreen({
    super.key,
    required this.formationId,
    required this.formationTitle,
    required this.api,
    this.enableTimer = true,
  });

  final int formationId;
  final String formationTitle;
  final QuizApi api;
  final bool enableTimer;

  @override
  State<QuizScreen> createState() => _QuizScreenState();
}

class _QuizScreenState extends State<QuizScreen> {
  QuizData? _quiz;
  QuizSubmitResult? _result;
  String? _errorMessage;
  bool _isLoading = true;
  bool _isSubmitting = false;
  bool _showingQuizPicker = false;
  bool _showCorrection = false;
  int? _selectedQuizId;
  int _currentIndex = 0;
  final Map<int, int> _answers = {};
  int _remainingSeconds = 0;
  Timer? _countdownTimer;

  @override
  void initState() {
    super.initState();
    _loadQuiz();
  }

  @override
  void dispose() {
    _countdownTimer?.cancel();
    super.dispose();
  }

  Future<void> _loadQuiz({int? quizId, bool forcePicker = false}) async {
    _countdownTimer?.cancel();
    setState(() {
      _isLoading = true;
      _errorMessage = null;
      _result = null;
      _showCorrection = false;
      _currentIndex = 0;
      _answers.clear();
    });

    try {
      final quiz = await widget.api.fetchFormationQuiz(
        widget.formationId,
        quizId: quizId,
      );
      if (!mounted) return;
      final shouldShowPicker =
          (forcePicker || quizId == null) && quiz.availableQuizzes.length > 1;
      final shouldOpenSavedResult =
          !shouldShowPicker &&
          (quiz.passed || !quiz.canRetry) &&
          quiz.latestAttempt != null;
      setState(() {
        _quiz = quiz;
        _selectedQuizId = quiz.id;
        _showingQuizPicker = shouldShowPicker;
        _result = shouldOpenSavedResult ? quiz.latestAttempt : null;
        _remainingSeconds = quiz.durationMinutes * 60;
        _isLoading = false;
      });
      if (!shouldShowPicker && !shouldOpenSavedResult) {
        _startTimer();
      }
    } on QuizApiException catch (error) {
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

  void _startTimer() {
    if (!widget.enableTimer || _quiz == null) return;
    _countdownTimer?.cancel();
    _countdownTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted || _result != null) {
        timer.cancel();
        return;
      }
      if (_remainingSeconds <= 1) {
        timer.cancel();
        setState(() => _remainingSeconds = 0);
        _submitQuiz();
      } else {
        setState(() => _remainingSeconds--);
      }
    });
  }

  Future<void> _submitQuiz() async {
    final quiz = _quiz;
    if (quiz == null || _isSubmitting) return;

    _countdownTimer?.cancel();
    setState(() => _isSubmitting = true);

    try {
      final result = await widget.api.submitQuiz(quiz.id, _answers);
      if (!mounted) return;
      setState(() {
        _result = result;
        _isSubmitting = false;
      });
    } on QuizApiException catch (error) {
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.message)));
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.toString())));
    }
  }

  Future<void> _openCertificate(CertificateItem cert) async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => CertificateViewerScreen(
          printableUrl: cert.printableUrl,
          certificateCode: cert.certificateCode,
          formationTitle: cert.formationTitle,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isInProgressQuiz =
        _quiz != null &&
        !_showingQuizPicker &&
        _result == null &&
        _answers.isNotEmpty;

    return PopScope(
      canPop: !isInProgressQuiz,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        final leave = await showDialog<bool>(
          context: context,
          builder: (dialogContext) => AlertDialog(
            title: const Text('Quitter le quiz en cours ?'),
            content: const Text(
              'Vos réponses saisies pour cette tentative ne seront pas enregistrées.',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(dialogContext).pop(false),
                child: const Text('Continuer le quiz'),
              ),
              FilledButton(
                onPressed: () => Navigator.of(dialogContext).pop(true),
                style: FilledButton.styleFrom(
                  backgroundColor: EdcColors.danger,
                  foregroundColor: Colors.white,
                ),
                child: const Text('Quitter'),
              ),
            ],
          ),
        );
        if (leave == true && context.mounted) {
          Navigator.of(context).pop();
        }
      },
      child: Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(
        title: Text(
          _showingQuizPicker || _quiz == null
              ? 'Quiz : ${widget.formationTitle}'
              : _quiz!.title,
        ),
        actions: [
          if (_quiz != null && !_showingQuizPicker && _result == null)
            Padding(
              padding: const EdgeInsets.only(right: 14),
              child: Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: _remainingSeconds <= 60
                        ? EdcColors.danger
                        : Colors.white.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.timer_outlined, size: 15),
                      const SizedBox(width: 4),
                      Text(
                        _formatTimer(_remainingSeconds),
                        style: const TextStyle(
                          fontWeight: FontWeight.w800,
                          fontSize: 13,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? _buildError()
          : _showingQuizPicker
          ? _buildQuizPicker(_quiz!)
          : _result != null
          ? _buildResult(_result!)
          : _buildQuestionView(_quiz!),
      ),
    );
  }

  Widget _buildError() {
    if (isEdcOfflineError(_errorMessage)) {
      return EdcOfflineState(
        onRetry: _loadQuiz,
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
              Icons.quiz_outlined,
              size: 46,
              color: EdcColors.textMuted,
            ),
            const SizedBox(height: 14),
            Text(_errorMessage!, textAlign: TextAlign.center),
            const SizedBox(height: 16),
            OutlinedButton.icon(
              onPressed: _loadQuiz,
              icon: const Icon(Icons.refresh),
              label: const Text('Réessayer'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuizPicker(QuizData quiz) {
    return ListView(
      padding: const EdgeInsets.all(18),
      children: [
        Text(
          'Choisissez un quiz (${quiz.availableQuizzes.length})',
          style: const TextStyle(
            color: EdcColors.deepBlue,
            fontSize: 18,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 6),
        Text(
          'Sélectionnez le quiz de la formation « ${widget.formationTitle} » que vous souhaitez passer.',
          style: const TextStyle(color: EdcColors.textMuted, height: 1.4),
        ),
        if (quiz.totalQuizzesCount > 1) ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: EdcColors.primaryBlue.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: EdcColors.primaryBlue.withValues(alpha: 0.2),
              ),
            ),
            child: Row(
              children: [
                const Icon(
                  Icons.workspace_premium_outlined,
                  color: EdcColors.primaryBlue,
                  size: 20,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Progression certificat : ${quiz.passedQuizzesCount}/${quiz.totalQuizzesCount} quiz validé${quiz.passedQuizzesCount > 1 ? 's' : ''}',
                    style: const TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w700,
                      fontSize: 13,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 16),
        for (final item in quiz.availableQuizzes) ...[
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          item.title,
                          style: const TextStyle(
                            color: EdcColors.textPrimary,
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                      if (item.passed)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: EdcColors.success.withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            item.bestScore != null
                                ? 'Réussi · ${item.bestScore}%'
                                : 'Réussi',
                            style: const TextStyle(
                              color: EdcColors.success,
                              fontWeight: FontWeight.w800,
                              fontSize: 12,
                            ),
                          ),
                        ),
                    ],
                  ),
                  if (item.description case final desc?) ...[
                    const SizedBox(height: 6),
                    Text(
                      desc,
                      style: const TextStyle(
                        color: EdcColors.textMuted,
                        fontSize: 13.5,
                      ),
                    ),
                  ],
                  const SizedBox(height: 10),
                  Text(
                    '${item.questionsCount} question${item.questionsCount > 1 ? 's' : ''} · ${item.durationMinutes} min · Seuil : ${item.passingScore}%',
                    style: const TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w600,
                      fontSize: 12.5,
                    ),
                  ),
                  const SizedBox(height: 12),
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton.icon(
                      key: Key('start-quiz-${item.id}'),
                      onPressed: () => _loadQuiz(quizId: item.id),
                      style: FilledButton.styleFrom(
                        backgroundColor: EdcColors.primaryBlue,
                        foregroundColor: Colors.white,
                        minimumSize: const Size.fromHeight(44),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      icon: Icon(
                        (item.passed || !item.canRetry)
                            ? Icons.fact_check_outlined
                            : Icons.play_arrow_rounded,
                        size: 20,
                      ),
                      label: Text(
                        (item.passed || !item.canRetry)
                            ? 'Voir mon résultat'
                            : item.attemptsCount > 0
                            ? 'Réessayer ce quiz'
                            : 'Commencer le quiz',
                        style: const TextStyle(fontWeight: FontWeight.w700),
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
    );
  }

  Widget _buildQuestionView(QuizData quiz) {
    final question = quiz.questions[_currentIndex];
    final total = quiz.questions.length;
    final selectedOption = _answers[question.id];
    final isLast = _currentIndex == total - 1;

    return ListView(
      padding: const EdgeInsets.all(18),
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              'Question ${_currentIndex + 1} / $total',
              style: const TextStyle(
                color: EdcColors.deepBlue,
                fontWeight: FontWeight.w800,
                fontSize: 15,
              ),
            ),
            Text(
              'Seuil : ${quiz.passingScore}%',
              style: const TextStyle(
                color: EdcColors.textMuted,
                fontWeight: FontWeight.w600,
                fontSize: 13,
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        ClipRRect(
          borderRadius: BorderRadius.circular(10),
          child: LinearProgressIndicator(
            value: (_currentIndex + 1) / total,
            minHeight: 8,
            backgroundColor: EdcColors.border,
            valueColor: const AlwaysStoppedAnimation<Color>(
              EdcColors.primaryBlue,
            ),
          ),
        ),
        const SizedBox(height: 18),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  question.question,
                  style: const TextStyle(
                    color: EdcColors.textPrimary,
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                    height: 1.35,
                  ),
                ),
                const SizedBox(height: 18),
                for (var i = 0; i < question.options.length; i++) ...[
                  _OptionTile(
                    key: Key('quiz-option-$i'),
                    label: question.options[i],
                    selected: selectedOption == i,
                    onTap: () => setState(() => _answers[question.id] = i),
                  ),
                  if (i < question.options.length - 1)
                    const SizedBox(height: 10),
                ],
              ],
            ),
          ),
        ),
        const SizedBox(height: 22),
        Row(
          children: [
            if (_currentIndex > 0) ...[
              Expanded(
                child: OutlinedButton(
                  onPressed: _isSubmitting
                      ? null
                      : () => setState(() => _currentIndex--),
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size.fromHeight(50),
                  ),
                  child: const Text('Précédent'),
                ),
              ),
              const SizedBox(width: 12),
            ],
            Expanded(
              child: ElevatedButton(
                key: const Key('quiz-next-or-submit-button'),
                onPressed: _isSubmitting
                    ? null
                    : () {
                        if (isLast) {
                          _submitQuiz();
                        } else {
                          setState(() => _currentIndex++);
                        }
                      },
                child: _isSubmitting
                    ? const SizedBox(
                        width: 22,
                        height: 22,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Text(isLast ? 'Terminer le quiz' : 'Suivant →'),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildResult(QuizSubmitResult result) {
    final accent = result.passed ? EdcColors.success : EdcColors.danger;

    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              children: [
                Container(
                  width: 84,
                  height: 84,
                  decoration: BoxDecoration(
                    color: accent.withValues(alpha: 0.14),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    result.passed
                        ? Icons.emoji_events_rounded
                        : Icons.replay_rounded,
                    color: accent,
                    size: 44,
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  result.passed
                      ? 'Félicitations ! Quiz réussi'
                      : 'Quiz non validé',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: EdcColors.deepBlue,
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  '${result.score}%',
                  style: TextStyle(
                    color: accent,
                    fontSize: 38,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  '${result.correctCount} bonne(s) réponse(s) sur ${result.totalQuestions} · Seuil requis : ${result.passingScore}%',
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: EdcColors.textMuted),
                ),
                if (result.review.isNotEmpty) ...[
                  const SizedBox(height: 16),
                  OutlinedButton.icon(
                    key: const Key('toggle-quiz-correction-button'),
                    onPressed: () =>
                        setState(() => _showCorrection = !_showCorrection),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size.fromHeight(46),
                    ),
                    icon: Icon(
                      _showCorrection
                          ? Icons.visibility_off_outlined
                          : Icons.fact_check_outlined,
                    ),
                    label: Text(
                      _showCorrection
                          ? 'Masquer la correction'
                          : 'Voir la correction',
                    ),
                  ),
                ],
                if (result.certificate case final cert?) ...[
                  const Divider(height: 30),
                  const Text(
                    'Votre certificat officiel EDC est disponible !',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'Code : ${cert.certificateCode}',
                    style: const TextStyle(
                      color: EdcColors.primaryBlue,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 14),
                  ElevatedButton.icon(
                    key: const Key('open-certificate-button'),
                    onPressed: () => _openCertificate(cert),
                    icon: const Icon(Icons.workspace_premium_rounded),
                    label: const Text('Voir / Télécharger le certificat'),
                  ),
                ] else if (result.passed &&
                    (result.certificateBlockedReason == 'quiz_incomplets' ||
                        result.remainingQuizzesCount > 0)) ...[
                  const Divider(height: 30),
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: EdcColors.primaryBlue.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: EdcColors.primaryBlue.withValues(alpha: 0.22),
                      ),
                    ),
                    child: Text(
                      'Quiz validé ! Réussissez les ${result.remainingQuizzesCount} autre(s) quiz de cette formation (${result.passedQuizzesCount}/${result.totalQuizzesCount}) pour débloquer votre certificat officiel.',
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ] else if (result.passed &&
                    result.certificateBlockedReason ==
                        'paiement_incomplet') ...[
                  const Divider(height: 30),
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: EdcColors.accentYellow.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      'Soldez le reste à payer (${_formatMoney(result.remainingAmount)} FCFA) depuis « Mes formations » pour débloquer automatiquement votre certificat officiel.',
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ],
                if (!result.passed && result.canRetry) ...[
                  const SizedBox(height: 12),
                  OutlinedButton.icon(
                    key: const Key('retry-quiz-button'),
                    onPressed: () => _loadQuiz(quizId: _selectedQuizId),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size.fromHeight(46),
                    ),
                    icon: const Icon(Icons.refresh),
                    label: const Text('Réessayer le quiz'),
                  ),
                ],
                if ((_quiz?.availableQuizzes.length ?? 0) > 1) ...[
                  const SizedBox(height: 10),
                  TextButton.icon(
                    onPressed: () => _loadQuiz(forcePicker: true),
                    icon: const Icon(Icons.list_alt_rounded, size: 19),
                    label: const Text('Voir tous les quiz de la formation'),
                  ),
                ],
              ],
            ),
          ),
        ),
        if (_showCorrection && result.review.isNotEmpty) ...[
          const SizedBox(height: 18),
          const Text(
            'Correction détaillée',
            style: TextStyle(
              color: EdcColors.deepBlue,
              fontSize: 17,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 10),
          for (var idx = 0; idx < result.review.length; idx++) ...[
            _QuizReviewCard(index: idx, item: result.review[idx]),
            const SizedBox(height: 12),
          ],
        ],
      ],
    );
  }
}

class _QuizReviewCard extends StatelessWidget {
  const _QuizReviewCard({required this.index, required this.item});

  final int index;
  final QuizReviewItem item;

  @override
  Widget build(BuildContext context) {
    final badgeColor = item.isCorrect ? EdcColors.success : EdcColors.danger;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Text(
                    'Q${index + 1}. ${item.question}',
                    style: const TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w800,
                      fontSize: 14.5,
                      height: 1.35,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: badgeColor.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    item.isCorrect ? '✓ Correct' : '✗ Incorrect',
                    style: TextStyle(
                      color: badgeColor,
                      fontSize: 11.5,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            for (var i = 0; i < item.options.length; i++) ...[
              _buildOptionRow(i),
              if (i < item.options.length - 1) const SizedBox(height: 8),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildOptionRow(int optionIndex) {
    final isCorrectOption = optionIndex == item.correctOptionIndex;
    final isSelectedOption = optionIndex == item.selectedOptionIndex;
    final isWrongSelected = isSelectedOption && !isCorrectOption;

    Color bgColor = const Color(0xFFF8FAFC);
    Color borderColor = EdcColors.border;
    Color textColor = EdcColors.textPrimary;
    IconData icon = Icons.radio_button_unchecked;
    Color iconColor = EdcColors.textMuted;
    String? tag;

    if (isCorrectOption) {
      bgColor = EdcColors.success.withValues(alpha: 0.12);
      borderColor = EdcColors.success;
      textColor = const Color(0xFF14532D);
      icon = Icons.check_circle_rounded;
      iconColor = EdcColors.success;
      tag = isSelectedOption ? 'Votre réponse' : 'Bonne réponse';
    } else if (isWrongSelected) {
      bgColor = EdcColors.danger.withValues(alpha: 0.12);
      borderColor = EdcColors.danger;
      textColor = const Color(0xFF991B1B);
      icon = Icons.cancel_rounded;
      iconColor = EdcColors.danger;
      tag = 'Votre réponse';
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(
          color: borderColor,
          width: (isCorrectOption || isWrongSelected) ? 1.5 : 1,
        ),
      ),
      child: Row(
        children: [
          Icon(icon, color: iconColor, size: 19),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              item.options[optionIndex],
              style: TextStyle(
                color: textColor,
                fontWeight: (isCorrectOption || isWrongSelected)
                    ? FontWeight.w700
                    : FontWeight.w500,
                fontSize: 13.5,
              ),
            ),
          ),
          if (tag != null) ...[
            const SizedBox(width: 8),
            Text(
              tag,
              style: TextStyle(
                color: iconColor,
                fontSize: 11,
                fontWeight: FontWeight.w800,
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _OptionTile extends StatelessWidget {
  const _OptionTile({
    super.key,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: selected
          ? EdcColors.primaryBlue.withValues(alpha: 0.1)
          : const Color(0xFFF8FAFC),
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(14),
            border: Border.all(
              color: selected ? EdcColors.primaryBlue : EdcColors.border,
              width: selected ? 1.8 : 1,
            ),
          ),
          child: Row(
            children: [
              Icon(
                selected
                    ? Icons.check_circle_rounded
                    : Icons.radio_button_unchecked,
                color: selected ? EdcColors.primaryBlue : EdcColors.textMuted,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  label,
                  style: TextStyle(
                    color: selected
                        ? EdcColors.deepBlue
                        : EdcColors.textPrimary,
                    fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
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

String _formatTimer(int totalSeconds) {
  final minutes = (totalSeconds ~/ 60).toString().padLeft(2, '0');
  final seconds = (totalSeconds % 60).toString().padLeft(2, '0');
  return '$minutes:$seconds';
}

String _formatMoney(int value) {
  return value.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (_) => ' ',
  );
}
