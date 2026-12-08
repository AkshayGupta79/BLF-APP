import 'package:blf/utils/app_loader.dart';
import 'package:blf/app/modules/Community/Groups/Groups_View.dart';
import 'package:blf/app/modules/Community/Testimonials/TestimonialsPage.dart';
import 'package:blf/app/modules/Event_view/event_view.dart';
import 'package:blf/app/modules/Gallery/gallery_view.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_screen.dart';
import 'package:blf/app/modules/P2P/p2p_screen.dart';
import 'package:blf/app/modules/Referral/referral_screen.dart';
import 'package:blf/app/modules/Testimonials_Quick/testi_ui.dart';
import 'package:blf/app/modules/drawer/FeedbackPage.dart';
import 'package:blf/app/modules/outsidereferral/outside_referral_view.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/notification_helper_service.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_api.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import '../../utils/app_colors.dart';
import '../../utils/app_images.dart';
import '../../widgets/Custom_Drawer.dart';
import '../modules/OneToOneMeeting/one_to_one_meeting_view.dart';
import '../modules/TYFCB/tyfcb_view.dart';
import '../modules/home/home_controller.dart';
import 'package:blf/utils/api_config.dart';

class TimePeriodSection extends StatelessWidget {
  final HomeController controller;

  const TimePeriodSection({super.key, required this.controller});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: AppColors.black.withValues(alpha: 0.04),
            blurRadius: 16,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          /// ───── SECTION HEADER ─────
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: AppColors.primary.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(
                  Icons.insights_rounded,
                  color: AppColors.primary,
                  size: 20,
                ),
              ),
              const SizedBox(width: 10),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    "Business Performance",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 16,
                      fontWeight: FontWeight.w700,
                      color: Colors.black87,
                    ),
                  ),
                ],
              ),
            ],
          ),

          const SizedBox(height: 14),

          /// ───── 1. PERIOD BUTTONS (3 Months / 6 Months / 12 Months) ─────
          Obx(
            () => Container(
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: Colors.grey.shade100,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: controller.periods.map((period) {
                  final isSelected = controller.selectedPeriod.value == period;

                  return Expanded(
                    child: GestureDetector(
                      onTap: () {
                        controller.changeTimePeriod(period);
                      },
                      child: AnimatedContainer(
                        duration: const Duration(milliseconds: 200),
                        padding: const EdgeInsets.symmetric(vertical: 9),
                        decoration: BoxDecoration(
                          color: isSelected ? AppColors.primary : Colors.transparent,
                          borderRadius: BorderRadius.circular(10),
                          boxShadow: isSelected
                              ? [
                                  BoxShadow(
                                    color: AppColors.primary.withValues(alpha: 0.2),
                                    blurRadius: 4,
                                    offset: const Offset(0, 2),
                                  ),
                                ]
                              : null,
                        ),
                        child: Center(
                          child: Text(
                            period,
                            style: GoogleFonts.kumbhSans(
                              color: isSelected ? Colors.white : Colors.grey.shade700,
                              fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
                              fontSize: 13,
                            ),
                          ),
                        ),
                      ),
                    ),
                  );
                }).toList(),
              ),
            ),
          ),

          const SizedBox(height: 12),

          /// ───── 2. DUAL DATES & MONTH FILTER BAR ─────
          Obx(() {
            final monthStr = controller.selectedMonth.value;
            final dateObj = controller.selectedDate.value;
            final String dateStr = dateObj != null ? DateFormat('yyyy-MM-dd').format(dateObj) : "";

            return Column(
              children: [
                Row(
                  children: [
                    // Select Month Picker Button
                    Expanded(
                      child: GestureDetector(
                        onTap: () => _showMonthPicker(context, controller),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          decoration: BoxDecoration(
                            color: monthStr != null ? AppColors.primary.withValues(alpha: 0.08) : Colors.grey.shade50,
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(
                              color: monthStr != null ? AppColors.primary : Colors.grey.shade300,
                              width: monthStr != null ? 1.5 : 1,
                            ),
                          ),
                          child: Row(
                            children: [
                              Icon(
                                Icons.calendar_month_outlined,
                                color: monthStr != null ? AppColors.primary : Colors.grey.shade600,
                                size: 16,
                              ),
                              const SizedBox(width: 6),
                              Expanded(
                                child: Text(
                                  monthStr ?? "Select Month",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 12,
                                    fontWeight: monthStr != null ? FontWeight.w700 : FontWeight.w500,
                                    color: monthStr != null ? AppColors.primary : Colors.grey.shade700,
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              Icon(
                                Icons.keyboard_arrow_down,
                                color: monthStr != null ? AppColors.primary : Colors.grey.shade500,
                                size: 16,
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ],
                ),

                if (monthStr != null) ...[
                  const SizedBox(height: 8),
                  GestureDetector(
                    onTap: () {
                      controller.selectedMonth.value = null;
                      controller.clearDateFilter();
                    },
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: Colors.red.shade50,
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: Colors.red.shade200),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.close_rounded, size: 13, color: Colors.red.shade700),
                          const SizedBox(width: 4),
                          Text(
                            "Clear Filter (${monthStr ?? dateStr})",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: Colors.red.shade700,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ],
            );
          }),

          const SizedBox(height: 16),

          /// ───── 3. 6 PUNCH-THEMED KPI CARDS (2-COLUMN GRID) ─────
          Obx(() {
            final numberFormatter = NumberFormat.decimalPattern('en_IN');

            final String bacGivenCount = controller.thankYouGivenCount.value.toString();
            final String bacGivenAmount = numberFormatter.format(controller.thankYouGivenAmount.value);
            final String bacReceivedCount = controller.thankYouReceivedCount.value.toString();
            final String bacReceivedAmount = numberFormatter.format(controller.thankYouReceivedAmount.value);

            final String outsideRef = controller.outsideReferralCount.value.toString();
            final String insideRef = controller.insideReferralCount.value.toString();
            final int referralGivenTotal = controller.outsideReferralCount.value + controller.insideReferralCount.value;
            final String referralReceivedCount = controller.ReferralRecieved.value.toString();

            final String p2pCount = controller.p2pMeetingCount.value.toString();

            return Column(
              children: [
                // Row 1: BAC GIVEN | BAC RECEIVED
                Row(
                  children: [
                    Expanded(
                      child: _buildPunchStyleKpiCard(
                        title: "BAC GIVEN",
                        count: bacGivenCount,
                        amount: bacGivenAmount.isNotEmpty && bacGivenAmount != "0" ? "₹$bacGivenAmount" : null,
                        icon: Icons.volunteer_activism_outlined,
                        onTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening BAC Given, please wait...",
                          page: const TestimonialsPage(initialTabIndex: 0),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _buildPunchStyleKpiCard(
                        title: "BAC RECEIVED",
                        count: bacReceivedCount,
                        amount: bacReceivedAmount.isNotEmpty && bacReceivedAmount != "0" ? "₹$bacReceivedAmount" : null,
                        icon: Icons.handshake_outlined,
                        onTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening BAC Received, please wait...",
                          page: const TestimonialsPage(initialTabIndex: 1),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),

                // Row 2: REFERRAL GIVEN | REFERRAL RECEIVED
                Row(
                  children: [
                    Expanded(
                      child: _buildPunchStyleKpiCard(
                        title: "REFERRAL GIVEN",
                        count: "$referralGivenTotal",
                        icon: Icons.north_east_rounded,
                        onTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening Referrals Given, please wait...",
                          page: const ReferralScreen(initialTabIndex: 1),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _buildPunchStyleKpiCard(
                        title: "REFERRAL RECEIVED",
                        count: referralReceivedCount,
                        icon: Icons.south_west_rounded,
                        onTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening Referrals Received, please wait...",
                          page: const ReferralScreen(initialTabIndex: 0),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),

                // Row 3: P2P MEETINGS | PRODUCT APPRECIATION (Box 6)
                Row(
                  children: [
                    Expanded(
                      child: _buildPunchStyleKpiCard(
                        title: "P2P MEETINGS",
                        count: p2pCount,
                        icon: Icons.people_alt_outlined,
                        onTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening P2P Meetings, please wait...",
                          page: const P2PScreen(),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _buildDualFieldProductAppreciationCard(context, controller),
                    ),
                  ],
                ),
              ],
            );
          }),
        ],
      ),
    );
  }

  Widget _buildDualFieldProductAppreciationCard(BuildContext context, HomeController controller) {
    final givenCount = controller.productAppreciationGivenCount.value.toString();
    final receivedCount = controller.productAppreciationReceivedCount.value.toString();

    return Container(
      height: 98,
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.1),
        border: Border.all(color: AppColors.primary, width: 0.5),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(4),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.thumb_up_alt_outlined,
                  color: AppColors.primary,
                  size: 14,
                ),
              ),
              const SizedBox(width: 5),
              Expanded(
                child: Text(
                  "PRODUCT APPRECIATION",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 9,
                    fontWeight: FontWeight.w800,
                    color: AppColors.primaryDark,
                    letterSpacing: 0.1,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
          Row(
            children: [
              // Given Field
              Expanded(
                child: GestureDetector(
                  behavior: HitTestBehavior.opaque,
                  onTap: () => AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening Appreciations Given, please wait...",
                    page: const TestimonialScreen(initialTabIndex: 0),
                  ),
                  child: Container(
                    padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 6),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: AppColors.primary.withValues(alpha: 0.2), width: 0.8),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          "GIVEN",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 8.5,
                            fontWeight: FontWeight.w800,
                            color: Colors.grey.shade700,
                          ),
                        ),
                        Text(
                          givenCount,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 15,
                            fontWeight: FontWeight.w900,
                            color: AppColors.primaryDark,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 6),
              // Received Field
              Expanded(
                child: GestureDetector(
                  behavior: HitTestBehavior.opaque,
                  onTap: () => AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening Appreciations Received, please wait...",
                    page: const TestimonialScreen(initialTabIndex: 1),
                  ),
                  child: Container(
                    padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 6),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: AppColors.primary.withValues(alpha: 0.2), width: 0.8),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          "RECEIVED",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 8.5,
                            fontWeight: FontWeight.w800,
                            color: Colors.grey.shade700,
                          ),
                        ),
                        Text(
                          receivedCount,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 15,
                            fontWeight: FontWeight.w900,
                            color: AppColors.primaryDark,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  String _getStatValue(HomeController controller, String title) {
    try {
      final stat = controller.stats.firstWhere(
        (s) => (s['title'] ?? '').toString().toLowerCase() == title.toLowerCase(),
        orElse: () => {},
      );
      if (stat.containsKey('displayValue')) {
        return (stat['displayValue'] as RxString).value;
      }
    } catch (_) {}
    return "0";
  }

  Widget _buildPunchStyleKpiCard({
    required String title,
    required String count,
    String? amount,
    String? subtitle,
    required IconData icon,
    VoidCallback? onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        height: 98,
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: AppColors.primary.withValues(alpha: 0.1),
          border: Border.all(color: AppColors.primary, width: 0.5),
          borderRadius: BorderRadius.circular(14),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(5),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    icon,
                    color: AppColors.primary,
                    size: 15,
                  ),
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    title,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                      color: AppColors.primaryDark,
                      letterSpacing: 0.2,
                    ),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerLeft,
                  child: Text(
                    count,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 19,
                      fontWeight: FontWeight.w900,
                      color: AppColors.primaryDark,
                    ),
                  ),
                ),
                if (amount != null)
                  Flexible(
                    child: FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerRight,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(color: AppColors.primary.withValues(alpha: 0.4), width: 0.8),
                        ),
                        child: Text(
                          amount,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            color: AppColors.primaryDark,
                          ),
                        ),
                      ),
                    ),
                  ),
              ],
            ),
            if (subtitle != null)
              FittedBox(
                fit: BoxFit.scaleDown,
                alignment: Alignment.centerLeft,
                child: Text(
                  subtitle,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 9,
                    fontWeight: FontWeight.w500,
                    color: Colors.grey.shade700,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
              )
            else
              const SizedBox(height: 12),
          ],
        ),
      ),
    );
  }

  IconData _getStatIcon(String title) {
    if (title.contains('P2P') || title.contains('Person to Person')) {
      return Icons.people_alt_outlined;
    } else if (title.contains('Outside Referrals')) {
      return Icons.arrow_outward_rounded;
    } else if (title.contains('Inside Referrals')) {
      return Icons.arrow_downward_rounded;
    } else if (title.contains('Acknowledgement') && title.contains('Amount')) {
      return Icons.currency_rupee_rounded;
    } else if (title.contains('Acknowledgement')) {
      return Icons.handshake_outlined;
    } else if (title.contains('Visitors')) {
      return Icons.group_add_outlined;
    }
    return Icons.bar_chart_rounded;
  }

  Color _getStatColor(String title) {
    if (title.contains('P2P') || title.contains('Person to Person')) {
      return const Color(0xFF1E88E5); // Blue
    } else if (title.contains('Outside Referrals')) {
      return const Color(0xFF43A047); // Green
    } else if (title.contains('Inside Referrals')) {
      return const Color(0xFF00ACC1); // Cyan
    } else if (title.contains('Acknowledgement') && title.contains('Amount')) {
      return const Color(0xFFFFB300); // Amber/Gold
    } else if (title.contains('Acknowledgement')) {
      return const Color(0xFFE53935); // Red/Rose
    } else if (title.contains('Visitors')) {
      return const Color(0xFF8E24AA); // Purple
    }
    return AppColors.primary;
  }

  // Helper widget moved from home_page.dart
  Widget _buildStatRow(String title, String value, {bool showRupee = false}) {
    final Color statColor = _getStatColor(title);
    final IconData statIcon = _getStatIcon(title);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.grey.shade100, width: 1),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        children: [
          // Styled Icon Container
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: statColor.withValues(alpha: 0.1),
              shape: BoxShape.circle,
            ),
            child: Icon(
              statIcon,
              color: statColor,
              size: 20,
            ),
          ),
          const SizedBox(width: 14),

          // Stat Title
          Expanded(
            child: Text(
              title,
              style: GoogleFonts.kumbhSans(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: Colors.grey.shade800,
              ),
            ),
          ),

          // Styled Badge Container for Value / Amount
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            decoration: BoxDecoration(
              color: showRupee
                  ? const Color(0xFFE8F5E9) // Soft Green
                  : Colors.grey.shade100,  // Soft Grey
              borderRadius: BorderRadius.circular(8),
              border: Border.all(
                color: showRupee
                    ? const Color(0xFFC8E6C9)
                    : Colors.grey.shade200,
                width: 1,
              ),
            ),
            child: Text(
              showRupee ? "₹$value" : value,
              style: GoogleFonts.kumbhSans(
                fontSize: 14,
                fontWeight: FontWeight.w700,
                color: showRupee 
                    ? const Color(0xFF2E7D32) // Dark Green
                    : Colors.grey.shade800,  // Dark Grey
              ),
            ),
          ),
        ],
      ),
    );
  }

  void _showMonthPicker(BuildContext context, HomeController controller) {
    Get.bottomSheet(
      Container(
        height: MediaQuery.of(context).size.height * 0.7,
        padding: const EdgeInsets.all(16),
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        child: Column(
          children: [
            Container(
              width: 40,
              height: 5,
              decoration: BoxDecoration(
                color: Colors.grey[300],
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            const SizedBox(height: 15),
            Text(
              "Select Month",
              style: GoogleFonts.kumbhSans(
                fontSize: 18,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 15),
            Expanded(
              child: ListView.builder(
                shrinkWrap: true,
                itemCount: controller.months.length,
                itemBuilder: (context, index) {
                  final month = controller.months[index];
                  return Obx(() {
                    final isSelected = controller.selectedMonth.value == month;
                    return InkWell(
                      onTap: () {
                        Navigator.pop(context);
                        controller.changeMonth(month);
                      },
                      child: Container(
                        margin: const EdgeInsets.symmetric(vertical: 4),
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                        decoration: BoxDecoration(
                          color: isSelected
                              ? AppColors.primary.withValues(alpha: 0.1)
                              : Colors.grey.shade50,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: isSelected
                                ? AppColors.primaryDark
                                : Colors.grey.shade200,
                            width: 1.5,
                          ),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              month,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 15,
                                fontWeight: FontWeight.w600,
                                color: isSelected ? AppColors.primaryDark : Colors.black87,
                              ),
                            ),
                            if (isSelected)
                              Icon(
                                Icons.check_circle,
                                color: AppColors.primaryDark,
                                size: 20,
                              ),
                          ],
                        ),
                      ),
                    );
                  });
                },
              ),
            ),
            const SizedBox(height: 10),
          ],
        ),
      ),
      isScrollControlled: true,
    );
  }
}

