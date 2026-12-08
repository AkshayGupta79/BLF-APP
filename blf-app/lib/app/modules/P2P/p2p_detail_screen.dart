import 'package:blf/utils/app_loader.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:blf/app/modules/Gallery/full_screen_media.dart';
import 'package:blf/app/modules/P2P/p2p_api.dart';
import 'package:blf/app/modules/Referral/referral_api.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/utils/slip_png_exporter.dart';
import 'package:blf/utils/api_config.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/app/services/notification_helper_service.dart';

class P2PDetailScreen extends StatefulWidget {
  final Map<String, dynamic> data;
  final bool isModal;

  const P2PDetailScreen({
    super.key,
    required this.data,
    this.isModal = false,
  });

  /// Dedicated Full-Screen Page Navigation with 1.2s Loader
  static Future<void> show(BuildContext context, Map<String, dynamic> data) async {
    await AppLoader.navigateWithLoader(
      context: context,
      message: "Loading P2P meeting details...",
      page: P2PDetailScreen(data: data, isModal: false),
    );
  }

  @override
  State<P2PDetailScreen> createState() => _P2PDetailScreenState();
}

class _P2PDetailScreenState extends State<P2PDetailScreen> {
  String userName = "";
  bool isLoading = true;
  bool _isEditing = false;
  final GlobalKey _slipKey = GlobalKey();

  late TextEditingController locationController;
  late TextEditingController meetingDateController;
  late TextEditingController agendaController;
  late TextEditingController summaryController;
  late TextEditingController initiatedByController;

  @override
  void initState() {
    super.initState();
    _initControllers();
    _loadUserName();
  }

  void _initControllers() {
    locationController = TextEditingController(text: (widget.data["location"] ?? "").toString());
    meetingDateController = TextEditingController(text: (widget.data["meeting_date"] ?? "").toString());
    agendaController = TextEditingController(text: (widget.data["agenda"] ?? "").toString());
    summaryController = TextEditingController(text: (widget.data["meeting_summary"] ?? "").toString());
    initiatedByController = TextEditingController(text: (widget.data["initiated_by"] ?? "").toString());
  }

  void _resetFormValues() {
    locationController.text = (widget.data["location"] ?? "").toString();
    meetingDateController.text = (widget.data["meeting_date"] ?? "").toString();
    agendaController.text = (widget.data["agenda"] ?? "").toString();
    summaryController.text = (widget.data["meeting_summary"] ?? "").toString();
    initiatedByController.text = (widget.data["initiated_by"] ?? "").toString();
  }

  @override
  void dispose() {
    locationController.dispose();
    meetingDateController.dispose();
    agendaController.dispose();
    summaryController.dispose();
    initiatedByController.dispose();
    super.dispose();
  }

  Future<void> _loadUserName() async {
    try {
      final currentSno = AppSession.userSno ?? "";
      final bool isReceived = (widget.data["type"] ?? "").toString().toLowerCase() == "received" ||
          (currentSno.isNotEmpty && widget.data["with_user_id"]?.toString() == currentSno && widget.data["user_id"]?.toString() != currentSno);

      final enrichedName = (widget.data["with_user_name"] ?? widget.data["display_name"] ?? "").toString().trim();
      if (enrichedName.isNotEmpty && enrichedName != "BLF Member") {
        setState(() {
          userName = enrichedName;
          isLoading = false;
        });
        return;
      }

      final targetId = isReceived
          ? (widget.data["user_id"] ?? "").toString()
          : (widget.data["with_user_id"] ?? "").toString();

      final name = await ReferralApi.fetchUserNameBySno(targetId);

      setState(() {
        userName = name.isNotEmpty ? name : "BLF Member";
        isLoading = false;
      });
    } catch (e) {
      setState(() {
        userName = "BLF Member";
        isLoading = false;
      });
    }
  }

  Widget _buildMeetingImage(String path) {
    final cleaned = path.replaceFirst(RegExp(r'^\.\./img/'), '');
    final imageUrl =
        "${ApiConfig.baseUrl}img/$cleaned";

    debugPrint("RAW IMAGE PATH → $path");
    debugPrint("CLEANED PATH → $cleaned");
    debugPrint("FINAL IMAGE URL → $imageUrl");

    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            "Meeting Image",
            style: GoogleFonts.kumbhSans(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade600,
              letterSpacing: 0.5,
            ),
          ),

          const SizedBox(height: 10),

