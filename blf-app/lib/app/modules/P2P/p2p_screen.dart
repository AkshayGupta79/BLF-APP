import 'package:cached_network_image/cached_network_image.dart';
import 'package:blf/app/modules/P2P/p2p_detail_screen.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'p2p_controller.dart';
import 'package:blf/utils/api_config.dart';

class P2PScreen extends StatefulWidget {
  final int initialTabIndex;
  const P2PScreen({super.key, this.initialTabIndex = 0});

  @override
  State<P2PScreen> createState() => _P2PScreenState();
}

class _P2PScreenState extends State<P2PScreen> {
  final P2PController controller = Get.put(P2PController());

  @override
  void initState() {
    super.initState();
    controller.changeTab(widget.initialTabIndex);
    controller.loadMeetings(); // refresh data when screen opens
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey.shade100,
      appBar: const CustomAppBar(title: "P2P Meetings", showBackButton: true),
      body: Column(
        children: [
          // ---------------------------
          // TAB SELECTOR: LOGGED WITH ME / LOGGED BY ME
          // ---------------------------
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Obx(
              () => Container(
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.grey.shade200),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: _tabButton(
                        label: "Logged with Me (${controller.receivedMeetings.length})",
                        index: 0,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: _tabButton(
                        label: "Logged by Me (${controller.givenMeetings.length})",
                        index: 1,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),

          // ---------------------------
          // MEETINGS LIST
          // ---------------------------
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => controller.loadMeetings(),
              color: AppColors.primary,
              child: Obx(() {
                if (controller.isLoading.value) {
                  return const Center(child: CircularProgressIndicator(color: AppColors.primary));
                }

                final currentList = controller.currentMeetings;
                final isReceived = controller.selectedTab.value == 0;

                if (currentList.isEmpty) {
                  final emptyMsg = isReceived
                      ? "No Meetings Logged with You"
                      : "No Meetings Logged by You";
                  final emptySub = isReceived
                      ? "Meetings logged with you by fellow members will appear here"
                      : "1-to-1 meetings you logged with other members will appear here";
                  return _emptyScrollable(emptyMsg, subMessage: emptySub);
                }

                final displayCount = currentList.length < controller.visibleCount.value
                    ? currentList.length
                    : controller.visibleCount.value;

                return NotificationListener<ScrollNotification>(
                  onNotification: (ScrollNotification scrollInfo) {
                    if (scrollInfo.metrics.pixels >= scrollInfo.metrics.maxScrollExtent - 200) {
                      if (controller.visibleCount.value < currentList.length) {
                        controller.loadMore();
                      }
                    }
                    return false;
                  },
                  child: ListView.builder(
                    padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
                    physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                    itemCount: displayCount,
                    itemBuilder: (context, index) {
                      final item = currentList[index];

                      final rawFile = (item["file"] ?? item["image"] ?? "").toString();
                      final cleaned = rawFile.replaceFirst(RegExp(r'^\.\./img/'), '');
                      final imageUrl = cleaned.isNotEmpty
                          ? "${ApiConfig.baseUrl}img/$cleaned"
                          : "";

                      final memberName = (item["with_user_name"] ?? item["display_name"] ?? "BLF Member").toString();
                      final location = (item["location"] ?? "-").toString();
                      final meetingDate = (item["meeting_date"] ?? "").toString();

                      return GestureDetector(
                        onTap: () async {
                          await P2PDetailScreen.show(context, item);
                          controller.loadMeetings();
                        },
                        child: Container(
                          margin: const EdgeInsets.only(bottom: 12),
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(color: Colors.grey.shade200),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.04),
                                blurRadius: 8,
                                offset: const Offset(0, 3),
                              ),
                            ],
                          ),
                          child: Row(
                            children: [
                              /// Meeting Thumbnail Image Card
                              ClipRRect(
                                borderRadius: BorderRadius.circular(12),
                                child: Container(
                                  width: 58,
                                  height: 58,
                                  color: AppColors.primary.withValues(alpha: 0.08),
                                  child: imageUrl.isNotEmpty
                                      ? CachedNetworkImage(
                                          imageUrl: imageUrl,
                                          fit: BoxFit.cover,
                                          memCacheWidth: 150,
                                          memCacheHeight: 150,
                                          placeholder: (c, u) => Container(color: Colors.grey.shade200),
                                          errorWidget: (c, u, e) => const Icon(
                                            Icons.handshake_rounded,
                                            color: AppColors.primary,
                                            size: 28,
                                          ),
                                        )
                                      : const Icon(
                                          Icons.handshake_rounded,
                                          color: AppColors.primary,
                                          size: 28,
                                        ),
                                ),
                              ),

                              const SizedBox(width: 14),

                              /// Meeting Info Details
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      memberName,
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 15,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.textPrimary,
                                      ),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    const SizedBox(height: 3),
                                    Text(
                                      isReceived ? "Logged with you" : "Logged by you",
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 11.5,
                                        fontWeight: FontWeight.w600,
                                        color: isReceived ? const Color(0xFF1565C0) : const Color(0xFF2E7D32),
                                      ),
                                    ),
                                    const SizedBox(height: 3),
                                    Row(
                                      children: [
                                        Icon(Icons.location_on_rounded, size: 13, color: Colors.grey.shade500),
                                        const SizedBox(width: 4),
                                        Expanded(
                                          child: Text(
                                            location,
                                            style: GoogleFonts.kumbhSans(
                                              fontSize: 12,
                                              color: Colors.grey.shade600,
                                              fontWeight: FontWeight.w500,
                                            ),
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),

                              const SizedBox(width: 8),

                              /// Meeting Date & Arrow
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: AppColors.primary.withValues(alpha: 0.08),
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      meetingDate,
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.primaryDark,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 6),
                                  const Icon(
                                    Icons.chevron_right_rounded,
                                    color: Colors.grey,
                                    size: 20,
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                );
              }),
            ),
          ),
        ],
      ),
    );
  }

  Widget _tabButton({required String label, required int index}) {
    final bool active = controller.selectedTab.value == index;

    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: () => controller.changeTab(index),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: active ? AppColors.primary : Colors.transparent,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Center(
          child: Text(
            label,
            style: GoogleFonts.kumbhSans(
              fontWeight: active ? FontWeight.w700 : FontWeight.w500,
              fontSize: 13,
              color: active ? Colors.white : Colors.grey.shade700,
            ),
          ),
        ),
      ),
    );
  }

  Widget _emptyScrollable(String message, {String? subMessage}) {
    return LayoutBuilder(
      builder: (context, constraints) => SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: constraints.maxHeight),
          child: Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.handshake_outlined, size: 48, color: Colors.grey.shade400),
                const SizedBox(height: 10),
                Text(
                  message,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                    color: Colors.grey.shade700,
                  ),
                ),
                if (subMessage != null) ...[
                  const SizedBox(height: 6),
                  Text(
                    subMessage,
                    textAlign: TextAlign.center,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 12,
                      color: Colors.grey.shade500,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}
