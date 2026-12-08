import 'package:blf/app/modules/Community/Testimonials/TestimonialDetailsPage.dart';
import 'package:blf/app/modules/Testimonials_Quick/testi_controller.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../../../utils/app_colors.dart';

class TestimonialScreen extends StatefulWidget {
  final int initialTabIndex;
  const TestimonialScreen({super.key, this.initialTabIndex = 0});

  @override
  State<TestimonialScreen> createState() => _TestimonialScreenState();
}

class _TestimonialScreenState extends State<TestimonialScreen> {
  final controller = Get.put(TestimonialQuickController());

  @override
  void initState() {
    super.initState();
    controller.selectedTab.value = widget.initialTabIndex;
    controller.refreshTestimonials(); // refresh when screen opens
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,

      appBar: CustomAppBar(
        title: "Product Appreciations",
        showBackButton: true,
      ),

      body: Column(
        children: [
          // TABS
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            child: Obx(
              () => Container(
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: Colors.grey.shade100,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  children: [
                    Expanded(child: _tabButton("Given", 0)),
                    const SizedBox(width: 4),
                    Expanded(child: _tabButton("Recieved", 1)),
                  ],
                ),
              ),
            ),
          ),

          const SizedBox(height: 10),

          // LIST VIEW
          Expanded(
            child: Obx(() {
              final activeIndex = controller.selectedTab.value;
              final list = activeIndex == 0
                  ? controller.given
                  : controller.received;

              if (list.isEmpty) {
                return Center(
                  child: Text(
                    "No Appreciations found",
                    style: GoogleFonts.kumbhSans(
                      color: Colors.grey,
                      fontSize: 14,
                    ),
                  ),
                );
              }

              final displayCount = list.length < controller.visibleCount.value
                  ? list.length
                  : controller.visibleCount.value;

              return NotificationListener<ScrollNotification>(
                onNotification: (ScrollNotification scrollInfo) {
                  if (scrollInfo.metrics.pixels >= scrollInfo.metrics.maxScrollExtent - 200) {
                    if (controller.visibleCount.value < list.length) {
                      controller.loadMore();
                    }
                  }
                  return false;
                },
                child: ListView.builder(
                  padding: const EdgeInsets.all(16),
                  itemCount: displayCount,
                  itemBuilder: (context, index) {
                  final item = list[index];

                  // Resolve standard display name correctly for given vs received
                  String displayName = "";
                  if (activeIndex == 0) {
                    // Given -> Show Recipient Name (member_id) or fallback
                    final recipientId = (item["member_id"] ?? "").toString();
                    final resolvedFromController = controller.userNames[recipientId];
                    displayName = (resolvedFromController != null && resolvedFromController.isNotEmpty)
                        ? resolvedFromController
                        : (item["to_name"] ?? item["given_to_name"] ?? item["given_to"] ?? item["given_user_name"] ?? item["name"] ?? item["user_name"] ?? "").toString().trim();
                  } else {
                    // Received -> Show Giver Name (user_id) or fallback
                    final giverId = (item["user_id"] ?? "").toString();
                    final resolvedFromController = controller.userNames[giverId];
                    displayName = (resolvedFromController != null && resolvedFromController.isNotEmpty)
                        ? resolvedFromController
                        : (item["from_name"] ?? item["given_by_name"] ?? item["given_by"] ?? item["user_name"] ?? item["name"] ?? "").toString().trim();
                  }

                  if (displayName.isEmpty || displayName.toLowerCase() == "null" || displayName.toLowerCase() == "unknown" || displayName.toLowerCase() == "blf member" || displayName.toLowerCase() == "member") {
                    displayName = (item["name"] ?? "BLF Member").toString().trim();
                  }

                  // Generate initials for avatar
                  String initials = "";
                  if (displayName.isNotEmpty) {
                    final parts = displayName.split(' ');
                    if (parts.length > 1) {
                      initials = (parts[0][0] + parts[1][0]).toUpperCase();
                    } else if (parts[0].isNotEmpty) {
                      initials = parts[0][0].toUpperCase();
                    }
                  }
                  if (initials.isEmpty) initials = "?";

                  return GestureDetector(
                    onTap: () => _showAppreciationDetailPopup(context, item, displayName),
                    child: Container(
                      margin: const EdgeInsets.only(bottom: 12),
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: Colors.grey.shade100, width: 1.2),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.03),
                            blurRadius: 8,
                            offset: const Offset(0, 3),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          // Styled Avatar Initials
                          Container(
                            width: 48,
                            height: 48,
                            decoration: BoxDecoration(
                              color: AppColors.primary.withValues(alpha: 0.1),
                              shape: BoxShape.circle,
                              boxShadow: [
                                BoxShadow(
                                  color: AppColors.primary.withValues(alpha: 0.1),
                                  blurRadius: 4,
                                  offset: const Offset(0, 2),
                                ),
                              ],
                            ),
                            child: Center(
                              child: Text(
                                initials,
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 16,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.primary,
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: 14),

                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Expanded(
                                      child: Text(
                                        displayName,
                                        style: GoogleFonts.kumbhSans(
                                          fontWeight: FontWeight.w700,
                                          fontSize: 15,
                                          color: Colors.black87,
                                        ),
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                    Flexible(
                                      child: FittedBox(
                                        fit: BoxFit.scaleDown,
                                        alignment: Alignment.centerRight,
                                        child: Text(
                                          item["date"] ?? "",
                                          style: GoogleFonts.kumbhSans(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w500,
                                            color: Colors.grey.shade500,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 6),
                                Text(
                                  item["message"] ?? "",
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 13,
                                    color: Colors.grey.shade600,
                                    height: 1.3,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 8),

                          // Arrow icon indicator
                          Icon(
                            Icons.arrow_forward_ios_rounded,
                            size: 14,
                            color: Colors.grey.shade400,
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
        ],
      ),
    );
  }

  Widget _tabButton(String label, int index) {
    bool active = controller.selectedTab.value == index;

    return GestureDetector(
      onTap: () => controller.changeTab(index),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: active ? AppColors.white : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
          boxShadow: active
              ? [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.08),
                    blurRadius: 4,
                    offset: const Offset(0, 2),
                  ),
                ]
              : null,
        ),
        child: Center(
          child: Text(
            label,
            style: GoogleFonts.kumbhSans(
              fontWeight: active ? FontWeight.w700 : FontWeight.w500,
              fontSize: 13,
              color: active ? AppColors.primary : Colors.grey.shade600,
            ),
          ),
        ),
      ),
    );
  }

  void _showAppreciationDetailPopup(BuildContext context, Map<String, dynamic> item, String displayName) {
    final typeStr = controller.selectedTab.value == 0 ? "given" : "received";
    final Map<String, dynamic> enrichedItem = Map<String, dynamic>.from(item);
    if (displayName.isNotEmpty && displayName != "BLF Member") {
      enrichedItem["name"] = displayName;
    }
    TestimonialDetailsPage.show(
      context,
      data: enrichedItem,
      type: typeStr,
      isProductAppreciation: true,
    );
  }
}
