import 'dart:ui';
import 'package:blf/utils/app_loader.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:video_player/video_player.dart';
import 'package:blf/utils/api_config.dart';
import '../Community/Connections/connection_profile_view.dart';
import '../search/search_model.dart';
import '../../../utils/app_colors.dart';

class FullScreenMedia extends StatefulWidget {
  final String url;
  final String title;
  final Map<String, dynamic>? rawUser;
  final String uploadDate;

  const FullScreenMedia({
    super.key,
    required this.url,
    this.title = "Media",
    this.rawUser,
    this.uploadDate = "",
  });

  static Future<void> showPopUp(
    BuildContext context, {
    required String url,
    String title = "Media",
    Map<String, dynamic>? rawUser,
    String uploadDate = "",
  }) async {
    await AppLoader.navigateWithLoader(
      context: Get.context!,
      message: "Loading gallery media, please wait...",
      delayDuration: const Duration(milliseconds: 600),
      page: FullScreenMedia(
        url: url,
        title: title,
        rawUser: rawUser,
        uploadDate: uploadDate,
      ),
    );
  }

  @override
  State<FullScreenMedia> createState() => _FullScreenMediaState();
}

class _FullScreenMediaState extends State<FullScreenMedia> {
  VideoPlayerController? _videoController;
  bool isVideo = false;

  @override
  void initState() {
    super.initState();
    final lowerUrl = widget.url.toLowerCase();
    if (lowerUrl.endsWith(".mp4") || lowerUrl.endsWith(".mov") || lowerUrl.endsWith(".avi") || lowerUrl.endsWith(".mkv")) {
      isVideo = true;
      _videoController = VideoPlayerController.networkUrl(Uri.parse(widget.url))
        ..initialize().then((_) {
          if (mounted) {
            setState(() {});
            _videoController!.play();
          }
        });
    }
  }

