import 'package:blf/utils/app_loader.dart';
import 'package:blf/app/modules/Community/Groups/Groups_View.dart';
import 'package:blf/app/modules/Community/Testimonials/TestimonialsPage.dart';
import 'package:blf/app/modules/Event_view/event_view.dart';
import 'package:blf/app/modules/Gallery/gallery_view.dart';
import 'package:blf/app/modules/SupportQueries/support_queries_screen.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_screen.dart';
import 'package:blf/app/modules/P2P/p2p_screen.dart';
import 'package:blf/app/modules/Referral/referral_screen.dart';
import 'package:blf/app/modules/Testimonials_Quick/testi_ui.dart';
import 'package:blf/app/modules/drawer/FeedbackPage.dart';
import 'package:blf/app/modules/outsidereferral/outside_referral_view.dart';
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
                            "Clear Filter ($monthStr)",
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

          /// ───── 3. REDESIGNED ACTIVITY & ATTENDANCE CARDS ─────
          Obx(() {
            final numberFormatter = NumberFormat.decimalPattern('en_IN');

            final String bacGivenCount = controller.thankYouGivenCount.value.toString();
            final String bacGivenAmount = numberFormatter.format(controller.thankYouGivenAmount.value);
            final String bacReceivedCount = controller.thankYouReceivedCount.value.toString();
            final String bacReceivedAmount = numberFormatter.format(controller.thankYouReceivedAmount.value);

            final int referralGivenTotal = controller.outsideReferralCount.value + controller.insideReferralCount.value;
            final String referralReceivedCount = controller.ReferralRecieved.value.toString();

            final String p2pByMe = controller.p2pGivenCount.value.toString();
            final String p2pWithMe = controller.p2pReceivedCount.value.toString();

            final int mTotal = controller.monthlyMeetingTotal.value;
            final int mPresent = controller.monthlyMeetingPresent.value;
            final int mSubstitute = controller.monthlyMeetingSubstitute.value;
            final int mAbsent = controller.monthlyMeetingAbsent.value;
            final int mMedical = controller.monthlyMeetingMedical.value;
            final int mPct = mTotal > 0 ? (((mPresent + mSubstitute) * 100) / mTotal).round() : 0;
            final String joinDateRaw = controller.userJoiningDate.value.trim();
            String joinBadge = "";
            if (joinDateRaw.isNotEmpty) {
              final parsed = DateTime.tryParse(joinDateRaw);
              joinBadge = parsed != null
                  ? "Since ${DateFormat('dd MMM yyyy').format(parsed)}"
                  : "Since $joinDateRaw";
            }

            return Column(
              children: [
                // 1. BUSINESS ACKNOWLEDGEMENT (BAC) — Full-width Split Card
                _buildFullWidthSplitCard(
                  title: "BUSINESS ACKNOWLEDGEMENT (BAC)",
                  icon: Icons.volunteer_activism_outlined,
                  leftLabel: "GIVEN",
                  leftCount: bacGivenCount,
                  leftAmount: bacGivenAmount.isNotEmpty && bacGivenAmount != "0" ? "₹$bacGivenAmount" : null,
                  onLeftTap: () => AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening BAC Given, please wait...",
                    page: const TestimonialsPage(initialTabIndex: 0),
                  ),
                  rightLabel: "RECEIVED",
                  rightCount: bacReceivedCount,
                  rightAmount: bacReceivedAmount.isNotEmpty && bacReceivedAmount != "0" ? "₹$bacReceivedAmount" : null,
                  onRightTap: () => AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening BAC Received, please wait...",
                    page: const TestimonialsPage(initialTabIndex: 1),
                  ),
                ),
                const SizedBox(height: 10),

                // 2. REFERRALS — Full-width Split Card
                _buildFullWidthSplitCard(
                  title: "REFERRALS",
                  icon: Icons.swap_horiz_rounded,
                  leftLabel: "GIVEN",
                  leftCount: "$referralGivenTotal",
                  leftIcon: Icons.north_east_rounded,
                  onLeftTap: () => AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening Referrals Given, please wait...",
                    page: const ReferralScreen(initialTabIndex: 1),
                  ),
                  rightLabel: "RECEIVED",
                  rightCount: referralReceivedCount,
                  rightIcon: Icons.south_west_rounded,
                  onRightTap: () => AppLoader.navigateWithLoader(
                    context: context,
                    message: "Opening Referrals Received, please wait...",
                    page: const ReferralScreen(initialTabIndex: 0),
                  ),
                ),
                const SizedBox(height: 10),

                // 3. P2P MEETINGS (By Me / With Me) | PRODUCT APPRECIATION (Given / Received)
                Row(
                  children: [
                    Expanded(
                      child: _buildCompactDualCard(
                        title: "P2P MEETINGS",
                        icon: Icons.people_alt_outlined,
                        leftLabel: "BY ME",
                        leftCount: p2pByMe,
                        onLeftTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening P2P Meetings, please wait...",
                          page: const P2PScreen(initialTabIndex: 1),
                        ),
                        rightLabel: "WITH ME",
                        rightCount: p2pWithMe,
                        onRightTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening P2P Meetings, please wait...",
                          page: const P2PScreen(initialTabIndex: 0),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: _buildCompactDualCard(
                        title: "PRODUCT APPRECIATION",
                        icon: Icons.thumb_up_alt_outlined,
                        leftLabel: "GIVEN",
                        leftCount: controller.productAppreciationGivenCount.value.toString(),
                        onLeftTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening Appreciations Given, please wait...",
                          page: const TestimonialScreen(initialTabIndex: 0),
                        ),
                        rightLabel: "RECEIVED",
                        rightCount: controller.productAppreciationReceivedCount.value.toString(),
                        onRightTap: () => AppLoader.navigateWithLoader(
                          context: context,
                          message: "Opening Appreciations Received, please wait...",
                          page: const TestimonialScreen(initialTabIndex: 1),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),

                // 4. MONTHLY MEETINGS (ADMIN EVENTS) — Full-width Attendance Card
                _buildMonthlyMeetingsCard(
                  context: context,
                  total: mTotal,
                  present: mPresent,
                  substitute: mSubstitute,
                  absent: mAbsent,
                  medical: mMedical,
                  pct: mPct,
                  joinBadge: joinBadge,
                ),
              ],
            );
          }),
        ],
      ),
    );
  }

  Widget _buildFullWidthSplitCard({
    required String title,
    required IconData icon,
    required String leftLabel,
    required String leftCount,
    String? leftAmount,
    IconData? leftIcon,
    required VoidCallback onLeftTap,
    required String rightLabel,
    required String rightCount,
    String? rightAmount,
    IconData? rightIcon,
    required VoidCallback onRightTap,
  }) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            AppColors.primary.withValues(alpha: 0.11),
            AppColors.primary.withValues(alpha: 0.04),
          ],
        ),
        border: Border.all(color: AppColors.primary.withValues(alpha: 0.35), width: 0.8),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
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
                child: Icon(icon, color: AppColors.primary, size: 15),
              ),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  title,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    color: AppColors.primaryDark,
                    letterSpacing: 0.4,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: _buildSplitStatBox(
                  label: leftLabel,
                  count: leftCount,
                  amount: leftAmount,
                  trailingIcon: leftIcon,
                  onTap: onLeftTap,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: _buildSplitStatBox(
                  label: rightLabel,
                  count: rightCount,
                  amount: rightAmount,
                  trailingIcon: rightIcon,
                  onTap: onRightTap,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildSplitStatBox({
    required String label,
    required String count,
    String? amount,
    IconData? trailingIcon,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: AppColors.primary.withValues(alpha: 0.18), width: 0.8),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  label,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 9.5,
                    fontWeight: FontWeight.w800,
                    color: Colors.grey.shade600,
                    letterSpacing: 0.3,
                  ),
                ),
                if (trailingIcon != null)
                  Icon(trailingIcon, size: 13, color: AppColors.primary),
              ],
            ),
            const SizedBox(height: 4),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Text(
                  count,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 19,
                    fontWeight: FontWeight.w900,
                    color: AppColors.primaryDark,
                  ),
                ),
                if (amount != null)
                  Flexible(
                    child: FittedBox(
                      fit: BoxFit.scaleDown,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                        decoration: BoxDecoration(
                          color: const Color(0xFFE8F5E9),
                          borderRadius: BorderRadius.circular(7),
                          border: Border.all(color: const Color(0xFFA5D6A7), width: 0.8),
                        ),
                        child: Text(
                          amount,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w800,
                            color: const Color(0xFF1B5E20),
                          ),
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCompactDualCard({
    required String title,
    required IconData icon,
    required String leftLabel,
    required String leftCount,
    required VoidCallback onLeftTap,
    required String rightLabel,
    required String rightCount,
    required VoidCallback onRightTap,
  }) {
    return Container(
      height: 102,
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            AppColors.primary.withValues(alpha: 0.11),
            AppColors.primary.withValues(alpha: 0.04),
          ],
        ),
        border: Border.all(color: AppColors.primary.withValues(alpha: 0.35), width: 0.8),
        borderRadius: BorderRadius.circular(16),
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
                child: Icon(icon, color: AppColors.primary, size: 14),
              ),
              const SizedBox(width: 5),
              Expanded(
                child: Text(
                  title,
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
              Expanded(
                child: _buildCompactMiniBox(
                  label: leftLabel,
                  count: leftCount,
                  onTap: onLeftTap,
                ),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: _buildCompactMiniBox(
                  label: rightLabel,
                  count: rightCount,
                  onTap: onRightTap,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildCompactMiniBox({
    required String label,
    required String count,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 5, horizontal: 6),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(9),
          border: Border.all(color: AppColors.primary.withValues(alpha: 0.18), width: 0.8),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.kumbhSans(
                fontSize: 8.5,
                fontWeight: FontWeight.w800,
                color: Colors.grey.shade600,
              ),
            ),
            const SizedBox(height: 1),
            Text(
              count,
              style: GoogleFonts.kumbhSans(
                fontSize: 16,
                fontWeight: FontWeight.w900,
                color: AppColors.primaryDark,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMonthlyMeetingsCard({
    required BuildContext context,
    required int total,
    required int present,
    required int substitute,
    required int absent,
    required int medical,
    required int pct,
    required String joinBadge,
  }) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: () => AppLoader.navigateWithLoader(
        context: context,
        message: "Opening Admin Events, please wait...",
        page: const NotificationScreen(),
      ),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [
              AppColors.primary.withValues(alpha: 0.12),
              AppColors.primary.withValues(alpha: 0.04),
            ],
          ),
          border: Border.all(color: AppColors.primary.withValues(alpha: 0.35), width: 0.8),
          borderRadius: BorderRadius.circular(16),
        ),
        child: Column(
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
                    Icons.event_available_rounded,
                    color: AppColors.primary,
                    size: 15,
                  ),
                ),
                const SizedBox(width: 7),
                Expanded(
                  child: Text(
                    "MONTHLY MEETINGS",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w800,
                      color: AppColors.primaryDark,
                      letterSpacing: 0.4,
                    ),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                if (joinBadge.isNotEmpty) ...[
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: Colors.grey.shade300),
                    ),
                    child: Text(
                      joinBadge,
                      style: GoogleFonts.kumbhSans(
                        fontSize: 9,
                        fontWeight: FontWeight.w700,
                        color: Colors.grey.shade700,
                      ),
                    ),
                  ),
                  const SizedBox(width: 6),
                ],
                if (total > 0)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                    decoration: BoxDecoration(
                      color: pct >= 75
                          ? const Color(0xFFE8F5E9)
                          : const Color(0xFFFFF8E1),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: pct >= 75
                            ? const Color(0xFFA5D6A7)
                            : const Color(0xFFFFE082),
                      ),
                    ),
                    child: Text(
                      "$pct%",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 9.5,
                        fontWeight: FontWeight.w800,
                        color: pct >= 75
                            ? const Color(0xFF2E7D32)
                            : const Color(0xFFB45309),
                      ),
                    ),
                  ),
                const SizedBox(width: 2),
                Icon(Icons.chevron_right_rounded, size: 18, color: AppColors.primaryDark),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: _buildMeetingStatPill(
                    label: "TOTAL",
                    value: "$total",
                    bg: Colors.white,
                    border: Colors.grey.shade300,
                    labelColor: Colors.grey.shade700,
                    valueColor: AppColors.primaryDark,
                    onTap: () => AppLoader.navigateWithLoader(
                      context: context,
                      message: "Opening Admin Events, please wait...",
                      page: const NotificationScreen(
                        initialTabIndex: 0,
                        initialAdminFilter: "All",
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildMeetingStatPill(
                    label: "PRESENT",
                    value: "$present",
                    bg: const Color(0xFFE8F5E9),
                    border: const Color(0xFFA5D6A7),
                    labelColor: const Color(0xFF2E7D32),
                    valueColor: const Color(0xFF1B5E20),
                    onTap: () => AppLoader.navigateWithLoader(
                      context: context,
                      message: "Opening Present Meetings, please wait...",
                      page: const NotificationScreen(
                        initialTabIndex: 0,
                        initialAdminFilter: "Present",
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildMeetingStatPill(
                    label: "ABSENT",
                    value: "$absent",
                    bg: const Color(0xFFFFEBEE),
                    border: const Color(0xFFFFCDD2),
                    labelColor: const Color(0xFFC62828),
                    valueColor: const Color(0xFFB71C1C),
                    onTap: () => AppLoader.navigateWithLoader(
                      context: context,
                      message: "Opening Absent Meetings, please wait...",
                      page: const NotificationScreen(
                        initialTabIndex: 0,
                        initialAdminFilter: "Absent",
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: _buildMeetingStatPill(
                    label: "SUBSTITUTE",
                    value: "$substitute",
                    bg: const Color(0xFFFFF8E1),
                    border: const Color(0xFFFFE082),
                    labelColor: const Color(0xFFB45309),
                    valueColor: const Color(0xFF92400E),
                    onTap: () => AppLoader.navigateWithLoader(
                      context: context,
                      message: "Opening Substitute Meetings, please wait...",
                      page: const NotificationScreen(
                        initialTabIndex: 0,
                        initialAdminFilter: "Substitute",
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _buildMeetingStatPill(
                    label: "MEDICAL EMERGENCY",
                    value: "$medical",
                    bg: const Color(0xFFE0F2FE),
                    border: const Color(0xFFBAE6FD),
                    labelColor: const Color(0xFF0369A1),
                    valueColor: const Color(0xFF075985),
                    onTap: () => AppLoader.navigateWithLoader(
                      context: context,
                      message: "Opening Medical Emergency Meetings, please wait...",
                      page: const NotificationScreen(
                        initialTabIndex: 0,
                        initialAdminFilter: "Medical Emergency",
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMeetingStatPill({
    required String label,
    required String value,
    required Color bg,
    required Color border,
    required Color labelColor,
    required Color valueColor,
    VoidCallback? onTap,
  }) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: border, width: 0.9),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              style: GoogleFonts.kumbhSans(
                fontSize: 9,
                fontWeight: FontWeight.w800,
                color: labelColor,
                letterSpacing: 0.3,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              value,
              style: GoogleFonts.kumbhSans(
                fontSize: 17,
                fontWeight: FontWeight.w900,
                color: valueColor,
              ),
            ),
          ],
        ),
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

class CustomDrawerWidget extends StatelessWidget {
  const CustomDrawerWidget({super.key});

  @override
  Widget build(BuildContext context) {
    final HomeController controller = Get.isRegistered<HomeController>()
        ? Get.find<HomeController>()
        : Get.put(HomeController());

    return Obx(() {
      final name = controller.userName.value.trim();
      final email = controller.userEmail.value.trim();
      final img = controller.profileImageUrl.value.trim();

      return CustomDrawer(
        userName: name.isNotEmpty ? name : "BLF Member",
        userEmail: email.isNotEmpty ? email : null,
        userImageUrl: img.isNotEmpty ? img : null,
      );
    });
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
              _QuickActionItem(
                icon: Icons.support_agent_rounded,
                label: "Support Query",
                route: SupportQueriesScreen(),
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
          final String actualStatus = (rawMeeting["actual_status"] ?? event["actual_status"] ?? "").toString().trim();
          final String attendExtra = (rawMeeting["attend_remark"] ?? rawMeeting["attend"] ?? "").toString().trim();
          final String lowerAttend = attendStatus.toLowerCase();
          final String lowerActual = actualStatus.toLowerCase();
          final bool hasActual = actualStatus.isNotEmpty && actualStatus != "0" && lowerActual != "pending";
          final bool isNoShow = lowerActual == "no-show" || lowerActual == "no show" || lowerAttend == "no-show" || lowerAttend == "no show";
          final String effectiveStatus = hasActual ? actualStatus : attendStatus;
          final String effectiveLower = effectiveStatus.toLowerCase();
          final bool isEffectivePresent = effectiveLower == "present" || effectiveLower == "attended";
          final bool isEffectiveAbsent = effectiveLower == "absent" || effectiveLower == "uninformed absent";
          final bool isEffectiveMedical = effectiveLower == "medical emergency" || effectiveLower == "excused absent";
          final bool isMarked = hasActual || (attendStatus.isNotEmpty && attendStatus != "0" && lowerAttend != "pending");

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
                            color: isNoShow
                                ? const Color(0xFF1F2937)
                                : isEffectivePresent
                                    ? const Color(0xFFE8F5E9)
                                    : isEffectiveAbsent
                                        ? const Color(0xFFFFEBEE)
                                        : isEffectiveMedical
                                            ? const Color(0xFFE0F2FE)
                                            : const Color(0xFFFFF8E1),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(
                              color: isNoShow
                                  ? const Color(0xFF374151)
                                  : isEffectivePresent
                                      ? const Color(0xFFC8E6C9)
                                      : isEffectiveAbsent
                                          ? const Color(0xFFFFCDD2)
                                          : isEffectiveMedical
                                              ? const Color(0xFFBAE6FD)
                                              : const Color(0xFFFFECB3),
                            ),
                          ),
                          child: Row(
                            children: [
                              Icon(
                                isNoShow
                                    ? Icons.warning_amber_rounded
                                    : isEffectivePresent
                                        ? Icons.check_circle_rounded
                                        : isEffectiveAbsent
                                            ? Icons.cancel_rounded
                                            : isEffectiveMedical
                                                ? Icons.medical_services_rounded
                                                : Icons.person_add_rounded,
                                size: 14,
                                color: isNoShow
                                    ? const Color(0xFFFCA5A5)
                                    : isEffectivePresent
                                        ? const Color(0xFF2E7D32)
                                        : isEffectiveAbsent
                                            ? const Color(0xFFC62828)
                                            : isEffectiveMedical
                                                ? const Color(0xFF0369A1)
                                                : const Color(0xFFF57F17),
                              ),
                              const SizedBox(width: 6),
                              Expanded(
                                child: Text(
                                  isNoShow
                                      ? "Status: No-Show (Marked by Admin)"
                                      : attendExtra.isNotEmpty
                                          ? "$effectiveStatus ($attendExtra)"
                                          : "Status: $effectiveStatus",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 11,
                                    fontWeight: FontWeight.bold,
                                    color: isNoShow
                                        ? Colors.white
                                        : isEffectivePresent
                                            ? const Color(0xFF2E7D32)
                                            : isEffectiveAbsent
                                                ? const Color(0xFFC62828)
                                                : isEffectiveMedical
                                                    ? const Color(0xFF0369A1)
                                                    : const Color(0xFFF57F17),
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      if (!isNoShow && !hasActual) ...[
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
                    ],
                  ),
                ] else ...[
                  // Action Buttons Grid: Present | Absent / Substitute | Medical Emergency
                  Column(
                    children: [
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
                        ],
                      ),
                      const SizedBox(height: 6),
                      Row(
                        children: [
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
                          const SizedBox(width: 6),

                          // Medical Emergency Button
                          Expanded(
                            child: SizedBox(
                              height: 34,
                              child: OutlinedButton.icon(
                                onPressed: () => _showMedicalEmergencyDialog(context, homeController, sno),
                                style: OutlinedButton.styleFrom(
                                  side: const BorderSide(color: Color(0xFF0369A1), width: 1.2),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  padding: EdgeInsets.zero,
                                ),
                                icon: const Icon(Icons.medical_services_rounded, color: Color(0xFF0369A1), size: 14),
                                label: Text(
                                  "Medical Emergency",
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.bold,
                                    color: const Color(0xFF0369A1),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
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
            ListTile(
              leading: const Icon(Icons.medical_services_rounded, color: Color(0xFF0369A1)),
              title: const Text("Medical Emergency"),
              onTap: () {
                Navigator.pop(ctx);
                _showMedicalEmergencyDialog(context, controller, sno);
              },
            ),
          ],
        ),
      ),
    );
  }

  void _showMedicalEmergencyDialog(BuildContext context, HomeController controller, int sno) {
    final TextEditingController noteController = TextEditingController();

    showDialog(
      context: context,
      builder: (dialogCtx) {
        return AlertDialog(
          title: const Text("Medical Emergency"),
          content: TextField(
            controller: noteController,
            maxLines: 2,
            decoration: const InputDecoration(
              hintText: "Optional note (e.g., family/health reason)...",
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx),
              child: const Text("Cancel"),
            ),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF0369A1)),
              onPressed: () {
                Navigator.pop(dialogCtx);
                controller.markAttendance(
                  sno: sno,
                  status: "Medical Emergency",
                  attend: noteController.text.trim(),
                );
              },
              child: const Text("Submit", style: TextStyle(color: Colors.white)),
            ),
          ],
        );
      },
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
