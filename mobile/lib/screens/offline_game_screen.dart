import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/scheduler.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../theme/edc_theme.dart';

enum _GameEntityKind { obstacle, letterE, letterD, letterC }

class _GameEntity {
  _GameEntity({
    required this.id,
    required this.lane,
    required this.y,
    required this.kind,
    this.obstacleIcon = '🚧',
  });

  final int id;
  final int lane; // 0 = gauche, 1 = centre, 2 = droite
  double y; // 0.0 (haut) -> 1.0 (bas)
  final _GameEntityKind kind;
  final String obstacleIcon;

  bool get isObstacle => kind == _GameEntityKind.obstacle;

  String get letter => switch (kind) {
    _GameEntityKind.letterE => 'E',
    _GameEntityKind.letterD => 'D',
    _GameEntityKind.letterC => 'C',
    _GameEntityKind.obstacle => '',
  };
}

class _ScorePopup {
  _ScorePopup({
    required this.lane,
    required this.text,
    required this.color,
  });

  final int lane;
  final String text;
  final Color color;
  double progress = 0.0;
}

class OfflineGameScreen extends StatefulWidget {
  const OfflineGameScreen({super.key, this.onRetryConnection});

  final VoidCallback? onRetryConnection;

  @override
  State<OfflineGameScreen> createState() => _OfflineGameScreenState();
}

