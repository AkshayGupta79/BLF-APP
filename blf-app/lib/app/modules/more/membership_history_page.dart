import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import 'package:blf/widgets/custom_appbar.dart';
import '../../../../utils/app_colors.dart';
import 'membership_api.dart';

/// Full membership timeline: first joining, every renewal, expiry events.
class MembershipHistoryPage extends StatefulWidget {
  const MembershipHistoryPage({super.key});

  @override
  State<MembershipHistoryPage> createState() => _MembershipHistoryPageState();
}

class _MembershipHistoryPageState extends State<MembershipHistoryPage> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = MembershipApi.fetchHistory();
  }

  Future<void> _reload() async {
    setState(() => _future = MembershipApi.fetchHistory());
    await _future;
  }

  static String _fmt(dynamic raw) {
    final d = DateTime.tryParse((raw ?? "").toString());
    return d == null ? "-" : DateFormat("dd MMM yyyy").format(d);
  }

  static String _ordinal(int n) {
    if (n % 100 >= 11 && n % 100 <= 13) return "${n}th";
    switch (n % 10) {
      case 1:
        return "${n}st";
      case 2:
        return "${n}nd";
      case 3:
        return "${n}rd";
      default:
        return "${n}th";
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.white,
      appBar: CustomAppBar(title: "MEMBERSHIP"),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) {
            return Center(
              child: CircularProgressIndicator(color: AppColors.primaryDark),
            );
          }
          if (snap.hasError) {
            return _errorView(snap.error.toString().replaceFirst("Exception: ", ""));
          }

          final data = snap.data!;
          final history = List<Map<String, dynamic>>.from(
            (data["history"] as List? ?? []).map((e) => Map<String, dynamic>.from(e)),
          );

          return RefreshIndicator(
            color: AppColors.primaryDark,
            onRefresh: _reload,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(
                parent: BouncingScrollPhysics(),
              ),
              padding: const EdgeInsets.all(15),
              children: [
                _summaryCard(data),
                const SizedBox(height: 22),
                Text(
                  "Membership History",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppColors.black,
                  ),
                ),
                const SizedBox(height: 12),
                if (history.isEmpty)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 24),
                    child: Text(
                      "No membership history yet.",
                      textAlign: TextAlign.center,
                      style: GoogleFonts.kumbhSans(color: Colors.grey[600]),
                    ),
                  )
                else
                  ...List.generate(
                    history.length,
                    (i) => _timelineItem(history[i], isLast: i == history.length - 1),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }

  // ─── SUMMARY ─────────────────────────────────────────────────────────
  Widget _summaryCard(Map<String, dynamic> data) {
    final int? daysLeft = data["days_left"] is int ? data["days_left"] : null;
    final bool active = data["account_active"] == true;
    final int terms = data["total_terms"] is int ? data["total_terms"] : 0;
    final String graceUntil = (data["grace_until"] ?? "").toString();

    String badge;
    Color badgeColor;
    if (active && graceUntil.isNotEmpty && daysLeft != null && daysLeft < 0) {
      badge = "GRACE ACCESS";
      badgeColor = Colors.orange.shade300;
    } else if (!active || (daysLeft != null && daysLeft < 0)) {
      badge = "EXPIRED";
      badgeColor = Colors.red.shade400;
    } else if (daysLeft != null && daysLeft <= 30) {
      badge = daysLeft == 0 ? "EXPIRES TODAY" : "$daysLeft DAYS LEFT";
      badgeColor = Colors.orange.shade300;
    } else {
      badge = "ACTIVE";
      badgeColor = Colors.white;
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [
            AppColors.primaryDark.withValues(alpha: 0.9),
            AppColors.green.withValues(alpha: 0.9),
          ],
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
        ),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.card_membership, color: Colors.white, size: 22),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  "BLF Membership",
                  style: GoogleFonts.kumbhSans(
                    color: Colors.white,
                    fontSize: 17,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  badge,
                  style: GoogleFonts.kumbhSans(
                    color: badgeColor,
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(child: _summaryValue("Member Since", _fmt(data["joining_date"]))),
              Expanded(child: _summaryValue("Valid Till", _fmt(data["expiry_date"]))),
            ],
          ),
          if (graceUntil.isNotEmpty) ...[
            const SizedBox(height: 12),
            Text(
              "Grace access till ${_fmt(graceUntil)}. Please renew to continue.",
              style: GoogleFonts.kumbhSans(
                color: Colors.white,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
          if (terms > 0) ...[
            const SizedBox(height: 12),
            Text(
              terms == 1 ? "1 year of membership" : "$terms years of membership",
              style: GoogleFonts.kumbhSans(
                color: Colors.white.withValues(alpha: 0.9),
                fontSize: 12,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _summaryValue(String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: GoogleFonts.kumbhSans(
            color: Colors.white.withValues(alpha: 0.8),
            fontSize: 12,
          ),
        ),
        const SizedBox(height: 3),
        Text(
          value,
          style: GoogleFonts.kumbhSans(
            color: Colors.white,
            fontSize: 16,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }

  // ─── TIMELINE ────────────────────────────────────────────────────────
  Widget _timelineItem(Map<String, dynamic> item, {required bool isLast}) {
    final type = (item["type"] ?? "").toString();
    final int? termNo = item["term_no"] is int ? item["term_no"] : null;
    final start = item["start_date"]?.toString() ?? "";
    final end = item["end_date"]?.toString() ?? "";

    IconData icon;
    Color color;
    String title;
    String? subtitle;
    switch (type) {
      case "joined":
        icon = Icons.how_to_reg;
        color = AppColors.green;
        title = "Joined BLF";
        subtitle = termNo != null ? "${_ordinal(termNo)} Year" : null;
        break;
      case "renewed":
        icon = Icons.autorenew;
        color = AppColors.primaryDark;
        title = "Membership Renewed";
        subtitle = termNo != null ? "${_ordinal(termNo)} Year" : null;
        break;
      case "grace":
        icon = Icons.more_time;
        color = Colors.orange.shade700;
        title = "Grace Access Given";
        break;
      case "expired":
        icon = Icons.block;
        color = Colors.red.shade600;
        title = "Membership Expired";
        break;
      default:
        icon = Icons.edit_calendar;
        color = Colors.grey.shade600;
        title = "Dates Updated by Admin";
    }

    // Current running term
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final s = DateTime.tryParse(start);
    final e = DateTime.tryParse(end);
    final isCurrent = (type == "joined" || type == "renewed") &&
        s != null &&
        e != null &&
        !today.isBefore(s) &&
        !today.isAfter(e);

    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Dot + line
          SizedBox(
            width: 34,
            child: Column(
              children: [
                Container(
                  width: 30,
                  height: 30,
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.12),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(icon, size: 16, color: color),
                ),
                if (!isLast)
                  Expanded(
                    child: Container(width: 2, color: Colors.grey.shade300),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 10),
          // Card
          Expanded(
            child: Container(
              margin: const EdgeInsets.only(bottom: 14),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppColors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: isCurrent ? color.withValues(alpha: 0.5) : Colors.grey.shade200,
                ),
                boxShadow: [
                  BoxShadow(
                    color: AppColors.lightGrey.withValues(alpha: 0.2),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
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
                            fontWeight: FontWeight.w700,
                            color: AppColors.black,
                          ),
                        ),
                      ),
                      if (isCurrent)
                        _chip("CURRENT", color)
                      else if (subtitle != null)
                        _chip(subtitle.toUpperCase(), Colors.grey.shade600),
                    ],
                  ),
                  if (isCurrent && subtitle != null) ...[
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      style: GoogleFonts.kumbhSans(fontSize: 12, color: Colors.grey[600]),
                    ),
                  ],
                  const SizedBox(height: 8),
                  if (type == "expired")
                    _line(Icons.event_busy, "Expired on ${_fmt(end)}")
                  else if (type == "grace")
                    _line(Icons.date_range, "App access ${_fmt(start)}  →  ${_fmt(end)}")
                  else
                    _line(
                      Icons.date_range,
                      start.isNotEmpty ? "${_fmt(start)}  →  ${_fmt(end)}" : "Valid till ${_fmt(end)}",
                    ),
                  if (type == "renewed" && (item["recorded_on"] ?? "").toString().isNotEmpty) ...[
                    const SizedBox(height: 4),
                    _line(Icons.history, "Renewed on ${_fmt(item["recorded_on"])}"),
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _chip(String text, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        text,
        style: GoogleFonts.kumbhSans(
          fontSize: 10,
          fontWeight: FontWeight.w800,
          color: color,
        ),
      ),
    );
  }

  Widget _line(IconData icon, String text) {
    return Row(
      children: [
        Icon(icon, size: 14, color: Colors.grey[600]),
        const SizedBox(width: 6),
        Expanded(
          child: Text(
            text,
            style: GoogleFonts.kumbhSans(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: AppColors.black,
            ),
          ),
        ),
      ],
    );
  }

  Widget _errorView(String message) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.error_outline, size: 40, color: Colors.grey[500]),
            const SizedBox(height: 10),
            Text(
              message,
              textAlign: TextAlign.center,
              style: GoogleFonts.kumbhSans(color: Colors.grey[700]),
            ),
            const SizedBox(height: 12),
            TextButton(
              onPressed: _reload,
              child: Text(
                "Retry",
                style: GoogleFonts.kumbhSans(
                  color: AppColors.primaryDark,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
