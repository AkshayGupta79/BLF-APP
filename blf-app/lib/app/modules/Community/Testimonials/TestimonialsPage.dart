import 'package:blf/app/modules/Community/Testimonials/TestimonialDetailsPage.dart';
import 'package:blf/app/modules/Community/Testimonials/TestimonialRequestPage.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../utils/app_colors.dart';
import '../../../../widgets/custom_appbar.dart';
import 'testimonials_controller.dart';

class TestimonialsPage extends StatefulWidget {
  final int initialTabIndex;
  const TestimonialsPage({super.key, this.initialTabIndex = 0});

  @override
  State<TestimonialsPage> createState() => _TestimonialsPageState();
}

class _TestimonialsPageState extends State<TestimonialsPage> {
  final controller = Get.put(TestimonialsController());

  @override
  void initState() {
    super.initState();
    controller.selectedTab.value = widget.initialTabIndex;
    // Silently sync live data in background while cached data renders at 0ms
    WidgetsBinding.instance.addPostFrameCallback((_) {
      controller.loadAllData();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,

      appBar: CustomAppBar(title: "BAC", showBackButton: true),

      body: Column(
        children: [
          // ---------------------------
          //   TAB BAR
          // ---------------------------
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
                    Expanded(
                      child: _tabButton(
                        label: "Given (${controller.given.length})",
                        index: 0,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: _tabButton(
                        label: "Received (${controller.received.length})",
                        index: 1,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),

          // ---------------------------
          //   BAC SOURCE FILTER CHIPS
          // ---------------------------
          Obx(() => _buildSourceFilterChips(controller)),

          Expanded(
            child: RefreshIndicator(
              onRefresh: () => controller.loadAllData(),
              color: AppColors.primary,
              child: Obx(() {
                if (controller.selectedTab.value == 0) {
                  return _givenList();
                } else if (controller.selectedTab.value == 1) {
                  return _receivedList();
                } else {
                  return _requestList();
                }
              }),
            ),
          ),
        ],
      ),
    );
  }

  // ----------------------------------
  // TAB BUTTON WIDGET
  // ----------------------------------
  Widget _tabButton({required String label, required int index}) {
    bool isActive = controller.selectedTab.value == index;

    return GestureDetector(
      onTap: () => controller.changeTab(index),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: isActive ? AppColors.white : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
          boxShadow: isActive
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
              fontSize: 13,
              fontWeight: isActive ? FontWeight.w700 : FontWeight.w500,
              color: isActive ? AppColors.primary : Colors.grey.shade600,
            ),
          ),
        ),
      ),
    );
  }

  // ----------------------------------
  // BAC SOURCE FILTER CHIPS
  // ----------------------------------
  Widget _buildSourceFilterChips(TestimonialsController controller) {
    final total = controller.totalTabCount;
    final fromRef = controller.referralOriginCount;
    final direct = controller.directCount;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Column(
        children: [
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            physics: const BouncingScrollPhysics(),
            child: Row(
              children: [
                _filterChip(
                  label: "All ($total)",
                  filterKey: "ALL",
                  controller: controller,
                ),
                const SizedBox(width: 8),
                _filterChip(
                  label: "🔗 From Referral ($fromRef)",
                  filterKey: "REFERRAL",
                  controller: controller,
                  activeColor: const Color(0xFF1B5E20),
                ),
                const SizedBox(width: 8),
                _filterChip(
                  label: "💼 Direct ($direct)",
                  filterKey: "DIRECT",
                  controller: controller,
                  activeColor: Colors.blueGrey.shade800,
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
        ],
      ),
    );
  }

  Widget _filterChip({
    required String label,
    required String filterKey,
    required TestimonialsController controller,
    Color? activeColor,
  }) {
    final bool isSelected = controller.selectedSourceFilter.value == filterKey;
    final color = activeColor ?? AppColors.primary;

    return GestureDetector(
      onTap: () => controller.changeSourceFilter(filterKey),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
        decoration: BoxDecoration(
          color: isSelected ? color : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: isSelected ? color : Colors.grey.shade300,
            width: 1.2,
          ),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: color.withValues(alpha: 0.2),
                    blurRadius: 4,
                    offset: const Offset(0, 2),
                  ),
                ]
              : null,
        ),
        child: Text(
          label,
          style: GoogleFonts.kumbhSans(
            fontSize: 12,
            fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
            color: isSelected ? Colors.white : Colors.grey.shade700,
          ),
        ),
      ),
    );
  }

  // ----------------------------------
  // EMPTY LIST SCROLLABLE (Pull-to-refresh supported)
  // ----------------------------------
  Widget _emptyScrollable(String message) {
    return LayoutBuilder(
      builder: (context, constraints) => SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: constraints.maxHeight),
          child: Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.workspace_premium_outlined, size: 48, color: Colors.grey.shade400),
                const SizedBox(height: 12),
                Text(message, style: GoogleFonts.kumbhSans(color: Colors.grey.shade500, fontSize: 15)),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ----------------------------------
  // RECEIVED TESTIMONIALS (Revenue / Business Received)
  // ----------------------------------
  Widget _receivedList() {
    final list = controller.currentFilteredList;

    if (list.isEmpty) {
      final filter = controller.selectedSourceFilter.value;
      final emptyMsg = filter == 'REFERRAL'
          ? "No referral-origin BAC slips received"
          : filter == 'DIRECT'
              ? "No direct BAC slips received"
              : "No BAC slips received";

      return _emptyScrollable(emptyMsg);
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
        padding: const EdgeInsets.symmetric(horizontal: 16),
        physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
        itemCount: displayCount,
        itemBuilder: (context, index) {
          var item = list[index];
          return GestureDetector(
            onTap: () async {
              await TestimonialDetailsPage.show(
                context,
                data: item,
                type: "received",
              );
            },
            child: _testimonialCard(item),
          );
        },
      ),
    );
  }

  // ----------------------------------
  // GIVEN TESTIMONIALS (Business Given to Members)
  // ----------------------------------
  Widget _givenList() {
    final list = controller.currentFilteredList;

    if (list.isEmpty) {
      final filter = controller.selectedSourceFilter.value;
      final emptyMsg = filter == 'REFERRAL'
          ? "No referral-origin BAC slips given"
          : filter == 'DIRECT'
              ? "No direct BAC slips given"
              : "No BAC slips given";

      return _emptyScrollable(emptyMsg);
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
        padding: const EdgeInsets.symmetric(horizontal: 16),
        physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
        itemCount: displayCount,
        itemBuilder: (context, index) {
          var item = list[index];
          return GestureDetector(
            onTap: () async {
              await TestimonialDetailsPage.show(
                context,
                data: item,
                type: "given",
              );
            },
            child: _testimonialCard(item),
          );
        },
      ),
    );
  }

  // ----------------------------------
  // REQUESTED TESTIMONIALS
  // ----------------------------------
  Widget _requestList() {
    final list = controller.requests;

    if (list.isEmpty) {
      return _emptyScrollable("No BAC requests");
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
        padding: const EdgeInsets.symmetric(horizontal: 16),
        physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
        itemCount: displayCount,
        itemBuilder: (context, index) {
          var item = list[index];

        return GestureDetector(
          onTap: () {
            Get.to(() => TestimonialRequestPage(), arguments: item);
          },
          child: _testimonialCard(item, isRequest: true),
        );
      },
    ),
  );
}

  // ----------------------------------
  // TESTIMONIAL CARD
  // ----------------------------------
  Widget _testimonialCard(Map data, {bool isRequest = false}) {
    final name = data["name"]?.toString() ?? "";
    final date = data["date"]?.toString() ?? "";
    final amount = data["amount"]?.toString() ?? "0";
    final message = data["message"]?.toString() ?? "";

    // Generate initials for avatar
    String initials = "";
    if (name.isNotEmpty) {
      final parts = name.split(' ');
      if (parts.length > 1) {
        initials = (parts[0][0] + parts[1][0]).toUpperCase();
      } else if (parts[0].isNotEmpty) {
        initials = parts[0][0].toUpperCase();
      }
    }
    if (initials.isEmpty) initials = "?";

    return Container(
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
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Styled Profile Initials Avatar
          _buildFallbackAvatar(initials),
          const SizedBox(width: 14),

          // Card Content details
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Name
                    Expanded(
                      child: Text(
                        name,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: Colors.black87,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),

                    // Date & Referral Origin Badge
                    Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        if (message.contains("[Linked Referral") || (data["business_category"] ?? "").toString().toUpperCase() == "REFERRAL") ...[
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                            margin: const EdgeInsets.only(right: 6),
                            decoration: BoxDecoration(
                              color: const Color(0xFFE8F5E9),
                              borderRadius: BorderRadius.circular(5),
                              border: Border.all(color: const Color(0xFFA5D6A7), width: 0.8),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(Icons.link_rounded, size: 10, color: Color(0xFF2E7D32)),
                                const SizedBox(width: 2),
                                Text(
                                  "Referral",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 9.5,
                                    fontWeight: FontWeight.w700,
                                    color: const Color(0xFF2E7D32),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                        Text(
                          date,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 11,
                            fontWeight: FontWeight.w500,
                            color: Colors.grey.shade500,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
                const SizedBox(height: 6),

                // Amount and Message Row
                Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    // Message
                    Expanded(
                      child: Text(
                        message,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 13,
                          color: Colors.grey.shade600,
                          height: 1.3,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    const SizedBox(width: 10),

                    // Amount Badge (only if non-zero or not a request)
                    if (amount != "0" && amount != "0.00")
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: const Color(0xFFE8F5E9), // Soft Green
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: const Color(0xFFC8E6C9), width: 1),
                        ),
                        child: Text(
                          "₹$amount",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFF2E7D32), // Dark Green
                          ),
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),

          // Forward chevron indicator
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Icon(
              Icons.arrow_forward_ios_rounded,
              size: 14,
              color: Colors.grey.shade400,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFallbackAvatar(String initials) {
    final firstLetter = initials.isNotEmpty ? initials[0].toUpperCase() : "?";

    return Container(
      width: 48,
      height: 48,
      decoration: const BoxDecoration(
        color: Color(0xFFDCE7E1),
        shape: BoxShape.circle,
      ),
      child: Center(
        child: Text(
          firstLetter,
          style: GoogleFonts.kumbhSans(
            fontSize: 16,
            fontWeight: FontWeight.w700,
            color: const Color(0xFF0F382C),
          ),
        ),
      ),
    );
  }
}
