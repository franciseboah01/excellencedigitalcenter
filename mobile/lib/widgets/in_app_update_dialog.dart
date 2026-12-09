import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../services/in_app_updater.dart';
import '../theme/edc_theme.dart';

Future<void> startInAppOrExternalUpdate(
  BuildContext context, {
  required String versionLabel,
  required String updateUrl,
  bool barrierDismissible = true,
  InAppUpdater? updater,
}) async {
  final effectiveUpdater = updater ?? InAppUpdater();
  final apkUri = InAppUpdater.resolveApkUri(updateUrl);

  if (!effectiveUpdater.isSupportedPlatform || apkUri == null) {
    final fallbackUri = Uri.tryParse(updateUrl);
    if (fallbackUri != null) {
      await launchUrl(fallbackUri, mode: LaunchMode.externalApplication);
    }
    return;
  }

  await showDialog<void>(
    context: context,
    barrierDismissible: barrierDismissible,
    builder: (_) => _InAppUpdateDialog(
      versionLabel: versionLabel,
      apkUri: apkUri,
      fallbackUrl: updateUrl,
      barrierDismissible: barrierDismissible,
      updater: effectiveUpdater,
    ),
  );
}

enum _UpdatePhase {
  downloading,
  installing,
  needsPermission,
  launched,
  error,
}

class _InAppUpdateDialog extends StatefulWidget {
  const _InAppUpdateDialog({
    required this.versionLabel,
    required this.apkUri,
    required this.fallbackUrl,
    required this.barrierDismissible,
    required this.updater,
  });

  final String versionLabel;
  final Uri apkUri;
  final String fallbackUrl;
  final bool barrierDismissible;
  final InAppUpdater updater;

  @override
  State<_InAppUpdateDialog> createState() => _InAppUpdateDialogState();
}

