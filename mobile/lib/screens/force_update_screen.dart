import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../theme/edc_theme.dart';

class ForceUpdateScreen extends StatelessWidget {
  const ForceUpdateScreen({
    super.key,
    required this.minVersion,
    required this.updateUrl,
  });

  final String minVersion;
  final String updateUrl;

  Future<void> _openUpdateLink(BuildContext context) async {
    final uri = Uri.tryParse(updateUrl);
    if (uri == null || !await launchUrl(uri, mode: LaunchMode.externalApplication)) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Impossible d’ouvrir le lien de mise à jour.'),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.system_update,
                      size: 56,
                      color: EdcColors.primaryBlue,
                    ),
                    const SizedBox(height: 16),
                    const Text(
                      'Mise à jour obligatoire',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.w800,
                        color: EdcColors.deepBlue,
                      ),
                    ),
                    const SizedBox(height: 10),
                    Text(
                      'Votre version de l’application EDC n’est plus prise en charge. '
                      'Installez la version $minVersion ou supérieure pour continuer en toute sécurité.',
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: EdcColors.textMuted),
                    ),
                    const SizedBox(height: 22),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: () => _openUpdateLink(context),
                        icon: const Icon(Icons.download_outlined),
                        label: const Text('Mettre à jour maintenant'),
                      ),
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
}
