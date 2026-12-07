import 'package:flutter/material.dart';

import '../models/quiz_models.dart';
import '../services/quiz_api.dart';
import '../services/token_storage.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_loading_widget.dart';
import 'certificate_viewer_screen.dart';

class CertificatesScreen extends StatefulWidget {
  const CertificatesScreen({super.key, required this.api});

  final QuizApi api;

  @override
  State<CertificatesScreen> createState() => _CertificatesScreenState();
}

class _CertificatesScreenState extends State<CertificatesScreen> {
  List<CertificateItem> _certificates = [];
  String? _errorMessage;
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadCertificates();
  }

  Future<void> _loadCertificates() async {
    if (!_isLoading) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    try {
      final items = await widget.api.fetchCertificates();
      if (!mounted) return;
      setState(() {
        _certificates = items;
        _isLoading = false;
      });
    } on QuizApiException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = error.message;
      });
    } on TokenStorageException catch (error) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _errorMessage = error.toString();
      });
    }
  }

  Future<void> _openCertificate(CertificateItem cert) async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => CertificateViewerScreen(
          printableUrl: cert.printableUrl,
          certificateCode: cert.certificateCode,
          formationTitle: cert.formationTitle,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(title: const Text('Mes certificats')),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? (isEdcOfflineError(_errorMessage)
                ? EdcOfflineState(
                    onRetry: _loadCertificates,
                    subtitle: _errorMessage!,
                  )
                : Center(
                    child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(_errorMessage!, textAlign: TextAlign.center),
                          const SizedBox(height: 14),
                          OutlinedButton.icon(
                            onPressed: _loadCertificates,
                            icon: const Icon(Icons.refresh),
                            label: const Text('Réessayer'),
                          ),
                        ],
                      ),
                    ),
                  ))
          : _certificates.isEmpty
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.workspace_premium_outlined,
                      size: 52,
                      color: EdcColors.primaryBlue,
                    ),
                    const SizedBox(height: 14),
                    const Text(
                      'Vous n’avez pas encore de certificat.',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: EdcColors.deepBlue,
                        fontWeight: FontWeight.w800,
                        fontSize: 16,
                      ),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Réussissez le quiz d’évaluation d’une formation pour obtenir votre certificat officiel EDC.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: EdcColors.textMuted),
                    ),
                  ],
                ),
              ),
            )
          : RefreshIndicator(
              onRefresh: _loadCertificates,
              child: ListView.separated(
                padding: const EdgeInsets.all(18),
                itemCount: _certificates.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (context, index) {
                  final cert = _certificates[index];
                  return Card(
                    child: Padding(
                      padding: const EdgeInsets.all(18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Container(
                                width: 46,
                                height: 46,
                                decoration: BoxDecoration(
                                  color: EdcColors.accentYellow.withValues(
                                    alpha: 0.25,
                                  ),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: const Icon(
                                  Icons.workspace_premium_rounded,
                                  color: EdcColors.deepBlue,
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      cert.formationTitle,
                                      style: const TextStyle(
                                        color: EdcColors.deepBlue,
                                        fontWeight: FontWeight.w800,
                                        fontSize: 16,
                                      ),
                                    ),
                                    if (cert.moduleName.isNotEmpty)
                                      Text(
                                        cert.moduleName,
                                        style: const TextStyle(
                                          color: EdcColors.textMuted,
                                          fontSize: 13,
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Text(
                            'Code : ${cert.certificateCode}',
                            style: const TextStyle(
                              color: EdcColors.primaryBlue,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          if (cert.issuedAt case final date?) ...[
                            const SizedBox(height: 4),
                            Text(
                              'Délivré le ${date.toLocal().day.toString().padLeft(2, '0')}/${date.toLocal().month.toString().padLeft(2, '0')}/${date.toLocal().year}',
                              style: const TextStyle(
                                color: EdcColors.textMuted,
                                fontSize: 12.5,
                              ),
                            ),
                          ],
                          const SizedBox(height: 14),
                          ElevatedButton.icon(
                            onPressed: () => _openCertificate(cert),
                            icon: const Icon(
                              Icons.workspace_premium_rounded,
                              size: 18,
                            ),
                            label: const Text('Voir le certificat (Paysage)'),
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            ),
    );
  }
}
