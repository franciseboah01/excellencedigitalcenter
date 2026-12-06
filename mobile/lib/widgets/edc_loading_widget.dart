import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../screens/offline_game_screen.dart';
import '../theme/edc_theme.dart';

/// Animation fluide en vague des lettres E · D · C aux couleurs d'Excellence Digital Center.
class EdcAnimatedLetters extends StatefulWidget {
  const EdcAnimatedLetters({super.key, this.tileSize = 54, this.fontSize = 26});

  final double tileSize;
  final double fontSize;

  @override
  State<EdcAnimatedLetters> createState() => _EdcAnimatedLettersState();
}

class _EdcAnimatedLettersState extends State<EdcAnimatedLetters>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1350),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    const letters = [
      (
        char: 'E',
        bg: EdcColors.primaryBlue,
        fg: Colors.white,
        phase: 0.0,
      ),
      (
        char: 'D',
        bg: EdcColors.deepBlue,
        fg: Colors.white,
        phase: 0.22,
      ),
      (
        char: 'C',
        bg: EdcColors.accentYellow,
        fg: EdcColors.deepBlue,
        phase: 0.44,
      ),
    ];

    return AnimatedBuilder(
      animation: _controller,
      builder: (context, _) {
        return Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            for (var i = 0; i < letters.length; i++) ...[
              if (i > 0) const SizedBox(width: 10),
              _buildTile(
                char: letters[i].char,
                bg: letters[i].bg,
                fg: letters[i].fg,
                phase: letters[i].phase,
              ),
            ],
          ],
        );
      },
    );
  }

  Widget _buildTile({
    required String char,
    required Color bg,
    required Color fg,
    required double phase,
  }) {
    final t = (_controller.value - phase) % 1.0;
    final wave = math.sin(t * 2 * math.pi);
    final dy = -10.0 * math.max(0.0, wave);
    final scale = 1.0 + 0.07 * math.max(0.0, wave);

    return Transform.translate(
      offset: Offset(0, dy),
      child: Transform.scale(
        scale: scale,
        child: Container(
          width: widget.tileSize,
          height: widget.tileSize,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: bg,
            borderRadius: BorderRadius.circular(16),
            boxShadow: [
              BoxShadow(
                color: bg.withValues(alpha: 0.28),
                blurRadius: 12,
                offset: const Offset(0, 6),
              ),
            ],
          ),
          child: Text(
            char,
            style: TextStyle(
              color: fg,
              fontSize: widget.fontSize,
              fontWeight: FontWeight.w900,
              letterSpacing: 0.5,
            ),
          ),
        ),
      ),
    );
  }
}

/// Écran / bloc de chargement animé aux couleurs EDC.
class EdcAnimatedLoader extends StatelessWidget {
  const EdcAnimatedLoader({
    super.key,
    this.message = 'Chargement en cours...',
    this.compact = false,
  });

  final String message;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: EdgeInsets.symmetric(
          horizontal: 24,
          vertical: compact ? 28 : 48,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            EdcAnimatedLetters(
              tileSize: compact ? 46 : 56,
              fontSize: compact ? 22 : 27,
            ),
            const SizedBox(height: 18),
            Text(
              message,
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: EdcColors.deepBlue,
                fontWeight: FontWeight.w700,
                fontSize: 14.5,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Détecte si un message d'erreur correspond à un problème de connexion internet / réseau.
bool isEdcOfflineError(String? message) {
  if (message == null || message.trim().isEmpty) return false;
  final lower = message.toLowerCase();
  return lower.contains('connexion') ||
      lower.contains('internet') ||
      lower.contains('réseau') ||
      lower.contains('reseau') ||
      lower.contains('joindre') ||
      lower.contains('hors ligne') ||
      lower.contains('socket') ||
      lower.contains('timeout');
}

/// État hors connexion animé avec les lettres EDC + bouton Réessayer.
class EdcOfflineState extends StatelessWidget {
  const EdcOfflineState({
    super.key,
    required this.onRetry,
    this.title = 'Oups ! Vérifiez votre connexion',
    this.subtitle =
        'Impossible de charger les données pour le moment. Vérifiez votre accès internet puis réessayez.',
    this.retryButtonKey,
  });

  final VoidCallback onRetry;
  final String title;
  final String subtitle;
  final Key? retryButtonKey;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 32),
        child: Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 28),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const EdcAnimatedLetters(tileSize: 50, fontSize: 24),
                const SizedBox(height: 18),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: EdcColors.danger.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.wifi_off_rounded,
                        size: 16,
                        color: Color(0xFFB91C1C),
                      ),
                      SizedBox(width: 6),
                      Text(
                        'Hors connexion',
                        style: TextStyle(
                          color: Color(0xFFB91C1C),
                          fontWeight: FontWeight.w700,
                          fontSize: 12.5,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                Text(
                  title,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: EdcColors.deepBlue,
                    fontWeight: FontWeight.w800,
                    fontSize: 17,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  subtitle,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: EdcColors.textMuted,
                    fontSize: 13.5,
                    height: 1.45,
                  ),
                ),
                const SizedBox(height: 20),
                FilledButton.icon(
                  key: retryButtonKey ?? const Key('offline-retry-button'),
                  onPressed: onRetry,
                  style: FilledButton.styleFrom(
                    backgroundColor: EdcColors.primaryBlue,
                    foregroundColor: Colors.white,
                    minimumSize: const Size(210, 46),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Icon(Icons.refresh_rounded, size: 19),
                  label: const Text(
                    'Réessayer',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  key: const Key('offline-play-game-button'),
                  onPressed: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) =>
                            OfflineGameScreen(onRetryConnection: onRetry),
                      ),
                    );
                  },
                  style: OutlinedButton.styleFrom(
                    foregroundColor: EdcColors.deepBlue,
                    side: const BorderSide(
                      color: EdcColors.primaryBlue,
                      width: 1.4,
                    ),
                    minimumSize: const Size(210, 44),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Text('💻', style: TextStyle(fontSize: 17)),
                  label: const Text(
                    'Jouer en attendant',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
