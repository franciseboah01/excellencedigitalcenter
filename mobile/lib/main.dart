import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import 'config/app_version.dart';
import 'models/authenticated_user.dart';
import 'models/legal_document.dart';
import 'screens/dashboard_screen.dart';
import 'screens/email_verification_screen.dart';
import 'screens/force_update_screen.dart';
import 'screens/forgot_password_screen.dart';
import 'screens/legal_document_screen.dart';
import 'services/auth_api.dart';
import 'services/catalog_api.dart';
import 'services/push_notifications_service.dart';
import 'services/token_storage.dart';
import 'theme/edc_theme.dart';
import 'widgets/edc_loading_widget.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await PushNotificationsService.instance.initializeFirebase();
  runApp(const MainApp());
}

class MainApp extends StatelessWidget {
  const MainApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'EDC',
      debugShowCheckedModeBanner: false,
      theme: EdcTheme.light(),
      home: const AuthenticationScreen(),
    );
  }
}

class AuthenticationScreen extends StatefulWidget {
  const AuthenticationScreen({super.key});

  @override
  State<AuthenticationScreen> createState() => _AuthenticationScreenState();
}

class _AuthenticationScreenState extends State<AuthenticationScreen> {
  final _api = AuthApi();
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmationController = TextEditingController();

  AuthenticatedUser? _user;
  String? _errorMessage;
  bool _isRegistering = false;
  bool _hasReadCgu = false;
  bool _hasReadPrivacy = false;
  bool _acceptedTerms = false;
  LegalBundle? _legalBundle;
  bool _isLoading = true;
  bool _isSubmitting = false;
  bool _obscurePassword = true;
  ({String minAppVersion, String latestAppVersion, String updateUrl})?
  _requiredUpdate;
  bool _optionalUpdateDialogShown = false;

  @override
  void initState() {
    super.initState();
    _restoreSession();
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _confirmationController.dispose();
    super.dispose();
  }

  Future<void> _restoreSession() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final policy = await _api.fetchVersionPolicy();
      if (policy != null &&
          AppVersion.isOutdated(AppVersion.current, policy.minAppVersion)) {
        if (!mounted) return;
        setState(() {
          _requiredUpdate = policy;
          _isLoading = false;
        });
        return;
      }

      final user = await _api.restoreSession();
      if (!mounted) return;
      setState(() {
        _user = user;
        _isLoading = false;
      });

