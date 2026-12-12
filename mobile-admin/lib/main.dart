import 'dart:io';

import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import 'package:webview_flutter_android/webview_flutter_android.dart';

const String kAdminOrigin = 'https://excellencedc.alwaysdata.net';

/// Optionnel : permet de fournir un chemin lors d'une compilation privée locale
/// (--dart-define=ADMIN_BASE_URL=...) sans jamais écrire le lien secret dans Git.
const String kAdminBaseUrl = String.fromEnvironment(
  'ADMIN_BASE_URL',
  defaultValue: '',
);

const String kAdminPathStorageKey = 'edc_admin_secret_path';

/// Nettoie le chemin saisi par l'administrateur (slug simple ou URL complète
/// sur le domaine officiel EDC). Retourne une chaîne vide si invalide ou hors domaine.
String sanitizeAdminPath(String raw) {
  var cleaned = raw.trim();
  if (cleaned.isEmpty) return '';

  final lower = cleaned.toLowerCase();
  if (lower.startsWith('http://') || lower.startsWith('https://')) {
    final parsed = Uri.tryParse(cleaned);
    final allowedOrigin = Uri.parse(kAdminOrigin);
    if (parsed == null ||
        parsed.scheme.toLowerCase() != allowedOrigin.scheme.toLowerCase() ||
        parsed.host.toLowerCase() != allowedOrigin.host.toLowerCase()) {
      return '';
    }
    cleaned = parsed.path;
  }

  cleaned = cleaned.replaceAll(RegExp(r'^/+|/+$'), '');
  cleaned = cleaned.replaceAll(RegExp(r'/login$', caseSensitive: false), '');
  cleaned = cleaned.replaceAll(RegExp(r'[^a-zA-Z0-9\-_/]'), '');
  cleaned = cleaned.replaceAll(RegExp(r'/+'), '/');
  return cleaned.replaceAll(RegExp(r'^/+|/+$'), '');
}