  @override
  Widget build(BuildContext context) {
    final userMap = widget.rawUser;
    final userName = (userMap != null && userMap["name"] != null)
        ? userMap["name"].toString()
        : widget.title;
    final userImg = (userMap != null && userMap["profile_image"] != null)
        ? userMap["profile_image"].toString()
        : "";
    final category = (userMap != null && userMap["business_category"] != null)
        ? userMap["business_category"].toString()
        : "";

    final firstLetter = userName.isNotEmpty ? userName[0].toUpperCase() : "?";

    return Scaffold(
      backgroundColor: Colors.black,
      body: Stack(
        children: [
          // 1. Full Screen Interactive Media Content
          Center(
            child: isVideo
                ? (_videoController != null && _videoController!.value.isInitialized
                    ? Stack(
                        alignment: Alignment.center,
                        children: [
                          AspectRatio(
                            aspectRatio: _videoController!.value.aspectRatio,
                            child: VideoPlayer(_videoController!),
                          ),
                          GestureDetector(
                            onTap: () {
                              setState(() {
                                if (_videoController!.value.isPlaying) {
                                  _videoController!.pause();
                                } else {
                                  _videoController!.play();
                                }
                              });
                            },
                            child: Container(
                              color: Colors.transparent,
                              height: double.infinity,
                              width: double.infinity,
                              child: Center(
                                child: AnimatedOpacity(
                                  opacity: _videoController!.value.isPlaying ? 0.0 : 0.9,
                                  duration: const Duration(milliseconds: 200),
                                  child: Container(
                                    padding: const EdgeInsets.all(16),
                                    decoration: const BoxDecoration(
                                      color: Colors.black54,
                                      shape: BoxShape.circle,
                                    ),
                                    child: Icon(
                                      _videoController!.value.isPlaying ? Icons.pause_rounded : Icons.play_arrow_rounded,
                                      color: Colors.white,
                                      size: 48,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
                      )
                    : const CircularProgressIndicator(color: AppColors.primary))
                : InteractiveViewer(
                    minScale: 0.5,
                    maxScale: 4.0,
                    child: CachedNetworkImage(
                      imageUrl: widget.url,
                      fit: BoxFit.contain,
                      placeholder: (c, u) => const Center(
                        child: CircularProgressIndicator(color: AppColors.primary),
                      ),
                      errorWidget: (c, u, e) => const Icon(
                        Icons.broken_image_rounded,
                        color: Colors.white54,
                        size: 60,
                      ),
                    ),
                  ),
          ),

          // 2. Translucent Glass Top Bar
          Positioned(
            top: 0,
            left: 0,
            right: 0,
            child: Container(
              padding: EdgeInsets.only(
                top: MediaQuery.of(context).padding.top + 8,
                bottom: 16,
                left: 16,
                right: 16,
              ),
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [
                    Colors.black87,
                    Colors.black45,
                    Colors.transparent,
                  ],
                ),
              ),
              child: Row(
                children: [
                  GestureDetector(
                    onTap: () => Navigator.pop(context),
                    child: Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.15),
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white24, width: 1),
                      ),
                      child: const Icon(
                        Icons.arrow_back_rounded,
                        color: Colors.white,
                        size: 20,
                      ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Text(
                      userName,
                      style: GoogleFonts.kumbhSans(
                        color: Colors.white,
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
            ),
          ),

          // 3. Ultra-Premium Glassmorphic Floating Uploader Card
          if (userName.isNotEmpty && userName != "Media" && userName != "My Upload")
            Positioned(
              left: 16,
              right: 16,
              bottom: MediaQuery.of(context).padding.bottom + 16,
              child: GestureDetector(
                onTap: () {
                  if (userMap != null) {
                    SearchUser searchUser = SearchUser.fromJson(userMap);
                    AppLoader.navigateWithLoader(
                      context: Get.context!,
                      message: "Loading member profile, please wait...",
                      page: ConnectionProfileView(user: searchUser),
                    );
                  }
                },
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(20),
                  child: BackdropFilter(
                    filter: ImageFilter.blur(sigmaX: 12, sigmaY: 12),
                    child: Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.black.withValues(alpha: 0.65),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(color: Colors.white.withValues(alpha: 0.18), width: 1),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.4),
                            blurRadius: 16,
                            offset: const Offset(0, 6),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          // Styled Soft Mint First Letter Avatar Fallback
                          ClipOval(
                            child: Builder(
                              builder: (_) {
                                final resolvedImg = ApiConfig.resolveImageUrl(userImg);
                                if (resolvedImg.isEmpty) {
                                  return _buildFallbackAvatar(firstLetter);
                                }
                                return CachedNetworkImage(
                                  imageUrl: resolvedImg,
                                  height: 46,
                                  width: 46,
                                  memCacheWidth: 140,
                                  memCacheHeight: 140,
                                  fit: BoxFit.cover,
                                  errorWidget: (c, u, e) => _buildFallbackAvatar(firstLetter),
                                );
                              },
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(
                                  userName,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: GoogleFonts.kumbhSans(
                                    color: Colors.white,
                                    fontWeight: FontWeight.w700,
                                    fontSize: 14,
                                  ),
                                ),
                                if (category.isNotEmpty) ...[
                                  const SizedBox(height: 2),
                                  Text(
                                    category,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: GoogleFonts.kumbhSans(
                                      color: Colors.white70,
                                      fontWeight: FontWeight.w500,
                                      fontSize: 12,
                                    ),
                                  ),
                                ],
                                if (widget.uploadDate.isNotEmpty) ...[
                                  const SizedBox(height: 2),
                                  Text(
                                    "Uploaded: ${widget.uploadDate}",
                                    style: GoogleFonts.kumbhSans(
                                      color: Colors.white38,
                                      fontSize: 10,
                                      fontWeight: FontWeight.w500,
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                          if (userMap != null) ...[
                            const SizedBox(width: 8),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                              decoration: BoxDecoration(
                                color: AppColors.primary,
                                borderRadius: BorderRadius.circular(20),
                                boxShadow: [
                                  BoxShadow(
                                    color: AppColors.primary.withValues(alpha: 0.4),
                                    blurRadius: 8,
                                    offset: const Offset(0, 2),
                                  ),
                                ],
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    "Profile",
                                    style: GoogleFonts.kumbhSans(
                                      color: Colors.white,
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  const SizedBox(width: 2),
                                  const Icon(Icons.chevron_right_rounded, color: Colors.white, size: 16),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildFallbackAvatar(String letter) {
    return Container(
      height: 46,
      width: 46,
      decoration: const BoxDecoration(
        color: Color(0xFFDCE7E1),
        shape: BoxShape.circle,
      ),
      child: Center(
        child: Text(
          letter,
          style: GoogleFonts.kumbhSans(
            fontSize: 17,
            fontWeight: FontWeight.w800,
            color: const Color(0xFF0F382C),
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    _videoController?.dispose();
    super.dispose();
  }
}