      if (policy != null &&
          !_optionalUpdateDialogShown &&
          AppVersion.isOutdated(AppVersion.current, policy.latestAppVersion)) {
        _optionalUpdateDialogShown = true;
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (!mounted) return;
          _showOptionalUpdateDialog(
            latestVersion: policy.latestAppVersion,
            updateUrl: policy.updateUrl,
          );
        });
      }
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isLoading = false;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.toString();
        _isLoading = false;
      });
    }
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    if (_isRegistering && (!_hasReadCgu || !_hasReadPrivacy)) {
      setState(() {
        _errorMessage =
            'Veuillez d’abord lire les CGU et la Politique de confidentialité ci-dessus.';
      });
      return;
    }
    if (_isRegistering && !_acceptedTerms) {
      setState(() {
        _errorMessage =
            'Vous devez accepter les CGU et la politique de confidentialité pour créer un compte.';
      });
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      final user = _isRegistering
          ? await _api.register(
              name: _nameController.text,
              email: _emailController.text,
              password: _passwordController.text,
              passwordConfirmation: _confirmationController.text,
              acceptedTerms: _acceptedTerms,
            )
          : await _api.login(
              email: _emailController.text,
              password: _passwordController.text,
            );
      if (!mounted) return;
      setState(() {
        _user = user;
        _isSubmitting = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isSubmitting = false;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.toString();
        _isSubmitting = false;
      });
    }
  }

  Future<void> _logout() async {
    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      await _api.logout();
      if (!mounted) return;
      setState(() {
        _user = null;
        _isSubmitting = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _user = null;
        _errorMessage = 'Session fermée sur cet appareil. ${error.message}';
        _isSubmitting = false;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _user = null;
        _errorMessage = 'Session fermée sur cet appareil. $error';
        _isSubmitting = false;
      });
    }
  }

  String? _validateRequired(String? value, String label) {
    if (value == null || value.trim().isEmpty) {
      return '$label est obligatoire.';
    }
    return null;
  }

  Future<void> _showOptionalUpdateDialog({
    required String latestVersion,
    required String updateUrl,
  }) async {
    await showDialog<void>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text('Mise à jour v$latestVersion disponible'),
        content: const Text(
          'Une nouvelle version de l’application EDC est disponible. '
          'Souhaitez-vous la télécharger maintenant ?',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: const Text('Plus tard'),
          ),
          FilledButton(
            onPressed: () async {
              Navigator.of(dialogContext).pop();
              final uri = Uri.tryParse(updateUrl);
              if (uri != null) {
                await launchUrl(uri, mode: LaunchMode.externalApplication);
              }
            },
            child: const Text('Mettre à jour'),
          ),
        ],
      ),
    );
  }

  Future<void> _openForgotPassword() async {
    final result = await Navigator.of(context).push<String>(
      MaterialPageRoute<String>(
        builder: (_) => ForgotPasswordScreen(
          api: _api,
          initialEmail: _emailController.text.trim(),
        ),
      ),
    );
    if (!mounted || result == null || result.isEmpty) return;
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(result)));
  }

  Future<void> _openLegalDocument(LegalDocumentType type) async {
    ScaffoldMessenger.of(context).hideCurrentSnackBar();
    final bundle = _legalBundle ?? await _api.fetchLegalDocuments();
    if (!mounted) return;
    _legalBundle = bundle;

    final document = type == LegalDocumentType.cgu
        ? bundle.cgu
        : bundle.privacy;
    final alreadyRead = type == LegalDocumentType.cgu
        ? _hasReadCgu
        : _hasReadPrivacy;

    final confirmed = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => LegalDocumentScreen(
          document: document,
          alreadyRead: alreadyRead,
        ),
      ),
    );

    if (!mounted || confirmed != true) return;
    setState(() {
      if (type == LegalDocumentType.cgu) {
        _hasReadCgu = true;
      } else {
        _hasReadPrivacy = true;
      }
      if (_hasReadCgu && _hasReadPrivacy) {
        _errorMessage = null;
      }
    });
  }

  void _onTermsCheckboxChanged(bool? value) {
    if (!_hasReadCgu || !_hasReadPrivacy) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Veuillez d’abord lire les CGU et la Politique de confidentialité ci-dessus.',
          ),
        ),
      );
      return;
    }
    setState(() {
      _acceptedTerms = value ?? false;
      if (_acceptedTerms) {
        _errorMessage = null;
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Scaffold(
        backgroundColor: EdcColors.background,
        body: EdcAnimatedLoader(
          message: 'Ouverture de votre espace EDC...',
        ),
      );
    }

    if (_requiredUpdate case final update?) {
      return ForceUpdateScreen(
        minVersion: update.minAppVersion,
        updateUrl: update.updateUrl,
      );
    }

    if (_user case final user?) {
      if (!user.emailVerified) {
        return EmailVerificationScreen(
          user: user,
          api: _api,
          onVerified: (verifiedUser) {
            setState(() => _user = verifiedUser);
          },
          onLogout: _logout,
        );
      }
      return DashboardScreen(api: CatalogApi(), user: user, onLogout: _logout);
    }

    return _buildAuthenticationForm();
  }

  Widget _buildAuthenticationForm() {
    return Scaffold(
      backgroundColor: EdcColors.background,
      body: SingleChildScrollView(
        child: Column(
          children: [
            Container(
              width: double.infinity,
              decoration: const BoxDecoration(
                gradient: EdcColors.primaryGradient,
                borderRadius: BorderRadius.vertical(
                  bottom: Radius.circular(34),
                ),
              ),
              child: SafeArea(
                bottom: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(24, 28, 24, 34),
                  child: Column(
                    children: [
                      const EdcLogoBadge(
                        size: 68,
                        fontSize: 24,
                        borderRadius: 20,
                      ),
                      const SizedBox(height: 14),
                      const Text(
                        'Excellence Digital Center',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 22,
                          fontWeight: FontWeight.w800,
                          letterSpacing: -0.2,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 14,
                          vertical: 5,
                        ),
                        decoration: BoxDecoration(
                          color: EdcColors.accentYellow,
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: const Text(
                          'Former • Créer • Réussir',
                          style: TextStyle(
                            color: EdcColors.deepBlue,
                            fontSize: 12.5,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
            Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 460),
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(22, 24, 22, 32),
                  child: Card(
                    child: Padding(
                      padding: const EdgeInsets.all(22),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Text(
                              _isRegistering
                                  ? 'Créer un compte'
                                  : 'Bienvenue !',
                              textAlign: TextAlign.center,
                              style: Theme.of(context).textTheme.headlineSmall
                                  ?.copyWith(
                                    color: EdcColors.deepBlue,
                                    fontWeight: FontWeight.w800,
                                  ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              _isRegistering
                                  ? 'Rejoignez Excellence Digital Center.'
                                  : 'Connectez-vous pour accéder à votre espace',
                              textAlign: TextAlign.center,
                              style: const TextStyle(
                                color: EdcColors.textMuted,
                                fontSize: 14,
                              ),
                            ),
                            const SizedBox(height: 22),
                            if (_errorMessage != null) ...[
                              _MessageBanner(message: _errorMessage!),
                              const SizedBox(height: 16),
                            ],
                            if (_isRegistering) ...[
                              TextFormField(
                                key: const Key('name-field'),
                                controller: _nameController,
                                textCapitalization: TextCapitalization.words,
                                textInputAction: TextInputAction.next,
                                autofillHints: const [AutofillHints.name],
                                decoration: const InputDecoration(
                                  labelText: 'Nom complet',
                                  prefixIcon: Icon(
                                    Icons.person_outline,
                                    color: EdcColors.primaryBlue,
                                  ),
                                ),
                                validator: (value) =>
                                    _validateRequired(value, 'Le nom'),
                              ),
                              const SizedBox(height: 14),
                            ],
                            TextFormField(
                              key: const Key('email-field'),
                              controller: _emailController,
                              keyboardType: TextInputType.emailAddress,
                              textInputAction: TextInputAction.next,
                              autofillHints: const [AutofillHints.email],
                              autocorrect: false,
                              decoration: const InputDecoration(
                                labelText: 'Adresse e-mail',
                                prefixIcon: Icon(
                                  Icons.email_outlined,
                                  color: EdcColors.primaryBlue,
                                ),
                              ),
                              validator: (value) {
                                final required = _validateRequired(
                                  value,
                                  'L’adresse e-mail',
                                );
                                if (required != null) return required;
                                if (!value!.contains('@') ||
                                    !value.contains('.')) {
                                  return 'Saisissez une adresse e-mail valide.';
                                }
                                return null;
                              },
                            ),
                            const SizedBox(height: 14),
                            TextFormField(
                              key: const Key('password-field'),
                              controller: _passwordController,
                              obscureText: _obscurePassword,
                              textInputAction: _isRegistering
                                  ? TextInputAction.next
                                  : TextInputAction.done,
                              autofillHints: [
                                _isRegistering
                                    ? AutofillHints.newPassword
                                    : AutofillHints.password,
                              ],
                              onFieldSubmitted: (_) {
                                if (!_isRegistering) _submit();
                              },
                              decoration: InputDecoration(
                                labelText: 'Mot de passe',
                                prefixIcon: const Icon(
                                  Icons.lock_outline,
                                  color: EdcColors.primaryBlue,
                                ),
                                suffixIcon: IconButton(
                                  tooltip: _obscurePassword
                                      ? 'Afficher le mot de passe'
                                      : 'Masquer le mot de passe',
                                  onPressed: () => setState(
                                    () => _obscurePassword = !_obscurePassword,
                                  ),
                                  icon: Icon(
                                    _obscurePassword
                                        ? Icons.visibility_outlined
                                        : Icons.visibility_off_outlined,
                                    color: EdcColors.textMuted,
                                  ),
                                ),
                              ),
                              validator: (value) {
                                final required = _validateRequired(
                                  value,
                                  'Le mot de passe',
                                );
                                if (required != null) return required;
                                if (_isRegistering && value!.length < 8) {
                                  return 'Le mot de passe doit contenir au moins 8 caractères.';
                                }
                                if (_isRegistering &&
                                    (!RegExp(r'[A-Z]').hasMatch(value!) ||
                                        !RegExp(r'[a-z]').hasMatch(value))) {
                                  return 'Utilisez au moins 1 majuscule et 1 minuscule.';
                                }
                                return null;
                              },
                            ),
                            if (_isRegistering) ...[
                              const SizedBox(height: 14),
                              TextFormField(
                                key: const Key('password-confirmation-field'),
                                controller: _confirmationController,
                                obscureText: true,
                                textInputAction: TextInputAction.done,
                                decoration: const InputDecoration(
                                  labelText: 'Confirmer le mot de passe',
                                  prefixIcon: Icon(
                                    Icons.lock_outline,
                                    color: EdcColors.primaryBlue,
                                  ),
                                ),
                                validator: (value) {
                                  final required = _validateRequired(
                                    value,
                                    'La confirmation',
                                  );
                                  if (required != null) return required;
                                  if (value != _passwordController.text) {
                                    return 'Les mots de passe ne correspondent pas.';
                                  }
                                  return null;
                                },
                                onFieldSubmitted: (_) => _submit(),
                              ),
                              const SizedBox(height: 14),
                              const Text(
                                'Documents à lire avant inscription :',
                                style: TextStyle(
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w700,
                                  color: EdcColors.deepBlue,
                                ),
                              ),
                              const SizedBox(height: 8),
                              _LegalReadTile(
                                key: const Key('read-cgu-tile'),
                                icon: Icons.description_outlined,
                                title: 'Conditions Générales d’Utilisation (CGU)',
                                isRead: _hasReadCgu,
                                onTap: _isSubmitting
                                    ? null
                                    : () => _openLegalDocument(
                                        LegalDocumentType.cgu,
                                      ),
                              ),
                              const SizedBox(height: 8),
                              _LegalReadTile(
                                key: const Key('read-privacy-tile'),
                                icon: Icons.privacy_tip_outlined,
                                title: 'Politique de confidentialité',
                                isRead: _hasReadPrivacy,
                                onTap: _isSubmitting
                                    ? null
                                    : () => _openLegalDocument(
                                        LegalDocumentType.privacy,
                                      ),
                              ),
                              const SizedBox(height: 6),
                              CheckboxListTile(
                                key: const Key('accept-terms-checkbox'),
                                value: _acceptedTerms,
                                contentPadding: EdgeInsets.zero,
                                controlAffinity:
                                    ListTileControlAffinity.leading,
                                onChanged: _isSubmitting
                                    ? null
                                    : _onTermsCheckboxChanged,
                                title: Text(
                                  'J’accepte les CGU et la politique de confidentialité d’EDC',
                                  style: TextStyle(
                                    fontSize: 13,
                                    color: (_hasReadCgu && _hasReadPrivacy)
                                        ? EdcColors.textPrimary
                                        : EdcColors.textMuted,
                                  ),
                                ),
                                subtitle: (_hasReadCgu && _hasReadPrivacy)
                                    ? null
                                    : const Text(
                                        'Lisez les 2 documents ci-dessus pour déverrouiller cette case.',
                                        style: TextStyle(
                                          fontSize: 11.5,
                                          color: EdcColors.textMuted,
                                        ),
                                      ),
                              ),
                            ],
                            if (!_isRegistering) ...[
                              Align(
                                alignment: Alignment.centerRight,
                                child: TextButton(
                                  key: const Key('forgot-password-button'),
                                  style: TextButton.styleFrom(
                                    visualDensity: VisualDensity.compact,
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 4,
                                      vertical: 2,
                                    ),
                                  ),
                                  onPressed: _isSubmitting
                                      ? null
                                      : _openForgotPassword,
                                  child: const Text(
                                    'Mot de passe oublié ?',
                                    style: TextStyle(
                                      color: EdcColors.primaryBlue,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                            const SizedBox(height: 10),
                            ElevatedButton(
                              key: const Key('submit-auth-button'),
                              onPressed: _isSubmitting ? null : _submit,
                              child: _isSubmitting
                                  ? const SizedBox(
                                      height: 22,
                                      width: 22,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : Text(
                                      _isRegistering
                                          ? 'Créer mon compte'
                                          : 'Se connecter',
                                    ),
                            ),
                            const SizedBox(height: 12),
                            TextButton(
                              key: const Key('auth-mode-toggle'),
                              onPressed: _isSubmitting
                                  ? null
                                  : () => setState(() {
                                      _isRegistering = !_isRegistering;
                                      _errorMessage = null;
                                      _formKey.currentState?.reset();
                                    }),
                              child: Text(
                                _isRegistering
                                    ? 'Déjà inscrit ? Se connecter'
                                    : 'Pas encore de compte ? Créer un compte',
                                style: const TextStyle(
                                  color: EdcColors.primaryBlue,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _LegalReadTile extends StatelessWidget {
  const _LegalReadTile({
    super.key,
    required this.icon,
    required this.title,
    required this.isRead,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final bool isRead;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final badgeColor = isRead ? EdcColors.success : EdcColors.primaryBlue;

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: isRead
              ? EdcColors.success.withValues(alpha: 0.06)
              : EdcColors.primaryBlue.withValues(alpha: 0.05),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isRead
                ? EdcColors.success.withValues(alpha: 0.35)
                : EdcColors.primaryBlue.withValues(alpha: 0.22),
          ),
        ),
        child: Row(
          children: [
            Icon(icon, size: 20, color: badgeColor),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                title,
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: EdcColors.deepBlue,
                ),
              ),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: badgeColor.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(20),
              ),
              child: Text(
                isRead ? '✓ Lu' : 'À lire',
                style: TextStyle(
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                  color: badgeColor,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _MessageBanner extends StatelessWidget {
  const _MessageBanner({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: EdcColors.danger.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: EdcColors.danger.withValues(alpha: 0.35),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.error_outline, color: EdcColors.danger, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              message,
              style: const TextStyle(color: Color(0xFFB91C1C)),
            ),
          ),
        ],
      ),
    );
  }
}
