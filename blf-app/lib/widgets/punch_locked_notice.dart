import 'package:blf/app/modules/drawer/support_page.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

/// Read-only notice displayed on punch detail screens explaining that
/// submitted data cannot be edited by members and directing corrections to Admin.
class PunchLockedNotice extends StatelessWidget {
  final String? punchTable;
  final String? punchId;
  final String? punchSummary;
  final String? categoryLabel;

  const PunchLockedNotice({
    super.key,
    this.punchTable,
    this.punchId,
    this.punchSummary,
    this.categoryLabel,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(top: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: const Color(0xFFFFF8E1),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: const Color(0xFFFFE082)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          const Icon(Icons.lock_outline_rounded, color: Color(0xFFB45309), size: 18),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              "Punch details are locked and cannot be edited or deleted. Found a mistake? Contact Admin with the slip details.",
              style: GoogleFonts.kumbhSans(
                fontSize: 11.5,
                fontWeight: FontWeight.w500,
                color: const Color(0xFF78350F),
                height: 1.35,
              ),
            ),
          ),
          const SizedBox(width: 8),
          TextButton(
            onPressed: () {
              final hasSlip = punchId != null && punchId!.trim().isNotEmpty;
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => SupportPage(
                    initialIssueType: hasSlip ? "Punch Data Modification" : null,
                    punchTable: punchTable,
                    punchId: punchId,
                    punchSummary: punchSummary,
                    categoryLabel: categoryLabel,
                  ),
                ),
              );
            },
            style: TextButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              minimumSize: Size.zero,
              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              backgroundColor: AppColors.primary.withValues(alpha: 0.1),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
            child: Text(
              "Contact Admin",
              style: GoogleFonts.kumbhSans(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: AppColors.primary,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
