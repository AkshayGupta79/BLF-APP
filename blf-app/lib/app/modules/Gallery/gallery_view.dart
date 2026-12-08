import 'package:cached_network_image/cached_network_image.dart';
import 'package:blf/app/modules/Gallery/full_screen_media.dart';
import 'package:blf/app/modules/Gallery/galley_controller.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../../utils/app_colors.dart';
import '../../../widgets/custom_button.dart';

class GalleryView extends StatefulWidget {
  const GalleryView({super.key});

  @override
  State<GalleryView> createState() => _GalleryViewState();
}

class _GalleryViewState extends State<GalleryView> {
  final GalleryController controller = Get.put(GalleryController());

  @override
  void initState() {
    super.initState();
    controller.loadMyGallery();
    controller.loadUsersGallery();
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        backgroundColor: Colors.grey.shade50,
        appBar: CustomAppBar(title: "Media Gallery", showBackButton: true),
        body: Column(
          children: [
            Container(
              margin: const EdgeInsets.fromLTRB(16, 16, 16, 8),
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(30),
                color: Colors.grey.shade200,
              ),
              child: TabBar(
                indicator: BoxDecoration(
                  borderRadius: BorderRadius.circular(26),
                  gradient: const LinearGradient(
                    colors: [AppColors.primaryDark, AppColors.primary],
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.primary.withValues(alpha: .25),
                      blurRadius: 6,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                labelColor: Colors.white,
                unselectedLabelColor: Colors.grey.shade700,
                indicatorSize: TabBarIndicatorSize.tab,
                dividerColor: Colors.transparent,
                labelStyle: GoogleFonts.kumbhSans(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                ),
                unselectedLabelStyle: GoogleFonts.kumbhSans(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                ),
                tabs: const [
                  Tab(text: "📸 My Media"),
                  Tab(text: "👥 Members Gallery"),
                ],
              ),
            ),
            const Expanded(
              child: TabBarView(
                children: [_MyGalleryTab(), _UsersGalleryTab()],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _MyGalleryTab extends GetView<GalleryController> {
  const _MyGalleryTab();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          /// Upload Area
          GestureDetector(
            onTap: controller.pickFile,
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 24, horizontal: 16),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(16),
                color: AppColors.primary.withValues(alpha: .06),
                border: Border.all(color: AppColors.primary.withValues(alpha: .3), width: 1.5),
              ),
              child: Column(
                children: [
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.primary.withValues(alpha: .12),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.cloud_upload_rounded, size: 36, color: AppColors.primary),
                  ),
                  const SizedBox(height: 10),
                  Text(
                    "Tap to select photos or videos",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: AppColors.primaryDark,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      _formatBadge("JPG"),
                      const SizedBox(width: 6),
                      _formatBadge("PNG"),
                      const SizedBox(width: 6),
                      _formatBadge("MP4"),
                      const SizedBox(width: 8),
                      Text(
                        "• Auto-compressed < 300KB",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 11,
                          color: Colors.grey.shade600,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),

          const SizedBox(height: 12),

          /// Selected File Preview
          Obx(() {
            final file = controller.selectedFile.value;
            if (file == null) {
              return const SizedBox();
            }

            final fileName = file.path.split("/").last;
            final fileSizeKb = (file.lengthSync() / 1024).toStringAsFixed(1);
            final isVideo = fileName.toLowerCase().endsWith(".mp4") ||
                fileName.toLowerCase().endsWith(".mov") ||
                fileName.toLowerCase().endsWith(".avi");

            return Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppColors.primary.withValues(alpha: .2)),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: .04),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: isVideo
                        ? Container(
                            height: 44,
                            width: 44,
                            color: Colors.black87,
                            child: const Icon(Icons.play_circle_fill, color: Colors.white),
                          )
                        : Image.file(
                            file,
                            height: 44,
                            width: 44,
                            fit: BoxFit.cover,
                          ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          fileName,
                          style: GoogleFonts.kumbhSans(
                            fontWeight: FontWeight.w700,
                            fontSize: 13,
                          ),
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 2),
                        Text(
                          "$fileSizeKb KB • Ready to upload",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 11,
                            color: AppColors.primary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                  GestureDetector(
                    onTap: () {
                      controller.selectedFile.value = null;
                    },
                    child: Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: Colors.red.withValues(alpha: .1),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        Icons.close_rounded,
                        size: 16,
                        color: Colors.red,
                      ),
                    ),
                  ),
                ],
              ),
            );
          }),

          /// Upload Button
          Obx(() {
            if (controller.selectedFile.value == null) return const SizedBox();

            return Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: CustomButton(
                text: "Upload Selected Media",
                onTap: controller.submitGallery,
              ),
            );
          }),

