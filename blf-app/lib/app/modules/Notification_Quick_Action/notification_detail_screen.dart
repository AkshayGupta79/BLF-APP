import 'package:blf/utils/app_loader.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_api.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_controller.dart';
import 'package:blf/app/modules/home/home_controller.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:flutter/material.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:url_launcher/url_launcher.dart';

class NotificationDetailScreen extends StatefulWidget {
  final Map<String, dynamic> data;
  final bool isModal;

  const NotificationDetailScreen({
    super.key,
    required this.data,
    this.isModal = false,
  });

  /// Dedicated Full-Screen Page Navigation with 1.2s Loader
  static Future<void> show(BuildContext context, Map<String, dynamic> data) async {
    await AppLoader.navigateWithLoader(
      context: context,
      message: "Loading event information...",
      page: NotificationDetailScreen(data: data, isModal: false),
    );
  }

  @override
  State<NotificationDetailScreen> createState() =>
      _NotificationDetailScreenState();
}

class _NotificationDetailScreenState extends State<NotificationDetailScreen> {
  late String _attendStatus;
  late String _attendRemark;
  late String _actualStatus;
  late String _actualUpdatedAt;
  bool _isUpdatingAttendance = false;

  @override
  void initState() {
    super.initState();
    _attendStatus = (widget.data["attend_status"] ?? "").toString().trim();
    _attendRemark =
        (widget.data["attend_remark"] ?? widget.data["attend"] ?? "")
            .toString()
            .trim();
    _actualStatus = (widget.data["actual_status"] ?? "").toString().trim();
    _actualUpdatedAt =
        (widget.data["actual_updated_at"] ?? "").toString().trim();
    _markNotificationRead();
  }

  Future<void> _markNotificationRead() async {
    if (widget.data["user_seen"]?.toString() == "1") return;
    try {
      String? userId = AppSession.userSno;
      if (userId == null || userId.isEmpty) {
        final user = await HomeApi.fetchUser();
        userId = user["sno"]?.toString();
      }
      final notificationId = widget.data["sno"];
      if (userId == null || userId.isEmpty || notificationId == null) return;

      final success = await NotificationApi.processNotification(
        userId: userId,
        notificationId: notificationId,
      );

      // Refresh bell badge count immediately after marking read
      if (success && Get.isRegistered<NotificationController>()) {
        Get.find<NotificationController>().loadNotifications(silent: true);
      }
    } catch (e) {
    }
  }

