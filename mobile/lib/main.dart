import 'package:flutter/material.dart';

import 'models/authenticated_user.dart';
import 'screens/catalog_screen.dart';
import 'screens/dashboard_screen.dart';
import 'services/auth_api.dart';
import 'services/catalog_api.dart';
import 'services/token_storage.dart';

void main() {
  runApp(const MainApp());
}

class MainApp extends StatelessWidget {
  const MainApp({super.key});

  static const _background = Color(0xFF0F0F1A);
  static const _surface = Color(0xFF1A1A2E);
  static const _primary = Color(0xFF6C63FF);

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Excellence Digital Center',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        brightness: Brightness.dark,
        scaffoldBackgroundColor: _background,
        colorScheme: const ColorScheme.dark(
          primary: _primary,
          secondary: Color(0xFF00D4FF),
          surface: _surface,
          error: Color(0xFFEF4444),
        ),
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          fillColor: _background,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: BorderSide.none,
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: Colors.white12),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: _primary, width: 1.5),
          ),
        ),
        elevatedButtonTheme: ElevatedButtonThemeData(
          style: ElevatedButton.styleFrom(
            backgroundColor: _primary,
            foregroundColor: Colors.white,
            minimumSize: const Size.fromHeight(52),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
            ),
          ),
        ),
      ),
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
  bool _isLoading = true;
  bool _isSubmitting = false;
  bool _obscurePassword = true;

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
      final user = await _api.restoreSession();
      if (!mounted) return;
      setState(() {
        _user = user;
        _isLoading = false;
      });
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

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (_user case final user?) {
      return _buildHome(user);
    }

    return _buildAuthenticationForm();
  }

  Widget _buildAuthenticationForm() {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 460),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const _BrandHeader(),
                    const SizedBox(height: 32),
                    Text(
                      _isRegistering ? 'Créer un compte' : 'Bienvenue chez EDC',
                      style: Theme.of(context).textTheme.headlineSmall
                          ?.copyWith(fontWeight: FontWeight.bold),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      _isRegistering
                          ? 'Rejoignez Excellence Digital Center.'
                          : 'Connectez-vous pour accéder à votre espace.',
                      style: TextStyle(color: Colors.blueGrey.shade200),
                    ),
                    const SizedBox(height: 24),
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
                          prefixIcon: Icon(Icons.person_outline),
                        ),
                        validator: (value) =>
                            _validateRequired(value, 'Le nom'),
                      ),
                      const SizedBox(height: 16),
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
                        prefixIcon: Icon(Icons.email_outlined),
                      ),
                      validator: (value) {
                        final required = _validateRequired(
                          value,
                          'L’adresse e-mail',
                        );
                        if (required != null) return required;
                        if (!value!.contains('@') || !value.contains('.')) {
                          return 'Saisissez une adresse e-mail valide.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),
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
                        prefixIcon: const Icon(Icons.lock_outline),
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
                        return null;
                      },
                    ),
                    if (_isRegistering) ...[
                      const SizedBox(height: 16),
                      TextFormField(
                        key: const Key('password-confirmation-field'),
                        controller: _confirmationController,
                        obscureText: true,
                        textInputAction: TextInputAction.done,
                        decoration: const InputDecoration(
                          labelText: 'Confirmer le mot de passe',
                          prefixIcon: Icon(Icons.lock_outline),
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
                    ],
                    const SizedBox(height: 24),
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
                            : 'Pas encore de compte ? S’inscrire',
                      ),
                    ),
                    TextButton.icon(
                      key: const Key('browse-catalog-button'),
                      onPressed: () => Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => CatalogScreen(api: CatalogApi()),
                        ),
                      ),
                      icon: const Icon(Icons.explore_outlined),
                      label: const Text('Découvrir les services et formations'),
                    ),
                    const SizedBox(height: 12),
                    Text(
                      'Former • Créer • Réussir',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.blueGrey.shade300),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHome(AuthenticatedUser user) {
    return DashboardScreen(api: CatalogApi(), user: user, onLogout: _logout);
  }
}

class _BrandHeader extends StatelessWidget {
  const _BrandHeader();

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Container(
          height: 56,
          width: 56,
          decoration: BoxDecoration(
            color: const Color(0xFF6C63FF).withValues(alpha: 0.18),
            borderRadius: BorderRadius.circular(18),
          ),
          child: const Icon(
            Icons.school_outlined,
            color: Color(0xFF8C84FF),
            size: 30,
          ),
        ),
        const SizedBox(width: 14),
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'EXCELLENCE',
              style: Theme.of(context).textTheme.titleSmall
                  ?.copyWith(fontWeight: FontWeight.w800, letterSpacing: 2),
            ),
            Text(
              'DIGITAL CENTER',
              style: Theme.of(context).textTheme.labelMedium?.copyWith(
                color: Colors.blueGrey.shade200,
                letterSpacing: 1.4,
              ),
            ),
          ],
        ),
      ],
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
        color: const Color(0xFFEF4444).withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: const Color(0xFFEF4444).withValues(alpha: 0.35),
        ),
      ),
      child: Text(message, style: const TextStyle(color: Color(0xFFFF9B9B))),
    );
  }
}
