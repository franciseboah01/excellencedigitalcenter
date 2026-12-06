import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../theme/edc_theme.dart';

class FileViewerScreen extends StatefulWidget {
  const FileViewerScreen({
    super.key,
    required this.title,
    required this.fileUrl,
  });

  final String title;
  final String fileUrl;

  @override
  State<FileViewerScreen> createState() => _FileViewerScreenState();
}

class _FileViewerScreenState extends State<FileViewerScreen> {
  late final WebViewController _controller;
  int _progress = 0;
  bool _hasError = false;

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
  }

  Future<void> _reload() async {
    setState(() {
      _hasError = false;
      _progress = 10;
    });
    await _controller.loadRequest(_buildViewerUri(widget.fileUrl));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(
        title: Text(widget.title),
        actions: [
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
    );
  }
}
