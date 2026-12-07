import 'package:flutter/material.dart';

import '../models/legal_document.dart';
import '../theme/edc_theme.dart';

class LegalDocumentScreen extends StatefulWidget {
  const LegalDocumentScreen({
    super.key,
    required this.document,
    this.alreadyRead = false,
  });

  final LegalDocument document;
  final bool alreadyRead;

  @override
  State<LegalDocumentScreen> createState() => _LegalDocumentScreenState();
}

class _LegalDocumentScreenState extends State<LegalDocumentScreen> {
  final ScrollController _scrollController = ScrollController();

  double _scrollProgress = 0;
  bool _hasReachedBottom = false;

  @override
  void initState() {
    super.initState();
    _hasReachedBottom = widget.alreadyRead;
    _scrollProgress = widget.alreadyRead ? 1.0 : 0.0;
    _scrollController.addListener(_onScroll);

    WidgetsBinding.instance.addPostFrameCallback((_) {
      _checkIfShortContent();
    });
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _checkIfShortContent() {
    if (!mounted || !_scrollController.hasClients) return;
    final position = _scrollController.position;
    if (position.maxScrollExtent <= 0) {
      setState(() {
        _scrollProgress = 1.0;
        _hasReachedBottom = true;
      });
    }
  }

  void _onScroll() {
    if (!mounted || !_scrollController.hasClients) return;
    final position = _scrollController.position;
    final maxExtent = position.maxScrollExtent;

    if (maxExtent <= 0) {
      if (!_hasReachedBottom || _scrollProgress < 1.0) {
        setState(() {
          _scrollProgress = 1.0;
          _hasReachedBottom = true;
        });
      }
      return;
    }

    final progress = (position.pixels / maxExtent).clamp(0.0, 1.0);
    final reached = position.pixels >= maxExtent - 24;

    if ((progress - _scrollProgress).abs() >= 0.01 ||
        (reached && !_hasReachedBottom)) {
      setState(() {
        _scrollProgress = reached ? 1.0 : progress;
        if (reached) {
          _hasReachedBottom = true;
        }
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final doc = widget.document;

    return Scaffold(
      backgroundColor: EdcColors.background,
      appBar: AppBar(
        title: Text(
          doc.type == LegalDocumentType.cgu
              ? 'Conditions d’utilisation'
              : 'Confidentialité',
        ),
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(4),
          child: LinearProgressIndicator(
            key: const Key('legal-reading-progress'),
            value: _hasReachedBottom ? 1.0 : _scrollProgress,
            minHeight: 4,
            backgroundColor: EdcColors.primaryBlue.withValues(alpha: 0.15),
            valueColor: AlwaysStoppedAnimation<Color>(
              _hasReachedBottom ? EdcColors.success : EdcColors.primaryBlue,
            ),
          ),
        ),
      ),
      body: Column(
        children: [
          Expanded(
            child: ListView(
              key: const Key('legal-document-scroll'),
              controller: _scrollController,
              padding: const EdgeInsets.fromLTRB(20, 20, 20, 28),
              children: [
                Text(
                  doc.title,
                  style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                    color: EdcColors.deepBlue,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'Version ${doc.version}'
                  '${doc.updatedAt.isNotEmpty ? ' • Mise à jour le ${doc.updatedAt}' : ''}',
                  style: const TextStyle(
                    color: EdcColors.textMuted,
                    fontSize: 13,
                  ),
                ),
                if (doc.highlights.isNotEmpty) ...[
                  const SizedBox(height: 18),
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: EdcColors.primaryBlue.withValues(alpha: 0.07),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                        color: EdcColors.primaryBlue.withValues(alpha: 0.2),
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Row(
                          children: [
                            Icon(
                              Icons.info_outline,
                              color: EdcColors.primaryBlue,
                              size: 20,
                            ),
                            SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                'L’essentiel à retenir',
                                style: TextStyle(
                                  color: EdcColors.deepBlue,
                                  fontWeight: FontWeight.w700,
                                  fontSize: 15,
                                ),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        for (final item in doc.highlights) ...[
                          Padding(
                            padding: const EdgeInsets.only(bottom: 8),
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Padding(
                                  padding: EdgeInsets.only(top: 2),
                                  child: Icon(
                                    Icons.check_circle_outline,
                                    color: EdcColors.primaryBlue,
                                    size: 16,
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    item,
                                    style: const TextStyle(
                                      color: EdcColors.textPrimary,
                                      fontSize: 13.5,
                                      height: 1.4,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 20),
                for (final section in doc.sections) ...[
                  Text(
                    section.heading,
                    style: const TextStyle(
                      color: EdcColors.deepBlue,
                      fontWeight: FontWeight.w700,
                      fontSize: 16,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    section.body,
                    style: const TextStyle(
                      color: EdcColors.textPrimary,
                      fontSize: 14.5,
                      height: 1.55,
                    ),
                  ),
                  const SizedBox(height: 18),
                ],
                const Divider(),
                const SizedBox(height: 8),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(
                      _hasReachedBottom
                          ? Icons.verified_outlined
                          : Icons.arrow_downward_rounded,
                      size: 16,
                      color: _hasReachedBottom
                          ? EdcColors.success
                          : EdcColors.textMuted,
                    ),
                    const SizedBox(width: 6),
                    Text(
                      _hasReachedBottom
                          ? 'Fin du document atteinte'
                          : 'Fin du document',
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                        color: _hasReachedBottom
                            ? EdcColors.success
                            : EdcColors.textMuted,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          SafeArea(
            top: false,
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
              decoration: BoxDecoration(
                color: Colors.white,
                border: Border(
                  top: BorderSide(
                    color: Colors.grey.shade200,
                  ),
                ),
              ),
              child: ElevatedButton.icon(
                key: const Key('legal-confirm-read-button'),
                onPressed: _hasReachedBottom
                    ? () => Navigator.of(context).pop(true)
                    : null,
                icon: Icon(
                  _hasReachedBottom
                      ? Icons.check_circle_outline
                      : Icons.vertical_align_bottom_rounded,
                  size: 20,
                ),
                label: Text(
                  _hasReachedBottom
                      ? 'J’ai lu et compris ce document'
                      : 'Défilez jusqu’en bas pour valider',
                  textAlign: TextAlign.center,
                  maxLines: 2,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
