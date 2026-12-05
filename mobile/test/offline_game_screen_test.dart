import 'package:edc_mobile/screens/offline_game_screen.dart';
import 'package:edc_mobile/widgets/edc_loading_widget.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  testWidgets('EdcOfflineState opens EDC Runner mini-game on tap', (
    tester,
  ) async {
    var retried = false;

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: EdcOfflineState(onRetry: () => retried = true),
        ),
      ),
    );
    await tester.pump();

    expect(find.byKey(const Key('offline-play-game-button')), findsOneWidget);
    expect(find.text('Jouer en attendant'), findsOneWidget);

    await tester.tap(find.byKey(const Key('offline-play-game-button')));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));

    expect(find.text('EDC Runner · Hors ligne'), findsOneWidget);
    expect(find.byKey(const Key('offline-game-player')), findsOneWidget);
    expect(
      find.descendant(
        of: find.byKey(const Key('offline-game-player')),
        matching: find.text('💻'),
      ),
      findsOneWidget,
    );

    // Déplacement gauche / droite
    await tester.tap(find.byKey(const Key('offline-game-left')));
    await tester.pump(const Duration(milliseconds: 150));
    await tester.tap(find.byKey(const Key('offline-game-right')));
    await tester.pump(const Duration(milliseconds: 150));

    // Pause / Reprendre
    await tester.tap(find.byTooltip('Pause'));
    await tester.pump();
    expect(find.text('Pause'), findsOneWidget);
    await tester.tap(find.text('Reprendre'));
    await tester.pump();
    expect(find.text('Pause'), findsNothing);

    // Reconnexion depuis l'AppBar du jeu
    await tester.tap(find.byTooltip('Réessayer la connexion'));
    await tester.pump();
    expect(retried, isTrue);
  });

  testWidgets('OfflineGameScreen displays HUD, score and E D C combo slots', (
    tester,
  ) async {
    SharedPreferences.setMockInitialValues({
      'edc_offline_runner_best_score': 120,
    });

    await tester.pumpWidget(const MaterialApp(home: OfflineGameScreen()));
    await tester.pump(const Duration(milliseconds: 200));

    expect(find.text('SCORE'), findsOneWidget);
    expect(find.text('RECORD'), findsOneWidget);
    expect(find.text('120'), findsOneWidget);
    expect(find.text('E'), findsWidgets);
    expect(find.text('D'), findsWidgets);
    expect(find.text('C'), findsWidgets);
    expect(find.byKey(const Key('offline-game-left')), findsOneWidget);
    expect(find.byKey(const Key('offline-game-right')), findsOneWidget);
  });
}