          /// Gallery Header
          Obx(
            () => Padding(
              padding: const EdgeInsets.symmetric(vertical: 6),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    "MY UPLOADS (${controller.myGallery.length})",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 0.5,
                      color: Colors.grey.shade700,
                    ),
                  ),
                  if (controller.isMyGalleryLoading.value)
                    const SizedBox(
                      height: 14,
                      width: 14,
                      child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.primary),
                    ),
                ],
              ),
            ),
          ),

          /// Gallery Grid
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => controller.loadMyGallery(),
              color: AppColors.primary,
              child: Obx(() {
                if (controller.isMyGalleryLoading.value) {
                  return const Center(child: CircularProgressIndicator());
                }

                if (controller.myGallery.isEmpty) {
                  return LayoutBuilder(
                    builder: (context, constraints) => SingleChildScrollView(
                      physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                      child: ConstrainedBox(
                        constraints: BoxConstraints(minHeight: constraints.maxHeight),
                        child: Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.photo_library_outlined, size: 48, color: Colors.grey.shade400),
                              const SizedBox(height: 10),
                              Text(
                                "No Media Uploaded Yet",
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w600,
                                  color: Colors.grey.shade600,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  );
                }

                return GridView.builder(
                  itemCount: controller.myGallery.length,
                  physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 3,
                    crossAxisSpacing: 10,
                    mainAxisSpacing: 10,
                  ),
                  itemBuilder: (_, index) {
                    final fileUrl = (controller.myGallery[index]['file'] ?? "").toString();
                  final isVideo = fileUrl.endsWith(".mp4") ||
                      fileUrl.endsWith(".mov") ||
                      fileUrl.endsWith(".avi") ||
                      fileUrl.endsWith(".mkv");

                  final item = controller.myGallery[index];
                  return GestureDetector(
                    onTap: () {
                      FullScreenMedia.showPopUp(
                        context,
                        url: fileUrl,
                        title: "My Upload",
                        rawUser: item['rawUser'] is Map<String, dynamic> ? Map<String, dynamic>.from(item['rawUser']) : null,
                        uploadDate: (item['date'] ?? "").toString(),
                      );
                    },
                    child: Container(
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: .06),
                            blurRadius: 6,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: Stack(
                          children: [
                            if (!isVideo)
                              CachedNetworkImage(
                                imageUrl: fileUrl,
                                fit: BoxFit.cover,
                                width: double.infinity,
                                height: double.infinity,
                                memCacheWidth: 350,
                                memCacheHeight: 350,
                                placeholder: (c, u) => Container(color: Colors.grey.shade200),
                                errorWidget: (c, u, e) => Container(
                                  color: Colors.grey.shade300,
                                  child: const Icon(Icons.broken_image, color: Colors.grey),
                                ),
                              ),
                            if (isVideo)
                              Container(
                                width: double.infinity,
                                height: double.infinity,
                                color: Colors.black87,
                                child: const Center(
                                  child: Icon(Icons.play_circle_fill_rounded, color: Colors.white, size: 36),
                                ),
                              ),
                            if (isVideo)
                              Positioned(
                                bottom: 6,
                                right: 6,
                                child: Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: Colors.black.withValues(alpha: .7),
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: const Text(
                                    "VIDEO",
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 9,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                    ),
                  );
                },
              );
            }),
          ),
          ),
        ],
      ),
    );
  }

  static Widget _formatBadge(String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: .12),
        borderRadius: BorderRadius.circular(4),
      ),
      child: Text(
        text,
        style: GoogleFonts.kumbhSans(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: AppColors.primaryDark,
        ),
      ),
    );
  }
}