class ThisWeeksSlipsSection extends StatelessWidget {
  final HomeController controller;

  const ThisWeeksSlipsSection({super.key, required this.controller});

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          "Punch Data",
          style: GoogleFonts.kumbhSans(
            fontSize: 18,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 12),
        Obx(() {
          return Column(
            children: [
              _buildSlipItem(
                title: controller.slips[0]['title'],
                value: '',
                onTap: () {
                  AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening TYFCB form, please wait...",
                    page: TyfcbView(),
                  );
                },
              ),
              _buildSlipItem(
                title: controller.slips[1]['title'],
                value: controller.slips[1]['displayValue'].value,
                onTap: () {
                  AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening Outside Referral form...",
                    page: OutsideReferralView(),
                  );
                },
              ),
              _buildSlipItem(
                title: controller.slips[2]['title'],
                value: controller.slips[2]['displayValue'].value,
                onTap: () {
                  AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening 1-to-1 Meeting form...",
                    page: OneToOneMeetingView(),
                  );
                },
              ),
              _buildSlipItem(
                title: controller.slips[3]['title'],
                value: controller.slips[3]['displayValue'].value,
                onTap: () {
                  AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening Appreciations form...",
                    page: EventsView(),
                  );
                },
              ),
              _buildSlipItem(
                title: "Product Appreciation",
                value: controller.productAppreciationCount.value.toString(),
                onTap: () {
                  AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening Feedback form...",
                    page: FeedbackPage(),
                  );
                },
              ),
            ],
          );
        }),
      ],
    );
  }

  Widget _buildSlipItem({
    required String title,
    required String? value,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          color: AppColors.primary.withValues(alpha: 0.1),
          border: Border.all(color: AppColors.primary, width: 0.5),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Row(
          children: [
            Expanded(
              child: Text(
                title,
                style: GoogleFonts.kumbhSans(
                  fontSize: 16,
                  fontWeight: FontWeight.w500,
                  color: Colors.grey[700],
                ),
              ),
            ),
            const SizedBox(width: 12),
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: AppColors.primary,
                borderRadius: BorderRadius.circular(8),
              ),
              child: const Icon(Icons.add, size: 18, color: AppColors.white),
            ),
          ],
        ),
      ),
    );
  }
}

