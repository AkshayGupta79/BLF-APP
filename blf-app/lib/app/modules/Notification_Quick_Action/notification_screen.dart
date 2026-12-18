import 'package:blf/app/modules/home/home_controller.dart';
import 'package:blf/app/services/notification_helper_service.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';
import 'notification_controller.dart';

class NotificationScreen extends StatefulWidget {
  final int initialTabIndex;
  final String initialAdminFilter;

  const NotificationScreen({
    super.key,
    this.initialTabIndex = 0,
    this.initialAdminFilter = "All",
  });

  @override
  State<NotificationScreen> createState() => _NotificationScreenState();
}

class _NotificationScreenState extends State<NotificationScreen> {
  final NotificationController controller = Get.put(NotificationController());

  @override
  void initState() {
    super.initState();
    controller.selectedTabIndex.value = widget.initialTabIndex;
    controller.adminStatusFilter.value = widget.initialAdminFilter;
    controller.resetVisibleCount();
    final hasCached = controller.adminNotifications.isNotEmpty ||
        controller.personalNotifications.isNotEmpty;
    controller.loadNotifications(silent: hasCached);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey.shade50,
      appBar: const CustomAppBar(title: "Events & Notifications", showBackButton: true),
      body: Column(
        children: [
          const SizedBox(height: 12),
          // Category Selector Tabs
          Obx(() => Container(
                margin: const EdgeInsets.symmetric(horizontal: 16),
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: Colors.grey.shade200,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Row(
                  children: [
                    _buildTab(
                      index: 0,
                      label: "Admin Events",
                      icon: Icons.admin_panel_settings_rounded,
                      count: controller.adminNotifications.length,
                    ),
                    _buildTab(
                      index: 1,
                      label: "Personal Events",
                      icon: Icons.person_rounded,
                      count: controller.personalNotifications.length,
                    ),
                  ],
                ),
              )),
          const SizedBox(height: 10),

          // Status Filter Pills for Admin Events
          Obx(() {
            if (controller.selectedTabIndex.value != 0) {
              return const SizedBox.shrink();
            }

            final selected = controller.adminStatusFilter.value;
            return SizedBox(
              height: 36,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 16),
                itemCount: NotificationController.adminFilterOptions.length,
                separatorBuilder: (_, __) => const SizedBox(width: 8),
                itemBuilder: (_, idx) {
                  final filter = NotificationController.adminFilterOptions[idx];
                  final count = controller.countAdminByFilter(filter);
                  final isSelected = selected == filter;

                  Color activeBg = AppColors.primaryDark;
                  Color activeBorder = AppColors.primaryDark;
                  if (filter == "Present") {
                    activeBg = const Color(0xFF2E7D32);
                    activeBorder = const Color(0xFF2E7D32);
                  } else if (filter == "Absent") {
                    activeBg = const Color(0xFFC62828);
                    activeBorder = const Color(0xFFC62828);
                  } else if (filter == "Substitute") {
                    activeBg = const Color(0xFFB45309);
                    activeBorder = const Color(0xFFB45309);
                  } else if (filter == "Medical Emergency") {
                    activeBg = const Color(0xFF0369A1);
                    activeBorder = const Color(0xFF0369A1);
                  }

                  return GestureDetector(
                    onTap: () => controller.setAdminFilter(filter),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 180),
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                      decoration: BoxDecoration(
                        color: isSelected ? activeBg : Colors.white,
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: isSelected ? activeBorder : Colors.grey.shade300,
                          width: 1,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            filter,
                            style: GoogleFonts.kumbhSans(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: isSelected ? Colors.white : Colors.grey.shade800,
                            ),
                          ),
                          const SizedBox(width: 5),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                            decoration: BoxDecoration(
                              color: isSelected
                                  ? Colors.white.withValues(alpha: 0.22)
                                  : Colors.grey.shade100,
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text(
                              "$count",
                              style: GoogleFonts.kumbhSans(
                                fontSize: 10.5,
                                fontWeight: FontWeight.w800,
                                color: isSelected ? Colors.white : Colors.grey.shade700,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
            );
          }),
          Obx(() => controller.selectedTabIndex.value == 0
              ? const SizedBox(height: 8)
              : const SizedBox.shrink()),

          // Sub-Tab Filter Pills for Personal Events
          Obx(() {
            if (controller.selectedTabIndex.value != 1) {
              return const SizedBox.shrink();
            }

            return Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 10),
              child: Container(
                padding: const EdgeInsets.all(3),
                decoration: BoxDecoration(
                  color: Colors.grey.shade200,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: _buildSubTab(
                        index: 0,
                        label: "Received Punch Data",
                        icon: Icons.mark_email_unread_rounded,
                        count: controller.receivedPunchNotifications.length,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: _buildSubTab(
                        index: 1,
                        label: "My Created Events",
                        icon: Icons.event_available_rounded,
                        count: controller.selfCreatedNotifications.length,
                      ),
                    ),
                  ],
                ),
              ),
            );
          }),

          // Clear Read Punch Notifications Action Bar
          Obx(() {
            final isRxPunchTab = controller.selectedTabIndex.value == 1 &&
                controller.personalSubTabIndex.value == 0;
            final hasRead = controller.receivedPunchNotifications.any((item) => item["user_seen"]?.toString() == "1");

            if (!isRxPunchTab || !hasRead) return const SizedBox.shrink();

            return Padding(
              padding: const EdgeInsets.fromLTRB(20, 0, 20, 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    "Showing received punch updates",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                      color: Colors.grey.shade600,
                    ),
                  ),
                  InkWell(
                    onTap: () => _confirmClearAllRead(context),
                    borderRadius: BorderRadius.circular(8),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.clear_all_rounded, size: 16, color: Colors.red.shade700),
                          const SizedBox(width: 4),
                          Text(
                            "Clear Read",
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
              ),
            );
          }),

          // Main List View
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => controller.loadNotifications(),
              color: AppColors.primary,
              child: Obx(() {
                if (controller.isLoading.value) {
                  return const Center(child: CircularProgressIndicator());
                }

                final List<Map<String, dynamic>> activeList;
                if (controller.selectedTabIndex.value == 0) {
                  activeList = controller.filteredAdminNotifications;
                } else {
                  activeList = controller.personalSubTabIndex.value == 0
                      ? controller.receivedPunchNotifications
                      : controller.selfCreatedNotifications;
                }

                if (activeList.isEmpty) {
                  final isPersonalRxTab = controller.selectedTabIndex.value == 1 && controller.personalSubTabIndex.value == 0;
                  final activeFilter = controller.adminStatusFilter.value;

                  String emptyTitle = activeFilter != "All"
                      ? "No $activeFilter Events found"
                      : "No Admin Events found";
                  String emptySub = activeFilter != "All"
                      ? "Try selecting 'All' to view all admin events"
                      : "Events created by Admin will appear here";
                  IconData emptyIcon = Icons.admin_panel_settings_outlined;

                  if (controller.selectedTabIndex.value == 1) {
                    if (isPersonalRxTab) {
                      emptyTitle = "No Received Punch Data";
                      emptySub = "BAC, Referral & Appreciation notifications received will appear here";
                      emptyIcon = Icons.inbox_outlined;
                    } else {
                      emptyTitle = "No Created Events found";
                      emptySub = "Personal events created by you will appear here";
                      emptyIcon = Icons.event_note_outlined;
                    }
                  }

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
                                emptyIcon,
                                size: 52,
                                color: Colors.grey.shade400,
                              ),
                              const SizedBox(height: 12),
                              Text(
                                emptyTitle,
                                style: GoogleFonts.kumbhSans(
                                  color: Colors.grey.shade600,
                                  fontSize: 15,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                emptySub,
                                style: GoogleFonts.kumbhSans(
                                  color: Colors.grey.shade400,
                                  fontSize: 13,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  );
                }

                final displayCount = activeList.length < controller.visibleCount.value
                    ? activeList.length
                    : controller.visibleCount.value;

                return NotificationListener<ScrollNotification>(
                  onNotification: (ScrollNotification scrollInfo) {
                    if (scrollInfo.metrics.pixels >= scrollInfo.metrics.maxScrollExtent - 200) {
                      if (controller.visibleCount.value < activeList.length) {
                        controller.loadMore();
                      }
                    }
                    return false;
                  },
                  child: ListView.builder(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                    itemCount: displayCount,
                    physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                    itemBuilder: (context, index) {
                    final item = activeList[index];
                  final isAdmin = NotificationController.isAdminEvent(item);
                  final isSeen = (item["user_seen"]?.toString() == "1");

                  return GestureDetector(
                    onTap: () async {
                      await NotificationHelperService.routeNotificationTap(context, item);
                      // Silent refresh — preserves list, no spinner flash
                      controller.loadNotifications(silent: true);
                    },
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
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // Top Category Header Badge
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: isAdmin
                                          ? const Color(0xFF1A237E).withValues(alpha: 0.08) // Navy Blue
                                          : const Color(0xFF2E7D32).withValues(alpha: 0.08), // Emerald Green
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(
                                        color: isAdmin
                                            ? const Color(0xFF1A237E).withValues(alpha: 0.3)
                                            : const Color(0xFF2E7D32).withValues(alpha: 0.3),
                                        width: 1,
                                      ),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(
                                          isAdmin ? Icons.verified_rounded : Icons.person_rounded,
                                          size: 13,
                                          color: isAdmin ? const Color(0xFF1A237E) : const Color(0xFF2E7D32),
                                        ),
                                        const SizedBox(width: 4),
                                        Text(
                                          isAdmin ? "Created by Admin" : "Personal Event",
                                          style: GoogleFonts.kumbhSans(
                                            fontSize: 11,
                                            fontWeight: FontWeight.w700,
                                            color: isAdmin ? const Color(0xFF1A237E) : const Color(0xFF2E7D32),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 6),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: isSeen ? Colors.grey.shade100 : Colors.red.shade50,
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(
                                        color: isSeen ? Colors.grey.shade300 : Colors.red.shade300,
                                        width: 1,
                                      ),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(
                                          isSeen ? Icons.check_circle_outline_rounded : Icons.mark_email_unread_rounded,
                                          size: 12,
                                          color: isSeen ? Colors.grey.shade700 : Colors.red.shade700,
                                        ),
                                        const SizedBox(width: 4),
                                        Text(
                                          isSeen ? "READ" : "UNREAD",
                                          style: GoogleFonts.kumbhSans(
                                            fontSize: 10,
                                            fontWeight: FontWeight.w800,
                                            color: isSeen ? Colors.grey.shade700 : Colors.red.shade700,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  if (isAdmin) ...[
                                    Builder(
                                      builder: (_) {
                                        final rawActual = (item["actual_status"] ?? "").toString().trim();
                                        final lowerActual = rawActual.toLowerCase();
                                        final bool hasActual = rawActual.isNotEmpty && rawActual != "0" && lowerActual != "pending";
                                        final rawAttend = hasActual
                                            ? rawActual
                                            : (item["attend_status"] ?? "").toString().trim();
                                        final lower = rawAttend.toLowerCase();
                                        if (rawAttend.isEmpty || rawAttend == "0" || lower == "pending") {
                                          return const SizedBox.shrink();
                                        }
                                        final isNoShow = lower == "no-show" || lower == "no show";
                                        final isPresent = lower == "present" || lower == "attended";
                                        final isAbsent = lower == "absent" || lower == "uninformed absent";
                                        final isMedical = lower == "medical emergency" || lower == "excused absent";

                                        final bgColor = isNoShow
                                            ? const Color(0xFF1F2937)
                                            : isPresent
                                                ? const Color(0xFFE8F5E9)
                                                : isAbsent
                                                    ? const Color(0xFFFFEBEE)
                                                    : isMedical
                                                        ? const Color(0xFFE0F2FE)
                                                        : const Color(0xFFFFF8E1);
                                        final borderColor = isNoShow
                                            ? const Color(0xFF374151)
                                            : isPresent
                                                ? const Color(0xFFA5D6A7)
                                                : isAbsent
                                                    ? const Color(0xFFFFCDD2)
                                                    : isMedical
                                                        ? const Color(0xFFBAE6FD)
                                                        : const Color(0xFFFFECB3);
                                        final textColor = isNoShow
                                            ? Colors.white
                                            : isPresent
                                                ? const Color(0xFF2E7D32)
                                                : isAbsent
                                                    ? const Color(0xFFC62828)
                                                    : isMedical
                                                        ? const Color(0xFF0369A1)
                                                        : const Color(0xFFF57F17);

                                        return Container(
                                          margin: const EdgeInsets.only(left: 6),
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                          decoration: BoxDecoration(
                                            color: bgColor,
                                            borderRadius: BorderRadius.circular(8),
                                            border: Border.all(color: borderColor, width: 1),
                                          ),
                                          child: Text(
                                            isNoShow ? "NO-SHOW" : rawAttend.toUpperCase(),
                                            style: GoogleFonts.kumbhSans(
                                              fontSize: 10,
                                              fontWeight: FontWeight.w800,
                                              color: textColor,
                                            ),
                                          ),
                                        );
                                      },
                                    ),
                                  ],
                                ],
                              ),
                              Flexible(
                                child: FittedBox(
                                  fit: BoxFit.scaleDown,
                                  alignment: Alignment.centerRight,
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Text(
                                        item["notification_push_date"] ?? "",
                                        style: GoogleFonts.kumbhSans(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w500,
                                          color: Colors.grey.shade500,
                                        ),
                                      ),
                                      if (!isAdmin) ...[
                                        const SizedBox(width: 2),
                                        PopupMenuButton<String>(
                                          padding: EdgeInsets.zero,
                                          constraints: const BoxConstraints(),
                                          icon: Icon(Icons.more_vert_rounded, size: 18, color: Colors.grey.shade600),
                                          onSelected: (value) async {
                                            if (value == 'edit') {
                                              _showEditModal(context, item);
                                            } else if (value == 'delete') {
                                              _confirmDelete(context, item);
                                            }
                                          },
                                          itemBuilder: (context) {
                                            final isPunch = NotificationController.isReceivedPunchData(item);
                                            return [
                                              if (!isPunch)
                                                const PopupMenuItem(
                                                  value: 'edit',
                                                  child: Row(
                                                    children: [
                                                      Icon(Icons.edit_outlined, size: 16, color: AppColors.primary),
                                                      SizedBox(width: 8),
                                                      Text("Update Event"),
                                                    ],
                                                  ),
                                                ),
                                              PopupMenuItem(
                                                value: 'delete',
                                                child: Row(
                                                  children: [
                                                    const Icon(Icons.delete_outline, size: 16, color: Colors.red),
                                                    const SizedBox(width: 8),
                                                    Text(
                                                      isPunch ? "Remove Notification" : "Remove Event",
                                                      style: const TextStyle(color: Colors.red),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                            ];
                                          },
                                        ),
                                      ],
                                    ],
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),

                          // Event Details Row
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: AppColors.primary.withValues(alpha: 0.1),
                                  shape: BoxShape.circle,
                                ),
                                child: Icon(
                                  isAdmin ? Icons.event_available_rounded : Icons.event_note_rounded,
                                  color: AppColors.primary,
                                  size: 22,
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      item["notification_title"] ?? "",
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 15,
                                        fontWeight: FontWeight.w700,
                                        color: Colors.black87,
                                      ),
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      (item["notification_detail"] ?? "")
                                          .replaceAll(r'\r\n', ' ')
                                          .replaceAll(r'\n', ' ')
                                          .replaceAll('\r\n', ' ')
                                          .replaceAll('\r', ' ')
                                          .trim(),
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 12,
                                        fontWeight: FontWeight.w400,
                                        color: Colors.grey.shade600,
                                      ),
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: 8),
                              Icon(
                                Icons.arrow_forward_ios_rounded,
                                size: 14,
                                color: Colors.grey.shade400,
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

  Widget _buildTab({
    required int index,
    required String label,
    required IconData icon,
    required int count,
  }) {
    final isSelected = controller.selectedTabIndex.value == index;
    return Expanded(
      child: GestureDetector(
        onTap: () => controller.changeTab(index),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          padding: const EdgeInsets.symmetric(vertical: 10),
          decoration: BoxDecoration(
            color: isSelected ? AppColors.primary : Colors.transparent,
            borderRadius: BorderRadius.circular(10),
            boxShadow: isSelected
                ? [
                    BoxShadow(
                      color: AppColors.primary.withValues(alpha: 0.25),
                      blurRadius: 6,
                      offset: const Offset(0, 2),
                    )
                  ]
                : [],
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                icon,
                size: 16,
                color: isSelected ? Colors.white : Colors.grey.shade700,
              ),
              const SizedBox(width: 6),
              Text(
                label,
                style: GoogleFonts.kumbhSans(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: isSelected ? Colors.white : Colors.grey.shade800,
                ),
              ),
              if (count > 0) ...[
                const SizedBox(width: 6),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                    color: isSelected ? Colors.white.withValues(alpha: 0.25) : Colors.grey.shade300,
                    shape: BoxShape.circle,
                  ),
                  child: Text(
                    "$count",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: isSelected ? Colors.white : Colors.grey.shade800,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSubTab({
    required int index,
    required String label,
    required IconData icon,
    required int count,
  }) {
    final isSelected = controller.personalSubTabIndex.value == index;

    return GestureDetector(
      onTap: () => controller.changePersonalSubTab(index),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 8),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFF0F382C) : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.12),
                    blurRadius: 4,
                    offset: const Offset(0, 2),
                  )
                ]
              : [],
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 14,
              color: isSelected ? Colors.white : Colors.grey.shade700,
            ),
            const SizedBox(width: 6),
            Flexible(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.kumbhSans(
                  fontSize: 11.5,
                  fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                  color: isSelected ? Colors.white : Colors.grey.shade800,
                ),
              ),
            ),
            if (count > 0) ...[
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: isSelected ? Colors.white.withValues(alpha: 0.25) : Colors.grey.shade300,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  "$count",
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: isSelected ? Colors.white : Colors.grey.shade800,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  void _confirmDelete(BuildContext context, Map<String, dynamic> item) {
    final isPunch = NotificationController.isReceivedPunchData(item);
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(isPunch ? "Remove Notification" : "Remove Personal Event"),
        content: Text(isPunch
            ? "Are you sure you want to remove this notification?"
            : "Are you sure you want to remove '${item["notification_title"] ?? "this event"}'?"),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text("Cancel"),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () async {
              Navigator.pop(ctx);
              final notificationId = item["sno"];
              final success = await controller.deletePersonalEvent(notificationId);
              if (success) {
                try {
                  if (Get.isRegistered<HomeController>()) {
                    Get.find<HomeController>().loadUpcomingEvents();
                  }
                } catch (_) {}
                Get.snackbar(
                  "Success",
                  isPunch
                      ? "Notification removed successfully"
                      : "Personal event removed successfully",
                  backgroundColor: Colors.green,
                  colorText: Colors.white,
                );
              } else {
                Get.snackbar("Error", "Failed to remove event",
                    backgroundColor: Colors.red, colorText: Colors.white);
              }
            },
            child: const Text("Remove", style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  void _confirmClearAllRead(BuildContext context) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Text("Clear Read Notifications"),
        content: const Text(
            "Are you sure you want to clear all read received punch notifications?"),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text("Cancel"),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () async {
              Navigator.pop(ctx);
              final success = await controller.clearAllReceivedPunchNotifications();
              if (success) {
                Get.snackbar(
                  "Cleared",
                  "Read punch notifications cleared successfully",
                  backgroundColor: Colors.green,
                  colorText: Colors.white,
                );
              } else {
                Get.snackbar(
                  "Error",
                  "Failed to clear notifications",
                  backgroundColor: Colors.red,
                  colorText: Colors.white,
                );
              }
            },
            child: const Text("Clear All", style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  void _showEditModal(BuildContext context, Map<String, dynamic> item) {
    final titleController = TextEditingController(text: item["notification_title"] ?? "");
    final detailController = TextEditingController(text: item["notification_detail"] ?? "");
    final dateController = TextEditingController(text: item["notification_push_date"] ?? "");
    String selectedType = (item["notification_type"] ?? "yearly").toString().toLowerCase();
    if (selectedType != "once" && selectedType != "yearly") selectedType = "yearly";

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (context, setModalState) => Padding(
          padding: EdgeInsets.only(
            top: 20,
            left: 20,
            right: 20,
            bottom: MediaQuery.of(context).viewInsets.bottom + 20,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                "Update Personal Event",
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 16),
              TextField(
                controller: titleController,
                decoration: InputDecoration(
                  labelText: "Title",
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: detailController,
                maxLines: 3,
                decoration: InputDecoration(
                  labelText: "Detail",
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: dateController,
                readOnly: true,
                onTap: () async {
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: DateTime.now(),
                    firstDate: DateTime(2000),
                    lastDate: DateTime(2100),
                  );
                  if (picked != null) {
                    final formatted = "${picked.year}-${picked.month.toString().padLeft(2, '0')}-${picked.day.toString().padLeft(2, '0')}";
                    setModalState(() {
                      dateController.text = formatted;
                    });
                  }
                },
                decoration: InputDecoration(
                  labelText: "Push Date (YYYY-MM-DD)",
                  suffixIcon: const Icon(Icons.calendar_today),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: selectedType,
                decoration: InputDecoration(
                  labelText: "Repeat Type",
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
                items: const [
                  DropdownMenuItem(value: "once", child: Text("Repeated Once")),
                  DropdownMenuItem(value: "yearly", child: Text("Repeated Yearly")),
                ],
                onChanged: (val) {
                  if (val != null) {
                    setModalState(() {
                      selectedType = val;
                    });
                  }
                },
              ),
              const SizedBox(height: 20),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  onPressed: () async {
                    if (titleController.text.trim().isEmpty || detailController.text.trim().isEmpty) {
                      Get.snackbar("Required", "Please enter title and detail");
                      return;
                    }
                    Navigator.pop(ctx);
                    final notificationId = item["sno"];
                    final success = await controller.updatePersonalEvent(
                      notificationId: notificationId,
                      title: titleController.text.trim(),
                      detail: detailController.text.trim(),
                      pushDate: dateController.text.trim(),
                      type: selectedType,
                    );
                    if (success) {
                      try {
                        if (Get.isRegistered<HomeController>()) {
                          Get.find<HomeController>().loadUpcomingEvents();
                        }
                      } catch (_) {}
                      Get.snackbar("Success", "Personal event updated successfully",
                          backgroundColor: Colors.green, colorText: Colors.white);
                    } else {
                      Get.snackbar("Error", "Failed to update event",
                          backgroundColor: Colors.red, colorText: Colors.white);
                    }
                  },
                  child: const Text("Save Changes", style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