          GestureDetector(
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => FullScreenMedia(
                    url: imageUrl,
                    title: "P2P Meeting Photo",
                    uploadDate: (widget.data["meeting_date"] ?? "").toString(),
                  ),
                ),
              );
            },

            child: Container(
              height: 220,
              width: double.infinity,
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(16),
                color: Colors.grey.shade900,
                border: Border.all(color: AppColors.primary.withValues(alpha: 0.3), width: 1.5),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.08),
                    blurRadius: 10,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(15),
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    // Dual-Layer Blurred Backdrop
                    CachedNetworkImage(
                      imageUrl: imageUrl,
                      fit: BoxFit.cover,
                      color: Colors.black.withValues(alpha: 0.55),
                      colorBlendMode: BlendMode.darken,
                      errorWidget: (_, __, ___) => const SizedBox(),
                    ),

                    // Uncropped High-Res Foreground
                    Center(
                      child: Padding(
                        padding: const EdgeInsets.all(8.0),
                        child: CachedNetworkImage(
                          imageUrl: imageUrl,
                          fit: BoxFit.contain,
                          memCacheWidth: 600,
                          placeholder: (context, url) => const Center(
                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                          ),
                          errorWidget: (context, error, stackTrace) => Center(
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Icon(Icons.image_not_supported_outlined, color: Colors.white54, size: 36),
                                const SizedBox(height: 8),
                                Text(
                                  "Failed to load image",
                                  style: GoogleFonts.kumbhSans(color: Colors.white70, fontSize: 13),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),

                    // Floating Fullscreen Indicator Badge
                    Positioned(
                      bottom: 12,
                      right: 12,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                        decoration: BoxDecoration(
                          color: Colors.black.withValues(alpha: 0.7),
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(color: Colors.white30, width: 1),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(
                              Icons.fullscreen_rounded,
                              color: Colors.white,
                              size: 16,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              "View Fullscreen",
                              style: GoogleFonts.kumbhSans(
                                color: Colors.white,
                                fontSize: 11,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final currentSno = AppSession.userSno ?? "";
    final bool isReceived = (widget.data["type"] ?? "").toString().toLowerCase() == "received" ||
        (currentSno.isNotEmpty && widget.data["with_user_id"]?.toString() == currentSno && widget.data["user_id"]?.toString() != currentSno);

    final contentBody = isLoading
        ? const Center(child: CircularProgressIndicator())
        : SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            physics: const BouncingScrollPhysics(),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                RepaintBoundary(
                  key: _slipKey,
                  child: Container(
                        padding: const EdgeInsets.all(18),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: Colors.grey.shade100, width: 1.2),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.02),
                              blurRadius: 10,
                              offset: const Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            _buildHeader(),
                            const SizedBox(height: 20),
                            if (widget.data["image"] != null &&
                                widget.data["image"].toString().isNotEmpty)
                              _buildMeetingImage(widget.data["image"]),

                            if (_isEditing) ...[
                              Container(
                                margin: const EdgeInsets.only(bottom: 16),
                                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                                decoration: BoxDecoration(
                                  color: Colors.blue.shade50,
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(color: Colors.blue.shade200),
                                ),
                                child: Row(
                                  children: [
                                    Icon(Icons.edit_note_rounded, color: Colors.blue.shade700, size: 20),
                                    const SizedBox(width: 8),
                                    Expanded(
                                      child: Text(
                                        "Editing Meeting: Modify fields below and tap 'Save Changes'",
                                        style: GoogleFonts.kumbhSans(
                                          fontSize: 12,
                                          fontWeight: FontWeight.w600,
                                          color: Colors.blue.shade900,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              _buildField("Meeting With", userName, Icons.person_outline),
                              _buildInputField("Initiated By", initiatedByController, Icons.connect_without_contact_outlined),
                              _buildInputField("Location", locationController, Icons.location_on_outlined),
                              _buildDateField("Meeting Date", meetingDateController, Icons.calendar_today_outlined, onTap: _pickMeetingDate),
                              _buildInputField("Agenda", agendaController, Icons.menu_book_outlined),
                              _buildInputField("Meeting Summary", summaryController, Icons.description_outlined, maxLines: 3),
                            ] else ...[
                              _buildField("Meeting With", userName, Icons.person_outline),
                              _buildField(
                                "Initiated By",
                                widget.data["initiated_by"],
                                Icons.connect_without_contact_outlined,
                              ),
                              _buildField("Location", widget.data["location"], Icons.location_on_outlined),
                              _buildField(
                                "Meeting Date",
                                widget.data["meeting_date"],
                                Icons.calendar_today_outlined,
                              ),
                              _buildField("Created Date", widget.data["date"], Icons.edit_calendar_outlined),
                              _buildField("Agenda", widget.data["agenda"], Icons.menu_book_outlined),
                              _buildField(
                                "Meeting Summary",
                                widget.data["meeting_summary"],
                                Icons.description_outlined,
                              ),
                            ],

                            const SizedBox(height: 12),
                            _buildWatermark(),
                          ],
                        ),
                      ),
                    ),

                /// ACTIONS SECTION (Only for Initiator / Giver)
                if (!isReceived) ...[
                  SafeArea(
                    top: false,
                    child: Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        border: Border(top: BorderSide(color: Colors.grey.shade100, width: 1.2)),
                      ),
                      child: Row(
                        children: [
                          if (!_isEditing) ...[
                            Expanded(
                              flex: 2,
                              child: ElevatedButton.icon(
                                onPressed: () async {
                                  final rawImage = widget.data["image"]?.toString() ?? "";
                                  String imagePart = "";
                                  if (rawImage.isNotEmpty) {
                                    final cleaned = rawImage.replaceFirst(RegExp(r'^\.\./img/'), '');
                                    final imageUrl = "${ApiConfig.baseUrl}img/$cleaned";
                                    imagePart = "📸 *Meeting Photo:* $imageUrl\n\n";
                                  }

                                  final String meetingLocation = (widget.data["location"] ?? "").toString().trim();
                                  final String meetingDate = (widget.data["meeting_date"] ?? "").toString().trim();
                                  final String initiatedBy = (widget.data["initiated_by"] ?? "").toString().trim();
                                  final String agenda = (widget.data["agenda"] ?? "").toString().trim();
                                  final String meetingSummary = (widget.data["meeting_summary"] ?? "").toString().trim();

                                  final String slipText = 
                                      "==================================\n"
                                      "🤝 *BLF P2P MEETING SLIP* 🌟\n"
                                      "==================================\n\n"
                                      "👤 *Met With:* $userName\n"
                                      "🙋‍♂️ *Initiated By:* $initiatedBy\n"
                                      "📍 *Meeting Location:* $meetingLocation\n"
                                      "📅 *Meeting Date:* $meetingDate\n"
                                      "📋 *Agenda:* $agenda\n"
                                      "📝 *Meeting Summary:* $meetingSummary\n\n"
                                      "$imagePart"
                                      "🏢 _Shared via Business Leaders Forum (BLF) Application_";

                                  await SlipPngExporter.captureSaveAndSharePng(
                                    key: _slipKey,
                                    context: context,
                                    fileNamePrefix: "BLF_P2P_Slip",
                                    slipText: slipText,
                                  );
                                },
                                icon: const Icon(Icons.share_rounded, color: Colors.white, size: 16),
                                label: Text(
                                  "Share & Save (PNG)",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppColors.primary,
                                  padding: const EdgeInsets.symmetric(vertical: 14),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  elevation: 0,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              flex: 1,
                              child: ElevatedButton.icon(
                                onPressed: () {
                                  setState(() {
                                    _isEditing = true;
                                  });
                                },
                                icon: const Icon(Icons.edit_rounded, color: Colors.white, size: 16),
                                label: Text(
                                  "Edit",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: Colors.blue.shade700,
                                  padding: const EdgeInsets.symmetric(vertical: 14),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  elevation: 0,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              flex: 1,
                              child: ElevatedButton.icon(
                                onPressed: _deleteMeeting,
                                icon: const Icon(Icons.delete_outline_rounded, color: Colors.white, size: 16),
                                label: Text(
                                  "Delete",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: Colors.red.shade600,
                                  padding: const EdgeInsets.symmetric(vertical: 14),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  elevation: 0,
                                ),
                              ),
                            ),
                          ] else ...[
                            Expanded(
                              flex: 2,
                              child: ElevatedButton.icon(
                                onPressed: _saveP2PChanges,
                                icon: const Icon(Icons.check_circle_outline_rounded, color: Colors.white, size: 18),
                                label: Text(
                                  "Save Changes",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 13.5,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: const Color(0xFF2E7D32),
                                  padding: const EdgeInsets.symmetric(vertical: 14),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  elevation: 0,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              flex: 1,
                              child: OutlinedButton.icon(
                                onPressed: () {
                                  _resetFormValues();
                                  setState(() {
                                    _isEditing = false;
                                  });
                                },
                                icon: const Icon(Icons.close_rounded, color: Colors.red, size: 16),
                                label: Text(
                                  "Cancel",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.red,
                                  ),
                                ),
                                style: OutlinedButton.styleFrom(
                                  side: const BorderSide(color: Colors.red, width: 1.2),
                                  padding: const EdgeInsets.symmetric(vertical: 14),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ],
                      ),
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
      backgroundColor: Colors.white,
      appBar: const CustomAppBar(title: "P2P Meeting Details", showBackButton: true),
      body: contentBody,
    );
  }

  Widget _buildWatermark() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.06),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.verified_rounded, size: 16, color: AppColors.primary),
          const SizedBox(width: 6),
          Text(
            "BUSINESS LEADERS FORUM (BLF) • P2P SLIP",
            style: GoogleFonts.kumbhSans(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: AppColors.primary,
              letterSpacing: 0.5,
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _pickMeetingDate() async {
    DateTime initial = DateTime.tryParse(meetingDateController.text) ?? DateTime.now();
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(2000),
      lastDate: DateTime(2100),
    );
    if (picked != null) {
      meetingDateController.text = picked.toIso8601String().split("T").first;
      setState(() {});
    }
  }

  Future<void> _saveP2PChanges() async {
    final int? sno = int.tryParse(widget.data["sno"]?.toString() ?? "");
    if (sno == null) return;

    if (locationController.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text("Please enter meeting location")),
      );
      return;
    }

    try {
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (_) => const Center(child: CircularProgressIndicator()),
      );

      final success = await P2PApi.updateMeeting(
        sno: sno,
        location: locationController.text.trim(),
        meetingDate: meetingDateController.text.trim(),
        agenda: agendaController.text.trim(),
        meetingSummary: summaryController.text.trim(),
        initiatedBy: initiatedByController.text.trim(),
      );

      if (!mounted) return;
      Navigator.pop(context); // close loader

      if (success) {
        setState(() {
          _isEditing = false;
          widget.data["location"] = locationController.text.trim();
          widget.data["meeting_date"] = meetingDateController.text.trim();
          widget.data["agenda"] = agendaController.text.trim();
          widget.data["meeting_summary"] = summaryController.text.trim();
          widget.data["initiated_by"] = initiatedByController.text.trim();
        });

        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: Color(0xFF1B5E20),
            content: Text("P2P Meeting updated successfully"),
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: Colors.red,
            content: Text("Failed to update P2P Meeting"),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        Navigator.pop(context);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: Colors.red,
            content: Text(e.toString()),
          ),
        );
      }
    }
  }

  Future<void> _deleteMeeting() async {
    final int? sno = widget.data["sno"];
    if (sno == null) return;

    final confirm = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        title: const Text("Delete Meeting"),
        content: const Text(
          "This action cannot be undone.\nDo you want to continue?",
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text("Cancel"),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red.shade600,
            ),
            child: const Text("Delete"),
          ),
        ],
      ),
    );

    if (confirm != true) return;

    try {
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (_) => const Center(child: CircularProgressIndicator()),
      );

      await P2PApi.deleteMeeting(sno);

      final recipientId = int.tryParse(widget.data["with_user_id"]?.toString() ?? "");
      if (recipientId != null) {
        await NotificationHelperService.deletePunchNotification(
          recipientUserId: recipientId,
          punchType: "p2p",
        );
      }

      if (!mounted) return;

      Navigator.pop(context); // remove loader
      Navigator.pop(context, true); // go back
    } catch (e) {
      if (!mounted) return;

      Navigator.pop(context);

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: Colors.red.shade600,
          content: Text(e.toString()),
        ),
      );
    }
  }

  Widget _buildHeader() {
    return Row(
      children: [
        Container(
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            color: AppColors.primary.withValues(alpha: 0.1),
            shape: BoxShape.circle,
          ),
          child: const Icon(Icons.assignment_rounded, color: AppColors.primary, size: 22),
        ),
        const SizedBox(width: 12),
        Text(
          "Meeting Information",
          style: GoogleFonts.kumbhSans(
            fontSize: 16,
            fontWeight: FontWeight.w700,
            color: Colors.black87,
          ),
        ),
      ],
    );
  }

  Widget _buildField(String label, dynamic value, IconData icon) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: Colors.grey.shade50,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: Colors.grey.shade100, width: 1),
        ),
        child: Row(
          children: [
            Icon(icon, color: Colors.grey.shade400, size: 20),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: Colors.grey.shade500,
                      letterSpacing: 0.3,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    value?.toString() ?? "-",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: Colors.black87,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildInputField(
    String label,
    TextEditingController controller,
    IconData icon, {
    int maxLines = 1,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: GoogleFonts.kumbhSans(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade700,
            ),
          ),
          const SizedBox(height: 6),
          TextField(
            controller: controller,
            maxLines: maxLines,
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
            decoration: InputDecoration(
              prefixIcon: Icon(icon, color: Colors.grey.shade500, size: 20),
              filled: true,
              fillColor: Colors.grey.shade50,
              contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade200, width: 1),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade200, width: 1),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: AppColors.primary, width: 1.5),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDateField(
    String label,
    TextEditingController controller,
    IconData icon, {
    required VoidCallback onTap,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: GoogleFonts.kumbhSans(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade700,
            ),
          ),
          const SizedBox(height: 6),
          TextField(
            controller: controller,
            readOnly: true,
            onTap: onTap,
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
            decoration: InputDecoration(
              prefixIcon: Icon(icon, color: Colors.grey.shade500, size: 20),
              suffixIcon: const Icon(Icons.arrow_drop_down, color: Colors.grey),
              filled: true,
              fillColor: Colors.grey.shade50,
              contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade200, width: 1),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade200, width: 1),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: AppColors.primary, width: 1.5),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