  @override
  Widget build(BuildContext context) {
    final type = (widget.data["notification_type"] ?? "ONCE").toString();
    final title = (widget.data["notification_title"] ?? "Event Detail").toString();
    final pushDate = (widget.data["notification_push_date"] ?? widget.data["date"] ?? "").toString();

    final String detailRaw = (widget.data["notification_detail"] ?? "").toString().trim();
    String locationVal = (widget.data["location"] ?? widget.data["meeting_address"] ?? widget.data["address"] ?? "").toString().trim();
    String timeVal = (widget.data["meeting_time"] ?? widget.data["time"] ?? widget.data["push_time"] ?? "").toString().trim();
    final String agendaVal = (widget.data["agenda"] ?? "").toString().trim();
    final String descVal = (widget.data["description"] ?? widget.data["comment"] ?? widget.data["detail"] ?? "").toString().trim();

    // Clean string-escaped \r\n in detailRaw
    String cleanedDetailText = detailRaw
        .replaceAll(r'\r\n', '\n')
        .replaceAll(r'\n', '\n')
        .replaceAll('\r\n', '\n')
        .replaceAll('\r', '\n');

    // Extract location and time if embedded inside detail text
    if (locationVal.isEmpty && cleanedDetailText.toLowerCase().contains("location")) {
      final locMatch = RegExp(r'location\s*[:\-]\s*([^|\n]+)', caseSensitive: false).firstMatch(cleanedDetailText);
      if (locMatch != null) {
        locationVal = locMatch.group(1)?.trim() ?? "";
      }
    }
    if (timeVal.isEmpty && cleanedDetailText.toLowerCase().contains("time")) {
      final timeMatch = RegExp(r'time\s*[:\-]\s*([^|\n]+)', caseSensitive: false).firstMatch(cleanedDetailText);
      if (timeMatch != null) {
        timeVal = timeMatch.group(1)?.trim() ?? "";
      }
    }

    // Clean locationVal
    if (locationVal.contains("|")) locationVal = locationVal.split("|").first.trim();
    if (locationVal.toLowerCase().contains("detail")) locationVal = locationVal.split(RegExp(r'detail', caseSensitive: false)).first.trim();

    // Clean timeVal & extract exact clock time if wrapped in a sentence
    timeVal = timeVal
        .replaceAll(r'\r', '')
        .replaceAll(r'\n', '\n')
        .replaceAll('\r', '')
        .split('\n')
        .first
        .trim();
    if (timeVal.contains("|")) timeVal = timeVal.split("|").first.trim();
    if (timeVal.toLowerCase().contains("detail")) {
      timeVal = timeVal.split(RegExp(r'detail', caseSensitive: false)).first.trim();
    }
    final amPmMatch = RegExp(
      r'\b(\d{1,2}(?::\d{2})?\s*(?:AM|PM))\b',
      caseSensitive: false,
    ).firstMatch(timeVal);
    if (amPmMatch != null) {
      timeVal = amPmMatch.group(1)!.trim().toUpperCase();
    } else {
      timeVal = timeVal.replaceFirst(RegExp(r'^[\-\:\s]+'), '').trim();
    }

    final String detail = detailRaw.isNotEmpty ? detailRaw : (descVal.isNotEmpty ? descVal : agendaVal);

    final bool isAdmin = NotificationController.isAdminEvent(widget.data);
    final bool isReceivedPunch = NotificationController.isReceivedPunchData(widget.data);

    final contentBody = SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      physics: const BouncingScrollPhysics(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
                  /// 1. HERO GRADIENT CARD
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(20),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFF0F382C), Color(0xFF1B4E3B)],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: BorderRadius.circular(20),
                      boxShadow: [
                        BoxShadow(
                          color: const Color(0xFF0F382C).withValues(alpha: 0.3),
                          blurRadius: 15,
                          offset: const Offset(0, 8),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          title,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 22,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                            height: 1.25,
                          ),
                        ),
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            /// Glowing Type Badge
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                              decoration: BoxDecoration(
                                color: const Color(0xFF2E7D32).withValues(alpha: 0.4),
                                borderRadius: BorderRadius.circular(20),
                                border: Border.all(color: const Color(0xFF4CAF50), width: 1.2),
                                boxShadow: [
                                  BoxShadow(
                                    color: const Color(0xFF4CAF50).withValues(alpha: 0.3),
                                    blurRadius: 8,
                                  ),
                                ],
                              ),
                              child: Text(
                                type.toUpperCase(),
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: const Color(0xFF81C784),
                                  letterSpacing: 0.5,
                                ),
                              ),
                            ),

                            const Spacer(),

                            /// Calendar Date Pill
                            if (pushDate.isNotEmpty)
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                decoration: BoxDecoration(
                                  color: Colors.white.withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(16),
                                ),
                                child: Row(
                                  children: [
                                    const Icon(Icons.calendar_month_rounded, size: 15, color: Colors.white70),
                                    const SizedBox(width: 6),
                                    Text(
                                      pushDate,
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w600,
                                        color: Colors.white,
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

                  if (isAdmin) ...[
                    const SizedBox(height: 14),

                    /// 2. SIDE-BY-SIDE LOCATION & TIME TILES FOR ADMIN EVENTS
                    Row(
                      children: [
                        /// Location Tile
                        Expanded(
                          child: GestureDetector(
                            onTap: () => _openMap(locationVal),
                            child: Container(
                              height: 105,
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: const Color(0xFF0F382C),
                                borderRadius: BorderRadius.circular(16),
                                boxShadow: [
                                  BoxShadow(
                                    color: Colors.black.withValues(alpha: 0.06),
                                    blurRadius: 10,
                                    offset: const Offset(0, 4),
                                  ),
                                ],
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.all(6),
                                        decoration: BoxDecoration(
                                          color: Colors.white.withValues(alpha: 0.15),
                                          shape: BoxShape.circle,
                                        ),
                                        child: const Icon(Icons.location_on_rounded, size: 16, color: Colors.white),
                                      ),
                                      const SizedBox(width: 8),
                                      Text(
                                        "LOCATION",
                                        style: GoogleFonts.kumbhSans(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w800,
                                          color: const Color(0xFF81C784),
                                          letterSpacing: 0.8,
                                        ),
                                      ),
                                    ],
                                  ),
                                  const Spacer(),
                                  Text(
                                    locationVal.isNotEmpty ? locationVal : "Jaipur, Rajasthan",
                                    style: GoogleFonts.kumbhSans(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w700,
                                      color: Colors.white,
                                    ),
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),

                        const SizedBox(width: 12),

                        /// Time Tile
                        Expanded(
                          child: Container(
                            height: 105,
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: const Color(0xFF0F382C),
                              borderRadius: BorderRadius.circular(16),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withValues(alpha: 0.06),
                                  blurRadius: 10,
                                  offset: const Offset(0, 4),
                                ),
                              ],
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.all(6),
                                      decoration: BoxDecoration(
                                        color: Colors.white.withValues(alpha: 0.15),
                                        shape: BoxShape.circle,
                                      ),
                                      child: const Icon(Icons.access_time_filled_rounded, size: 16, color: Colors.white),
                                    ),
                                    const SizedBox(width: 8),
                                    Text(
                                      "MEETING TIME",
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w800,
                                        color: const Color(0xFF81C784),
                                        letterSpacing: 0.8,
                                      ),
                                    ),
                                  ],
                                ),
                                const Spacer(),
                                Text(
                                  timeVal.isNotEmpty ? timeVal : "08:00 AM",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    _buildAdminAttendanceCard(pushDate),
                  ] else if (!isReceivedPunch) ...[
                    const SizedBox(height: 14),

                    /// FULL-WIDTH SCHEDULE & PUSH TIME TILE FOR MY CREATED EVENTS
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0F382C),
                        borderRadius: BorderRadius.circular(16),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.06),
                            blurRadius: 10,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.15),
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(Icons.notifications_active_rounded, size: 18, color: Colors.white),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  "NOTIFICATION SCHEDULE & TIME",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w800,
                                    color: const Color(0xFF81C784),
                                    letterSpacing: 0.8,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  pushDate.isNotEmpty
                                      ? (timeVal.isNotEmpty ? "$pushDate  •  $timeVal" : pushDate)
                                      : (timeVal.isNotEmpty ? timeVal : "Scheduled"),
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],

                  const SizedBox(height: 14),

                  /// 3. EVENT GUIDELINES & DETAILS CARD
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(18),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: Colors.grey.shade200),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.04),
                          blurRadius: 12,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Icon(Icons.description_rounded, size: 18, color: AppColors.primaryDark),
                            const SizedBox(width: 8),
                            Text(
                              isReceivedPunch
                                  ? "Notification Message & Details"
                                  : (!isAdmin ? "Event Overview & Notes" : "Event Guidelines & Details"),
                              style: GoogleFonts.kumbhSans(
                                fontSize: 16,
                                fontWeight: FontWeight.w700,
                                color: AppColors.textPrimary,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 14),
                        Divider(color: Colors.grey.shade200, height: 1),
                        const SizedBox(height: 14),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: _buildDetailItems(detail),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 20),

                  // Action buttons for personal non-admin events
                  if (!isAdmin) ...[
                    Container(
                      padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: Colors.grey.shade200),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: OutlinedButton.icon(
                              style: OutlinedButton.styleFrom(
                                padding: const EdgeInsets.symmetric(vertical: 10),
                                side: const BorderSide(color: Colors.red, width: 1.2),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                              onPressed: _confirmDelete,
                              icon: const Icon(Icons.delete_outline, color: Colors.red, size: 18),
                              label: const Text("Remove", style: TextStyle(color: Colors.red, fontWeight: FontWeight.bold)),
                            ),
                          ),
                          if (!isReceivedPunch) ...[
                            const SizedBox(width: 12),
                            Expanded(
                              child: ElevatedButton.icon(
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppColors.primary,
                                  padding: const EdgeInsets.symmetric(vertical: 10),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                ),
                                onPressed: _showEditModal,
                                icon: const Icon(Icons.edit_outlined, color: Colors.white, size: 18),
                                label: const Text("Update", style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            );

    if (widget.isModal) {
      return Material(
        color: Colors.transparent,
        child: contentBody,
      );
    }

    return Scaffold(
      backgroundColor: const Color(0xfff4f6fa),
      appBar: const CustomAppBar(title: "EVENT DETAIL", showBackButton: true),
      body: contentBody,
    );
  }

  Future<void> _updateAttendance(String status, String remark) async {
    final int sno = int.tryParse((widget.data["sno"] ?? "0").toString()) ?? 0;
    if (sno <= 0) {
      Get.snackbar("Error", "Invalid event record",
          backgroundColor: Colors.red, colorText: Colors.white);
      return;
    }

    setState(() => _isUpdatingAttendance = true);
    final success = await HomeApi.updateAttendance(
      sno: sno,
      status: status,
      attend: remark,
    );

    if (!mounted) return;
    setState(() {
      _isUpdatingAttendance = false;
      if (success) {
        _attendStatus = status;
        _attendRemark = remark;
        widget.data["attend_status"] = status;
        widget.data["attend_remark"] = remark;
      }
    });

    if (success) {
      Get.snackbar("Success", "Attendance updated to $status",
          backgroundColor: Colors.green, colorText: Colors.white);
      try {
        if (Get.isRegistered<NotificationController>()) {
          Get.find<NotificationController>().loadNotifications(silent: true);
        }
        if (Get.isRegistered<HomeController>()) {
          Get.find<HomeController>().loadTodayMeetingNotification();
        }
      } catch (_) {}
    } else {
      Get.snackbar("Error", "Failed to update attendance",
          backgroundColor: Colors.red, colorText: Colors.white);
    }
  }

  void _showAbsentDialog() {
    final reasonController = TextEditingController();
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Text("Reason for Absence"),
        content: TextField(
          controller: reasonController,
          decoration: const InputDecoration(hintText: "Enter reason..."),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text("Cancel"),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () {
              Navigator.pop(ctx);
              _updateAttendance("Absent", reasonController.text.trim());
            },
            child: const Text("Submit", style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  void _showSubstituteDialog() {
    final personController = TextEditingController();
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Text("Substitute Person"),
        content: TextField(
          controller: personController,
          decoration: const InputDecoration(hintText: "Enter person name..."),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text("Cancel"),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.orange),
            onPressed: () {
              final name = personController.text.trim();
              if (name.isEmpty) return;
              Navigator.pop(ctx);
              _updateAttendance("Substitute", name);
            },
            child: const Text("Submit", style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  void _showChangeStatusSheet() {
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
              ),
            ),
            const SizedBox(height: 12),
            ListTile(
              leading: const Icon(Icons.check_circle, color: Colors.green),
              title: const Text("Mark as Present"),
              onTap: () {
                Navigator.pop(ctx);
                _updateAttendance("Present", "");
              },
            ),
            ListTile(
              leading: const Icon(Icons.cancel, color: Colors.red),
              title: const Text("Mark as Absent"),
              onTap: () {
                Navigator.pop(ctx);
                _showAbsentDialog();
              },
            ),
            ListTile(
              leading: const Icon(Icons.person_add, color: Colors.orange),
              title: const Text("Assign Substitute"),
              onTap: () {
                Navigator.pop(ctx);
                _showSubstituteDialog();
              },
            ),
            ListTile(
              leading: const Icon(
                Icons.medical_services_rounded,
                color: Color(0xFF0369A1),
              ),
              title: const Text("Medical Emergency"),
              onTap: () {
                Navigator.pop(ctx);
                _showMedicalEmergencyDialog();
              },
            ),
          ],
        ),
      ),
    );
  }

  void _showMedicalEmergencyDialog() {
    final noteController = TextEditingController();
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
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
            onPressed: () => Navigator.pop(ctx),
            child: const Text("Cancel"),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF0369A1),
            ),
            onPressed: () {
              Navigator.pop(ctx);
              _updateAttendance("Medical Emergency", noteController.text.trim());
            },
            child: const Text("Submit", style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  bool _isPastDate(String rawDate) {
    final clean = rawDate.split(' ').first.split('T').first.trim();
    final parsed = DateTime.tryParse(clean);
    if (parsed == null) return false;
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final meetingDay = DateTime(parsed.year, parsed.month, parsed.day);
    return meetingDay.isBefore(today);
  }

  Widget _buildAdminAttendanceCard(String pushDate) {
    final lower = _attendStatus.toLowerCase();
    final actualLower = _actualStatus.toLowerCase();
    final bool hasActual = _actualStatus.isNotEmpty &&
        _actualStatus != "0" &&
        actualLower != "pending";
    final bool isActualNoShow =
        actualLower == "no-show" || actualLower == "no show";
    final bool isNoShow =
        isActualNoShow || lower == "no-show" || lower == "no show";
    final bool isPresent = lower == "present";
    final bool isAbsent = lower == "absent" || lower == "uninformed absent";
    final bool isMedical =
        lower == "medical emergency" || lower == "excused absent";
    final bool isMarked =
        _attendStatus.isNotEmpty && _attendStatus != "0" && lower != "pending";
    final bool isPast = _isPastDate(pushDate);

    Color badgeBg;
    Color badgeBorder;
    Color badgeText;
    IconData badgeIcon;

    if (isNoShow) {
      badgeBg = const Color(0xFF1F2937);
      badgeBorder = const Color(0xFF374151);
      badgeText = Colors.white;
      badgeIcon = Icons.warning_amber_rounded;
    } else if (isPresent) {
      badgeBg = const Color(0xFFE8F5E9);
      badgeBorder = const Color(0xFFC8E6C9);
      badgeText = const Color(0xFF2E7D32);
      badgeIcon = Icons.check_circle_rounded;
    } else if (isAbsent) {
      badgeBg = const Color(0xFFFFEBEE);
      badgeBorder = const Color(0xFFFFCDD2);
      badgeText = const Color(0xFFC62828);
      badgeIcon = Icons.cancel_rounded;
    } else if (isMedical) {
      badgeBg = const Color(0xFFE0F2FE);
      badgeBorder = const Color(0xFFBAE6FD);
      badgeText = const Color(0xFF0369A1);
      badgeIcon = Icons.medical_services_rounded;
    } else {
      badgeBg = const Color(0xFFFFF8E1);
      badgeBorder = const Color(0xFFFFECB3);
      badgeText = const Color(0xFFF57F17);
      badgeIcon = Icons.person_add_rounded;
    }

    // Verified meeting-day status text (driven by actual_status from Admin roster)
    String verifiedTitle;
    String verifiedSubtitle;
    Color verifiedBg;
    Color verifiedBorder;
    Color verifiedColor;
    IconData verifiedIcon;

    if (isActualNoShow || isNoShow) {
      verifiedTitle = "Meeting-Day Verification: No-Show";
      verifiedSubtitle =
          "Admin verified you were absent on meeting day${_actualUpdatedAt.isNotEmpty ? ' ($_actualUpdatedAt)' : ''}. Attendance is locked.";
      verifiedBg = const Color(0xFFFEF2F2);
      verifiedBorder = const Color(0xFFFECACA);
      verifiedColor = const Color(0xFF991B1B);
      verifiedIcon = Icons.gpp_bad_rounded;
    } else if (hasActual) {
      final bool actualIsAbsent =
          actualLower == "absent" || actualLower == "uninformed absent";
      final bool actualIsMedical =
          actualLower == "medical emergency" || actualLower == "excused absent";
      if (actualIsAbsent) {
        verifiedTitle = "Meeting-Day Verification: $_actualStatus";
        verifiedSubtitle =
            "Verified by Admin${_actualUpdatedAt.isNotEmpty ? ' on $_actualUpdatedAt' : ''}.${_attendRemark.isNotEmpty ? ' Note: $_attendRemark' : ''}";
        verifiedBg = const Color(0xFFFFF1F2);
        verifiedBorder = const Color(0xFFFECDD3);
        verifiedColor = const Color(0xFF9F1239);
        verifiedIcon = Icons.event_busy_rounded;
      } else if (actualIsMedical) {
        verifiedTitle = "Meeting-Day Verification: $_actualStatus";
        verifiedSubtitle =
            "Excused by Admin${_actualUpdatedAt.isNotEmpty ? ' on $_actualUpdatedAt' : ''}.${_attendRemark.isNotEmpty ? ' Note: $_attendRemark' : ''}";
        verifiedBg = const Color(0xFFE0F2FE);
        verifiedBorder = const Color(0xFFBAE6FD);
        verifiedColor = const Color(0xFF0369A1);
        verifiedIcon = Icons.medical_services_rounded;
      } else {
        verifiedTitle = "Meeting-Day Verification: $_actualStatus";
        verifiedSubtitle =
            "Verified by Admin${_actualUpdatedAt.isNotEmpty ? ' on $_actualUpdatedAt' : ''}.";
        verifiedBg = const Color(0xFFECFDF5);
        verifiedBorder = const Color(0xFFA7F3D0);
        verifiedColor = const Color(0xFF065F46);
        verifiedIcon = Icons.verified_rounded;
      }
    } else if (isPast) {
      verifiedTitle = "Meeting-Day Verification: Pending";
      verifiedSubtitle = isMarked
          ? "You marked $_attendStatus. Admin verification is pending."
          : "No attendance response was recorded for this meeting.";
      verifiedBg = Colors.grey.shade100;
      verifiedBorder = Colors.grey.shade300;
      verifiedColor = Colors.grey.shade700;
      verifiedIcon = Icons.pending_actions_rounded;
    } else {
      verifiedTitle = "Meeting-Day Verification: Pending";
      verifiedSubtitle = isMarked
          ? "You marked $_attendStatus. Final presence will be verified on meeting day."
          : "Please confirm your attendance (Present / Absent / Substitute) below.";
      verifiedBg = const Color(0xFFF0F9FF);
      verifiedBorder = const Color(0xFFBAE6FD);
      verifiedColor = const Color(0xFF075985);
      verifiedIcon = Icons.pending_actions_rounded;
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            "ATTENDANCE & MEETING STATUS",
            style: GoogleFonts.kumbhSans(
              fontSize: 11.5,
              fontWeight: FontWeight.w800,
              letterSpacing: 0.6,
              color: Colors.grey.shade600,
            ),
          ),
          const SizedBox(height: 10),

          if (_isUpdatingAttendance)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
            )
          else if (isMarked) ...[
            Row(
              children: [
                Expanded(
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 8,
                    ),
                    decoration: BoxDecoration(
                      color: badgeBg,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: badgeBorder),
                    ),
                    child: Row(
                      children: [
                        Icon(badgeIcon, size: 16, color: badgeText),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            isNoShow
                                ? "Status: No-Show (Marked by Admin)"
                                : _attendRemark.isNotEmpty
                                    ? "$_attendStatus ($_attendRemark)"
                                    : "Status: $_attendStatus",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w700,
                              color: badgeText,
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
                  GestureDetector(
                    onTap: _showChangeStatusSheet,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 8,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: AppColors.primary, width: 1),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            Icons.edit_rounded,
                            size: 14,
                            color: AppColors.primary,
                          ),
                          const SizedBox(width: 4),
                          Text(
                            "Change",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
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
            Column(
              children: [
                Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.green.shade600,
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        onPressed: () => _updateAttendance("Present", ""),
                        icon: const Icon(
                          Icons.check_circle_outline,
                          size: 15,
                          color: Colors.white,
                        ),
                        label: Text(
                          "Present",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.red.shade600,
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        onPressed: _showAbsentDialog,
                        icon: const Icon(
                          Icons.cancel_outlined,
                          size: 15,
                          color: Colors.white,
                        ),
                        label: Text(
                          "Absent",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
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
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.orange.shade600,
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        onPressed: _showSubstituteDialog,
                        icon: const Icon(
                          Icons.person_add_alt_1_outlined,
                          size: 15,
                          color: Colors.white,
                        ),
                        label: Text(
                          "Substitute",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF0369A1),
                          padding: const EdgeInsets.symmetric(vertical: 10),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        onPressed: _showMedicalEmergencyDialog,
                        icon: const Icon(
                          Icons.medical_services_outlined,
                          size: 15,
                          color: Colors.white,
                        ),
                        label: Text(
                          "Medical Emergency",
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ],

          const SizedBox(height: 12),

          // Verified Meeting-Day Status Box
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: verifiedBg,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: verifiedBorder),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(verifiedIcon, size: 18, color: verifiedColor),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        verifiedTitle,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 12,
                          fontWeight: FontWeight.w800,
                          color: verifiedColor,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        verifiedSubtitle,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w500,
                          color: verifiedColor,
                          height: 1.35,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  void _openMap(String location) async {
    String loc = location.isNotEmpty ? location : "Jaipur, Rajasthan";
    final Uri mapUri = Uri.parse("https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent(loc)}");
    try {
      if (await canLaunchUrl(mapUri)) {
        await launchUrl(mapUri, mode: LaunchMode.externalApplication);
      } else {
        Get.snackbar("Map Navigation", "Location: $loc");
      }
    } catch (_) {
      Get.snackbar("Map Navigation", "Location: $loc");
    }
  }

  void _confirmDelete() {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: const Text("Remove Personal Event"),
        content: Text("Are you sure you want to remove '${widget.data["notification_title"] ?? "this event"}'?"),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text("Cancel"),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            onPressed: () async {
              Navigator.pop(ctx);
              final notificationId = widget.data["sno"];
              final success = await NotificationApi.deleteNotification(notificationId: notificationId);
              if (success) {
                try {
                  if (Get.isRegistered<NotificationController>()) {
                    Get.find<NotificationController>().loadNotifications();
                  }
                  if (Get.isRegistered<HomeController>()) {
                    Get.find<HomeController>().loadUpcomingEvents();
                  }
                } catch (_) {}
                Get.back(result: true);
                Get.snackbar("Success", "Personal event removed successfully",
                    backgroundColor: Colors.green, colorText: Colors.white);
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

  void _showEditModal() {
    final titleController = TextEditingController(text: widget.data["notification_title"] ?? "");
    final detailController = TextEditingController(text: widget.data["notification_detail"] ?? "");
    final dateController = TextEditingController(text: widget.data["notification_push_date"] ?? "");
    String selectedType = (widget.data["notification_type"] ?? "yearly").toString().toLowerCase();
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
                    final notificationId = widget.data["sno"];
                    final success = await NotificationApi.updateNotification(
                      notificationId: notificationId,
                      title: titleController.text.trim(),
                      detail: detailController.text.trim(),
                      pushDate: dateController.text.trim(),
                      type: selectedType,
                    );
                    if (success) {
                      try {
                        if (Get.isRegistered<NotificationController>()) {
                          Get.find<NotificationController>().loadNotifications();
                        }
                        if (Get.isRegistered<HomeController>()) {
                          Get.find<HomeController>().loadUpcomingEvents();
                        }
                      } catch (_) {}
                      Get.back(result: true);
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

  List<Widget> _buildDetailItems(String detail) {
    if (detail.trim().isEmpty) {
      return [
        Padding(
          padding: const EdgeInsets.only(bottom: 14),
          child: Text(
            "No additional details provided.",
            style: GoogleFonts.kumbhSans(fontSize: 14, color: Colors.grey, fontStyle: FontStyle.italic),
          ),
        ),
      ];
    }

    // 1. Un-escape string escaped newlines e.g. "\r\n" or "\\r\\n" and replace "|" with newline
    String normalized = detail
        .replaceAll(r'\r\n', '\n')
        .replaceAll(r'\n', '\n')
        .replaceAll('\r\n', '\n')
        .replaceAll('\r', '\n')
        .replaceAll('|', '\n');

    List<String> rawParts = normalized.split('\n');
    List<String> finalLines = [];

    for (var part in rawParts) {
      String p = part.trim();
      if (p.isEmpty) continue;

      // If line contains embedded "Detail -" or "Detail:" in middle, break into new line
      if (p.contains("Detail -") && !p.startsWith("Detail -")) {
        var subParts = p.split("Detail -");
        if (subParts[0].trim().isNotEmpty) finalLines.add(subParts[0].trim());
        if (subParts[1].trim().isNotEmpty) finalLines.add("Detail - ${subParts[1].trim()}");
      } else if (p.contains("Detail:") && !p.startsWith("Detail:")) {
        var subParts = p.split("Detail:");
        if (subParts[0].trim().isNotEmpty) finalLines.add(subParts[0].trim());
        if (subParts[1].trim().isNotEmpty) finalLines.add("Detail: ${subParts[1].trim()}");
      } else {
        finalLines.add(p);
      }
    }

    List<Widget> items = [];

    for (var line in finalLines) {
      final cleaned = line.trim();
      if (cleaned.isEmpty) continue;

      String label = "";
      String value = cleaned;

      int colonIndex = cleaned.indexOf(":");
      int hyphenIndex = cleaned.indexOf(" - ");

      if (colonIndex != -1) {
        label = cleaned.substring(0, colonIndex).trim();
        value = cleaned.substring(colonIndex + 1).trim();
      } else if (hyphenIndex != -1) {
        label = cleaned.substring(0, hyphenIndex).trim();
        value = cleaned.substring(hyphenIndex + 3).trim();
      }

      if (label.isNotEmpty && value.isEmpty) continue;

      items.add(
        Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Padding(
                padding: EdgeInsets.only(top: 2),
                child: Icon(Icons.check_circle_rounded, size: 18, color: Color(0xFF2E7D32)),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: RichText(
                  text: TextSpan(
                    style: GoogleFonts.kumbhSans(
                      fontSize: 14,
                      color: const Color(0xff2d2d2d),
                      height: 1.45,
                    ),
                    children: [
                      if (label.isNotEmpty && value.isNotEmpty) ...[
                        TextSpan(
                          text: "$label: ",
                          style: GoogleFonts.kumbhSans(
                            fontWeight: FontWeight.w700,
                            color: const Color(0xff1a1a1a),
                          ),
                        ),
                        TextSpan(
                          text: value,
                          style: GoogleFonts.kumbhSans(fontWeight: FontWeight.w500),
                        ),
                      ] else ...[
                        TextSpan(
                          text: cleaned,
                          style: GoogleFonts.kumbhSans(fontWeight: FontWeight.w500),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      );
    }

    return items;
  }
}