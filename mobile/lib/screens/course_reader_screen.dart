import 'dart:async';

import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import '../models/course_content.dart';
import '../theme/edc_theme.dart';
import '../widgets/edc_cached_image.dart';

/// Écran de lecture plein écran pour les cours rédigés avec l'éditeur riche EDC.
///
/// Rendu 100 % natif Flutter (sans WebView lourde) prenant en charge :
/// titres (H1-H4), gras, italique, souligné, barré, couleurs, surlignage,
/// listes, encadrés conseil, blocs de code avec bouton Copier, tableaux
/// défilables, images zoomables et liens cliquables.
class CourseReaderScreen extends StatefulWidget {
  const CourseReaderScreen({
    super.key,
    required this.resource,
    required this.onToggleComplete,
    this.onStartReading,
    this.enableTimer = true,
  });

  final CourseResourceItem resource;
  final Future<bool> Function() onToggleComplete;
  final Future<int?> Function()? onStartReading;
  final bool enableTimer;

  @override
  State<CourseReaderScreen> createState() => _CourseReaderScreenState();
}

class _CourseReaderScreenState extends State<CourseReaderScreen> {
  final ScrollController _scrollController = ScrollController();

  late bool _completed;
  late bool _hasScrolledToBottom;
  late int _remainingSeconds;
  double _scrollProgress = 0.0;
  bool _isToggling = false;
  Timer? _readingTimer;