/// Construit l'URL de connexion complète à partir d'un chemin nettoyé.
Uri? buildAdminUri(String rawPath) {
  final sanitized = sanitizeAdminPath(rawPath);
  if (sanitized.isEmpty) return null;
  return Uri.parse('$kAdminOrigin/$sanitized/login');
}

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
  final TextEditingController _pathController = TextEditingController();

  WebViewController? _controller;
  Uri? _activeAdminUri;
  String _savedPath = '';
  bool _loadingConfig = true;
  bool _showSetup = false;
  String? _setupNotice;
  String? _setupError;

  int _progress = 0;
  bool _hasError = false;
  String? _errorDescription;

  @override
  void initState() {
    super.initState();
    _loadInitialConfig();
  }

  @override
  void dispose() {
    _pathController.dispose();
    super.dispose();
  }

  Future<void> _loadInitialConfig() async {
    final prefs = await SharedPreferences.getInstance();
    final stored = sanitizeAdminPath(prefs.getString(kAdminPathStorageKey) ?? '');
    final envPath = sanitizeAdminPath(kAdminBaseUrl);
    final initialPath = stored.isNotEmpty ? stored : envPath;

    if (!mounted) return;
    _pathController.text = initialPath;

    if (initialPath.isEmpty) {
      setState(() {
        _savedPath = '';
        _loadingConfig = false;
        _showSetup = true;
        _setupNotice = null;
        _setupError = null;
      });
      return;
    }

    setState(() {
      _savedPath = initialPath;
      _loadingConfig = false;
      _showSetup = false;
    });
    _openAdminPath(initialPath);
  }

  void _openAdminPath(String sanitizedPath) {
    final targetUri = buildAdminUri(sanitizedPath);
    if (targetUri == null) {
      setState(() {
        _showSetup = true;
        _setupError = 'Chemin d’administration invalide.';
      });
      return;
    }

    _activeAdminUri = targetUri;
    final allowedHost = targetUri.host.toLowerCase();

    if (_controller == null) {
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
            onHttpError: (error) {
              if (error.response?.statusCode != 404) return;
              final reqUri = error.request?.uri;
              final active = _activeAdminUri;
              if (reqUri == null || active == null) return;
              final normalizedReq = reqUri.path.replaceAll(RegExp(r'/+$'), '');
              final normalizedActive =
                  active.path.replaceAll(RegExp(r'/+$'), '');
              final activeRoot =
                  normalizedActive.replaceAll(RegExp(r'/login$'), '');
              if (reqUri.host.toLowerCase() == active.host.toLowerCase() &&
                  (normalizedReq == normalizedActive ||
                      normalizedReq == activeRoot)) {
                if (!mounted) return;
                setState(() {
                  _showSetup = true;
                  _hasError = false;
                  _setupNotice =
                      'Le chemin enregistré a renvoyé une erreur 404. Saisissez le chemin privé défini dans ADMIN_PATH sur le serveur.';
                  _setupError = null;
                });
              }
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

      _controller = controller;
    }

    setState(() {
      _hasError = false;
      _errorDescription = null;
      _showSetup = false;
      _setupNotice = null;
      _setupError = null;
      _progress = 10;
    });
    _controller!.loadRequest(targetUri);
  }

  Future<void> _saveSetupPath() async {
    final cleaned = sanitizeAdminPath(_pathController.text);
    if (cleaned.isEmpty) {
      setState(() {
        _setupError =
            'Entrez un chemin valide (ex. mon-bureau-prive) ou le lien complet sur $kAdminOrigin.';
      });
      return;
    }

    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(kAdminPathStorageKey, cleaned);
    if (!mounted) return;

    _pathController.text = cleaned;
    setState(() {
      _savedPath = cleaned;
      _setupError = null;
      _setupNotice = null;
    });
    _openAdminPath(cleaned);
  }

  void _openSetupScreen({String? notice}) {
    _pathController.text = _savedPath;
    setState(() {
      _showSetup = true;
      _setupNotice = notice;
      _setupError = null;
    });
  }

  Future<void> _launchExternal(Uri uri) async {
    try {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      // Ignore silently if no handler is available
    }
  }

  Future<void> _reload() async {
    final controller = _controller;
    final active = _activeAdminUri;
    if (controller == null || active == null) {
      _openSetupScreen();
      return;
    }
    setState(() {
      _hasError = false;
      _errorDescription = null;
      _progress = 10;
    });
    try {
      await controller.reload();
    } catch (_) {
      await controller.loadRequest(active);
    }
  }

  Future<void> _handleBack() async {
    if (_showSetup && _savedPath.isNotEmpty && _controller != null) {
      setState(() {
        _showSetup = false;
        _setupError = null;
      });
      return;
    }

    final controller = _controller;
    if (!_hasError &&
        !_showSetup &&
        controller != null &&
        await controller.canGoBack()) {
      await controller.goBack();
      return;
    }
    if (!mounted) return;
    final shouldExit = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: const Color(0xFF181830),
        title: const Text('Quitter EDC Admin ?'),
        content: const Text(
          'Voulez-vous fermer l’application d’administration ?',
        ),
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
    final showWebView =
        !_loadingConfig && !_showSetup && !_hasError && _controller != null;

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
              if (_loadingConfig)
                const Center(
                  child: CircularProgressIndicator(color: Color(0xFFF5C400)),
                )
              else if (_showSetup)
                _buildSetupView()
              else if (_hasError)
                _buildOfflineView()
              else if (_controller != null)
                WebViewWidget(controller: _controller!),
              if (showWebView && _progress < 100)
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
        floatingActionButton: showWebView
            ? Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  FloatingActionButton.small(
                    heroTag: 'admin_config_fab',
                    tooltip: 'Configurer le lien Admin privé',
                    backgroundColor: const Color(0xFF1D1D38),
                    foregroundColor: const Color(0xFFE5E7EB),
                    onPressed: () => _openSetupScreen(),
                    child: const Icon(Icons.settings_rounded, size: 19),
                  ),
                  const SizedBox(height: 8),
                  FloatingActionButton.small(
                    heroTag: 'admin_refresh_fab',
                    tooltip: 'Actualiser',
                    backgroundColor: const Color(0xFF0052CC),
                    foregroundColor: Colors.white,
                    onPressed: _reload,
                    child: const Icon(Icons.refresh_rounded, size: 20),
                  ),
                ],
              )
            : null,
      ),
    );
  }

  Widget _buildSetupView() {
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: Container(
          constraints: const BoxConstraints(maxWidth: 420),
          padding: const EdgeInsets.all(26),
          decoration: BoxDecoration(
            color: const Color(0xFF15152A),
            borderRadius: BorderRadius.circular(22),
            border: Border.all(color: const Color(0xFF2D2D4C)),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 64,
                  height: 64,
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
                      fontSize: 21,
                      letterSpacing: 1,
                    ),
                  ),
                ),
              ),
              const SizedBox(height: 18),
              const Text(
                'Accès privé EDC Admin',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 19,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Saisissez le chemin privé défini dans ADMIN_PATH sur votre serveur. Il est enregistré uniquement sur cet appareil et jamais dans le code public.',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Color(0xFF9CA3AF),
                  fontSize: 13,
                  height: 1.45,
                ),
              ),
              if (_setupNotice != null) ...[
                const SizedBox(height: 16),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFF33260D),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFFF5C400)),
                  ),
                  child: Text(
                    _setupNotice!,
                    style: const TextStyle(
                      color: Color(0xFFFDE68A),
                      fontSize: 12.5,
                      height: 1.4,
                    ),
                  ),
                ),
              ],
              const SizedBox(height: 18),
              const Text(
                'Chemin secret ou URL complète',
                style: TextStyle(
                  color: Color(0xFFE5E7EB),
                  fontSize: 12.5,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _pathController,
                autocorrect: false,
                enableSuggestions: false,
                textInputAction: TextInputAction.done,
                onSubmitted: (_) => _saveSetupPath(),
                style: const TextStyle(color: Colors.white, fontSize: 14),
                decoration: InputDecoration(
                  hintText: 'ex. mon-chemin-prive',
                  hintStyle: const TextStyle(color: Color(0xFF6B7280)),
                  filled: true,
                  fillColor: const Color(0xFF0E0E1C),
                  contentPadding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 14,
                  ),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(color: Color(0xFF2D2D4C)),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(color: Color(0xFF2D2D4C)),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(
                      color: Color(0xFFF5C400),
                      width: 1.5,
                    ),
                  ),
                ),
              ),
              if (_setupError != null) ...[
                const SizedBox(height: 10),
                Text(
                  _setupError!,
                  style: const TextStyle(
                    color: Color(0xFFFCA5A5),
                    fontSize: 12.5,
                  ),
                ),
              ],
              const SizedBox(height: 18),
              FilledButton.icon(
                onPressed: _saveSetupPath,
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF0052CC),
                  foregroundColor: Colors.white,
                  minimumSize: const Size.fromHeight(48),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                icon: const Icon(Icons.lock_open_rounded),
                label: const Text(
                  'Enregistrer & Ouvrir',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
              if (_savedPath.isNotEmpty && _controller != null) ...[
                const SizedBox(height: 10),
                TextButton(
                  onPressed: () {
                    setState(() {
                      _showSetup = false;
                      _setupError = null;
                    });
                  },
                  child: const Text(
                    'Retour au tableau de bord',
                    style: TextStyle(color: Color(0xFF9CA3AF)),
                  ),
                ),
              ],
            ],
          ),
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
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  onPressed: () => _openSetupScreen(),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFFE5E7EB),
                    side: const BorderSide(color: Color(0xFF2D2D4C)),
                    minimumSize: const Size.fromHeight(44),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: const Icon(Icons.settings_rounded, size: 18),
                  label: const Text('Modifier le lien Admin'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