class _OfflineGameScreenState extends State<OfflineGameScreen>
    with SingleTickerProviderStateMixin {
  static const _bestScoreKey = 'edc_offline_runner_best_score';
  static const _playerY = 0.82;
  static const _hitHalfHeight = 0.068;
  static const _obstacleIcons = ['🚧', '⚡', '🧱', '🛑'];

  late final Ticker _ticker;
  final math.Random _random = math.Random();
  final FocusNode _focusNode = FocusNode();

  int _playerLane = 1;
  int _score = 0;
  int _bestScore = 0;
  int _lettersCollected = 0;
  int _combosCompleted = 0;
  bool _hasE = false;
  bool _hasD = false;
  bool _hasC = false;
  bool _isGameOver = false;
  bool _isPaused = false;
  bool _isNewRecord = false;

  double _roadOffset = 0.0;
  double _spawnAccumulator = 0.0;
  double _distanceAccumulator = 0.0;
  Duration? _lastTick;
  int _nextEntityId = 1;

  final List<_GameEntity> _entities = [];
  final List<_ScorePopup> _popups = [];

  @override
  void initState() {
    super.initState();
    _loadBestScore();
    _ticker = createTicker(_onTick)..start();
  }

  @override
  void dispose() {
    _ticker.dispose();
    _focusNode.dispose();
    super.dispose();
  }

  Future<void> _loadBestScore() async {
    final prefs = await SharedPreferences.getInstance();
    if (!mounted) return;
    setState(() {
      _bestScore = prefs.getInt(_bestScoreKey) ?? 0;
    });
  }

  Future<void> _saveBestScore(int value) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setInt(_bestScoreKey, value);
  }

  double get _currentSpeed {
    // Vitesse en fractions d'écran par seconde : démarre fluide puis accélère
    return math.min(0.88, 0.36 + (_score / 650.0));
  }

  void _onTick(Duration elapsed) {
    if (_isGameOver || _isPaused) {
      _lastTick = elapsed;
      return;
    }

    final previous = _lastTick;
    _lastTick = elapsed;
    if (previous == null) return;

    final dt = ((elapsed - previous).inMicroseconds / 1e6).clamp(0.0, 0.05);
    if (dt <= 0) return;

    final speed = _currentSpeed;
    var hitObstacle = false;

    _roadOffset = (_roadOffset + speed * dt * 2.2) % 1.0;
    _distanceAccumulator += speed * dt;
    if (_distanceAccumulator >= 0.45) {
      _distanceAccumulator -= 0.45;
      _score += 1;
    }

    // Avancer les entités et tester les collisions
    final remaining = <_GameEntity>[];
    for (final entity in _entities) {
      entity.y += speed * dt;

      if (entity.y > 1.12) {
        continue;
      }

      final sameLane = entity.lane == _playerLane;
      final verticallyOverlapping = (entity.y - _playerY).abs() < _hitHalfHeight;

      if (sameLane && verticallyOverlapping) {
        if (entity.isObstacle) {
          hitObstacle = true;
          remaining.add(entity);
        } else {
          _collectLetter(entity);
        }
        continue;
      }

      remaining.add(entity);
    }

    _entities
      ..clear()
      ..addAll(remaining);

    // Animer les popups de points
    for (final popup in _popups) {
      popup.progress += dt * 1.8;
    }
    _popups.removeWhere((p) => p.progress >= 1.0);

    // Générer de nouvelles rangées d'obstacles et de lettres E / D / C
    final spawnInterval = math.max(0.52, 0.96 - (_score / 1100.0));
    _spawnAccumulator += dt;
    if (!hitObstacle && _spawnAccumulator >= spawnInterval) {
      _spawnAccumulator = 0.0;
      _spawnRow();
    }

    if (hitObstacle) {
      _triggerGameOver();
    }

    if (mounted) {
      setState(() {});
    }
  }

  void _collectLetter(_GameEntity entity) {
    _score += 10;
    _lettersCollected += 1;

    switch (entity.kind) {
      case _GameEntityKind.letterE:
        _hasE = true;
      case _GameEntityKind.letterD:
        _hasD = true;
      case _GameEntityKind.letterC:
        _hasC = true;
      case _GameEntityKind.obstacle:
        return;
    }

    if (_hasE && _hasD && _hasC) {
      _score += 50;
      _combosCompleted += 1;
      _hasE = false;
      _hasD = false;
      _hasC = false;
      _popups.add(
        _ScorePopup(
          lane: entity.lane,
          text: 'EDC +60 !',
          color: EdcColors.accentYellow,
        ),
      );
    } else {
      _popups.add(
        _ScorePopup(
          lane: entity.lane,
          text: '+10 ${entity.letter}',
          color: const Color(0xFF34D399),
        ),
      );
    }

    if (_score > _bestScore) {
      _bestScore = _score;
      _isNewRecord = true;
    }
  }

  void _spawnRow() {
    // Choisir 1 ou 2 obstacles, en laissant TOUJOURS au moins 1 voie libre
    final obstacleCount = _random.nextDouble() < 0.42 ? 2 : 1;
    final lanes = [0, 1, 2]..shuffle(_random);

    for (var i = 0; i < obstacleCount; i++) {
      _entities.add(
        _GameEntity(
          id: _nextEntityId++,
          lane: lanes[i],
          y: -0.08,
          kind: _GameEntityKind.obstacle,
          obstacleIcon: _obstacleIcons[_random.nextInt(_obstacleIcons.length)],
        ),
      );
    }

    // Sur une voie libre, faire apparaître une lettre E, D ou C (priorité aux manquantes)
    if (_random.nextDouble() < 0.78) {
      final freeLane = lanes[obstacleCount];
      final missing = <_GameEntityKind>[
        if (!_hasE) _GameEntityKind.letterE,
        if (!_hasD) _GameEntityKind.letterD,
        if (!_hasC) _GameEntityKind.letterC,
      ];
      final pool = missing.isNotEmpty
          ? missing
          : const [
              _GameEntityKind.letterE,
              _GameEntityKind.letterD,
              _GameEntityKind.letterC,
            ];
      final chosen = pool[_random.nextInt(pool.length)];
      _entities.add(
        _GameEntity(
          id: _nextEntityId++,
          lane: freeLane,
          y: -0.08,
          kind: chosen,
        ),
      );
    }
  }

  void _triggerGameOver() {
    _isGameOver = true;
    if (_score >= _bestScore && _score > 0) {
      _bestScore = _score;
      _saveBestScore(_bestScore);
    }
  }

  void _restartGame() {
    setState(() {
      _playerLane = 1;
      _score = 0;
      _lettersCollected = 0;
      _combosCompleted = 0;
      _hasE = false;
      _hasD = false;
      _hasC = false;
      _isGameOver = false;
      _isPaused = false;
      _isNewRecord = false;
      _spawnAccumulator = 0.0;
      _distanceAccumulator = 0.0;
      _lastTick = null;
      _entities.clear();
      _popups.clear();
    });
  }

  void _moveLeft() {
    if (_isGameOver || _isPaused) return;
    if (_playerLane > 0) {
      setState(() => _playerLane -= 1);
    }
  }

  void _moveRight() {
    if (_isGameOver || _isPaused) return;
    if (_playerLane < 2) {
      setState(() => _playerLane += 1);
    }
  }

  void _handleRetryConnection() {
    Navigator.of(context).pop();
    widget.onRetryConnection?.call();
  }

  @override
  Widget build(BuildContext context) {
    return KeyboardListener(
      focusNode: _focusNode,
      autofocus: true,
      onKeyEvent: (event) {
        if (event is! KeyDownEvent) return;
        if (event.logicalKey == LogicalKeyboardKey.arrowLeft) {
          _moveLeft();
        } else if (event.logicalKey == LogicalKeyboardKey.arrowRight) {
          _moveRight();
        }
      },
      child: Scaffold(
        backgroundColor: const Color(0xFF0B1120),
        appBar: AppBar(
          backgroundColor: const Color(0xFF0F172A),
          foregroundColor: Colors.white,
          title: const Text(
            'EDC Runner · Hors ligne',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16.5),
          ),
          actions: [
            IconButton(
              tooltip: _isPaused ? 'Reprendre' : 'Pause',
              onPressed: _isGameOver
                  ? null
                  : () => setState(() => _isPaused = !_isPaused),
              icon: Icon(
                _isPaused ? Icons.play_arrow_rounded : Icons.pause_rounded,
              ),
            ),
            if (widget.onRetryConnection != null)
              IconButton(
                tooltip: 'Réessayer la connexion',
                onPressed: _handleRetryConnection,
                icon: const Icon(Icons.wifi_rounded),
              ),
          ],
        ),
        body: SafeArea(
          child: Column(
            children: [
              _buildHud(),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(14, 6, 14, 10),
                  child: _buildRoadArena(),
                ),
              ),
              _buildControlsBar(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildHud() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      color: const Color(0xFF0F172A),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'SCORE',
                  style: TextStyle(
                    color: Color(0xFF94A3B8),
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.0,
                  ),
                ),
                Text(
                  '$_score',
                  key: const Key('offline-game-score'),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 22,
                    fontWeight: FontWeight.w900,
                  ),
                ),
              ],
            ),
          ),
          Row(
            children: [
              _buildComboChip('E', _hasE, EdcColors.primaryBlue, Colors.white),
              const SizedBox(width: 6),
              _buildComboChip('D', _hasD, const Color(0xFF1D4ED8), Colors.white),
              const SizedBox(width: 6),
              _buildComboChip(
                'C',
                _hasC,
                EdcColors.accentYellow,
                EdcColors.deepBlue,
              ),
            ],
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                const Text(
                  'RECORD',
                  style: TextStyle(
                    color: Color(0xFF94A3B8),
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 1.0,
                  ),
                ),
                Text(
                  '$_bestScore',
                  style: const TextStyle(
                    color: EdcColors.accentYellow,
                    fontSize: 19,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildComboChip(
    String letter,
    bool collected,
    Color activeBg,
    Color activeFg,
  ) {
    return AnimatedContainer(
      duration: const Duration(milliseconds: 180),
      width: 34,
      height: 34,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: collected ? activeBg : const Color(0xFF1E293B),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(
          color: collected ? activeBg : const Color(0xFF334155),
          width: 1.5,
        ),
        boxShadow: collected
            ? [
                BoxShadow(
                  color: activeBg.withValues(alpha: 0.55),
                  blurRadius: 10,
                ),
              ]
            : null,
      ),
      child: Text(
        letter,
        style: TextStyle(
          color: collected ? activeFg : const Color(0xFF64748B),
          fontWeight: FontWeight.w900,
          fontSize: 16,
        ),
      ),
    );
  }

  Widget _buildRoadArena() {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onHorizontalDragEnd: (details) {
        final velocity = details.primaryVelocity ?? 0;
        if (velocity < -120) {
          _moveLeft();
        } else if (velocity > 120) {
          _moveRight();
        }
      },
      child: LayoutBuilder(
        builder: (context, constraints) {
          final width = constraints.maxWidth;
          final height = constraints.maxHeight;
          final laneWidth = width / 3;

          return ClipRRect(
            borderRadius: BorderRadius.circular(20),
            child: Stack(
              children: [
                // 3 routes + lignes pointillées défilantes
                Positioned.fill(
                  child: CustomPaint(
                    painter: _ThreeLaneRoadPainter(offset: _roadOffset),
                  ),
                ),

                // Obstacles et lettres E / D / C
                for (final entity in _entities)
                  Positioned(
                    left: entity.lane * laneWidth + (laneWidth - 54) / 2,
                    top: entity.y * height - 27,
                    width: 54,
                    height: 54,
                    child: _buildEntityWidget(entity),
                  ),

                // Lutin Ordinateur (joueur)
                AnimatedPositioned(
                  duration: const Duration(milliseconds: 110),
                  curve: Curves.easeOutCubic,
                  left: _playerLane * laneWidth + (laneWidth - 62) / 2,
                  top: _playerY * height - 31,
                  width: 62,
                  height: 62,
                  child: _buildLaptopPlayer(),
                ),

                // Popups de points (+10, EDC +60 !)
                for (final popup in _popups)
                  Positioned(
                    left: popup.lane * laneWidth,
                    width: laneWidth,
                    top: (_playerY - 0.08 - popup.progress * 0.12) * height,
                    child: Opacity(
                      opacity: (1.0 - popup.progress).clamp(0.0, 1.0),
                      child: Text(
                        popup.text,
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: popup.color,
                          fontWeight: FontWeight.w900,
                          fontSize: 16,
                          shadows: const [
                            Shadow(color: Colors.black87, blurRadius: 6),
                          ],
                        ),
                      ),
                    ),
                  ),

                // Overlay Pause
                if (_isPaused && !_isGameOver)
                  Positioned.fill(
                    child: Container(
                      color: Colors.black.withValues(alpha: 0.65),
                      alignment: Alignment.center,
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Text(
                            'Pause',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: 26,
                              fontWeight: FontWeight.w900,
                            ),
                          ),
                          const SizedBox(height: 16),
                          FilledButton.icon(
                            onPressed: () => setState(() => _isPaused = false),
                            style: FilledButton.styleFrom(
                              backgroundColor: EdcColors.primaryBlue,
                              foregroundColor: Colors.white,
                            ),
                            icon: const Icon(Icons.play_arrow_rounded),
                            label: const Text('Reprendre'),
                          ),
                        ],
                      ),
                    ),
                  ),

                // Overlay Fin de partie
                if (_isGameOver) _buildGameOverOverlay(),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _buildLaptopPlayer() {
    return Container(
      key: const Key('offline-game-player'),
      decoration: BoxDecoration(
        gradient: EdcColors.primaryGradient,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: EdcColors.accentYellow, width: 2.2),
        boxShadow: [
          BoxShadow(
            color: EdcColors.primaryBlue.withValues(alpha: 0.55),
            blurRadius: 16,
            spreadRadius: 1,
          ),
        ],
      ),
      alignment: Alignment.center,
      child: const Text(
        '💻',
        style: TextStyle(fontSize: 30, height: 1),
      ),
    );
  }

  Widget _buildEntityWidget(_GameEntity entity) {
    if (entity.isObstacle) {
      return Container(
        decoration: BoxDecoration(
          color: const Color(0xFF991B1B),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFF87171), width: 2),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFFEF4444).withValues(alpha: 0.4),
              blurRadius: 10,
            ),
          ],
        ),
        alignment: Alignment.center,
        child: Text(
          entity.obstacleIcon,
          style: const TextStyle(fontSize: 26, height: 1),
        ),
      );
    }

    final (bg, fg) = switch (entity.kind) {
      _GameEntityKind.letterE => (EdcColors.primaryBlue, Colors.white),
      _GameEntityKind.letterD => (EdcColors.deepBlue, Colors.white),
      _GameEntityKind.letterC => (EdcColors.accentYellow, EdcColors.deepBlue),
      _GameEntityKind.obstacle => (Colors.red, Colors.white),
    };

    return Container(
      decoration: BoxDecoration(
        color: bg,
        shape: BoxShape.circle,
        border: Border.all(color: Colors.white, width: 2),
        boxShadow: [
          BoxShadow(
            color: bg.withValues(alpha: 0.6),
            blurRadius: 12,
          ),
        ],
      ),
      alignment: Alignment.center,
      child: Text(
        entity.letter,
        style: TextStyle(
          color: fg,
          fontSize: 24,
          fontWeight: FontWeight.w900,
        ),
      ),
    );
  }

  Widget _buildGameOverOverlay() {
    return Positioned.fill(
      child: Container(
        color: const Color(0xFF0B1120).withValues(alpha: 0.88),
        padding: const EdgeInsets.all(24),
        alignment: Alignment.center,
        child: Card(
          color: const Color(0xFF1E293B),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(20),
            side: const BorderSide(color: Color(0xFF334155)),
          ),
          child: Padding(
            padding: const EdgeInsets.all(22),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Text('💻', style: TextStyle(fontSize: 38)),
                const SizedBox(height: 8),
                const Text(
                  'Partie terminée !',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 21,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                if (_isNewRecord) ...[
                  const SizedBox(height: 6),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: EdcColors.accentYellow.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: const Text(
                      '🏆 Nouveau record !',
                      style: TextStyle(
                        color: EdcColors.accentYellow,
                        fontWeight: FontWeight.w800,
                        fontSize: 12.5,
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                Text(
                  'Score : $_score pts',
                  style: const TextStyle(
                    color: EdcColors.accentYellow,
                    fontSize: 22,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  '$_lettersCollected lettres E·D·C collectées · $_combosCompleted combo${_combosCompleted > 1 ? 's' : ''}',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    color: Color(0xFFCBD5E1),
                    fontSize: 13,
                  ),
                ),
                const SizedBox(height: 20),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    key: const Key('offline-game-restart'),
                    onPressed: _restartGame,
                    style: FilledButton.styleFrom(
                      backgroundColor: EdcColors.primaryBlue,
                      foregroundColor: Colors.white,
                      minimumSize: const Size.fromHeight(46),
                    ),
                    icon: const Icon(Icons.replay_rounded),
                    label: const Text(
                      'Rejouer',
                      style: TextStyle(fontWeight: FontWeight.w800),
                    ),
                  ),
                ),
                if (widget.onRetryConnection != null) ...[
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      onPressed: _handleRetryConnection,
                      style: OutlinedButton.styleFrom(
                        foregroundColor: Colors.white,
                        side: const BorderSide(color: Color(0xFF475569)),
                        minimumSize: const Size.fromHeight(44),
                      ),
                      icon: const Icon(Icons.wifi_rounded, size: 18),
                      label: const Text('Réessayer la connexion'),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildControlsBar() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 14),
      child: Row(
        children: [
          Expanded(
            child: FilledButton.icon(
              key: const Key('offline-game-left'),
              onPressed: _moveLeft,
              style: FilledButton.styleFrom(
                backgroundColor: const Color(0xFF1E293B),
                foregroundColor: Colors.white,
                minimumSize: const Size.fromHeight(50),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
              ),
              icon: const Icon(Icons.arrow_back_rounded),
              label: const Text(
                'Gauche',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: FilledButton.icon(
              key: const Key('offline-game-right'),
              onPressed: _moveRight,
              style: FilledButton.styleFrom(
                backgroundColor: const Color(0xFF1E293B),
                foregroundColor: Colors.white,
                minimumSize: const Size.fromHeight(50),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
              ),
              icon: const Icon(Icons.arrow_forward_rounded),
              label: const Text(
                'Droite',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _ThreeLaneRoadPainter extends CustomPainter {
  const _ThreeLaneRoadPainter({required this.offset});

  final double offset;

  @override
  void paint(Canvas canvas, Size size) {
    final bgPaint = Paint()..color = const Color(0xFF1E293B);
    canvas.drawRect(Offset.zero & size, bgPaint);

    // Bordures latérales lumineuses EDC
    final edgePaint = Paint()
      ..color = EdcColors.primaryBlue.withValues(alpha: 0.7)
      ..strokeWidth = 4;
    canvas.drawLine(const Offset(2, 0), Offset(2, size.height), edgePaint);
    canvas.drawLine(
      Offset(size.width - 2, 0),
      Offset(size.width - 2, size.height),
      edgePaint,
    );

    // Lignes pointillées séparant les 3 routes
    final dashPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.25)
      ..strokeWidth = 3
      ..strokeCap = StrokeCap.round;

    const dashHeight = 26.0;
    const gap = 24.0;
    const step = dashHeight + gap;
    final startY = (offset * step) - step;

    for (final laneIdx in [1, 2]) {
      final x = (size.width / 3) * laneIdx;
      for (var y = startY; y < size.height; y += step) {
        canvas.drawLine(Offset(x, y), Offset(x, y + dashHeight), dashPaint);
      }
    }
  }

  @override
  bool shouldRepaint(covariant _ThreeLaneRoadPainter oldDelegate) {
    return oldDelegate.offset != offset;
  }
}