class _InAppUpdateDialogState extends State<_InAppUpdateDialog>
    with WidgetsBindingObserver {
  _UpdatePhase _phase = _UpdatePhase.downloading;
  int _receivedBytes = 0;
  int? _totalBytes;
  String? _downloadedPath;
  String? _errorMessage;
  bool _awaitingPermissionReturn = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    unawaited(_startDownloadAndInstall());
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed &&
        _awaitingPermissionReturn &&
        _downloadedPath != null) {
      _awaitingPermissionReturn = false;
      unawaited(_triggerInstall(_downloadedPath!));
    }
  }

  Future<void> _startDownloadAndInstall() async {
    setState(() {
      _phase = _UpdatePhase.downloading;
      _receivedBytes = 0;
      _totalBytes = null;
      _errorMessage = null;
    });

    try {
      final path = await widget.updater.downloadApk(
        apkUri: widget.apkUri,
        onProgress: (received, total) {
          if (!mounted) return;
          setState(() {
            _receivedBytes = received;
            _totalBytes = total;
          });
        },
      );
      if (!mounted) return;
      _downloadedPath = path;
      await _triggerInstall(path);
    } on InAppUpdateException catch (error) {
      if (!mounted) return;
      setState(() {
        _phase = _UpdatePhase.error;
        _errorMessage = error.message;
      });
    }
  }

  Future<void> _triggerInstall(String path) async {
    setState(() {
      _phase = _UpdatePhase.installing;
      _errorMessage = null;
    });

    try {
      final result = await widget.updater.installApk(path);
      if (!mounted) return;
      setState(() {
        _phase = result == ApkInstallResult.permissionRequired
            ? _UpdatePhase.needsPermission
            : _UpdatePhase.launched;
      });
    } on InAppUpdateException catch (error) {
      if (!mounted) return;
      setState(() {
        _phase = _UpdatePhase.error;
        _errorMessage = error.message;
      });
    }
  }

  Future<void> _openPermissionSettings() async {
    try {
      _awaitingPermissionReturn = true;
      await widget.updater.openInstallPermissionSettings();
    } on InAppUpdateException catch (error) {
      _awaitingPermissionReturn = false;
      if (!mounted) return;
      setState(() {
        _phase = _UpdatePhase.error;
        _errorMessage = error.message;
      });
    }
  }

  Future<void> _openFallbackInBrowser() async {
    final uri = Uri.tryParse(widget.fallbackUrl);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  String _formatMegabytes(int bytes) {
    final mb = bytes / (1024 * 1024);
    return '${mb.toStringAsFixed(1).replaceAll('.', ',')} Mo';
  }

  @override
  Widget build(BuildContext context) {
    final progress = (_totalBytes != null && _totalBytes! > 0)
        ? (_receivedBytes / _totalBytes!).clamp(0.0, 1.0)
        : null;
    final percentLabel = progress != null
        ? '${(progress * 100).round()} %'
        : null;

    return PopScope(
      canPop: widget.barrierDismissible && _phase != _UpdatePhase.downloading,
      child: AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Row(
          children: [
            const Icon(Icons.system_update_rounded, color: EdcColors.primaryBlue),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                'Mise à jour v${widget.versionLabel}',
                style: const TextStyle(
                  color: EdcColors.deepBlue,
                  fontSize: 17,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (_phase == _UpdatePhase.downloading) ...[
              const Text(
                'Téléchargement de la nouvelle version directement dans l’application…',
                style: TextStyle(fontSize: 13.5, color: EdcColors.textPrimary),
              ),
              const SizedBox(height: 16),
              ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: LinearProgressIndicator(
                  key: const Key('in-app-update-progress'),
                  value: progress,
                  minHeight: 8,
                  backgroundColor: EdcColors.border,
                  color: EdcColors.primaryBlue,
                ),
              ),
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    _totalBytes != null
                        ? '${_formatMegabytes(_receivedBytes)} / ${_formatMegabytes(_totalBytes!)}'
                        : _formatMegabytes(_receivedBytes),
                    style: const TextStyle(
                      fontSize: 12,
                      color: EdcColors.textMuted,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  if (percentLabel != null)
                    Text(
                      percentLabel,
                      style: const TextStyle(
                        fontSize: 12.5,
                        color: EdcColors.primaryBlue,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                ],
              ),
            ] else if (_phase == _UpdatePhase.installing) ...[
              const Row(
                children: [
                  SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(strokeWidth: 2.2),
                  ),
                  SizedBox(width: 12),
                  Expanded(
                    child: Text('Ouverture de l’installateur Android…'),
                  ),
                ],
              ),
            ] else if (_phase == _UpdatePhase.needsPermission) ...[
              const Text(
                'Téléchargement terminé ! Pour installer la mise à jour depuis l’app, '
                'activez « Autoriser depuis cette source » pour EDC puis revenez ici.',
                style: TextStyle(fontSize: 13.5, height: 1.4),
              ),
            ] else if (_phase == _UpdatePhase.launched) ...[
              const Text(
                'L’installateur Android a été ouvert. Appuyez sur « Mettre à jour » pour finaliser.',
                style: TextStyle(fontSize: 13.5, height: 1.4),
              ),
            ] else if (_phase == _UpdatePhase.error) ...[
              Text(
                _errorMessage ?? 'Erreur lors de la mise à jour.',
                style: const TextStyle(
                  color: Color(0xFFB91C1C),
                  fontSize: 13.5,
                  height: 1.4,
                ),
              ),
            ],
          ],
        ),
        actions: [
          if (_phase == _UpdatePhase.needsPermission) ...[
            if (widget.barrierDismissible)
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('Plus tard'),
              ),
            FilledButton.icon(
              key: const Key('in-app-update-permission-button'),
              onPressed: _openPermissionSettings,
              icon: const Icon(Icons.settings_outlined, size: 18),
              label: const Text('Autoriser maintenant'),
            ),
          ] else if (_phase == _UpdatePhase.launched) ...[
            if (widget.barrierDismissible)
              TextButton(
                onPressed: () => Navigator.of(context).pop(),
                child: const Text('Fermer'),
              ),
            FilledButton.icon(
              key: const Key('in-app-update-relaunch-button'),
              onPressed: _downloadedPath == null
                  ? null
                  : () => _triggerInstall(_downloadedPath!),
              icon: const Icon(Icons.install_mobile_rounded, size: 18),
              label: const Text('Relancer l’installation'),
            ),
          ] else if (_phase == _UpdatePhase.error) ...[
            TextButton(
              onPressed: _openFallbackInBrowser,
              child: const Text('Via le navigateur'),
            ),
            FilledButton.icon(
              key: const Key('in-app-update-retry-button'),
              onPressed: _startDownloadAndInstall,
              icon: const Icon(Icons.refresh_rounded, size: 18),
              label: const Text('Réessayer'),
            ),
          ],
        ],
      ),
    );
  }
}
