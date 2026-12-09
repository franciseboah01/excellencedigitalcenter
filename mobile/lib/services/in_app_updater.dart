import 'dart:async';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;

enum ApkInstallResult { launched, permissionRequired }

class InAppUpdateException implements Exception {
  const InAppUpdateException(this.message);

  final String message;

  @override
  String toString() => message;
}

class InAppUpdater {
  InAppUpdater({http.Client? client, MethodChannel? channel})
    : _client = client ?? http.Client(),
      _channel = channel ?? const MethodChannel(_channelName);

  static const _channelName = 'ci.edc.edc_mobile/app_updater';

  final http.Client _client;
  final MethodChannel _channel;

  bool get isSupportedPlatform =>
      !kIsWeb && defaultTargetPlatform == TargetPlatform.android;

  /// Résout l'URL directe de l'APK (HTTPS uniquement).
  /// Si l'URL pointe vers `/telecharger`, dérive automatiquement `/downloads/EDC-App.apk`.
  static Uri? resolveApkUri(String rawUrl) {
    final trimmed = rawUrl.trim();
    if (trimmed.isEmpty) return null;
    final uri = Uri.tryParse(trimmed);
    if (uri == null || uri.scheme.toLowerCase() != 'https' || uri.host.isEmpty) {
      return null;
    }

    final lowerPath = uri.path.toLowerCase();
    if (lowerPath.endsWith('.apk')) {
      return uri;
    }

    if (lowerPath == '/telecharger' || lowerPath == '/telecharger/') {
      return Uri(
        scheme: uri.scheme,
        host: uri.host,
        port: uri.hasPort ? uri.port : null,
        path: '/downloads/EDC-App.apk',
      );
    }

    return null;
  }

  Future<String> downloadApk({
    required Uri apkUri,
    required void Function(int receivedBytes, int? totalBytes) onProgress,
  }) async {
    final String? cacheDir;
    try {
      cacheDir = await _channel.invokeMethod<String>('getUpdateCacheDir');
    } on PlatformException catch (error) {
      throw InAppUpdateException(
        error.message ?? 'Dossier temporaire indisponible sur cet appareil.',
      );
    } on MissingPluginException {
      throw const InAppUpdateException(
        'Installation intégrée indisponible sur cet appareil.',
      );
    }

    if (cacheDir == null || cacheDir.isEmpty) {
      throw const InAppUpdateException(
        'Impossible de préparer le téléchargement de la mise à jour.',
      );
    }

    final partFile = File('$cacheDir${Platform.pathSeparator}EDC-App.apk.part');
    final finalFile = File('$cacheDir${Platform.pathSeparator}EDC-App.apk');

    http.StreamedResponse response;
    try {
      final request = http.Request('GET', apkUri);
      response = await _client.send(request).timeout(const Duration(seconds: 30));
    } on TimeoutException {
      throw const InAppUpdateException(
        'Le téléchargement a expiré. Vérifiez votre connexion internet.',
      );
    } on http.ClientException {
      throw const InAppUpdateException(
        'Impossible de télécharger la mise à jour. Vérifiez votre connexion.',
      );
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw InAppUpdateException(
        'Le fichier de mise à jour est momentanément indisponible (code ${response.statusCode}).',
      );
    }

    final totalBytes =
        (response.contentLength != null && response.contentLength! > 0)
        ? response.contentLength
        : null;

    var receivedBytes = 0;
    final headerBytes = <int>[];
    final sink = partFile.openWrite();
    try {
      await for (final chunk in response.stream) {
        if (headerBytes.length < 2) {
          final needed = 2 - headerBytes.length;
          headerBytes.addAll(chunk.take(needed));
        }
        sink.add(chunk);
        receivedBytes += chunk.length;
        onProgress(receivedBytes, totalBytes);
      }
      await sink.flush();
    } catch (_) {
      await sink.close();
      if (partFile.existsSync()) {
        partFile.deleteSync();
      }
      throw const InAppUpdateException(
        'Le téléchargement a été interrompu. Veuillez réessayer.',
      );
    }
    await sink.close();

    // Un APK Android valide est une archive ZIP commençant par "PK" (0x50, 0x4B)
    final isZipSignature =
        headerBytes.length >= 2 && headerBytes[0] == 0x50 && headerBytes[1] == 0x4B;
    if (!isZipSignature || receivedBytes < 100 * 1024) {
      if (partFile.existsSync()) {
        partFile.deleteSync();
      }
      throw const InAppUpdateException(
        'Le fichier téléchargé n’est pas un installateur Android valide.',
      );
    }

    if (finalFile.existsSync()) {
      finalFile.deleteSync();
    }
    await partFile.rename(finalFile.path);
    return finalFile.path;
  }

  Future<ApkInstallResult> installApk(String apkPath) async {
    try {
      final result = await _channel.invokeMethod<String>('installApk', {
        'path': apkPath,
      });
      if (result == 'permission_required') {
        return ApkInstallResult.permissionRequired;
      }
      return ApkInstallResult.launched;
    } on PlatformException catch (error) {
      throw InAppUpdateException(
        error.message ?? 'Impossible de lancer l’installateur Android.',
      );
    } on MissingPluginException {
      throw const InAppUpdateException(
        'Installation intégrée indisponible sur cet appareil.',
      );
    }
  }

  Future<void> openInstallPermissionSettings() async {
    try {
      await _channel.invokeMethod<bool>('openInstallPermissionSettings');
    } on PlatformException catch (error) {
      throw InAppUpdateException(
        error.message ??
            'Ouvrez les paramètres Android pour autoriser l’installation depuis EDC.',
      );
    }
  }
}
