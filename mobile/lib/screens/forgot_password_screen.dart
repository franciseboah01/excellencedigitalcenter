import 'package:flutter/material.dart';

import '../services/auth_api.dart';
import '../theme/edc_theme.dart';

class ForgotPasswordScreen extends StatefulWidget {
  const ForgotPasswordScreen({
    super.key,
    required this.api,
    this.initialEmail = '',
  });

  final AuthApi api;
  final String initialEmail;

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  final _emailController = TextEditingController();
  final _codeController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmController = TextEditingController();

  bool _codeSent = false;
  bool _isSubmitting = false;
  bool _obscurePassword = true;
  String? _errorMessage;
  String? _infoMessage;

  @override
  void initState() {
    super.initState();
    _emailController.text = widget.initialEmail;
  }

  @override
  void dispose() {
    _emailController.dispose();
    _codeController.dispose();
    _passwordController.dispose();
    _confirmController.dispose();
    super.dispose();
  }

  Future<void> _sendCode() async {
    final email = _emailController.text.trim();
    if (email.isEmpty || !email.contains('@') || !email.contains('.')) {
      setState(() => _errorMessage = 'Saisissez une adresse e-mail valide.');
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
      _infoMessage = null;
    });

    try {
      final message = await widget.api.forgotPassword(email: email);
      if (!mounted) return;
      setState(() {
        _codeSent = true;
        _infoMessage = message;
        _isSubmitting = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isSubmitting = false;
      });
    }
  }

  Future<void> _resetPassword() async {
    final code = _codeController.text.trim();
    final password = _passwordController.text;
    final confirm = _confirmController.text;

    if (code.length != 6 || int.tryParse(code) == null) {
      setState(() => _errorMessage = 'Saisissez le code à 6 chiffres.');
      return;
    }
    if (password.length < 8) {
      setState(
        () => _errorMessage =
            'Le mot de passe doit contenir au moins 8 caractères.',
      );
      return;
    }
    if (!RegExp(r'[A-Z]').hasMatch(password) ||
        !RegExp(r'[a-z]').hasMatch(password)) {
      setState(
        () => _errorMessage =
            'Le mot de passe doit contenir au moins une majuscule et une minuscule.',
      );
      return;
    }
    if (password != confirm) {
      setState(() => _errorMessage = 'Les mots de passe ne correspondent pas.');
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      final message = await widget.api.resetPassword(
        email: _emailController.text.trim(),
        code: code,
        password: password,
        passwordConfirmation: confirm,
      );
      if (!mounted) return;
      Navigator.of(context).pop(message);
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isSubmitting = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Mot de passe oublié')),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Icon(
                    Icons.lock_reset_rounded,
                    size: 44,
                    color: EdcColors.primaryBlue,
                  ),
                  const SizedBox(height: 12),
                  Text(
                    _codeSent
                        ? 'Entrez le code reçu par e-mail'
                        : 'Réinitialiser votre mot de passe',
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      color: EdcColors.deepBlue,
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    _codeSent
                        ? 'Saisissez le code à 6 chiffres envoyé à ${_emailController.text.trim()} puis choisissez un nouveau mot de passe.'
                        : 'Saisissez votre adresse e-mail. Nous vous enverrons un code à 6 chiffres pour créer un nouveau mot de passe.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: EdcColors.textMuted),
                  ),
                  const SizedBox(height: 18),
                  if (_infoMessage != null) ...[
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Text(
                        _infoMessage!,
                        style: const TextStyle(
                          color: EdcColors.primaryBlue,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                    const SizedBox(height: 14),
                  ],
                  if (_errorMessage != null) ...[
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: EdcColors.danger.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Text(
                        _errorMessage!,
                        style: const TextStyle(color: EdcColors.danger),
                      ),
                    ),
                    const SizedBox(height: 14),
                  ],
                  TextField(
                    key: const Key('forgot-email-field'),
                    controller: _emailController,
                    enabled: !_codeSent && !_isSubmitting,
                    keyboardType: TextInputType.emailAddress,
                    decoration: const InputDecoration(
                      labelText: 'Adresse e-mail',
                      prefixIcon: Icon(Icons.email_outlined),
                    ),
                  ),
                  if (_codeSent) ...[
                    Align(
                      alignment: Alignment.centerRight,
                      child: TextButton.icon(
                        key: const Key('forgot-edit-email-button'),
                        onPressed: _isSubmitting
                            ? null
                            : () => setState(() {
                                _codeSent = false;
                                _codeController.clear();
                                _errorMessage = null;
                              }),
                        icon: const Icon(Icons.edit_outlined, size: 16),
                        label: const Text('Modifier l’adresse e-mail'),
                      ),
                    ),
                    const SizedBox(height: 6),
                    TextField(
                      key: const Key('reset-code-field'),
                      controller: _codeController,
                      keyboardType: TextInputType.number,
                      maxLength: 6,
                      decoration: const InputDecoration(
                        labelText: 'Code à 6 chiffres',
                        prefixIcon: Icon(Icons.pin_outlined),
                        counterText: '',
                      ),
                    ),
                    const SizedBox(height: 14),
                    TextField(
                      key: const Key('reset-password-field'),
                      controller: _passwordController,
                      obscureText: _obscurePassword,
                      decoration: InputDecoration(
                        labelText: 'Nouveau mot de passe',
                        prefixIcon: const Icon(Icons.lock_outline),
                        suffixIcon: IconButton(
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
                    ),
                    const SizedBox(height: 14),
                    TextField(
                      key: const Key('reset-password-confirm-field'),
                      controller: _confirmController,
                      obscureText: true,
                      decoration: const InputDecoration(
                        labelText: 'Confirmer le nouveau mot de passe',
                        prefixIcon: Icon(Icons.lock_outline),
                      ),
                    ),
                  ],
                  const SizedBox(height: 20),
                  ElevatedButton(
                    key: Key(
                      _codeSent ? 'confirm-reset-button' : 'send-code-button',
                    ),
                    onPressed: _isSubmitting
                        ? null
                        : (_codeSent ? _resetPassword : _sendCode),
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
                            _codeSent
                                ? 'Réinitialiser le mot de passe'
                                : 'Envoyer le code',
                          ),
                  ),
                  if (_codeSent) ...[
                    const SizedBox(height: 10),
                    TextButton(
                      onPressed: _isSubmitting ? null : _sendCode,
                      child: const Text('Renvoyer le code'),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
