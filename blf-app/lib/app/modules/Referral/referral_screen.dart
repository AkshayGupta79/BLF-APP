import 'package:blf/app/modules/Referral/referral_detail_screen.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';
import 'referral_controller.dart';

class ReferralScreen extends StatefulWidget {
  final int initialTabIndex;
  const ReferralScreen({super.key, this.initialTabIndex = 0});

  @override
  State<ReferralScreen> createState() => _ReferralScreenState();
}

class _ReferralScreenState extends State<ReferralScreen> {

  final ReferralController controller = Get.put(ReferralController());

  @override
  void initState() {
    super.initState();
    controller.selectedTab.value = widget.initialTabIndex;
    controller.loadReferrals();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: CustomAppBar(
        title: "Referral",
        showBackButton: true,
      ),
      body: Column(
        children: [
          // ---------------------------
          //   TAB BAR
          // ---------------------------
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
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
                        label: "Received (${controller.receivedReferrals.length})",
                        index: 0,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: _tabButton(
                        label: "Given (${controller.givenReferrals.length})",
                        index: 1,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),

          // ---------------------------
          //   CONVERSION FILTER CHIPS & STATS
          // ---------------------------
          Obx(() => _buildFilterChips(controller)),

          Expanded(
            child: RefreshIndicator(
              onRefresh: () => controller.loadReferrals(),
              color: AppColors.primary,
              child: Obx(() {
                if (controller.isLoading.value) {
                  return const Center(child: CircularProgressIndicator());
                }

                final isReceived = controller.selectedTab.value == 0;
                final list = controller.currentReferralList;

                if (list.isEmpty) {
                  final filter = controller.selectedFilter.value;
                  final emptyMsg = filter == 'CONVERTED'
                      ? "No converted referrals found"
                      : filter == 'PIPELINE'
                          ? "No in-pipeline referrals found"
                          : "No referrals found";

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
                    itemCount: displayCount,
                    physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                    itemBuilder: (context, index) {
                      final item = list[index];
                      // Set type for details page identification
                      item["type"] = isReceived ? "Received" : "Given";

                      return GestureDetector(
                        onTap: () async {
                          await ReferralDetailScreen.show(context, item);
                          controller.loadReferrals();
                        },
                        child: _buildCard(item),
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
                Icon(
                  Icons.insert_drive_file_outlined,
                  size: 48,
                  color: Colors.grey.shade400,
                ),
                const SizedBox(height: 12),
                Text(
                  message,
                  style: GoogleFonts.kumbhSans(
                    color: Colors.grey.shade500,
                    fontSize: 15,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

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

  Widget _buildFilterChips(ReferralController controller) {
    final total = controller.totalCount;
    final converted = controller.convertedCount;
    final pipeline = controller.pipelineCount;
    final int rate = total > 0 ? ((converted / total) * 100).round() : 0;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Column(
        children: [
          // Filter Chips Row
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
                  label: "✅ Converted ($converted)",
                  filterKey: "CONVERTED",
                  controller: controller,
                  activeColor: const Color(0xFF1B5E20),
                ),
                const SizedBox(width: 8),
                _filterChip(
                  label: "⏳ In Pipeline ($pipeline)",
                  filterKey: "PIPELINE",
                  controller: controller,
                  activeColor: const Color(0xFFE65100),
                ),
              ],
            ),
          ),
          if (total > 0) ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
              decoration: BoxDecoration(
                color: const Color(0xFFF1F8E9),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFAED581), width: 0.8),
              ),
              child: Row(
                children: [
                  const Icon(Icons.insights_rounded, size: 15, color: Color(0xFF2E7D32)),
                  const SizedBox(width: 6),
                  Text(
                    "Conversion Rate: $rate%",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: const Color(0xFF2E7D32),
                    ),
                  ),
                  const Spacer(),
                  Text(
                    "$converted Won • $pipeline Pending",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF33691E),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 12),
        ],
      ),
    );
  }

  Widget _filterChip({
    required String label,
    required String filterKey,
    required ReferralController controller,
    Color? activeColor,
  }) {
    final bool isSelected = controller.selectedFilter.value == filterKey;
    final color = activeColor ?? AppColors.primary;

    return GestureDetector(
      onTap: () => controller.changeFilter(filterKey),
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

  Widget _buildCard(Map<String, dynamic> item) {
    final isGiven = item["type"] == "Given";
    final name = item["referral_user_name"]?.toString() ?? "";
    final date = item["date"]?.toString() ?? "";
    final status = item["referral_status"]?.toString() ?? "";
    final typeRaw = (item["referral_type"] ?? "").toString().trim();
    final bool isInside = typeRaw.toLowerCase().contains("inside");
    final bool hasType = typeRaw.isNotEmpty;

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
        children: [
          // Styled Initials Avatar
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

          // Details content
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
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
                    Flexible(
                      child: FittedBox(
                        fit: BoxFit.scaleDown,
                        alignment: Alignment.centerRight,
                        child: Text(
                          date,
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

                // Status Badge
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: isGiven
                            ? const Color(0xFFE8F5E9) // Soft Green
                            : const Color(0xFFE3F2FD), // Soft Blue
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: isGiven
                              ? const Color(0xFFC8E6C9)
                              : const Color(0xFFBBDEFB),
                          width: 1,
                        ),
                      ),
                      child: Text(
                        isGiven ? "Given" : "Received",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: isGiven 
                              ? const Color(0xFF2E7D32) 
                              : const Color(0xFF1565C0),
                        ),
                      ),
                    ),
                    if (hasType) ...[
                      const SizedBox(width: 6),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                          color: isInside ? const Color(0xFFEDE7F6) : const Color(0xFFFFF3E0),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: isInside ? const Color(0xFFD1C4E9) : const Color(0xFFFFCC80),
                            width: 1,
                          ),
                        ),
                        child: Text(
                          isInside ? "Inside" : "Outside",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: isInside ? const Color(0xFF512DA8) : const Color(0xFFE65100),
                          ),
                        ),
                      ),
                    ],
                    const SizedBox(width: 8),
                    Expanded(
                      child: Row(
                        children: [
                          if (status.toLowerCase().contains("got the business")) ...[
                            const Icon(Icons.check_circle_rounded, size: 14, color: Color(0xFF2E7D32)),
                            const SizedBox(width: 4),
                          ],
                          Expanded(
                            child: Text(
                              status,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 13,
                                color: status.toLowerCase().contains("got the business")
                                    ? const Color(0xFF2E7D32)
                                    : Colors.grey.shade600,
                                fontWeight: status.toLowerCase().contains("got the business")
                                    ? FontWeight.w700
                                    : FontWeight.w500,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),

          // Right arrow chevron
          Icon(
            Icons.arrow_forward_ios_rounded,
            size: 14,
            color: Colors.grey.shade400,
          ),
        ],
      ),
    );
  }
}