  @override
  void initState() {
    super.initState();
    _completed = widget.resource.completed;
    _hasScrolledToBottom = _completed;
    _scrollProgress = _completed ? 1.0 : 0.0;
    _remainingSeconds = _completed
        ? 0
        : (widget.resource.remainingReadSeconds > 0
              ? widget.resource.remainingReadSeconds
              : widget.resource.minReadSeconds);

    _scrollController.addListener(_onScroll);

    if (!_completed) {
      _initReadingSession();
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _checkIfShortContent();
      });
    }
  }

  @override
  void dispose() {
    _readingTimer?.cancel();
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _initReadingSession() async {
    if (widget.onStartReading != null) {
      try {
        final serverRemaining = await widget.onStartReading!();
        if (!mounted || _completed) return;
        if (serverRemaining != null && serverRemaining >= 0) {
          setState(() {
            _remainingSeconds = serverRemaining;
          });
        }
      } catch (_) {
        // Garde le compteur local initial si hors ligne temporaire
      }
    }

    if (!mounted || _completed) return;
    _startCountdown();
  }

  void _startCountdown() {
    if (!widget.enableTimer || _remainingSeconds <= 0 || _completed) return;
    _readingTimer?.cancel();
    _readingTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted || _completed) {
        timer.cancel();
        return;
      }
      if (_remainingSeconds <= 1) {
        timer.cancel();
        setState(() => _remainingSeconds = 0);
      } else {
        setState(() => _remainingSeconds--);
      }
    });
  }

  void _checkIfShortContent() {
    if (!mounted || _completed || !_scrollController.hasClients) return;
    final position = _scrollController.position;
    if (position.maxScrollExtent <= 0) {
      setState(() {
        _scrollProgress = 1.0;
        _hasScrolledToBottom = true;
      });
    }
  }

  void _onScroll() {
    if (!mounted || _completed || !_scrollController.hasClients) return;
    final position = _scrollController.position;
    final maxExtent = position.maxScrollExtent;

    if (maxExtent <= 0) {
      if (!_hasScrolledToBottom || _scrollProgress < 1.0) {
        setState(() {
          _scrollProgress = 1.0;
          _hasScrolledToBottom = true;
        });
      }
      return;
    }

    final progress = (position.pixels / maxExtent).clamp(0.0, 1.0);
    final reached = position.pixels >= maxExtent - 24;

    if ((progress - _scrollProgress).abs() >= 0.01 ||
        (reached && !_hasScrolledToBottom)) {
      setState(() {
        _scrollProgress = reached ? 1.0 : progress;
        if (reached) {
          _hasScrolledToBottom = true;
        }
      });
    }
  }

  String _formatCountdown(int seconds) {
    final m = (seconds ~/ 60).toString().padLeft(2, '0');
    final s = (seconds % 60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  bool get _canCompleteNow =>
      !_completed && _hasScrolledToBottom && _remainingSeconds <= 0;

  Future<void> _handleToggle() async {
    if (_isToggling || _completed || !_canCompleteNow) return;
    setState(() => _isToggling = true);
    try {
      final next = await widget.onToggleComplete();
      if (!mounted) return;
      _readingTimer?.cancel();
      setState(() {
        _completed = next;
        if (next) {
          _remainingSeconds = 0;
          _hasScrolledToBottom = true;
          _scrollProgress = 1.0;
        }
        _isToggling = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() => _isToggling = false);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(error.toString())));
    }
  }

  Future<void> _openLink(String rawUrl) async {
    final uri = Uri.tryParse(rawUrl);
    if (uri == null) return;
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  void _openImageZoom(String url) {
    showDialog<void>(
      context: context,
      builder: (dialogContext) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: const EdgeInsets.all(12),
        child: Stack(
          children: [
            InteractiveViewer(
              minScale: 0.8,
              maxScale: 4.0,
              child: Center(
                child: EdcCachedImage(
                  url: url,
                  fit: BoxFit.contain,
                  cacheWidth: 1280,
                ),
              ),
            ),
            Positioned(
              top: 8,
              right: 8,
              child: IconButton(
                onPressed: () => Navigator.of(dialogContext).pop(),
                icon: const Icon(Icons.close, color: Colors.white),
                style: IconButton.styleFrom(backgroundColor: Colors.black54),
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final resource = widget.resource;
    final html = resource.contentHtml ?? '';
    final nodes = _SimpleHtmlParser.parse(html);

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        title: Text(
          resource.title,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
        ),
        bottom: _completed
            ? null
            : PreferredSize(
                preferredSize: const Size.fromHeight(4),
                child: LinearProgressIndicator(
                  key: const Key('reader-reading-progress'),
                  value: _hasScrolledToBottom ? 1.0 : _scrollProgress,
                  minHeight: 4,
                  backgroundColor: EdcColors.primaryBlue.withValues(
                    alpha: 0.15,
                  ),
                  valueColor: AlwaysStoppedAnimation<Color>(
                    _hasScrolledToBottom
                        ? EdcColors.success
                        : EdcColors.primaryBlue,
                  ),
                ),
              ),
      ),
      body: Column(
        children: [
          Expanded(
            child: ListView(
              key: const Key('reader-scroll-view'),
              controller: _scrollController,
              padding: const EdgeInsets.fromLTRB(18, 18, 18, 32),
              children: [
                if (resource.duration case final duration?) ...[
                  Align(
                    alignment: Alignment.centerLeft,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(
                            Icons.schedule_outlined,
                            size: 14,
                            color: EdcColors.primaryBlue,
                          ),
                          const SizedBox(width: 5),
                          Text(
                            duration,
                            style: const TextStyle(
                              color: EdcColors.primaryBlue,
                              fontWeight: FontWeight.w700,
                              fontSize: 12.5,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                ],
                Text(
                  resource.title,
                  style: const TextStyle(
                    color: EdcColors.deepBlue,
                    fontSize: 22,
                    fontWeight: FontWeight.w900,
                    height: 1.25,
                  ),
                ),
                if (resource.description case final desc?) ...[
                  const SizedBox(height: 8),
                  Text(
                    desc,
                    style: const TextStyle(
                      color: EdcColors.textMuted,
                      fontSize: 14,
                      height: 1.45,
                    ),
                  ),
                ],
                const Divider(height: 26),
                if (nodes.isEmpty)
                  const Text(
                    'Aucun contenu rédigé pour ce cours.',
                    style: TextStyle(color: EdcColors.textMuted),
                  )
                else
                  ..._buildBlocks(nodes),
              ],
            ),
          ),
          SafeArea(
            top: false,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
              decoration: const BoxDecoration(
                color: Colors.white,
                border: Border(top: BorderSide(color: EdcColors.border)),
              ),
              child: _completed
                  ? Container(
                      key: const Key('reader-completed-badge'),
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 12,
                      ),
                      decoration: BoxDecoration(
                        color: EdcColors.success.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: EdcColors.success.withValues(alpha: 0.35),
                        ),
                      ),
                      child: const Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.check_circle_rounded,
                            color: EdcColors.success,
                            size: 20,
                          ),
                          SizedBox(width: 8),
                          Flexible(
                            child: Text(
                              'Cours terminé · Relecture libre',
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                color: EdcColors.success,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                        ],
                      ),
                    )
                  : FilledButton.icon(
                      key: const Key('reader-toggle-complete-button'),
                      onPressed: (_isToggling || !_canCompleteNow)
                          ? null
                          : _handleToggle,
                      style: FilledButton.styleFrom(
                        backgroundColor: EdcColors.primaryBlue,
                        disabledBackgroundColor: const Color(0xFFE2E8F0),
                        foregroundColor: Colors.white,
                        disabledForegroundColor: EdcColors.textMuted,
                        minimumSize: const Size.fromHeight(46),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      icon: _isToggling
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : Icon(
                              _canCompleteNow
                                  ? Icons.check_circle_outline_rounded
                                  : (_remainingSeconds > 0
                                        ? Icons.timer_outlined
                                        : Icons.vertical_align_bottom_rounded),
                            ),
                      label: Text(
                        _canCompleteNow
                            ? 'J’ai terminé ce cours'
                            : (_remainingSeconds > 0
                                  ? 'Lecture requise · ${_formatCountdown(_remainingSeconds)}'
                                  : 'Défilez jusqu’en bas pour valider'),
                        textAlign: TextAlign.center,
                        style: const TextStyle(fontWeight: FontWeight.w800),
                      ),
                    ),
            ),
          ),
        ],
      ),
    );
  }

  List<Widget> _buildBlocks(List<_HtmlNode> nodes) {
    final widgets = <Widget>[];
    final inlineBuffer = <_HtmlNode>[];

    void flushInline() {
      if (inlineBuffer.isEmpty) return;
      final spans = _buildInlineSpans(
        inlineBuffer,
        const TextStyle(
          color: EdcColors.textPrimary,
          fontSize: 15.5,
          height: 1.6,
        ),
      );
      inlineBuffer.clear();
      if (_hasVisibleText(spans)) {
        widgets.add(
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: SelectableText.rich(TextSpan(children: spans)),
          ),
        );
      }
    }

    for (final node in nodes) {
      if (node.isText || _isInlineTag(node.tag)) {
        inlineBuffer.add(node);
        continue;
      }

      flushInline();
      final built = _buildBlockElement(node);
      if (built != null) {
        widgets.add(built);
      }
    }

    flushInline();
    return widgets;
  }

  Widget? _buildBlockElement(_HtmlNode node) {
    final align = _parseTextAlign(node.style['text-align']);
    switch (node.tag) {
      case 'h1':
      case 'h2':
      case 'h3':
      case 'h4':
        final baseStyle = switch (node.tag) {
          'h1' => const TextStyle(
            color: EdcColors.deepBlue,
            fontSize: 21,
            fontWeight: FontWeight.w900,
            height: 1.3,
          ),
          'h2' => const TextStyle(
            color: EdcColors.primaryBlue,
            fontSize: 18,
            fontWeight: FontWeight.w800,
            height: 1.35,
          ),
          'h3' => const TextStyle(
            color: EdcColors.textPrimary,
            fontSize: 16.5,
            fontWeight: FontWeight.w800,
            height: 1.35,
          ),
          _ => const TextStyle(
            color: EdcColors.textPrimary,
            fontSize: 15.5,
            fontWeight: FontWeight.w700,
            height: 1.4,
          ),
        };
        final spans = _buildInlineSpans(node.children, baseStyle);
        if (!_hasVisibleText(spans)) return null;
        return Padding(
          padding: const EdgeInsets.only(top: 12, bottom: 8),
          child: SelectableText.rich(
            TextSpan(children: spans),
            textAlign: align,
          ),
        );

      case 'hr':
        return const Padding(
          padding: EdgeInsets.symmetric(vertical: 14),
          child: Divider(height: 1, thickness: 1, color: EdcColors.border),
        );

      case 'img':
        final src = node.attributes['src'];
        if (src == null || src.isEmpty) return null;
        return _buildImageWidget(src);

      case 'pre':
        final codeText = node.plainText.trimRight();
        if (codeText.isEmpty) return null;
        return _CodeBlockCard(code: codeText);

      case 'blockquote':
        final children = _buildBlocks(node.children);
        if (children.isEmpty) return null;
        return Container(
          margin: const EdgeInsets.only(top: 6, bottom: 14),
          padding: const EdgeInsets.fromLTRB(14, 12, 14, 4),
          decoration: const BoxDecoration(
            color: Color(0xFFEFF6FF),
            border: Border(
              left: BorderSide(color: EdcColors.primaryBlue, width: 4),
            ),
            borderRadius: BorderRadius.only(
              topRight: Radius.circular(10),
              bottomRight: Radius.circular(10),
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: children,
          ),
        );

      case 'ul':
      case 'ol':
        final ordered = node.tag == 'ol';
        final items = node.children.where((c) => c.tag == 'li').toList();
        if (items.isEmpty) return null;
        return Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              for (var i = 0; i < items.length; i++)
                Padding(
                  padding: const EdgeInsets.only(bottom: 6),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SizedBox(
                        width: 24,
                        child: Text(
                          ordered ? '${i + 1}.' : '•',
                          style: const TextStyle(
                            color: EdcColors.primaryBlue,
                            fontWeight: FontWeight.w800,
                            fontSize: 15.5,
                          ),
                        ),
                      ),
                      Expanded(
                        child: SelectableText.rich(
                          TextSpan(
                            children: _buildInlineSpans(
                              items[i].children,
                              const TextStyle(
                                color: EdcColors.textPrimary,
                                fontSize: 15.5,
                                height: 1.55,
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        );

      case 'table':
        return _buildTableWidget(node);

      case 'p':
      case 'div':
      case 'figure':
      case 'figcaption':
        // Si le bloc contient une image seule ou des sous-blocs, déléguer proprement
        final hasBlockChild = node.children.any(
          (c) => !c.isText && !_isInlineTag(c.tag),
        );
        if (hasBlockChild) {
          final inner = _buildBlocks(node.children);
          if (inner.isEmpty) return null;
          return Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: inner,
          );
        }
        final spans = _buildInlineSpans(
          node.children,
          const TextStyle(
            color: EdcColors.textPrimary,
            fontSize: 15.5,
            height: 1.6,
          ),
        );
        if (!_hasVisibleText(spans)) return null;
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: SelectableText.rich(
            TextSpan(children: spans),
            textAlign: align,
          ),
        );

      default:
        final inner = _buildBlocks(node.children);
        if (inner.isEmpty) return null;
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: inner,
        );
    }
  }

  Widget _buildImageWidget(String url) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: GestureDetector(
        onTap: () => _openImageZoom(url),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(14),
          child: Container(
            decoration: BoxDecoration(
              border: Border.all(color: EdcColors.border),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Stack(
              alignment: Alignment.bottomRight,
              children: [
                EdcCachedImage(
                  url: url,
                  fit: BoxFit.contain,
                  cacheWidth: 960,
                  placeholder: const SizedBox(
                    height: 180,
                    child: Center(child: CircularProgressIndicator()),
                  ),
                ),
                Container(
                  margin: const EdgeInsets.all(8),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.black54,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.zoom_in, size: 14, color: Colors.white),
                      SizedBox(width: 4),
                      Text(
                        'Zoom',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget? _buildTableWidget(_HtmlNode tableNode) {
    final rows = <_HtmlNode>[];
    void collectRows(_HtmlNode parent) {
      for (final child in parent.children) {
        if (child.tag == 'tr') {
          rows.add(child);
        } else if (child.tag == 'thead' ||
            child.tag == 'tbody' ||
            child.tag == 'tfoot') {
          collectRows(child);
        }
      }
    }

    collectRows(tableNode);
    if (rows.isEmpty) return null;

    var maxCols = 0;
    final parsedRows = <List<({bool isHeader, String text})>>[];
    for (final row in rows) {
      final cells = row.children
          .where((c) => c.tag == 'th' || c.tag == 'td')
          .map((c) => (isHeader: c.tag == 'th', text: c.plainText.trim()))
          .toList();
      if (cells.length > maxCols) maxCols = cells.length;
      if (cells.isNotEmpty) parsedRows.add(cells);
    }
    if (parsedRows.isEmpty || maxCols == 0) return null;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: ConstrainedBox(
          constraints: BoxConstraints(
            minWidth: MediaQuery.sizeOf(context).width - 36,
          ),
          child: Table(
            border: TableBorder.all(
              color: EdcColors.border,
              borderRadius: BorderRadius.circular(10),
            ),
            defaultColumnWidth: const IntrinsicColumnWidth(),
            children: [
              for (final cells in parsedRows)
                TableRow(
                  decoration: BoxDecoration(
                    color: cells.first.isHeader
                        ? const Color(0xFFEFF6FF)
                        : Colors.white,
                  ),
                  children: [
                    for (var c = 0; c < maxCols; c++)
                      Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 9,
                        ),
                        child: Text(
                          c < cells.length ? cells[c].text : '',
                          style: TextStyle(
                            color: c < cells.length && cells[c].isHeader
                                ? EdcColors.deepBlue
                                : EdcColors.textPrimary,
                            fontWeight: c < cells.length && cells[c].isHeader
                                ? FontWeight.w800
                                : FontWeight.w400,
                            fontSize: 13.5,
                          ),
                        ),
                      ),
                  ],
                ),
            ],
          ),
        ),
      ),
    );
  }

  List<InlineSpan> _buildInlineSpans(
    List<_HtmlNode> nodes,
    TextStyle currentStyle,
  ) {
    final spans = <InlineSpan>[];

    for (final node in nodes) {
      if (node.isText) {
        if (node.text.isNotEmpty) {
          spans.add(TextSpan(text: node.text, style: currentStyle));
        }
        continue;
      }

      if (node.tag == 'br') {
        spans.add(const TextSpan(text: '\n'));
        continue;
      }

      var style = currentStyle;
      final fg = _parseCssColor(node.style['color']);
      final bg = _parseCssColor(node.style['background-color']);
      if (fg != null) style = style.copyWith(color: fg);
      if (bg != null) style = style.copyWith(backgroundColor: bg);

      switch (node.tag) {
        case 'strong':
        case 'b':
          style = style.copyWith(fontWeight: FontWeight.w800);
        case 'em':
        case 'i':
          style = style.copyWith(fontStyle: FontStyle.italic);
        case 'u':
          style = style.copyWith(decoration: TextDecoration.underline);
        case 's':
        case 'strike':
          style = style.copyWith(decoration: TextDecoration.lineThrough);
        case 'mark':
          style = style.copyWith(
            backgroundColor: bg ?? const Color(0xFFFFF176),
            color: fg ?? EdcColors.textPrimary,
          );
        case 'code':
          style = style.copyWith(
            fontFamily: 'monospace',
            fontSize: (style.fontSize ?? 15) * 0.9,
            backgroundColor: const Color(0xFFE2E8F0),
            color: EdcColors.deepBlue,
          );
        case 'a':
          final href = node.attributes['href'];
          final linkStyle = style.copyWith(
            color: EdcColors.primaryBlue,
            decoration: TextDecoration.underline,
            fontWeight: FontWeight.w600,
          );
          if (href != null && href.isNotEmpty) {
            spans.add(
              TextSpan(
                text: node.plainText,
                style: linkStyle,
                recognizer: TapGestureRecognizer()
                  ..onTap = () => _openLink(href),
              ),
            );
            continue;
          }
          style = linkStyle;
      }

      spans.addAll(_buildInlineSpans(node.children, style));
    }

    return spans;
  }

  bool _isInlineTag(String tag) {
    return const {
      'strong',
      'b',
      'em',
      'i',
      'u',
      's',
      'strike',
      'mark',
      'span',
      'code',
      'a',
      'br',
    }.contains(tag);
  }

  bool _hasVisibleText(List<InlineSpan> spans) {
    for (final span in spans) {
      if (span is TextSpan) {
        if ((span.text ?? '').trim().isNotEmpty) return true;
        if (span.children != null && _hasVisibleText(span.children!)) {
          return true;
        }
      }
    }
    return false;
  }

  TextAlign _parseTextAlign(String? value) {
    return switch (value?.toLowerCase()) {
      'center' => TextAlign.center,
      'right' => TextAlign.right,
      'justify' => TextAlign.justify,
      _ => TextAlign.left,
    };
  }

  Color? _parseCssColor(String? raw) {
    if (raw == null || raw.isEmpty || raw == 'transparent') return null;
    final val = raw.trim().toLowerCase();
    if (val.startsWith('#')) {
      final hex = val.substring(1);
      if (hex.length == 3) {
        final expanded = '${hex[0]}${hex[0]}${hex[1]}${hex[1]}${hex[2]}${hex[2]}';
        final parsed = int.tryParse(expanded, radix: 16);
        return parsed != null ? Color(0xFF000000 | parsed) : null;
      }
      if (hex.length == 6) {
        final parsed = int.tryParse(hex, radix: 16);
        return parsed != null ? Color(0xFF000000 | parsed) : null;
      }
    }
    final rgbMatch = RegExp(r'^rgb\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*\)$')
        .firstMatch(val);
    if (rgbMatch != null) {
      final r = int.tryParse(rgbMatch.group(1)!) ?? 0;
      final g = int.tryParse(rgbMatch.group(2)!) ?? 0;
      final b = int.tryParse(rgbMatch.group(3)!) ?? 0;
      return Color.fromARGB(255, r.clamp(0, 255), g.clamp(0, 255), b.clamp(0, 255));
    }
    return null;
  }
}

class _CodeBlockCard extends StatelessWidget {
  const _CodeBlockCard({required this.code});

  final String code;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.symmetric(vertical: 10),
      decoration: BoxDecoration(
        color: const Color(0xFF0F172A),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFF1E293B)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            decoration: const BoxDecoration(
              color: Color(0xFF1E293B),
              borderRadius: BorderRadius.vertical(top: Radius.circular(13)),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'CODE',
                  style: TextStyle(
                    color: Color(0xFF94A3B8),
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 1,
                  ),
                ),
                InkWell(
                  onTap: () async {
                    await Clipboard.setData(ClipboardData(text: code));
                    if (!context.mounted) return;
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(
                        content: Text('Code copié dans le presse-papiers.'),
                        duration: Duration(seconds: 2),
                      ),
                    );
                  },
                  borderRadius: BorderRadius.circular(6),
                  child: const Padding(
                    padding: EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.copy_rounded,
                          size: 14,
                          color: EdcColors.accentYellow,
                        ),
                        SizedBox(width: 4),
                        Text(
                          'Copier',
                          style: TextStyle(
                            color: EdcColors.accentYellow,
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.all(14),
            child: SelectableText(
              code,
              style: const TextStyle(
                color: Color(0xFFE2E8F0),
                fontFamily: 'monospace',
                fontSize: 13.5,
                height: 1.5,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _HtmlNode {
  _HtmlNode.text(this.text)
    : tag = '',
      isText = true,
      attributes = const {},
      style = const {},
      children = const [];

  _HtmlNode.element(
    this.tag, {
    required this.attributes,
    required this.style,
    List<_HtmlNode>? children,
  }) : isText = false,
       text = '',
       children = children ?? <_HtmlNode>[];

  final String tag;
  final bool isText;
  final String text;
  final Map<String, String> attributes;
  final Map<String, String> style;
  final List<_HtmlNode> children;

  String get plainText {
    if (isText) return text;
    if (tag == 'br') return '\n';
    return children.map((c) => c.plainText).join();
  }
}

/// Parseur HTML léger et tolérant pour le sous-ensemble sûr émis par l'éditeur EDC.
class _SimpleHtmlParser {
  static const _voidTags = {'br', 'hr', 'img'};

  static List<_HtmlNode> parse(String html) {
    final root = _HtmlNode.element('root', attributes: const {}, style: const {});
    final stack = <_HtmlNode>[root];
    final tokenRegex = RegExp(r'<([^>]+)>|([^<]+)');

    for (final match in tokenRegex.allMatches(html)) {
      final tagContent = match.group(1);
      final rawText = match.group(2);

      if (rawText != null) {
        final decoded = _decodeEntities(rawText);
        if (decoded.isNotEmpty) {
          stack.last.children.add(_HtmlNode.text(decoded));
        }
        continue;
      }

      if (tagContent == null) continue;
      final trimmed = tagContent.trim();
      if (trimmed.isEmpty || trimmed.startsWith('!')) continue;

      if (trimmed.startsWith('/')) {
        final closingTag = trimmed.substring(1).trim().toLowerCase();
        for (var i = stack.length - 1; i > 0; i--) {
          if (stack[i].tag == closingTag) {
            stack.removeRange(i, stack.length);
            break;
          }
        }
        continue;
      }

      final selfClosing = trimmed.endsWith('/');
      final cleanTagBody = selfClosing
          ? trimmed.substring(0, trimmed.length - 1).trim()
          : trimmed;
      final parts = RegExp(r'^([a-zA-Z0-9]+)([\s\S]*)$').firstMatch(cleanTagBody);
      if (parts == null) continue;

      final tagName = parts.group(1)!.toLowerCase();
      final attrString = parts.group(2) ?? '';
      final attrs = _parseAttributes(attrString);
      final style = _parseStyle(attrs['style']);

      final element = _HtmlNode.element(
        tagName,
        attributes: attrs,
        style: style,
      );
      stack.last.children.add(element);

      if (!selfClosing && !_voidTags.contains(tagName)) {
        stack.add(element);
      }
    }

    return root.children;
  }

  static Map<String, String> _parseAttributes(String input) {
    final attrs = <String, String>{};
    final attrRegex = RegExp(
      r'''([a-zA-Z0-9_-]+)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'>]+))''',
    );
    for (final m in attrRegex.allMatches(input)) {
      final name = m.group(1)!.toLowerCase();
      final value = m.group(2) ?? m.group(3) ?? m.group(4) ?? '';
      attrs[name] = _decodeEntities(value);
    }
    return attrs;
  }

  static Map<String, String> _parseStyle(String? raw) {
    final map = <String, String>{};
    if (raw == null || raw.isEmpty) return map;
    for (final decl in raw.split(';')) {
      final idx = decl.indexOf(':');
      if (idx <= 0) continue;
      final prop = decl.substring(0, idx).trim().toLowerCase();
      final val = decl.substring(idx + 1).trim();
      if (prop.isNotEmpty && val.isNotEmpty) {
        map[prop] = val;
      }
    }
    return map;
  }

  static String _decodeEntities(String input) {
    return input
        .replaceAll('&nbsp;', ' ')
        .replaceAll('&amp;', '&')
        .replaceAll('&lt;', '<')
        .replaceAll('&gt;', '>')
        .replaceAll('&quot;', '"')
        .replaceAll('&#39;', "'")
        .replaceAll('&#039;', "'");
  }
}

