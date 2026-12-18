import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

class SupportQueryDetailScreen extends StatelessWidget {
  final Map<String, dynamic> data;

  const SupportQueryDetailScreen({
    super.key,
    required this.data,
  });

  static String categoryLabelForTable(String? table) {
    switch ((table ?? "").trim()) {
      case "thankyou_given":
        return "Business Acknowledgement Slip";
      case "referral":
        return "Referral Slip";
      case "feedback_testimonial":
        return "Product Appreciation Slip";
      case "meeting_one_to_one":
        return "P2P Meeting Slip";
      default:
        return "";
    }
  }

  static String sanitizeUserMessage(String raw) {
    final lines = raw
        .split('\n')
        .where((line) => !RegExp(r'^\s*Slip ID\s*:', caseSensitive: false).hasMatch(line))
        .toList();
    return lines.join('\n').trim();
  }

  @override
  Widget build(BuildContext context) {
    final String rawStatus = (data["status"] ?? "Open").toString().trim();
    final bool isResolved = rawStatus.toLowerCase() == "resolved";
    final String type = (data["type"] ?? "General Query").toString().trim();
    final String date = (data["date"] ?? "-").toString().trim();
    final String message = sanitizeUserMessage((data["message"] ?? "-").toString());
    final String punchTable = (data["punch_table"] ?? "").toString().trim();
    final String punchField = (data["punch_field"] ?? "").toString().trim();
    final String punchSummary = (data["punch_summary"] ?? "").toString().trim();
    final String adminNote = (data["admin_note"] ?? "").toString().trim();
    final String resolvedAt = (data["resolved_at"] ?? "").toString().trim();
    final String slipCategory = categoryLabelForTable(punchTable);

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: const CustomAppBar(
        title: "Support Query Details",
        showBackButton: true,
      ),
      body: SafeArea(
        top: false,
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          physics: const BouncingScrollPhysics(),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Status Banner
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                decoration: BoxDecoration(
                  color: isResolved
                      ? const Color(0xFFE8F5E9)
                      : const Color(0xFFFFF8E1),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: isResolved
                        ? const Color(0xFFA5D6A7)
                        : const Color(0xFFFFE082),
                  ),
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: (isResolved
                                ? const Color(0xFF2E7D32)
                                : const Color(0xFFB45309))
                            .withValues(alpha: 0.12),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        isResolved
                            ? Icons.check_circle_rounded
                            : Icons.schedule_rounded,
                        color: isResolved
                            ? const Color(0xFF2E7D32)
                            : const Color(0xFFB45309),
                        size: 20,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            isResolved ? "STATUS: RESOLVED" : "STATUS: OPEN",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 12,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 0.5,
                              color: isResolved
                                  ? const Color(0xFF2E7D32)
                                  : const Color(0xFFB45309),
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            isResolved
                                ? (resolvedAt.isNotEmpty
                                    ? "Resolved on $resolvedAt"
                                    : "Your query has been resolved by Admin.")
                                : "Your query is pending review by Admin.",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 12,
                              fontWeight: FontWeight.w500,
                              color: isResolved
                                  ? const Color(0xFF1B5E20)
                                  : const Color(0xFF78350F),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 16),

              // Main Query Slip Card
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: Colors.grey.shade200, width: 1.2),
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
                    _buildDetailField(
                      label: "Support Type",
                      value: type.isNotEmpty ? type : "-",
                      icon: Icons.category_outlined,
                    ),
                    _buildDetailField(
                      label: "Submitted Date",
                      value: date.isNotEmpty ? date : "-",
                      icon: Icons.calendar_today_outlined,
                    ),
                    if (slipCategory.isNotEmpty)
                      _buildDetailField(
                        label: "Slip Category",
                        value: slipCategory,
                        icon: Icons.receipt_long_outlined,
                      ),
                    if (punchSummary.isNotEmpty)
                      _buildDetailField(
                        label: "Linked Slip",
                        value: punchSummary,
                        icon: Icons.link_rounded,
                      ),
                    if (punchField.isNotEmpty)
                      _buildDetailField(
                        label: "Field(s) Requested to Modify",
                        value: punchField,
                        icon: Icons.edit_note_rounded,
                      ),
                    _buildDetailField(
                      label: "Concern / Query Raised",
                      value: message.isNotEmpty ? message : "-",
                      icon: Icons.chat_bubble_outline_rounded,
                    ),

                    if (adminNote.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF0F9FF),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: const Color(0xFFBAE6FD)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                const Icon(
                                  Icons.admin_panel_settings_outlined,
                                  size: 16,
                                  color: Color(0xFF0369A1),
                                ),
                                const SizedBox(width: 6),
                                Text(
                                  "ADMIN RESPONSE",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w800,
                                    letterSpacing: 0.6,
                                    color: const Color(0xFF0369A1),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Text(
                              adminNote,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w500,
                                color: const Color(0xFF0C4A6E),
                                height: 1.45,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                    ],

                    const SizedBox(height: 4),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 8,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.06),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.verified_rounded,
                            size: 16,
                            color: AppColors.primary,
                          ),
                          const SizedBox(width: 6),
                          Flexible(
                            child: Text(
                              "BUSINESS LEADERS FORUM (BLF) • SUPPORT QUERY SLIP",
                              overflow: TextOverflow.ellipsis,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 10.5,
                                fontWeight: FontWeight.w700,
                                color: AppColors.primary,
                                letterSpacing: 0.4,
                              ),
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
        ),
      ),
    );
  }

  Widget _buildDetailField({
    required String label,
    required String value,
    required IconData icon,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: Colors.grey.shade50,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: Colors.grey.shade200, width: 1),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Icon(icon, color: Colors.grey.shade500, size: 19),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: Colors.grey.shade600,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    value,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: Colors.black87,
                      height: 1.4,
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
}
