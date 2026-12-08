import 'package:blf/utils/app_loader.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_api.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_controller.dart';
import 'package:blf/app/modules/home/home_controller.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/utils/share_utils.dart';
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

  @override
  void initState() {
    super.initState();
    _markNotificationRead();
  }

  Future<void> _markNotificationRead() async {
    try {
      final user = await HomeApi.fetchUser();
      final userId = user["sno"];
      final notificationId = widget.data["sno"];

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

    // Clean timeVal
    timeVal = timeVal.replaceAll(r'\r', '').replaceAll(r'\n', '\n').replaceAll('\r', '').split('\n').first.trim();
    if (timeVal.contains("|")) timeVal = timeVal.split("|").first.trim();
    if (timeVal.toLowerCase().contains("detail")) timeVal = timeVal.split(RegExp(r'detail', caseSensitive: false)).first.trim();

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
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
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

  Widget _buildActionButton({
    required IconData icon,
    required String label,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: onTap,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: Colors.white, size: 20),
          const SizedBox(height: 4),
          Text(
            label,
            textAlign: TextAlign.center,
            style: GoogleFonts.kumbhSans(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: Colors.white,
            ),
          ),
        ],
      ),
    );
  }

  void _shareEvent(BuildContext context, String title, String date, String location, String time, String detail) {
    String msg = "🌟 *EVENT INVITATION* 🌟\n\n"
        "📌 *Event:* $title\n"
        "📅 *Date:* ${date.isNotEmpty ? date : 'Upcoming'}\n"
        "⏰ *Time:* ${time.isNotEmpty ? time : 'TBA'}\n"
        "📍 *Location:* ${location.isNotEmpty ? location : 'TBA'}\n\n"
        "📋 *Details:*\n$detail\n\n"
        "Shared via BLF App 🚀";

    ShareUtils.shareToWhatsAppGroup(context: context, text: msg);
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

  void _addToCalendar(String title, String date, String location, String time) {
    Get.snackbar(
      "Calendar Sync",
      "Event '$title' scheduled for $date ($time) added to calendar!",
      backgroundColor: const Color(0xFF2E7D32),
      colorText: Colors.white,
      snackPosition: SnackPosition.BOTTOM,
      margin: const EdgeInsets.all(14),
    );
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

  Widget _badge(String text, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(30),
      ),
      child: Text(
        text.toUpperCase(),
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w600,
          letterSpacing: 0.5,
          color: color,
        ),
      ),
    );
  }
}