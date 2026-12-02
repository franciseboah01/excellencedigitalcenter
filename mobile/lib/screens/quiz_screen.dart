import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/quiz_models.dart';
import '../services/quiz_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';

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

  Future<void> _loadQuiz() async {
    _countdownTimer?.cancel();
    setState(() {
      _isLoading = true;
      _errorMessage = null;
      _result = null;
      _currentIndex = 0;
      _answers.clear();
    });

    try {
      final quiz = await widget.api.fetchFormationQuiz(widget.formationId);
      if (!mounted) return;
      setState(() {
        _quiz = quiz;
        _remainingSeconds = quiz.durationMinutes * 60;
        _isLoading = false;
      });
      _startTimer();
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

  Future<void> _openCertificate(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null) return;

    final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Impossible d’ouvrir le certificat.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(
        title: Text('Quiz : ${widget.formationTitle}'),
        actions: [
          if (_quiz != null && _result == null)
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
          : _result != null
          ? _buildResult(_result!)
          : _buildQuestionView(_quiz!),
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
                    onPressed: () => _openCertificate(cert.printableUrl),
                    icon: const Icon(Icons.workspace_premium_rounded),
                    label: const Text('Voir / Télécharger le certificat'),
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
                      'Soldez le reste à payer (${result.remainingAmount} FCFA) depuis « Mes formations » pour débloquer automatiquement votre certificat officiel.',
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                OutlinedButton.icon(
                  onPressed: _loadQuiz,
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size.fromHeight(46),
                  ),
                  icon: const Icon(Icons.refresh),
                  label: const Text('Recommencer le quiz'),
                ),
              ],
            ),
          ),
        ),
      ],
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
