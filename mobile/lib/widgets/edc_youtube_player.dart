import 'package:flutter/material.dart';
import 'package:youtube_player_iframe/youtube_player_iframe.dart';

class EdcYoutubePlayer extends StatefulWidget {
  const EdcYoutubePlayer({
    super.key,
    required this.videoId,
    this.autoPlay = true,
  });

  final String videoId;
  final bool autoPlay;

  @override
  State<EdcYoutubePlayer> createState() => _EdcYoutubePlayerState();
}

class _EdcYoutubePlayerState extends State<EdcYoutubePlayer> {
  late final YoutubePlayerController _controller;

  @override
  void initState() {
    super.initState();
    _controller = YoutubePlayerController.fromVideoId(
      videoId: widget.videoId,
      autoPlay: widget.autoPlay,
      params: const YoutubePlayerParams(
        showControls: true,
        showFullscreenButton: true,
        strictRelatedVideos: true,
        privacyEnhancedMode: true,
        interfaceLanguage: 'fr',
      ),
    );
  }

  @override
  void didUpdateWidget(covariant EdcYoutubePlayer oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.videoId != widget.videoId) {
      _controller.loadVideoById(videoId: widget.videoId);
    }
  }

  @override
  void dispose() {
    _controller.close();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(12),
      child: YoutubePlayer(
        controller: _controller,
        aspectRatio: 16 / 9,
        enableFullScreenOnVerticalDrag: true,
        autoFullScreen: true,
      ),
    );
  }
}

