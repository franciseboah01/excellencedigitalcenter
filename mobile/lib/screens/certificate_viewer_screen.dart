import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../theme/edc_theme.dart';

class CertificateViewerScreen extends StatefulWidget {
  const CertificateViewerScreen({
    super.key,
    required this.printableUrl,
    required this.certificateCode,
    this.formationTitle,
  });

  final String printableUrl;
  final String certificateCode;
  final String? formationTitle;

  @override
  State<CertificateViewerScreen> createState() =>
      _CertificateViewerScreenState();
}

class _CertificateViewerScreenState extends State<CertificateViewerScreen> {
  WebViewController? _controller;
  bool _isLoading = true;
  bool _hasError = false;

  Uri _buildEmbedUri() {
    final base = Uri.parse(widget.printableUrl);
    final query = Map<String, String>.from(base.queryParameters);
    query['embed'] = '1';
    return base.replace(queryParameters: query);
  }

  @override
  void initState() {
    super.initState();
    SystemChrome.setPreferredOrientations(const [
      DeviceOrientation.landscapeLeft,
      DeviceOrientation.landscapeRight,
    ]);
    SystemChrome.setEnabledSystemUIMode(SystemUiMode.immersiveSticky);

    try {
      final controller = WebViewController()
        ..setJavaScriptMode(JavaScriptMode.unrestricted)
        ..setBackgroundColor(const Color(0xFF0B1220))
        ..setNavigationDelegate(
          NavigationDelegate(
            onPageStarted: (_) {
              if (mounted) {
                setState(() {
                  _isLoading = true;
                  _hasError = false;
                });
              }
            },
            onPageFinished: (_) {
              if (mounted) {
                setState(() => _isLoading = false);
              }
            },
            onWebResourceError: (_) {
              if (mounted) {
                setState(() {
                  _isLoading = false;
                  _hasError = true;
                });
              }
            },
          ),
        )
        ..loadRequest(_buildEmbedUri());
      _controller = controller;
    } catch (_) {
      _isLoading = false;
      _hasError = true;
    }
  }

  @override
  void dispose() {
    SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);
    SystemChrome.setPreferredOrientations(const [
      DeviceOrientation.portraitUp,
      DeviceOrientation.portraitDown,
      DeviceOrientation.landscapeLeft,
      DeviceOrientation.landscapeRight,
    ]);
    super.dispose();
  }

  Future<void> _openForPrintOrDownload() async {
    final uri = Uri.tryParse(widget.printableUrl);
    if (uri == null) return;
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  Future<void> _copyVerificationLink() async {
    await Clipboard.setData(ClipboardData(text: widget.printableUrl));
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          'Lien du certificat (${widget.certificateCode}) copié dans le presse-papiers.',
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF0B1220),
      appBar: AppBar(
        toolbarHeight: 46,
        backgroundColor: const Color(0xFF0F172A),
        foregroundColor: Colors.white,
        title: Text(
          widget.formationTitle != null && widget.formationTitle!.isNotEmpty
              ? 'Certificat · ${widget.formationTitle}'
              : 'Certificat · ${widget.certificateCode}',
          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
          overflow: TextOverflow.ellipsis,
        ),
        actions: [
          IconButton(
            key: const Key('certificate-copy-link-button'),
            tooltip: 'Copier le lien du certificat',
            onPressed: _copyVerificationLink,
            icon: const Icon(Icons.share_rounded, color: Colors.white, size: 19),
          ),
          TextButton.icon(
            key: const Key('certificate-download-pdf-button'),
            onPressed: _openForPrintOrDownload,
            icon: const Icon(
              Icons.download_rounded,
              color: Colors.white,
              size: 18,
            ),
            label: const Text(
              'PDF / Imprimer',
              style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w700,
                fontSize: 13,
              ),
            ),
          ),
          const SizedBox(width: 6),
        ],
      ),
      body: Stack(
        children: [
          if (_controller != null && !_hasError)
            WebViewWidget(controller: _controller!)
          else
            Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.workspace_premium_rounded,
                      color: EdcColors.accentYellow,
                      size: 48,
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Impossible d’afficher l’aperçu intégré.',
                      style: TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 12),
                    ElevatedButton.icon(
                      onPressed: _openForPrintOrDownload,
                      icon: const Icon(Icons.open_in_new),
                      label: const Text('Ouvrir le certificat (A4 Paysage)'),
                    ),
                  ],
                ),
              ),
            ),
          if (_isLoading)
            const Center(
              child: CircularProgressIndicator(color: Colors.white),
            ),
        ],
      ),
    );
  }
}