class _UsersGalleryTab extends GetView<GalleryController> {
  const _UsersGalleryTab();

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Obx(
            () => Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    "COMMUNITY MEDIA (${controller.usersGallery.length})",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 0.5,
                      color: Colors.grey.shade700,
                    ),
                  ),
                  if (controller.isUsersGalleryLoading.value)
                    const SizedBox(
                      height: 14,
                      width: 14,
                      child: CircularProgressIndicator(strokeWidth: 2, color: AppColors.primary),
                    ),
                ],
              ),
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => controller.loadUsersGallery(),
              color: AppColors.primary,
              child: Obx(() {
                if (controller.isUsersGalleryLoading.value) {
                  return const Center(child: CircularProgressIndicator());
                }

                if (controller.usersGallery.isEmpty) {
                  return LayoutBuilder(
                    builder: (context, constraints) => SingleChildScrollView(
                      physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                      child: ConstrainedBox(
                        constraints: BoxConstraints(minHeight: constraints.maxHeight),
                        child: Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.collections_outlined, size: 48, color: Colors.grey.shade400),
                              const SizedBox(height: 10),
                              Text(
                                "No Members Media Found",
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w600,
                                  color: Colors.grey.shade600,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  );
                }

                return GridView.builder(
                  itemCount: controller.usersGallery.length,
                  physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                  gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: 3,
                    crossAxisSpacing: 10,
                    mainAxisSpacing: 10,
                  ),
                  itemBuilder: (_, index) {
                    final item = controller.usersGallery[index];
                  final fileUrl = (item['file'] ?? "").toString();
                  final userName = (item['user_name'] ?? item['name'] ?? "").toString();

                  final isVideo = fileUrl.endsWith(".mp4") ||
                      fileUrl.endsWith(".mov") ||
                      fileUrl.endsWith(".avi") ||
                      fileUrl.endsWith(".mkv");

                  return GestureDetector(
                    onTap: () {
                      FullScreenMedia.showPopUp(
                        context,
                        url: fileUrl,
                        title: userName.isNotEmpty ? userName : "Members Media",
                        rawUser: item['rawUser'] is Map<String, dynamic> ? Map<String, dynamic>.from(item['rawUser']) : null,
                        uploadDate: (item['date'] ?? "").toString(),
                      );
                    },
                    child: Container(
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: .06),
                            blurRadius: 6,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: Stack(
                          children: [
                            if (!isVideo)
                              CachedNetworkImage(
                                imageUrl: fileUrl,
                                fit: BoxFit.cover,
                                width: double.infinity,
                                height: double.infinity,
                                memCacheWidth: 350,
                                memCacheHeight: 350,
                                placeholder: (c, u) => Container(color: Colors.grey.shade200),
                                errorWidget: (c, u, e) => Container(
                                  color: Colors.grey.shade300,
                                  child: const Icon(Icons.broken_image, color: Colors.grey),
                                ),
                              ),
                            if (isVideo)
                              Container(
                                width: double.infinity,
                                height: double.infinity,
                                color: Colors.black87,
                                child: const Center(
                                  child: Icon(Icons.play_circle_fill_rounded, color: Colors.white, size: 36),
                                ),
                              ),
                            if (userName.isNotEmpty)
                              Positioned(
                                top: 4,
                                left: 4,
                                right: 4,
                                child: Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: Colors.black.withValues(alpha: .6),
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: Text(
                                    userName,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 9,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                              ),
                            if (isVideo)
                              Positioned(
                                bottom: 6,
                                right: 6,
                                child: Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: Colors.black.withValues(alpha: .7),
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: const Text(
                                    "VIDEO",
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 9,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                    ),
                  );
                },
              );
            }),
          ),
          ),
        ],
      ),
    );
  }
}
