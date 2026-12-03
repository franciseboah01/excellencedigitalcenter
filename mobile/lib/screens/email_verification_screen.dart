import 'package:flutter/material.dart';

import '../models/authenticated_user.dart';
import '../services/auth_api.dart';
import '../theme/edc_theme.dart';

class EmailVerificationScreen extends StatefulWidget {
  const EmailVerificationScreen({
    super.key,
    required this.user,
    required this.api,
    required this.onVerified,
    required this.onLogout,
  });

  final AuthenticatedUser user;
  final AuthApi api;
  final ValueChanged<AuthenticatedUser> onVerified;
  final VoidCallback onLogout;

  @override
  State<EmailVerificationScreen> createState() =>
      _EmailVerificationScreenState();
}

class _EmailVerificationScreenState extends State<EmailVerificationScreen> {
  final _codeController = TextEditingController();
  bool _isSubmitting = false;
  bool _isResending = false;
  String? _errorMessage;
  String? _infoMessage;

  @override
  void dispose() {
    _codeController.dispose();
    super.dispose();
  }

  Future<void> _verify() async {
    final code = _codeController.text.trim();
    if (code.length != 6 || int.tryParse(code) == null) {
      setState(() => _errorMessage = 'Saisissez le code à 6 chiffres.');
      return;
    }

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
      _infoMessage = null;
    });

    try {
      final verifiedUser = await widget.api.verifyEmail(code: code);
      if (!mounted) return;
      widget.onVerified(verifiedUser);
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isSubmitting = false;
      });
    }
  }

  Future<void> _resend() async {
    setState(() {
      _isResending = true;
      _errorMessage = null;
      _infoMessage = null;
    });

    try {
      final message = await widget.api.resendEmailVerification();
      if (!mounted) return;
      setState(() {
        _infoMessage = message;
        _isResending = false;
      });
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _errorMessage = error.message;
        _isResending = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(
        title: const Text('Vérification e-mail'),
        actions: [
          IconButton(
            tooltip: 'Se déconnecter',
            onPressed: widget.onLogout,
            icon: const Icon(Icons.logout),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(22),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Icon(
                    Icons.mark_email_read_outlined,
                    size: 48,
                    color: EdcColors.primaryBlue,
                  ),
                  const SizedBox(height: 14),
                  const Text(
                    'Confirmez votre adresse e-mail',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      color: EdcColors.deepBlue,
                      fontSize: 19,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Un code de vérification à 6 chiffres a été envoyé à ${widget.user.email}.\nIl peut prendre jusqu’à 1 minute pour arriver (pensez à vérifier vos spams).',
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: EdcColors.textMuted),
                  ),
                  const SizedBox(height: 20),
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
                    key: const Key('email-verify-code-field'),
                    controller: _codeController,
                    keyboardType: TextInputType.number,
                    maxLength: 6,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 6,
                    ),
                    decoration: const InputDecoration(
                      labelText: 'Code à 6 chiffres',
                      counterText: '',
                    ),
                  ),
                  const SizedBox(height: 18),
                  ElevatedButton(
                    key: const Key('email-verify-submit-button'),
                    onPressed: _isSubmitting ? null : _verify,
                    child: _isSubmitting
                        ? const SizedBox(
                            height: 22,
                            width: 22,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Text('Vérifier mon adresse'),
                  ),
                  const SizedBox(height: 10),
                  TextButton(
                    key: const Key('email-verify-resend-button'),
                    onPressed: (_isSubmitting || _isResending) ? null : _resend,
                    child: Text(
                      _isResending ? 'Envoi en cours...' : 'Renvoyer le code',
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
