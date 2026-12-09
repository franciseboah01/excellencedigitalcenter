import 'package:flutter/material.dart';

import '../models/authenticated_user.dart';
import '../services/auth_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import 'delete_account_screen.dart';

class EditProfileScreen extends StatefulWidget {
  const EditProfileScreen({
    super.key,
    required this.user,
    required this.api,
  });

  final AuthenticatedUser user;
  final AuthApi api;

  @override
  State<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends State<EditProfileScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _phoneController;
  final _currentPasswordController = TextEditingController();
  final _newPasswordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  bool _isSubmitting = false;
  bool _obscureCurrent = true;
  bool _obscureNew = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _phoneController = TextEditingController(text: widget.user.phone ?? '');
  }

  @override
  void dispose() {
    _phoneController.dispose();
    _currentPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      final updated = await widget.api.updateProfile(
        phone: _phoneController.text,
        currentPassword: _currentPasswordController.text,
        newPassword: _newPasswordController.text,
        passwordConfirmation: _confirmPasswordController.text,
      );
      if (!mounted) return;
      Navigator.of(context).pop(updated);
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Modifier mon profil')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(18),
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (_errorMessage != null) ...[
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: EdcColors.danger.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: EdcColors.danger.withValues(alpha: 0.35),
                            ),
                          ),
                          child: Text(
                            _errorMessage!,
                            style: const TextStyle(color: Color(0xFFB91C1C)),
                          ),
                        ),
                        const SizedBox(height: 16),
                      ],
                      TextFormField(
                        initialValue: widget.user.name,
                        enabled: false,
                        decoration: const InputDecoration(
                          labelText: 'Nom complet (non modifiable)',
                          prefixIcon: Icon(Icons.person_outline),
                        ),
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        initialValue: widget.user.email,
                        enabled: false,
                        decoration: const InputDecoration(
                          labelText: 'Adresse e-mail (non modifiable)',
                          prefixIcon: Icon(Icons.email_outlined),
                        ),
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        key: const Key('edit-profile-phone-field'),
                        controller: _phoneController,
                        keyboardType: TextInputType.phone,
                        decoration: const InputDecoration(
                          labelText: 'Numéro de téléphone',
                          hintText: 'Ex. +225 07 00 00 00 00',
                          prefixIcon: Icon(
                            Icons.phone_outlined,
                            color: EdcColors.primaryBlue,
                          ),
                        ),
                      ),
                      const Divider(height: 30),
                      const Text(
                        'Changer de mot de passe (facultatif)',
                        style: TextStyle(
                          color: EdcColors.deepBlue,
                          fontWeight: FontWeight.w800,
                          fontSize: 15,
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        key: const Key('edit-profile-current-password-field'),
                        controller: _currentPasswordController,
                        obscureText: _obscureCurrent,
                        decoration: InputDecoration(
                          labelText: 'Mot de passe actuel',
                          prefixIcon: const Icon(
                            Icons.lock_outline,
                            color: EdcColors.primaryBlue,
                          ),
                          suffixIcon: IconButton(
                            onPressed: () => setState(
                              () => _obscureCurrent = !_obscureCurrent,
                            ),
                            icon: Icon(
                              _obscureCurrent
                                  ? Icons.visibility_outlined
                                  : Icons.visibility_off_outlined,
                            ),
                          ),
                        ),
                        validator: (value) {
                          if (_newPasswordController.text.isNotEmpty &&
                              (value == null || value.isEmpty)) {
                            return 'Saisissez votre mot de passe actuel.';
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        key: const Key('edit-profile-new-password-field'),
                        controller: _newPasswordController,
                        obscureText: _obscureNew,
                        decoration: InputDecoration(
                          labelText: 'Nouveau mot de passe',
                          prefixIcon: const Icon(
                            Icons.lock_reset_outlined,
                            color: EdcColors.primaryBlue,
                          ),
                          suffixIcon: IconButton(
                            onPressed: () =>
                                setState(() => _obscureNew = !_obscureNew),
                            icon: Icon(
                              _obscureNew
                                  ? Icons.visibility_outlined
                                  : Icons.visibility_off_outlined,
                            ),
                          ),
                        ),
                        validator: (value) {
                          if (value != null && value.isNotEmpty) {
                            if (value.length < 8) {
                              return 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
                            }
                            if (!RegExp(r'[A-Z]').hasMatch(value) ||
                                !RegExp(r'[a-z]').hasMatch(value)) {
                              return 'Utilisez au moins 1 majuscule et 1 minuscule.';
                            }
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        key: const Key('edit-profile-confirm-password-field'),
                        controller: _confirmPasswordController,
                        obscureText: true,
                        decoration: const InputDecoration(
                          labelText: 'Confirmer le nouveau mot de passe',
                          prefixIcon: Icon(
                            Icons.lock_outline,
                            color: EdcColors.primaryBlue,
                          ),
                        ),
                        validator: (value) {
                          if (_newPasswordController.text.isNotEmpty &&
                              value != _newPasswordController.text) {
                            return 'Les mots de passe ne correspondent pas.';
                          }
                          return null;
                        },
                      ),
                      const SizedBox(height: 22),
                      ElevatedButton(
                        key: const Key('save-profile-button'),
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
                            : const Text('Enregistrer les modifications'),
                      ),
                      const Divider(height: 32),
                      OutlinedButton.icon(
                        key: const Key('open-delete-account-button'),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: EdcColors.danger,
                          side: const BorderSide(color: EdcColors.danger),
                        ),
                        onPressed: _isSubmitting
                            ? null
                            : () async {
                                final deleted = await Navigator.of(context)
                                    .push<bool>(
                                      MaterialPageRoute<bool>(
                                        builder: (_) => DeleteAccountScreen(
                                          api: widget.api,
                                        ),
                                      ),
                                    );
                                if (deleted == true && context.mounted) {
                                  Navigator.of(context).pop('deleted');
                                }
                              },
                        icon: const Icon(Icons.delete_forever_outlined),
                        label: const Text('Supprimer mon compte'),
                      ),
                    ],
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
