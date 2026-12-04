import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

/// Cache disque + mémoire léger (sans dépendance externe) pour les images EDC.
///
/// - Sur Android, `Directory.systemTemp` pointe vers le dossier cache officiel
///   de l'application (`/data/user/0/<pkg>/cache`), qui persiste entre les
///   actualisations et les redémarrages de l'application.
/// - Lecture synchrone sur disque au premier rendu : aucun flash gris ni
///   re-téléchargement lors d'un scroll ou d'un pull-to-refresh.
class EdcImageCache {
  EdcImageCache._();

  static final Map<String, File> _memoryFiles = <String, File>{};
  static final Map<String, Future<File?>> _inFlight = <String, Future<File?>>{};
  static Directory? _cacheDir;

  static Directory _ensureDirSync() {
    if (_cacheDir != null) {
      return _cacheDir!;
    }
    final dir = Directory(
      '${Directory.systemTemp.path}${Platform.pathSeparator}edc_img_cache',
    );
    if (!dir.existsSync()) {
      dir.createSync(recursive: true);
    }
    _cacheDir = dir;
    return dir;
  }

  static String _cacheKey(String url) {
    // Hachage FNV-1a 64-bit déterministe (rapide et sans collision pratique)
    var hash = 0xcbf29ce484222325;
    const prime = 0x100000001b3;
    for (final unit in url.codeUnits) {
      hash ^= unit;
      hash = (hash * prime) & 0x7fffffffffffffff;
    }
    final uri = Uri.tryParse(url);
    var ext = 'img';
    if (uri != null && uri.pathSegments.isNotEmpty) {
      final last = uri.pathSegments.last;
      final dot = last.lastIndexOf('.');
      if (dot > 0 && dot < last.length - 1) {
        final candidate = last.substring(dot + 1).toLowerCase();
        if (RegExp(r'^[a-z0-9]{2,5}$').hasMatch(candidate)) {
          ext = candidate;
        }
      }
    }
    return '${hash.toRadixString(16)}_${url.length}.$ext';
  }

  /// Retourne immédiatement le fichier en cache s'il est déjà présent sur disque.
  static File? getCachedSync(String url) {
    final mem = _memoryFiles[url];
    if (mem != null && mem.existsSync()) {
      return mem;
    }
    try {
      final dir = _ensureDirSync();
      final file = File('${dir.path}${Platform.pathSeparator}${_cacheKey(url)}');
      if (file.existsSync() && file.lengthSync() > 0) {
        _memoryFiles[url] = file;
        return file;
      }
    } catch (_) {
      // Ignorer les erreurs disque éventuelles
    }
    return null;
  }

  /// Télécharge l'image une seule fois (dédupliqué) et la sauvegarde sur disque.
  static Future<File?> fetch(String url) {
    final cached = getCachedSync(url);
    if (cached != null) {
      return Future<File?>.value(cached);
    }
    return _inFlight.putIfAbsent(url, () async {
      try {
        final uri = Uri.tryParse(url);
        if (uri == null || !uri.hasScheme) {
          return null;
        }
        final response = await http
            .get(uri)
            .timeout(const Duration(seconds: 20));
        if (response.statusCode != 200 || response.bodyBytes.isEmpty) {
          return null;
        }
        final dir = _ensureDirSync();
        final target = File(
          '${dir.path}${Platform.pathSeparator}${_cacheKey(url)}',
        );
        final tmp = File('${target.path}.tmp');
        await tmp.writeAsBytes(response.bodyBytes, flush: true);
        if (target.existsSync()) {
          await target.delete();
        }
        final saved = await tmp.rename(target.path);
        _memoryFiles[url] = saved;
        return saved;
      } catch (_) {
        return null;
      } finally {
        _inFlight.remove(url);
      }
    });
  }

  /// Précharge silencieusement une URL sur disque sans bloquer l'UI.
  static void prewarm(String url) {
    if (url.isEmpty || getCachedSync(url) != null) {
      return;
    }
    unawaited(fetch(url));
  }
}

/// Widget d'image réseau avec cache disque persistant + `cacheWidth` adapté.
class EdcCachedImage extends StatefulWidget {
  const EdcCachedImage({
    super.key,
    required this.url,
    this.fit = BoxFit.cover,
    this.alignment = Alignment.center,
    this.cacheWidth,
    this.placeholder,
    this.errorBuilder,
  });

  final String url;
  final BoxFit fit;
  final AlignmentGeometry alignment;
  final int? cacheWidth;
  final Widget? placeholder;
  final Widget Function(BuildContext context)? errorBuilder;

  @override
  State<EdcCachedImage> createState() => _EdcCachedImageState();
}

class _EdcCachedImageState extends State<EdcCachedImage> {
  File? _file;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    _resolve();
  }

  @override
  void didUpdateWidget(covariant EdcCachedImage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.url != widget.url) {
      _failed = false;
      _resolve();
    }
  }

  void _resolve() {
    final cached = EdcImageCache.getCachedSync(widget.url);
    if (cached != null) {
      _file = cached;
      return;
    }
    _file = null;
    final requestedUrl = widget.url;
    EdcImageCache.fetch(requestedUrl).then((file) {
      if (!mounted || widget.url != requestedUrl) {
        return;
      }
      setState(() {
        _file = file;
        _failed = file == null;
      });
    });
  }

  @override
  Widget build(BuildContext context) {
    if (_file != null) {
      return Image.file(
        _file!,
        fit: widget.fit,
        alignment: widget.alignment,
        cacheWidth: widget.cacheWidth,
        gaplessPlayback: true,
        errorBuilder: (ctx, _, _) {
          return widget.errorBuilder?.call(ctx) ?? const SizedBox.shrink();
        },
      );
    }

    if (_failed) {
      return widget.errorBuilder?.call(context) ?? const SizedBox.shrink();
    }

    return widget.placeholder ?? const SizedBox.shrink();
  }
}

