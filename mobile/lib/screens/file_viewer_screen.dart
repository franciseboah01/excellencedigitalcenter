import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../theme/edc_theme.dart';

class FileViewerScreen extends StatefulWidget {
  const FileViewerScreen({
    super.key,
    required this.title,
    required this.fileUrl,
    this.minReadSeconds = 0,
    this.remainingReadSeconds = 0,
    this.initiallyCompleted = false,
    this.onStartReading,
    this.onMarkCompleted,
    this.enableTimer = true,
  });

  final String title;
  final String fileUrl;
  final int minReadSeconds;
  final int remainingReadSeconds;
  final bool initiallyCompleted;
  final Future<int?> Function()? onStartReading;
  final Future<bool> Function()? onMarkCompleted;
  final bool enableTimer;

  @override
  State<FileViewerScreen> createState() => _FileViewerScreenState();
}

class _FileViewerScreenState extends State<FileViewerScreen> {
  late final WebViewController _controller;
  int _progress = 0;
  bool _hasError = false;
  late bool _completed;
  late int _remainingSeconds;
  bool _isSubmitting = false;
  Timer? _readingTimer;

  Uri _buildViewerUri(String rawUrl) {
    final lower = rawUrl.toLowerCase();
    final isImage = lower.endsWith('.jpg') ||
        lower.endsWith('.jpeg') ||
        lower.endsWith('.png') ||
        lower.endsWith('.webp');
    if (isImage) {
      return Uri.parse(rawUrl);
    }

    return Uri.parse(
      'https://docs.google.com/gview?embedded=true&url=${Uri.encodeComponent(rawUrl)}',
    );
  }

  @override
  void initState() {
    super.initState();
    _completed = widget.initiallyCompleted;
    _remainingSeconds = _completed
        ? 0
        : (widget.remainingReadSeconds > 0
              ? widget.remainingReadSeconds
              : widget.minReadSeconds);

    final viewerUri = _buildViewerUri(widget.fileUrl);
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(Colors.white)
      ..setNavigationDelegate(
        NavigationDelegate(
          onProgress: (value) {
            if (!mounted) return;
            setState(() => _progress = value);
          },
          onPageStarted: (_) {
            if (!mounted) return;
            setState(() => _hasError = false);
          },
          onPageFinished: (_) {
            if (!mounted) return;
            setState(() => _progress = 100);
          },
          onWebResourceError: (error) {
            if (error.isForMainFrame != true || !mounted) return;
            setState(() => _hasError = true);
          },
        ),
      )
      ..loadRequest(viewerUri);

    if (widget.onMarkCompleted != null && !_completed) {
      _initReadingSession();
    }
  }

  @override
  void dispose() {
    _readingTimer?.cancel();
    super.dispose();
  }

  Future<void> _initReadingSession() async {
    if (widget.onStartReading != null) {
      try {
        final serverRemaining = await widget.onStartReading!();
        if (!mounted || _completed) return;
        if (serverRemaining != null && serverRemaining >= 0) {
          setState(() => _remainingSeconds = serverRemaining);
        }
      } catch (_) {}
    }

    if (!mounted || _completed) return;
    if (widget.enableTimer && _remainingSeconds > 0) {
      _readingTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
        if (!mounted || _completed) {
          timer.cancel();
          return;
        }
        if (_remainingSeconds <= 1) {
          timer.cancel();
          setState(() => _remainingSeconds = 0);
        } else {
          setState(() => _remainingSeconds--);
        }
      });
    }
  }

  Future<void> _handleComplete() async {
    final callback = widget.onMarkCompleted;
    if (callback == null || _isSubmitting || _completed || _remainingSeconds > 0) {
      return;
    }
    setState(() => _isSubmitting = true);
    try {
      final done = await callback();
      if (!mounted) return;
      _readingTimer?.cancel();
      setState(() {
        _completed = done;
        _isSubmitting = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.toString())));
    }
  }

  String _formatCountdown(int seconds) {
    final m = (seconds ~/ 60).toString().padLeft(2, '0');
    final s = (seconds % 60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  Future<void> _reload() async {
    setState(() {
      _hasError = false;
      _progress = 10;
    });
    await _controller.loadRequest(_buildViewerUri(widget.fileUrl));
  }

  Future<void> _openExternal() async {
    final uri = Uri.tryParse(widget.fileUrl);
    if (uri == null) return;
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(
        title: Text(widget.title),
        actions: [
          IconButton(
            key: const Key('file-viewer-open-external-button'),
            tooltip: 'Ouvrir dans le navigateur',
            onPressed: _openExternal,
            icon: const Icon(Icons.open_in_new_rounded),
          ),
          IconButton(
            tooltip: 'Actualiser',
            onPressed: _reload,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: Stack(
        children: [
          if (!_hasError)
            WebViewWidget(controller: _controller)
          else
            Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.description_outlined,
                      size: 48,
                      color: EdcColors.textMuted,
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Impossible d’afficher le fichier pour le moment.',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 16),
                    FilledButton.icon(
                      onPressed: _reload,
                      style: FilledButton.styleFrom(
                        backgroundColor: EdcColors.primaryBlue,
                        foregroundColor: Colors.white,
                      ),
                      icon: const Icon(Icons.refresh_rounded),
                      label: const Text('Réessayer'),
                    ),
                  ],
                ),
              ),
            ),
          if (!_hasError && _progress < 100)
            Positioned(
              top: 0,
              left: 0,
              right: 0,
              child: LinearProgressIndicator(
                value: _progress / 100.0,
                minHeight: 3,
                backgroundColor: Colors.transparent,
                valueColor: const AlwaysStoppedAnimation<Color>(
                  EdcColors.primaryBlue,
                ),
              ),
            ),
        ],
      ),
      bottomNavigationBar: widget.onMarkCompleted == null
          ? null
          : SafeArea(
              top: false,
              child: Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 18,
                  vertical: 12,
                ),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  border: Border(top: BorderSide(color: EdcColors.border)),
                ),
                child: _completed
                    ? const Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.check_circle_rounded,
                            color: EdcColors.success,
                            size: 20,
                          ),
                          SizedBox(width: 8),
                          Text(
                            'Support terminé · Lecture libre',
                            style: TextStyle(
                              color: EdcColors.success,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ],
                      )
                    : FilledButton.icon(
                        key: const Key('file-viewer-complete-button'),
                        onPressed: (_isSubmitting || _remainingSeconds > 0)
                            ? null
                            : _handleComplete,
                        style: FilledButton.styleFrom(
                          backgroundColor: EdcColors.primaryBlue,
                          disabledBackgroundColor: const Color(0xFFE2E8F0),
                          foregroundColor: Colors.white,
                          disabledForegroundColor: EdcColors.textMuted,
                          minimumSize: const Size.fromHeight(44),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        icon: Icon(
                          _remainingSeconds > 0
                              ? Icons.timer_outlined
                              : Icons.check_circle_outline_rounded,
                        ),
                        label: Text(
                          _remainingSeconds > 0
                              ? 'Lecture requise · ${_formatCountdown(_remainingSeconds)}'
                              : 'J’ai terminé ce support',
                          style: const TextStyle(fontWeight: FontWeight.w800),
                        ),
                      ),
              ),
            ),
    );
  }
}