class NextMeetingSection extends StatelessWidget {
  final HomeController controller;

  const NextMeetingSection({super.key, required this.controller});

  void _showAbsentDialog(BuildContext context, int sno) {
    final TextEditingController reasonController = TextEditingController();

    showDialog(
      context: context,
      builder: (_) {
        return AlertDialog(
          title: const Text("Absent Reason"),
          content: TextField(
            controller: reasonController,
            decoration: const InputDecoration(
              labelText: "Add Reason",
              border: OutlineInputBorder(),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text("Cancel"),
            ),
            ElevatedButton(
              onPressed: () {
                controller.markAttendance(
                  sno: sno,
                  status: "Absent",
                  attend: reasonController.text.trim(),
                );
                Navigator.pop(context);
              },
              child: const Text("Submit"),
            ),
          ],
        );
      },
    );
  }

  void _showSubstituteDialog(BuildContext context, int sno) {
    final TextEditingController personController = TextEditingController();

    showDialog(
      context: context,
      builder: (_) {
        return AlertDialog(
          title: const Text("Substitute Person"),
          content: TextField(
            controller: personController,
            decoration: const InputDecoration(
              labelText: "Person Name",
              border: OutlineInputBorder(),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text("Cancel"),
            ),
            ElevatedButton(
              onPressed: () {
                controller.markAttendance(
                  sno: sno,
                  status: "Substitute",
                  attend: personController.text.trim(),
                );
                Navigator.pop(context);
              },
              child: const Text("Submit"),
            ),
          ],
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(5),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          /// 🔥 DYNAMIC MEETING SECTION
          Obx(() {
            if (controller.meetingNotifications.isEmpty) {
              return const SizedBox();
            }

            return ConstrainedBox(
              constraints: const BoxConstraints(maxHeight: 420),
              child: Scrollbar(
                thumbVisibility: true,
                child: ListView.builder(
                  shrinkWrap: true,
                  physics: const ClampingScrollPhysics(),
                  itemCount: controller.meetingNotifications.length,
                  itemBuilder: (context, index) {
                    final meeting = controller.meetingNotifications[index];

                    return Container(
                      margin: const EdgeInsets.only(bottom: 12),
                      width: double.infinity,
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                          colors: [
                            AppColors.primary.withValues(alpha: 0.08),
                            AppColors.primary.withValues(alpha: 0.02),
                          ],
                        ),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: AppColors.primary.withValues(alpha: 0.2),
                          width: 1,
                        ),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          /// HEADER
                          Row(
                            children: [
                              Container(
                                width: 48,
                                height: 48,
                                decoration: BoxDecoration(
                                  color: AppColors.primary,
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: const Icon(
                                  Icons.event_note_rounded,
                                  color: Colors.white,
                                  size: 24,
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      meeting["notification_title"] ?? "",
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 16,
                                        fontWeight: FontWeight.w700,
                                        color: AppColors.primaryDark,
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      meeting["notification_type"] ?? "",
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 12,
                                        color: Colors.grey[600],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),

                          const SizedBox(height: 12),

                          /// DATE
                          Row(
                            children: [
                              const Icon(Icons.schedule_rounded, size: 18),
                              const SizedBox(width: 6),
                              Text(
                                meeting["date"] ?? "",
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.primaryDark,
                                ),
                              ),
                            ],
                          ),

                          const SizedBox(height: 12),

                          /// DETAILS WITH READ MORE
                          _ExpandableDetail(
                            detail: meeting["notification_detail"] ?? "",
                          ),

                          const SizedBox(height: 12),

                          /// ✅ ATTENDANCE AREA (UNCHANGED)
                          Obx(() {
                            final String nType = (meeting["notification_type"] ?? "").toString().toLowerCase().trim();
                            final bool isMeeting = nType != "once" && nType != "yearly" && nType != "personal";
                            if (!isMeeting) {
                              return const SizedBox();
                            }

                            final status = controller.attendanceStatus.value;
                            final bool isMarked = status.isNotEmpty;
                            final bool isPresent = status == 'present';

                            if (isMarked) {
                              return Column(
                                children: [
                                  Container(
                                    width: double.infinity,
                                    padding: const EdgeInsets.symmetric(
                                      vertical: 5,
                                    ),
                                    decoration: BoxDecoration(
                                      color: isPresent
                                          ? Colors.green.withValues(alpha: 0.1)
                                          : Colors.red.withValues(alpha: 0.1),
                                      borderRadius: BorderRadius.circular(12),
                                      border: Border.all(
                                        color: isPresent
                                            ? Colors.green
                                            : Colors.red,
                                      ),
                                    ),
                                    child: Center(
                                      child: Text(
                                        isPresent
                                            ? 'Marked as Present'
                                            : 'Marked as Absent',
                                        style: GoogleFonts.kumbhSans(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w600,
                                          color: isPresent
                                              ? Colors.green[700]
                                              : Colors.red[700],
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              );
                            }

                            return Column(
                              children: [
                                /// 💡 MOTIVATIONAL NOTE
                                Container(
                                  width: double.infinity,
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: Colors.grey.shade100,
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(
                                      color: Colors.grey.shade300,
                                    ),
                                  ),
                                  child: Row(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      const Icon(
                                        Icons.lightbulb_outline_rounded,
                                        size: 18,
                                        color: Colors.black54,
                                      ),
                                      const SizedBox(width: 8),
                                      Expanded(
                                        child: Text(
                                          "Consistency drives growth. Please make every attendance count.",
                                          style: GoogleFonts.kumbhSans(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w500,
                                            color: Colors.black87,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),

                                const SizedBox(height: 14),

                                /// ✅ PRESENT / ABSENT BUTTONS
                                Row(
                                  children: [
                                    Expanded(
                                      child: OutlinedButton.icon(
                                        onPressed: () {
                                          controller.markAttendance(
                                            sno: meeting["sno"],
                                            status: "Present",
                                            attend: "Yes i will come",
                                          );
                                        },
                                        icon: const Icon(
                                          Icons.check_circle_rounded,
                                          color: Colors.green,
                                          size: 18,
                                        ),
                                        label: Text(
                                          "Present",
                                          style: GoogleFonts.kumbhSans(
                                            fontWeight: FontWeight.w600,
                                            color: Colors.green,
                                          ),
                                        ),
                                        style: OutlinedButton.styleFrom(
                                          side: const BorderSide(
                                            color: Colors.green,
                                            width: 1.5,
                                          ),
                                          padding: const EdgeInsets.symmetric(
                                            vertical: 14,
                                          ),
                                          shape: RoundedRectangleBorder(
                                            borderRadius: BorderRadius.circular(
                                              12,
                                            ),
                                          ),
                                          backgroundColor: Colors.green
                                              .withValues(alpha: 0.05),
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: OutlinedButton.icon(
                                        onPressed: () {
                                          _showAbsentDialog(
                                            context,
                                            meeting["sno"],
                                          );
                                        },
                                        icon: const Icon(
                                          Icons.cancel_rounded,
                                          color: Colors.red,
                                          size: 18,
                                        ),
                                        label: Text(
                                          "Absent",
                                          style: GoogleFonts.kumbhSans(
                                            fontWeight: FontWeight.w600,
                                            color: Colors.red,
                                          ),
                                        ),
                                        style: OutlinedButton.styleFrom(
                                          side: const BorderSide(
                                            color: Colors.red,
                                            width: 1.5,
                                          ),
                                          padding: const EdgeInsets.symmetric(
                                            vertical: 14,
                                          ),
                                          shape: RoundedRectangleBorder(
                                            borderRadius: BorderRadius.circular(
                                              12,
                                            ),
                                          ),
                                          backgroundColor: Colors.red
                                              .withValues(alpha: 0.05),
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 12),

                                    Expanded(
                                      child: OutlinedButton.icon(
                                        onPressed: () {
                                          _showSubstituteDialog(
                                            context,
                                            meeting["sno"],
                                          );
                                        },
                                        icon: const Icon(
                                          Icons.person_add_alt,
                                          color: Colors.orange,
                                          size: 18,
                                        ),
                                        label: Text(
                                          "Substitute",
                                          style: GoogleFonts.kumbhSans(
                                            fontWeight: FontWeight.w600,
                                            color: Colors.orange,
                                          ),
                                        ),
                                        style: OutlinedButton.styleFrom(
                                          side: const BorderSide(
                                            color: Colors.orange,
                                            width: 1.5,
                                          ),
                                          padding: const EdgeInsets.symmetric(
                                            vertical: 14,
                                          ),
                                          shape: RoundedRectangleBorder(
                                            borderRadius: BorderRadius.circular(
                                              12,
                                            ),
                                          ),
                                          backgroundColor: Colors.orange
                                              .withValues(alpha: 0.05),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            );
                          }),
                        ],
                      ),
                    );
                  },
                ),
              ),
            );
          }),

        ],
      ),
    );
  }
}

class _ExpandableDetail extends StatefulWidget {
  final String detail;

  const _ExpandableDetail({required this.detail});

  @override
  State<_ExpandableDetail> createState() => _ExpandableDetailState();
}

class _ExpandableDetailState extends State<_ExpandableDetail> {
  bool expanded = false;

  @override
  Widget build(BuildContext context) {
    final parts = widget.detail.split("|");

    final bool isLong = parts.length > 2;

    final visibleParts = expanded ? parts : parts.take(2).toList();

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.grey.shade50,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade300),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          /// 🔹 DETAILS LIST
          ...visibleParts.map((item) {
            final clean = item
                .replaceAll(r'\r\n', '\n')
                .replaceAll(r'\n', '\n')
                .replaceAll('\r\n', '\n')
                .replaceAll('\r', '\n')
                .trim();

            return Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.circle, size: 6, color: AppColors.primary),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      clean,
                      style: GoogleFonts.kumbhSans(
                        fontSize: 13,
                        fontWeight: FontWeight.w500,
                        color: Colors.grey[800],
                      ),
                    ),
                  ),
                ],
              ),
            );
          }),

          /// 🔹 READ MORE
          if (isLong)
            GestureDetector(
              onTap: () {
                setState(() {
                  expanded = !expanded;
                });
              },
              child: Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(
                  expanded ? "Read Less" : "Read More",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: AppColors.primary,
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// STAT TILE
Widget _statTile(String title, String value) {
  // Determine card style based on title
  IconData icon;
  Color baseColor;
  List<Color> gradientColors;

  if (title.contains('BAC GIVEN')) {
    icon = Icons.handshake_outlined;
    baseColor = const Color(0xFF2E7D32); // Emerald Green
    gradientColors = [const Color(0xFFE8F5E9), const Color(0xFFC8E6C9)];
  } else if (title.contains('BAC RECEIVED')) {
    icon = Icons.volunteer_activism_outlined;
    baseColor = const Color(0xFF00695C); // Deep Teal
    gradientColors = [const Color(0xFFE0F2F1), const Color(0xFFB2DFDB)];
  } else if (title.contains('REFERRAL GIVEN')) {
    icon = Icons.arrow_outward_rounded;
    baseColor = const Color(0xFF1565C0); // Royal Blue
    gradientColors = [const Color(0xFFE3F2FD), const Color(0xFFBBDEFB)];
  } else if (title.contains('REFERRAL RECEIVED')) {
    icon = Icons.call_received_rounded;
    baseColor = const Color(0xFF4527A0); // Indigo
    gradientColors = [const Color(0xFFEDE7F6), const Color(0xFFD1C4E9)];
  } else {
    // P2P MEETINGS
    icon = Icons.people_alt_outlined;
    baseColor = const Color(0xFFE65100); // Amber Orange
    gradientColors = [const Color(0xFFFFF3E0), const Color(0xFFFFE0B2)];
  }

  return Container(
    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
    decoration: BoxDecoration(
      gradient: LinearGradient(
        colors: gradientColors,
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
      ),
      borderRadius: BorderRadius.circular(16),
      boxShadow: [
        BoxShadow(
          color: baseColor.withValues(alpha: 0.06),
          blurRadius: 10,
          offset: const Offset(0, 4),
        ),
      ],
      border: Border.all(
        color: baseColor.withValues(alpha: 0.12),
        width: 1,
      ),
    ),
    child: Row(
      children: [
        // Styled Icon Container
        Container(
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.8),
            shape: BoxShape.circle,
            boxShadow: [
              BoxShadow(
                color: baseColor.withValues(alpha: 0.1),
                blurRadius: 4,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Icon(
            icon,
            color: baseColor,
            size: 20,
          ),
        ),
        const SizedBox(width: 10),

        // Text & Value
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(
                title,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.kumbhSans(
                  fontSize: 9.5,
                  fontWeight: FontWeight.w700,
                  color: baseColor.withValues(alpha: 0.85),
                  letterSpacing: 0.4,
                ),
              ),
              const SizedBox(height: 3),
              Text(
                value,
                style: GoogleFonts.kumbhSans(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: baseColor,
                ),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}

class CustomDrawerWidget extends StatelessWidget {
  const CustomDrawerWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<Map<String, dynamic>>(
      future: HomeApi.fetchUser(),
      builder: (context, snapshot) {
        if (!snapshot.hasData) {
          return const Drawer(
            child: Center(child: CircularProgressIndicator()),
          );
        }

        final user = snapshot.data!;

        final resolvedImage = ApiConfig.resolveImageUrl(user["profile_image"]);

        return CustomDrawer(
          userName: user["name"],
          userEmail: user["email"],
          userImageUrl: resolvedImage.isNotEmpty ? resolvedImage : null,
        );
      },
    );
  }
}

class QuickActionsSection extends StatelessWidget {
  const QuickActionsSection({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          /// TITLE
          Text(
            "QUICK ACTIONS",
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              letterSpacing: 1,
              color: Colors.grey[600],
            ),
          ),

          const SizedBox(height: 12),

          /// GRID
          GridView.count(
            crossAxisCount: 4,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 5,
            crossAxisSpacing: 5,
            childAspectRatio: 0.82,
            children: [
              _QuickActionItem(
                icon: Icons.handshake,
                label: "BAC",
                route: TestimonialsPage(),
              ),
              _QuickActionItem(
                icon: Icons.add_circle,
                label: "Referral",
                route: ReferralScreen(),
              ),
              _QuickActionItem(
                icon: Icons.people,
                label: "P2P",
                route: P2PScreen(),
              ),
              _QuickActionItem(
                icon: Icons.event,
                label: "Events",
                route: NotificationScreen(),
              ),
              _QuickActionItem(
                icon: Icons.handshake,
                label: "Product Appreciations",
                route: TestimonialScreen(),
              ),
              _QuickActionItem(
                icon: Icons.group,
                label: "Groups",
                route: GroupsView(),
              ),
              _QuickActionItem(
                icon: Icons.browse_gallery,
                label: "Gallery",
                route: GalleryView(),
              ),
              // _QuickActionItem(
              //   icon: Icons.groups,
              //   label: "Visitors",
              //   route: VisitorsView(),
              // ),
              // _QuickActionItem(
              //   icon: Icons.cake,
              //   label: "Birthdays",
              //   route: BirthdaysAnniversariesPage(),
              // ),

              // _QuickActionItem(
              //   icon: Icons.handshake,
              //   label: "TYFCB",
              //   route: TestimonialsPage(),
              // ),
              // _QuickActionItem(
              //   icon: Icons.notifications,
              //   label: "Notifications",
              //   route: NotificationScreen(),
              // ),
            ],
          ),
        ],
      ),
    );
  }
}

/// 🔹 Single Quick Action Button (PRIVATE)
class _QuickActionItem extends StatelessWidget {
  final IconData icon;
  final String label;
  final Widget route;

  const _QuickActionItem({
    required this.icon,
    required this.label,
    required this.route,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: () => AppLoader.navigateWithLoader(
        context: context,
        message: "Opening $label, please wait...",
        page: route,
      ),
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: AppColors.primary.withValues(alpha: 0.4)),
            ),
            child: Icon(icon, size: 26, color: AppColors.primary),
          ),
          const SizedBox(height: 3),
          Flexible(
            child: Text(
              label,
              textAlign: TextAlign.center,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.kumbhSans(
                fontSize: 11.5,
                fontWeight: FontWeight.w500,
                color: Colors.grey[700],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class UpcomingEventsSection extends StatefulWidget {
  final RxList<Map<String, dynamic>> events;
  final VoidCallback? onViewAll;

  const UpcomingEventsSection({
    super.key,
    required this.events,
    this.onViewAll,
  });

  @override
  State<UpcomingEventsSection> createState() => _UpcomingEventsSectionState();
}

class _UpcomingEventsSectionState extends State<UpcomingEventsSection> {
  late final PageController _pageController;
  int _selectedPageIndex = 0;

  @override
  void initState() {
    super.initState();
    _pageController = PageController(initialPage: 0);
  }

  @override
  void dispose() {
    _pageController.dispose();
    super.dispose();
  }

  void _onTabTapped(int index) {
    setState(() {
      _selectedPageIndex = index;
    });
    _pageController.animateToPage(
      index,
      duration: const Duration(milliseconds: 300),
      curve: Curves.easeInOut,
    );
  }

  @override
  Widget build(BuildContext context) {
    final HomeController homeController = Get.find<HomeController>();

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: Colors.grey.shade200, width: 1),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          /// 1. PANEL HEADER WITH CATEGORY SLIDING PILLS
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Expanded(
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: const Icon(
                        Icons.notifications_active_rounded,
                        color: AppColors.primary,
                        size: 18,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        "EVENTS & NOTIFICATIONS",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 0.5,
                          color: Colors.black87,
                        ),
                        overflow: TextOverflow.ellipsis,
                        maxLines: 1,
                      ),
                    ),
                  ],
                ),
              ),

              // View All Button
              GestureDetector(
                onTap: () {
                  Get.to(() => const NotificationScreen());
                },
                child: Row(
                  children: [
                    Text(
                      "View All",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: AppColors.primary,
                      ),
                    ),
                    const Icon(
                      Icons.chevron_right_rounded,
                      color: AppColors.primary,
                      size: 16,
                    ),
                  ],
                ),
              ),
            ],
          ),

          const SizedBox(height: 12),

          /// 2. DUAL-CATEGORY SLIDING PILL SWITCHER
          Obx(() {
            final adminCount = homeController.adminUpcomingEvents.length;
            final personalCount = homeController.personalUpcomingEvents.length;

            return Container(
              padding: const EdgeInsets.all(3),
              decoration: BoxDecoration(
                color: Colors.grey.shade100,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: _buildCategoryPill(
                      index: 0,
                      title: "Admin Events",
                      icon: Icons.admin_panel_settings_rounded,
                      count: adminCount,
                      isSelected: _selectedPageIndex == 0,
                      activeColor: const Color(0xFF1A237E),
                    ),
                  ),
                  Expanded(
                    child: _buildCategoryPill(
                      index: 1,
                      title: "Personal Events",
                      icon: Icons.person_rounded,
                      count: personalCount,
                      isSelected: _selectedPageIndex == 1,
                      activeColor: const Color(0xFF2E7D32),
                    ),
                  ),
                ],
              ),
            );
          }),

          const SizedBox(height: 8),

          /// 3. SWIPEABLE PAGE VIEW BODY
          Obx(() {
            final adminEvents = homeController.adminUpcomingEvents;
            final personalEvents = homeController.personalUpcomingEvents;
            final allEvents = homeController.upcomingEvents;

            // If empty, display friendly overall state
            if (allEvents.isEmpty) {
              return _emptyState("No upcoming notifications found");
            }

            return SizedBox(
              height: 210,
              child: PageView(
                controller: _pageController,
                physics: const BouncingScrollPhysics(),
                onPageChanged: (index) {
                  setState(() {
                    _selectedPageIndex = index;
                  });
                },
                children: [
                  // Slide 0: Admin Events
                  _buildEventListSlide(
                    events: adminEvents,
                    emptyMessage: "No Admin Events scheduled",
                    isAdmin: true,
                  ),
                  // Slide 1: Personal Events
                  _buildEventListSlide(
                    events: personalEvents,
                    emptyMessage: "No Personal Events scheduled",
                    isAdmin: false,
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }

  Widget _buildCategoryPill({
    required int index,
    required String title,
    required IconData icon,
    required int count,
    required bool isSelected,
    required Color activeColor,
  }) {
    return GestureDetector(
      onTap: () => _onTabTapped(index),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 8),
        decoration: BoxDecoration(
          color: isSelected ? Colors.white : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.06),
                    blurRadius: 4,
                    offset: const Offset(0, 2),
                  ),
                ]
              : [],
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 14,
              color: isSelected ? activeColor : Colors.grey.shade600,
            ),
            const SizedBox(width: 4),
            Flexible(
              child: Text(
                title,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.kumbhSans(
                  fontSize: 11.5,
                  fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
                  color: isSelected ? activeColor : Colors.grey.shade700,
                ),
              ),
            ),
            if (count > 0) ...[
              const SizedBox(width: 4),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                decoration: BoxDecoration(
                  color: isSelected ? activeColor.withValues(alpha: 0.12) : Colors.grey.shade300,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  "$count",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: isSelected ? activeColor : Colors.grey.shade700,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildEventListSlide({
    required List<Map<String, dynamic>> events,
    required String emptyMessage,
    required bool isAdmin,
  }) {
    if (events.isEmpty) {
      return _emptyState(emptyMessage);
    }

    final HomeController homeController = Get.find<HomeController>();

    return ListView.builder(
      physics: const BouncingScrollPhysics(),
      itemCount: events.length,
      itemBuilder: (context, index) {
        final event = events[index];
        final bool isMeeting = event["is_meeting"] == true;
        final rawMeeting = event["raw_event"] ?? {};

        // 🟢 IF MEETING NOTIFICATION: RENDER FULL INTERACTIVE ATTENDANCE CARD
        if (isMeeting) {
          final int sno = int.tryParse(event["sno"]?.toString() ?? rawMeeting["sno"]?.toString() ?? "0") ?? 0;
          final String title = rawMeeting["notification_title"] ?? event["title"] ?? "Meeting Notification";
          final String type = rawMeeting["notification_type"] ?? "once";
          final String rawDate = (rawMeeting["notification_push_date"] ?? rawMeeting["date"] ?? "").toString();
          final String detail = rawMeeting["notification_detail"] ?? "";
          final String attendStatus = (rawMeeting["attend_status"] ?? "").toString().trim();
          final String attendExtra = (rawMeeting["attend"] ?? "").toString().trim();
          final bool isMarked = attendStatus.isNotEmpty && attendStatus != "0" && attendStatus.toLowerCase() != "pending";

          return Container(
            margin: const EdgeInsets.only(bottom: 12),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppColors.primary.withValues(alpha: 0.3), width: 1.2),
              boxShadow: [
                BoxShadow(
                  color: AppColors.primary.withValues(alpha: 0.04),
                  blurRadius: 8,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Meeting Header Row
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: AppColors.primary,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(
                        Icons.event_note_rounded,
                        color: Colors.white,
                        size: 20,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  title,
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 14,
                                    fontWeight: FontWeight.bold,
                                    color: const Color(0xFF0F3D2E),
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                decoration: BoxDecoration(
                                  color: Colors.grey.shade100,
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: Text(
                                  type,
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 10,
                                    color: Colors.grey.shade600,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 2),
                          Row(
                            children: [
                              Icon(Icons.access_time_rounded, size: 12, color: AppColors.primary),
                              const SizedBox(width: 4),
                              Text(
                                rawDate,
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.primary,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),

                const SizedBox(height: 10),

                // Detail Box
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade50,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: Colors.grey.shade200),
                  ),
                  child: Text(
                    detail.isNotEmpty ? detail : "Location: Jaipur Rajasthan\nAgenda: Monthly Business Forum",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 12,
                      color: Colors.grey.shade700,
                      height: 1.3,
                    ),
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),

                const SizedBox(height: 8),

                // Quote Box
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade50,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    children: [
                      Icon(Icons.lightbulb_outline_rounded, size: 14, color: Colors.grey.shade600),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          "Consistency drives growth. Please make every attendance count.",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 10,
                            color: Colors.grey.shade700,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 10),

                // If attendance is marked -> Display Active Status Badge & Change Status Button
                if (isMarked) ...[
                  Row(
                    children: [
                      Expanded(
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                          decoration: BoxDecoration(
                            color: attendStatus.toLowerCase() == "present"
                                ? const Color(0xFFE8F5E9)
                                : attendStatus.toLowerCase() == "absent"
                                    ? const Color(0xFFFFEBEE)
                                    : const Color(0xFFFFF8E1),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(
                              color: attendStatus.toLowerCase() == "present"
                                  ? const Color(0xFFC8E6C9)
                                  : attendStatus.toLowerCase() == "absent"
                                      ? const Color(0xFFFFCDD2)
                                      : const Color(0xFFFFECB3),
                            ),
                          ),
                          child: Row(
                            children: [
                              Icon(
                                attendStatus.toLowerCase() == "present"
                                    ? Icons.check_circle_rounded
                                    : attendStatus.toLowerCase() == "absent"
                                        ? Icons.cancel_rounded
                                        : Icons.person_add_rounded,
                                size: 14,
                                color: attendStatus.toLowerCase() == "present"
                                    ? const Color(0xFF2E7D32)
                                    : attendStatus.toLowerCase() == "absent"
                                        ? const Color(0xFFC62828)
                                        : const Color(0xFFF57F17),
                              ),
                              const SizedBox(width: 6),
                              Expanded(
                                child: Text(
                                  attendExtra.isNotEmpty
                                      ? "$attendStatus ($attendExtra)"
                                      : "Status: $attendStatus",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 11,
                                    fontWeight: FontWeight.bold,
                                    color: attendStatus.toLowerCase() == "present"
                                        ? const Color(0xFF2E7D32)
                                        : attendStatus.toLowerCase() == "absent"
                                            ? const Color(0xFFC62828)
                                            : const Color(0xFFF57F17),
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      // Change Status Popup Trigger
                      GestureDetector(
                        onTap: () => _showChangeStatusSheet(context, homeController, sno),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                          decoration: BoxDecoration(
                            color: AppColors.primary.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: AppColors.primary, width: 1),
                          ),
                          child: Row(
                            children: [
                              Icon(Icons.edit_rounded, size: 13, color: AppColors.primary),
                              const SizedBox(width: 4),
                              Text(
                                "Change",
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 11,
                                  fontWeight: FontWeight.bold,
                                  color: AppColors.primary,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ] else ...[
                  // Action Buttons Row: Present | Absent | Substitute
                  Row(
                    children: [
                      // Present Button
                      Expanded(
                        child: SizedBox(
                          height: 34,
                          child: OutlinedButton.icon(
                            onPressed: () {
                              homeController.markAttendance(
                                sno: sno,
                                status: "Present",
                                attend: "",
                              );
                            },
                            style: OutlinedButton.styleFrom(
                              side: const BorderSide(color: Color(0xFF2E7D32), width: 1.2),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              padding: EdgeInsets.zero,
                            ),
                            icon: const Icon(Icons.check_circle_rounded, color: Color(0xFF2E7D32), size: 14),
                            label: Text(
                              "Present",
                              style: GoogleFonts.kumbhSans(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: const Color(0xFF2E7D32),
                              ),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 6),

                      // Absent Button
                      Expanded(
                        child: SizedBox(
                          height: 34,
                          child: OutlinedButton.icon(
                            onPressed: () => _showAbsentDialog(context, homeController, sno),
                            style: OutlinedButton.styleFrom(
                              side: const BorderSide(color: Color(0xFFC62828), width: 1.2),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              padding: EdgeInsets.zero,
                            ),
                            icon: const Icon(Icons.cancel_rounded, color: Color(0xFFC62828), size: 14),
                            label: Text(
                              "Absent",
                              style: GoogleFonts.kumbhSans(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: const Color(0xFFC62828),
                              ),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 6),

                      // Substitute Button
                      Expanded(
                        child: SizedBox(
                          height: 34,
                          child: OutlinedButton.icon(
                            onPressed: () => _showSubstituteDialog(context, homeController, sno),
                            style: OutlinedButton.styleFrom(
                              side: const BorderSide(color: Color(0xFFF57F17), width: 1.2),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              padding: EdgeInsets.zero,
                            ),
                            icon: const Icon(Icons.person_add_rounded, color: Color(0xFFF57F17), size: 14),
                            label: Text(
                              "Substitute",
                              style: GoogleFonts.kumbhSans(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: const Color(0xFFF57F17),
                              ),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          );
        }

        // 🔵 STANDARD NOTIFICATION / EVENT CARD
        final String title = event["title"] ?? "Notification";
        final String rawDate = event["date"] ?? "";
        final String cleanDate = rawDate.split(' ').first.split('T').first;
        final IconData iconData = (event["icon"] as IconData?) ?? Icons.event_rounded;

        final badgeColor = isAdmin ? const Color(0xFF1A237E) : const Color(0xFF2E7D32);
        final badgeText = isAdmin ? "Created by Admin" : "Personal Event";

        return GestureDetector(
          onTap: () async {
            if (event["raw_event"] != null) {
              await NotificationHelperService.routeNotificationTap(context, Map<String, dynamic>.from(event["raw_event"]));
              homeController.loadUpcomingEvents();
            } else {
              await Get.to(() => const NotificationScreen());
              homeController.loadUpcomingEvents();
            }
          },
          child: Container(
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.grey.shade50,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Colors.grey.shade200, width: 1),
            ),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: badgeColor.withValues(alpha: 0.1),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    iconData,
                    color: badgeColor,
                    size: 18,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              title,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: Colors.black87,
                              ),
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                              color: badgeColor.withValues(alpha: 0.08),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              badgeText,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 9,
                                fontWeight: FontWeight.bold,
                                color: badgeColor,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 3),
                      Row(
                        children: [
                          Icon(
                            Icons.calendar_today_rounded,
                            size: 11,
                            color: Colors.grey.shade500,
                          ),
                          const SizedBox(width: 4),
                          Text(
                            cleanDate,
                            style: GoogleFonts.kumbhSans(
                              fontSize: 11,
                              fontWeight: FontWeight.w500,
                              color: Colors.grey.shade600,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                if (!isAdmin) ...[
                  GestureDetector(
                    behavior: HitTestBehavior.opaque,
                    onTap: () async {
                      final notifId = event["sno"];
                      if (notifId != null) {
                        await NotificationApi.deleteNotification(notificationId: notifId);
                        homeController.loadUpcomingEvents();
                      }
                    },
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                      child: Icon(
                        Icons.close_rounded,
                        size: 16,
                        color: Colors.grey.shade400,
                      ),
                    ),
                  ),
                ] else ...[
                  Icon(
                    Icons.arrow_forward_ios_rounded,
                    size: 12,
                    color: Colors.grey.shade400,
                  ),
                ],
              ],
            ),
          ),
        );
      },
    );
  }

  void _showChangeStatusSheet(BuildContext context, HomeController controller, int sno) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              "Update Attendance Status",
              style: GoogleFonts.kumbhSans(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: const Color(0xFF0F3D2E),
              ),
            ),
            const SizedBox(height: 16),
            ListTile(
              leading: const Icon(Icons.check_circle_rounded, color: Color(0xFF2E7D32)),
              title: const Text("Mark as Present"),
              onTap: () {
                Navigator.pop(ctx);
                controller.markAttendance(sno: sno, status: "Present", attend: "");
              },
            ),
            ListTile(
              leading: const Icon(Icons.cancel_rounded, color: Color(0xFFC62828)),
              title: const Text("Mark as Absent"),
              onTap: () {
                Navigator.pop(ctx);
                _showAbsentDialog(context, controller, sno);
              },
            ),
            ListTile(
              leading: const Icon(Icons.person_add_rounded, color: Color(0xFFF57F17)),
              title: const Text("Assign Substitute"),
              onTap: () {
                Navigator.pop(ctx);
                _showSubstituteDialog(context, controller, sno);
              },
            ),
          ],
        ),
      ),
    );
  }

  void _showAbsentDialog(BuildContext context, HomeController controller, int sno) {
    final TextEditingController reasonController = TextEditingController();

    showDialog(
      context: context,
      builder: (_) {
        return AlertDialog(
          title: const Text("Absent Reason"),
          content: TextField(
            controller: reasonController,
            decoration: const InputDecoration(
              labelText: "Add Reason",
              border: OutlineInputBorder(),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text("Cancel"),
            ),
            ElevatedButton(
              onPressed: () {
                controller.markAttendance(
                  sno: sno,
                  status: "Absent",
                  attend: reasonController.text.trim(),
                );
                Navigator.pop(context);
              },
              child: const Text("Submit"),
            ),
          ],
        );
      },
    );
  }

  void _showSubstituteDialog(BuildContext context, HomeController controller, int sno) {
    final TextEditingController personController = TextEditingController();

    showDialog(
      context: context,
      builder: (_) {
        return AlertDialog(
          title: const Text("Substitute Person"),
          content: TextField(
            controller: personController,
            decoration: const InputDecoration(
              labelText: "Person Name",
              border: OutlineInputBorder(),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text("Cancel"),
            ),
            ElevatedButton(
              onPressed: () {
                controller.markAttendance(
                  sno: sno,
                  status: "Substitute",
                  attend: personController.text.trim(),
                );
                Navigator.pop(context);
              },
              child: const Text("Submit"),
            ),
          ],
        );
      },
    );
  }

  Widget _emptyState(String message) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.event_available_rounded,
            size: 32,
            color: Colors.grey.shade300,
          ),
          const SizedBox(height: 6),
          Text(
            message,
            style: GoogleFonts.kumbhSans(
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: Colors.grey.shade500,
            ),
          ),
        ],
      ),
    );
  }
}

/// 🔹 SINGLE EVENT ROW
class _UpcomingEventRow extends StatelessWidget {
  final String title;
  final String date;
  final IconData icon;

  const _UpcomingEventRow({
    required this.title,
    required this.date,
    required this.icon,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade200),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, size: 22, color: AppColors.primary),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  date,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 12,
                    color: Colors.grey[600],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

//bsc
class HomeHeaderSection extends StatelessWidget {
  final HomeController controller;

  const HomeHeaderSection({super.key, required this.controller});

  @override
  Widget build(BuildContext context) {
    return Obx(() {
      return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(
          color: AppColors.black, // fallback color until image loads
          image: DecorationImage(
            image: ResizeImage(
              AssetImage(AppImages.homecard3),
              width: 1200, // reduce decoding size
            ),
            fit: BoxFit.fill,
          ),
          borderRadius: BorderRadius.circular(20),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.08),
              blurRadius: 16,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            /// PROFILE + INFO ROW
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                /// PROFILE WITH VERIFIED
                Stack(
                  clipBehavior: Clip.none,
                  children: [
                    Container(
                      width: 70,
                      height: 70,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.grey[200]!, width: 3),
                      ),
                      child: ClipOval(
                        child: CachedNetworkImage(
                          imageUrl: controller.profileImageUrl.value,

                          fit: BoxFit.cover,
                          progressIndicatorBuilder: (context, url, progress) =>
                              Center(
                                child: SizedBox(
                                  height: 25,
                                  width: 25,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 1,
                                    value: progress.progress,
                                    color: AppColors.primaryColor,
                                  ),
                                ),
                              ),
                          errorWidget: (context, url, error) => const Icon(
                            Icons.person,
                            size: 40,
                            color: Colors.grey,
                          ),
                        ),
                      ),
                    ),
                    Positioned(
                      top: 2,
                      right: 2,
                      child: Container(
                        padding: const EdgeInsets.all(4),
                        decoration: const BoxDecoration(
                          color: AppColors.white,
                          shape: BoxShape.circle,
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black12,
                              blurRadius: 4,
                              offset: Offset(0, 2),
                            ),
                          ],
                        ),
                        child: const Icon(
                          Icons.verified,
                          color: Colors.blue,
                          size: 16,
                        ),
                      ),
                    ),
                  ],
                ),

                const SizedBox(width: 20),

                /// USER INFO
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        controller.userName.value,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 20,
                          fontWeight: FontWeight.w700,
                          color: AppColors.white,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        controller.company.value,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 13,
                          fontWeight: FontWeight.w500,
                          color: AppColors.white,
                        ),
                      ),
                       const SizedBox(height: 4),
                      
                      /// STATUS
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 5,
                            ),
                            decoration: BoxDecoration(
                              color: const Color(0xFFE8F5E8),
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(color: const Color(0xFFC8E6C9)),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Container(
                                  width: 8,
                                  height: 8,
                                  decoration: const BoxDecoration(
                                    color: Color(0xFF4CAF50),
                                    shape: BoxShape.circle,
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Text(
                                  "Active",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                    color: const Color(0xFF2E7D32),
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

                /// RIGHT SIDE: Group Logo & Name
                if (controller.userGroupName.value.isNotEmpty) ...[
                  const SizedBox(width: 12),
                  Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      Container(
                        width: 44,
                        height: 44,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: Colors.white.withValues(alpha: 0.18),
                          border: Border.all(color: Colors.white, width: 2),
                          boxShadow: const [
                            BoxShadow(
                              color: Colors.black26,
                              blurRadius: 4,
                              offset: Offset(0, 2),
                            ),
                          ],
                        ),
                        child: ClipOval(
                          child: controller.userGroupImageUrl.value.trim().isNotEmpty
                              ? CachedNetworkImage(
                                  imageUrl: controller.userGroupImageUrl.value,
                                  fit: BoxFit.cover,
                                  placeholder: (_, __) => const Center(
                                    child: SizedBox(
                                      width: 16,
                                      height: 16,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 1.5,
                                        color: Colors.white,
                                      ),
                                    ),
                                  ),
                                  errorWidget: (_, __, ___) => const Icon(
                                    Icons.groups_outlined,
                                    size: 24,
                                    color: Colors.white,
                                  ),
                                )
                              : const Icon(
                                  Icons.groups_outlined,
                                  size: 24,
                                  color: Colors.white,
                                ),
                        ),
                      ),
                      const SizedBox(height: 5),
                      ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 80),
                        child: Text(
                          controller.userGroupName.value,
                          textAlign: TextAlign.center,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                            shadows: const [
                              Shadow(
                                color: Colors.black38,
                                offset: Offset(0, 1),
                                blurRadius: 2,
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),

            const SizedBox(height: 20),
            Divider(color: Colors.grey[200], height: 1),
            const SizedBox(height: 5),

            /// QUICK STATS
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _buildHeaderStat(
                  "Meetings",
                  controller.meetingsCount.value.toString(),
                ),
                _buildHeaderStat(
                  "Referrals",
                  controller.referralsCount.value.toString(),
                ),
                _buildHeaderStat("Revenue", controller.getFormattedRevenue()),
              ],
            ),
          ],
        ),
      );
    });
  }

  Widget _buildHeaderStat(String label, String value) {
    return Column(
      children: [
        Text(
          value,
          style: GoogleFonts.kumbhSans(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            color: AppColors.white,
          ),
        ),
        Text(
          label,
          style: GoogleFonts.kumbhSans(
            fontSize: 12,
            fontWeight: FontWeight.w500,
            color: AppColors.white,
          ),
        ),
      ],
    );
  }
}
