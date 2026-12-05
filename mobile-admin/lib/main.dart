import 'dart:io';

import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import 'package:webview_flutter_android/webview_flutter_android.dart';

const String kAdminBaseUrl = String.fromEnvironment(
  'ADMIN_BASE_URL',
  defaultValue: 'https://excellencedc.alwaysdata.net/admin',
);

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const EdcAdminApp());
}

class EdcAdminApp extends StatelessWidget {
  const EdcAdminApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'EDC Admin',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        brightness: Brightness.dark,
        scaffoldBackgroundColor: const Color(0xFF0E0E1C),
        colorScheme: const ColorScheme.dark(
          primary: Color(0xFF0052CC),
          secondary: Color(0xFFF5C400),
          surface: Color(0xFF141428),
        ),
        useMaterial3: true,
      ),
      home: const AdminWebViewScreen(),
    );
  }
}

class AdminWebViewScreen extends StatefulWidget {
  const AdminWebViewScreen({super.key});

  @override
  State<AdminWebViewScreen> createState() => _AdminWebViewScreenState();
}

class _AdminWebViewScreenState extends State<AdminWebViewScreen> {
  late final WebViewController _controller;
  int _progress = 0;
  bool _hasError = false;
  String? _errorDescription;

  @override
  void initState() {
    super.initState();
    _initController();
  }

  void _initController() {
    final adminUri = Uri.parse(kAdminBaseUrl);
    final allowedHost = adminUri.host.toLowerCase();

    final controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(const Color(0xFF0E0E1C))
      ..setNavigationDelegate(
        NavigationDelegate(
          onProgress: (progress) {
            if (!mounted) return;
            setState(() => _progress = progress);
          },
          onPageStarted: (_) {
            if (!mounted) return;
            setState(() {
              _hasError = false;
              _errorDescription = null;
            });
          },
          onPageFinished: (_) {
            if (!mounted) return;
            setState(() => _progress = 100);
          },
          onWebResourceError: (error) {
            if (error.isForMainFrame != true) return;
            if (!mounted) return;
            setState(() {
              _hasError = true;
              _errorDescription = error.description;
            });
          },
          onNavigationRequest: (request) {
            final uri = Uri.tryParse(request.url);
            if (uri == null) return NavigationDecision.navigate;

            // Liens externes (WhatsApp, tel, mailto, Vimeo, etc.) -> app externe
            if (!['http', 'https'].contains(uri.scheme.toLowerCase())) {
              _launchExternal(uri);
              return NavigationDecision.prevent;
            }

            if (uri.host.toLowerCase() != allowedHost &&
                !uri.host.toLowerCase().endsWith('youtube-nocookie.com')) {
              _launchExternal(uri);
              return NavigationDecision.prevent;
            }

            return NavigationDecision.navigate;
          },
        ),
      );

    final platform = controller.platform;
    if (platform is AndroidWebViewController) {
      platform.setMediaPlaybackRequiresUserGesture(false);
      platform.setOnShowFileSelector((params) async {
        final files = await FilePicker.pickFiles();
        if (files.isEmpty) return [];
        return files
            .where((f) => f.path != null && f.path!.isNotEmpty)
            .map((f) => File(f.path!).uri.toString())
            .toList();
      });
    }

    controller.loadRequest(adminUri);
    _controller = controller;
  }

  Future<void> _launchExternal(Uri uri) async {
    try {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      // Ignore silently if no handler is available
    }
  }

  Future<void> _reload() async {
    setState(() {
      _hasError = false;
      _errorDescription = null;
      _progress = 10;
    });
    try {
      await _controller.reload();
    } catch (_) {
      await _controller.loadRequest(Uri.parse(kAdminBaseUrl));
    }
  }

  Future<void> _handleBack() async {
    if (!_hasError && await _controller.canGoBack()) {
      await _controller.goBack();
      return;
    }
    if (!mounted) return;
    final shouldExit = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: const Color(0xFF181830),
        title: const Text('Quitter EDC Admin ?'),
        content: const Text('Voulez-vous fermer l’application d’administration ?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Annuler'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Quitter'),
          ),
        ],
      ),
    );
    if (shouldExit == true && mounted) {
      exit(0);
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) {
          _handleBack();
        }
      },
      child: Scaffold(
        body: SafeArea(
          child: Stack(
            children: [
              if (!_hasError)
                WebViewWidget(controller: _controller)
              else
                _buildOfflineView(),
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
                      Color(0xFFF5C400),
                    ),
                  ),
                ),
            ],
          ),
        ),
        floatingActionButton: _hasError
            ? null
            : FloatingActionButton.small(
                tooltip: 'Actualiser',
                backgroundColor: const Color(0xFF0052CC),
                foregroundColor: Colors.white,
                onPressed: _reload,
                child: const Icon(Icons.refresh_rounded, size: 20),
              ),
      ),
    );
  }

  Widget _buildOfflineView() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Container(
          constraints: const BoxConstraints(maxWidth: 380),
          padding: const EdgeInsets.all(28),
          decoration: BoxDecoration(
            color: const Color(0xFF15152A),
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: const Color(0xFF2D2D4C)),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 68,
                height: 68,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [Color(0xFF0052CC), Color(0xFF003380)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(18),
                ),
                child: const Text(
                  'EDC',
                  style: TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.w900,
                    fontSize: 22,
                    letterSpacing: 1,
                  ),
                ),
              ),
              const SizedBox(height: 18),
              const Text(
                'Impossible de joindre le serveur EDC',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                _errorDescription?.isNotEmpty == true
                    ? 'Vérifiez votre connexion internet puis réessayez.\n($_errorDescription)'
                    : 'Vérifiez votre connexion internet puis réessayez pour accéder à l’espace Administration & Formateurs.',
                textAlign: TextAlign.center,
                style: const TextStyle(
                  color: Color(0xFF9CA3AF),
                  fontSize: 13.5,
                  height: 1.45,
                ),
              ),
              const SizedBox(height: 22),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: _reload,
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF0052CC),
                    foregroundColor: Colors.white,
                    minimumSize: const Size.fromHeight(46),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Icon(Icons.refresh_rounded),
                  label: const Text(
                    'Réessayer',
                    style: TextStyle(fontWeight: FontWeight.w700),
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
