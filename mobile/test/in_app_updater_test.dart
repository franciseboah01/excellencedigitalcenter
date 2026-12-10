import 'dart:io';

import 'package:edc_mobile/config/app_version.dart';
import 'package:edc_mobile/services/in_app_updater.dart';
import 'package:edc_mobile/widgets/in_app_update_dialog.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

class _FakeInAppUpdater extends InAppUpdater {
  _FakeInAppUpdater({required this.onInstall, required this.onOpenSettings});

  final Future<ApkInstallResult> Function(String path) onInstall;
  final Future<void> Function() onOpenSettings;

  @override
  bool get isSupportedPlatform => true;

  @override
  Future<String> downloadApk({
    required Uri apkUri,
    required void Function(int receivedBytes, int? totalBytes) onProgress,
  }) async {
    onProgress(50 * 1024, 100 * 1024);
    onProgress(100 * 1024, 100 * 1024);
    return '/cache/updates/EDC-App.apk';
  }

  @override
  Future<ApkInstallResult> installApk(String apkPath) => onInstall(apkPath);

  @override
  Future<void> openInstallPermissionSettings() => onOpenSettings();
}

void main() {
  test('AppVersion.extractVersion and isAlreadyInstalled detect up-to-date notifications', () {
    expect(
      AppVersion.extractVersion('Mise à jour EDC v1.1.9 disponible'),
      '1.1.9',
    );
    expect(
      AppVersion.extractVersion('Version 1.2.0 disponible : nouveautés'),
      '1.2.0',
    );
    expect(AppVersion.extractVersion('Aucune version ici'), isNull);

    expect(
      AppVersion.isAlreadyInstalled('1.1.9', currentVersion: '1.1.9'),
      isTrue,
    );
    expect(
      AppVersion.isAlreadyInstalled('1.1.8', currentVersion: '1.1.9'),
      isTrue,
    );
    expect(
      AppVersion.isAlreadyInstalled('1.2.0', currentVersion: '1.1.9'),
      isFalse,
    );
  });

  test('InAppUpdater.resolveApkUri resolves direct HTTPS .apk and /telecharger', () {
    expect(
      InAppUpdater.resolveApkUri(
        'https://excellencedc.alwaysdata.net/downloads/EDC-App.apk',
      ),
      Uri.parse('https://excellencedc.alwaysdata.net/downloads/EDC-App.apk'),
    );

    expect(
      InAppUpdater.resolveApkUri(
        'https://excellencedc.alwaysdata.net/telecharger',
      ),
      Uri.parse('https://excellencedc.alwaysdata.net/downloads/EDC-App.apk'),
    );

    expect(
      InAppUpdater.resolveApkUri(
        'http://excellencedc.alwaysdata.net/downloads/EDC-App.apk',
      ),
      isNull,
    );

    expect(
      InAppUpdater.resolveApkUri(
        'https://play.google.com/store/apps/details?id=edc',
      ),
      isNull,
    );
  });

  test('InAppUpdater.downloadApk streams valid APK to cache and rejects non-APK HTML', () async {
    TestWidgetsFlutterBinding.ensureInitialized();
    final tempDir = Directory.systemTemp.createTempSync('edc_update_unit_');
    const channel = MethodChannel('ci.edc.edc_mobile/app_updater');

    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(channel, (call) async {
          if (call.method == 'getUpdateCacheDir') return tempDir.path;
          return null;
        });

    addTearDown(() {
      TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(channel, null);
      if (tempDir.existsSync()) {
        tempDir.deleteSync(recursive: true);
      }
    });

    final fakeApkBytes = Uint8List(120 * 1024);
    fakeApkBytes[0] = 0x50; // P
    fakeApkBytes[1] = 0x4B; // K

    final updater = InAppUpdater(
      channel: channel,
      client: MockClient.streaming((request, bodyStream) async {
        return http.StreamedResponse(
          Stream<List<int>>.value(fakeApkBytes),
          200,
          contentLength: fakeApkBytes.length,
        );
      }),
    );

    var lastReceived = 0;
    final apkPath = await updater.downloadApk(
      apkUri: Uri.parse(
        'https://excellencedc.alwaysdata.net/downloads/EDC-App.apk',
      ),
      onProgress: (received, total) => lastReceived = received,
    );

    expect(lastReceived, fakeApkBytes.length);
    expect(File(apkPath).existsSync(), isTrue);

    // Un contenu HTML d'erreur ne doit jamais être accepté comme APK
    final htmlUpdater = InAppUpdater(
      channel: channel,
      client: MockClient.streaming((request, bodyStream) async {
        final htmlBytes = '<html>404</html>'.codeUnits;
        return http.StreamedResponse(
          Stream<List<int>>.value(htmlBytes),
          200,
          contentLength: htmlBytes.length,
        );
      }),
    );

    await expectLater(
      htmlUpdater.downloadApk(
        apkUri: Uri.parse(
          'https://excellencedc.alwaysdata.net/downloads/EDC-App.apk',
        ),
        onProgress: (_, _) {},
      ),
      throwsA(isA<InAppUpdateException>()),
    );
  });

  testWidgets(
    'in-app update dialog prompts for unknown-sources permission and launches installer on resume',
    (tester) async {
      var installAttempts = 0;
      var openedSettings = false;

      final updater = _FakeInAppUpdater(
        onInstall: (path) async {
          installAttempts++;
          return installAttempts == 1
              ? ApkInstallResult.permissionRequired
              : ApkInstallResult.launched;
        },
        onOpenSettings: () async {
          openedSettings = true;
        },
      );

      await tester.pumpWidget(
        MaterialApp(
          home: Builder(
            builder: (context) => Scaffold(
              body: ElevatedButton(
                onPressed: () {
                  startInAppOrExternalUpdate(
                    context,
                    versionLabel: '1.1.9',
                    updateUrl:
                        'https://excellencedc.alwaysdata.net/downloads/EDC-App.apk',
                    updater: updater,
                  );
                },
                child: const Text('Lancer MAJ'),
              ),
            ),
          ),
        ),
      );

      await tester.tap(find.text('Lancer MAJ'));
      await tester.pumpAndSettle();

      // 1re tentative -> demande permission Android
      expect(
        find.byKey(const Key('in-app-update-permission-button')),
        findsOneWidget,
      );
      await tester.tap(find.byKey(const Key('in-app-update-permission-button')));
      await tester.pumpAndSettle();
      expect(openedSettings, isTrue);

      // Retour dans l'application après activation -> relance automatiquement l'installateur
      tester.binding.handleAppLifecycleStateChanged(AppLifecycleState.resumed);
      await tester.pumpAndSettle();

      expect(installAttempts, 2);
      expect(
        find.byKey(const Key('in-app-update-relaunch-button')),
        findsOneWidget,
      );
    },
  );
}
