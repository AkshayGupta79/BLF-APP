import 'dart:convert';
import 'package:blf/app/modules/bottombar/bottom_nav_page.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/member_directory_service.dart';
import 'package:blf/app/services/session_guard.dart';
import 'package:blf/widgets/custom_button.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:http/http.dart' as http;
import 'package:intl/intl.dart';
import 'package:blf/utils/api_config.dart';

class SupportPage extends StatefulWidget {
  final String? initialIssueType;
  final String? punchTable;
  final String? punchId;
  final String? punchSummary;
  final String? categoryLabel;

  const SupportPage({
    super.key,
    this.initialIssueType,
    this.punchTable,
    this.punchId,
    this.punchSummary,
    this.categoryLabel,
  });

  @override
  State<SupportPage> createState() => _SupportPageState();
}

class _SupportPageState extends State<SupportPage> {
  static const String _punchModificationType = "Punch Data Modification";

  static const List<Map<String, String>> _punchCategories = [
    {"table": "thankyou_given", "label": "Business Acknowledgement Slip"},
    {"table": "referral", "label": "Referral Slip"},
    {"table": "feedback_testimonial", "label": "Product Appreciation Slip"},
    {"table": "meeting_one_to_one", "label": "P2P Meeting Slip"},
  ];

  static const Map<String, List<String>> _fieldsByTable = {
    "thankyou_given": [
      "Amount",
      "Given To (Member)",
      "Business Category",
      "Referral Type",
      "Description",
      "Date",
    ],
    "referral": [
      "Referral To (Member)",
      "Referral Type",
      "Referral Status",
      "Email",
      "Mobile",
      "Address",
      "Comment",
      "Hot Rating",
      "Date",
    ],
    "feedback_testimonial": [
      "Member",
      "Message",
      "Date",
    ],
    "meeting_one_to_one": [
      "Meeting With",
      "Initiated By",
      "Location",
      "Meeting Date",
      "Agenda",
      "Meeting Summary",
    ],
  };

  String selectedIssue = "General Query";
  final TextEditingController messageController = TextEditingController();
  final TextEditingController newValueController = TextEditingController();
  final TextEditingController reasonController = TextEditingController();
  bool isSubmitting = false;
  final List<String> issues = [
    "General Query",
    _punchModificationType,
    "Technical Issue",
    "Payment Issue",
    "Account Problem",
    "Feedback",
    "Other",
  ];

  int? userId;
  bool isLoading = true;

  String? _selectedPunchTable;
  String? _selectedPunchId;
  String? _selectedPunchSummary;
  String? _selectedCategoryLabel;
  final Set<String> _selectedFields = {};
  bool _isLockedFromSlip = false;

  bool _isLoadingSlips = false;
  String? _slipsError;
  List<Map<String, dynamic>> _slips = [];

  @override
  void initState() {
    super.initState();
    if (widget.initialIssueType != null &&
        issues.contains(widget.initialIssueType)) {
      selectedIssue = widget.initialIssueType!;
    } else if (widget.punchId != null && widget.punchId!.trim().isNotEmpty) {
      selectedIssue = _punchModificationType;
    }

    _selectedPunchTable = widget.punchTable?.trim();
    _selectedPunchId = widget.punchId?.trim();
    _selectedPunchSummary = widget.punchSummary?.trim();
    _selectedCategoryLabel = widget.categoryLabel?.trim();
    if ((_selectedCategoryLabel == null || _selectedCategoryLabel!.isEmpty) &&
        _selectedPunchTable != null) {
      _selectedCategoryLabel = _labelForTable(_selectedPunchTable!);
    }
    _isLockedFromSlip =
        _selectedPunchId != null && _selectedPunchId!.isNotEmpty;

    loadUser();
  }

  String _labelForTable(String table) {
    for (final c in _punchCategories) {
      if (c["table"] == table) return c["label"] ?? table;
    }
    return table;
  }

  String _capSummary(String raw) {
    final trimmed = raw.trim();
    if (trimmed.length <= 255) return trimmed;
    return "${trimmed.substring(0, 252)}...";
  }

  Future<void> loadUser() async {
    try {
      final user = await HomeApi.fetchUser();
      userId = user["sno"];
      await MemberDirectoryService.init();
    } catch (e) {
      debugPrint(e.toString());
    }

    if (!mounted) return;
    setState(() {
      isLoading = false;
    });

    if (selectedIssue == _punchModificationType &&
        !_isLockedFromSlip &&
        _selectedPunchTable != null &&
        _selectedPunchTable!.isNotEmpty) {
      _fetchSlipsForCategory(_selectedPunchTable!);
    }
  }

  Future<void> _fetchSlipsForCategory(String table) async {
    if (userId == null) return;
    setState(() {
      _isLoadingSlips = true;
      _slipsError = null;
      _slips = [];
    });

    try {
      final response = await http
          .post(
            Uri.parse("${ApiConfig.baseUrl}api/index.php"),
            headers: {"Content-Type": "application/json"},
            body: jsonEncode({
              "action": "fetch",
              "table": table,
              "where": {"user_id": userId.toString()},
            }),
          )
          .timeout(const Duration(seconds: 15));

      final decoded = jsonDecode(response.body);
      List<Map<String, dynamic>> rows = [];
      if (response.statusCode == 200 &&
          decoded["status"] == true &&
          decoded["data"] is List) {
        rows = List<Map<String, dynamic>>.from(decoded["data"]);
        rows.sort((a, b) {
          final aSno = int.tryParse((a["sno"] ?? "0").toString()) ?? 0;
          final bSno = int.tryParse((b["sno"] ?? "0").toString()) ?? 0;
          return bSno.compareTo(aSno);
        });
      }

      if (!mounted) return;
      setState(() {
        _slips = rows;
        _isLoadingSlips = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _slipsError = "Unable to load slips. Please try again.";
        _isLoadingSlips = false;
      });
    }
  }

  String _resolveSlipMemberName(String table, Map<String, dynamic> row) {
    String? uid;
    String preloaded = "";
    switch (table) {
      case "thankyou_given":
        uid = row["given_user_id"]?.toString();
        preloaded = (row["name"] ?? row["recipient_name"] ?? "").toString();
        break;
      case "referral":
        uid = row["referral_user_id"]?.toString();
        preloaded = (row["referral_user_name"] ?? "").toString();
        break;
      case "feedback_testimonial":
        uid = row["member_id"]?.toString();
        preloaded = (row["name"] ?? "").toString();
        break;
      case "meeting_one_to_one":
        uid = row["with_user_id"]?.toString();
        preloaded = (row["with_user_name"] ?? "").toString();
        break;
    }

    if (preloaded.trim().isNotEmpty && preloaded.trim() != "BLF Member") {
      return preloaded.trim();
    }
    if (uid != null && uid.trim().isNotEmpty && uid.trim() != "0") {
      final cached = MemberDirectoryService.getName(uid.trim(), fallback: "");
      if (cached.isNotEmpty) return cached;
    }
    return "Member";
  }

  String _buildSlipSummary(String table, Map<String, dynamic> row) {
    final memberName = _resolveSlipMemberName(table, row);
    switch (table) {
      case "thankyou_given":
        final amount = (row["amount"] ?? "0").toString().trim();
        final date = (row["date"] ?? "").toString().trim();
        return _capSummary(
          ["Given To: $memberName", "Amount: ₹$amount", date]
              .where((e) => e.isNotEmpty)
              .join(" • "),
        );
      case "referral":
        final rType = (row["referral_type"] ?? "").toString().trim();
        final rStatus = (row["referral_status"] ?? "").toString().trim();
        final typeStatus = [rType, rStatus].where((e) => e.isNotEmpty).join(" / ");
        final date = (row["date"] ?? "").toString().trim();
        return _capSummary(
          ["Given To: $memberName", typeStatus, date]
              .where((e) => e.isNotEmpty)
              .join(" • "),
        );
      case "feedback_testimonial":
        final date = (row["date"] ?? "").toString().trim();
        return _capSummary(
          ["Member: $memberName", date]
              .where((e) => e.isNotEmpty)
              .join(" • "),
        );
      case "meeting_one_to_one":
        final location = (row["location"] ?? "").toString().trim();
        final meetingDate =
            (row["meeting_date"] ?? row["date"] ?? "").toString().trim();
        return _capSummary(
          ["Meeting With: $memberName", location, meetingDate]
              .where((e) => e.isNotEmpty)
              .join(" • "),
        );
      default:
        return _capSummary("Slip #${row["sno"] ?? ""}");
    }
  }

  Future<bool> submitSupportRequest() async {
    final today = DateFormat('yyyy-MM-dd').format(DateTime.now());
    final bool isPunchMod = selectedIssue == _punchModificationType;

    final String finalMessage = isPunchMod
        ? [
            "Slip Category: ${_selectedCategoryLabel ?? _selectedPunchTable ?? ''}",
            "Current Summary: ${_selectedPunchSummary ?? '-'}",
            "Field(s) to Modify: ${_selectedFields.join(', ')}",
            "Requested New Value: ${newValueController.text.trim()}",
            "Reason: ${reasonController.text.trim().isNotEmpty ? reasonController.text.trim() : 'N/A'}",
          ].join("\n")
        : messageController.text.trim();

    final Map<String, dynamic> payloadData = {
      "user_id": userId.toString(),
      "type": selectedIssue,
      "message": finalMessage,
      "date": today,
    };

    if (isPunchMod) {
      payloadData["punch_table"] = _selectedPunchTable;
      payloadData["punch_id"] = _selectedPunchId;
      payloadData["punch_field"] = _selectedFields.join(", ");
      payloadData["punch_summary"] = _capSummary(_selectedPunchSummary ?? "");
    }

    final response = await http.post(
      Uri.parse("${ApiConfig.baseUrl}api/index.php"),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "insert",
        "table": "support",
        "data": payloadData,
      }),
    );

    final data = jsonDecode(response.body);

    return response.statusCode == 200 && data["status"] == true;
  }

  @override
  void dispose() {
    messageController.dispose();
    newValueController.dispose();
    reasonController.dispose();
    super.dispose();
  }

  void _showIssueTypePicker(BuildContext context) {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            return Container(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 15),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // Top Drag Handle
                  Center(
                    child: Container(
                      width: 50,
                      height: 5,
                      decoration: BoxDecoration(
                        color: Colors.grey.shade300,
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),
                  
                  // Title
                  Center(
                    child: Text(
                      "Select Issue Type",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 18,
                        fontWeight: FontWeight.w700,
                        color: Colors.black87,
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),
                  
                  // List of options
                  Flexible(
                    child: ListView.separated(
                      shrinkWrap: true,
                      physics: const BouncingScrollPhysics(),
                      itemCount: issues.length,
                      separatorBuilder: (context, index) => const SizedBox(height: 12),
                      itemBuilder: (context, index) {
                        final item = issues[index];
                        final isSelected = item == selectedIssue;
                        return GestureDetector(
                          onTap: () {
                            setState(() {
                              selectedIssue = item;
                            });
                            Navigator.pop(context);
                          },
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 15),
                            decoration: BoxDecoration(
                              color: Colors.grey.shade50,
                              borderRadius: BorderRadius.circular(15),
                              border: Border.all(
                                color: isSelected
                                    ? AppColors.primaryDark
                                    : Colors.grey.shade200,
                                width: 1.5,
                              ),
                            ),
                            child: Row(
                              children: [
                                // Selection indicator icon (styled like screen 2)
                                Container(
                                  width: 22,
                                  height: 22,
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                      color: isSelected
                                          ? AppColors.primaryDark
                                          : Colors.grey.shade400,
                                      width: 2,
                                    ),
                                    color: isSelected
                                        ? AppColors.primaryDark.withValues(alpha: 0.1)
                                        : Colors.transparent,
                                  ),
                                  child: isSelected
                                      ? Center(
                                          child: Icon(
                                            Icons.circle,
                                            size: 10,
                                            color: AppColors.primaryDark,
                                          ),
                                        )
                                      : null,
                                ),
                                const SizedBox(width: 15),
                                Text(
                                  item,
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w600,
                                    color: Colors.black87,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  void _showCategoryPicker(BuildContext context) {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return Container(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 15),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 50,
                  height: 5,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
              const SizedBox(height: 18),
              Center(
                child: Text(
                  "Select Punch Category",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                    color: Colors.black87,
                  ),
                ),
              ),
              const SizedBox(height: 18),
              Flexible(
                child: ListView.separated(
                  shrinkWrap: true,
                  itemCount: _punchCategories.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final cat = _punchCategories[index];
                    final table = cat["table"]!;
                    final label = cat["label"]!;
                    final isSelected = table == _selectedPunchTable;
                    return GestureDetector(
                      onTap: () {
                        Navigator.pop(context);
                        setState(() {
                          _selectedPunchTable = table;
                          _selectedCategoryLabel = label;
                          _selectedPunchId = null;
                          _selectedPunchSummary = null;
                          _selectedFields.clear();
                        });
                        _fetchSlipsForCategory(table);
                      },
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 14,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.grey.shade50,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: isSelected
                                ? AppColors.primaryDark
                                : Colors.grey.shade200,
                            width: 1.5,
                          ),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              isSelected
                                  ? Icons.radio_button_checked
                                  : Icons.radio_button_off,
                              color: isSelected
                                  ? AppColors.primaryDark
                                  : Colors.grey.shade400,
                              size: 20,
                            ),
                            const SizedBox(width: 12),
                            Text(
                              label,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 15,
                                fontWeight: FontWeight.w600,
                                color: Colors.black87,
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  void _showSlipPicker(BuildContext context) {
    if (_selectedPunchTable == null) return;
    final table = _selectedPunchTable!;

    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return ConstrainedBox(
          constraints: BoxConstraints(
            maxHeight: MediaQuery.of(context).size.height * 0.65,
          ),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 15),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 50,
                    height: 5,
                    decoration: BoxDecoration(
                      color: Colors.grey.shade300,
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                ),
                const SizedBox(height: 18),
                Center(
                  child: Text(
                    "Select Slip (${_selectedCategoryLabel ?? ''})",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 17,
                      fontWeight: FontWeight.w700,
                      color: Colors.black87,
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                Flexible(
                  child: ListView.separated(
                    shrinkWrap: true,
                    physics: const BouncingScrollPhysics(),
                    itemCount: _slips.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 10),
                    itemBuilder: (context, index) {
                      final row = _slips[index];
                      final sno = (row["sno"] ?? "").toString().trim();
                      final summary = _buildSlipSummary(table, row);
                      final isSelected = sno == _selectedPunchId;
                      return GestureDetector(
                        onTap: () {
                          setState(() {
                            _selectedPunchId = sno;
                            _selectedPunchSummary = summary;
                          });
                          Navigator.pop(context);
                        },
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 14,
                            vertical: 12,
                          ),
                          decoration: BoxDecoration(
                            color: isSelected
                                ? AppColors.primary.withValues(alpha: 0.06)
                                : Colors.grey.shade50,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: isSelected
                                  ? AppColors.primary
                                  : Colors.grey.shade200,
                              width: 1.4,
                            ),
                          ),
                          child: Row(
                            children: [
                              Icon(
                                Icons.receipt_long_rounded,
                                size: 18,
                                color: AppColors.primary,
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  summary,
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                    color: Colors.black87,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildPunchModificationSection() {
    final fields = _selectedPunchTable != null
        ? (_fieldsByTable[_selectedPunchTable] ?? const <String>[])
        : const <String>[];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (_isLockedFromSlip &&
            _selectedPunchId != null &&
            _selectedPunchId!.isNotEmpty) ...[
          Text(
            "Selected Slip",
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 6),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: const Color(0xFFFFF8E1),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFFFE082)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        _selectedCategoryLabel ??
                            _labelForTable(_selectedPunchTable ?? ""),
                        style: GoogleFonts.kumbhSans(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w700,
                          color: AppColors.primary,
                        ),
                      ),
                    ),
                    const Spacer(),
                    TextButton(
                      onPressed: () {
                        final currentTable = _selectedPunchTable;
                        setState(() {
                          _isLockedFromSlip = false;
                          _selectedPunchId = null;
                          _selectedPunchSummary = null;
                          _selectedFields.clear();
                        });
                        if (currentTable != null && currentTable.isNotEmpty) {
                          _fetchSlipsForCategory(currentTable);
                        }
                      },
                      style: TextButton.styleFrom(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        minimumSize: Size.zero,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      ),
                      child: Text(
                        "Change",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: AppColors.primary,
                        ),
                      ),
                    ),
                  ],
                ),
                if (_selectedPunchSummary != null &&
                    _selectedPunchSummary!.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    _selectedPunchSummary!,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF78350F),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ] else ...[
          Text(
            "Punch Category",
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 6),
          GestureDetector(
            onTap: () => _showCategoryPicker(context),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: Colors.grey.shade300),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    _selectedCategoryLabel ?? "Select punch category",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 14,
                      color: _selectedCategoryLabel != null
                          ? Colors.black87
                          : AppColors.textLight,
                    ),
                  ),
                  Icon(
                    Icons.keyboard_arrow_down_rounded,
                    color: Colors.grey.shade600,
                  ),
                ],
              ),
            ),
          ),
          if (_selectedPunchTable != null) ...[
            const SizedBox(height: 16),
            Text(
              "Select Slip",
              style: GoogleFonts.kumbhSans(
                fontSize: 14,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 6),
            if (_isLoadingSlips)
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Colors.grey.shade300),
                ),
                child: Row(
                  children: [
                    const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    ),
                    const SizedBox(width: 12),
                    Text(
                      "Loading your slips...",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 13,
                        color: AppColors.textLight,
                      ),
                    ),
                  ],
                ),
              )
            else if (_slipsError != null)
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.red.shade50,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Colors.red.shade200),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        _slipsError!,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 12.5,
                          color: Colors.red.shade800,
                        ),
                      ),
                    ),
                    TextButton(
                      onPressed: () =>
                          _fetchSlipsForCategory(_selectedPunchTable!),
                      child: const Text("Retry"),
                    ),
                  ],
                ),
              )
            else if (_slips.isEmpty)
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.grey.shade50,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Colors.grey.shade300),
                ),
                child: Text(
                  "No given slips found in this category.",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 13,
                    color: AppColors.textLight,
                  ),
                ),
              )
            else
              GestureDetector(
                onTap: () => _showSlipPicker(context),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 14,
                  ),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: Colors.grey.shade300),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          _selectedPunchId != null
                              ? (_selectedPunchSummary ?? "Slip selected")
                              : "Tap to select a slip",
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 13.5,
                            color: _selectedPunchId != null
                                ? Colors.black87
                                : AppColors.textLight,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Icon(
                        Icons.keyboard_arrow_down_rounded,
                        color: Colors.grey.shade600,
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ],
        if (fields.isNotEmpty) ...[
          const SizedBox(height: 18),
          Text(
            "Field(s) to Modify",
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: fields.map((field) {
              final selected = _selectedFields.contains(field);
              return FilterChip(
                label: Text(
                  field,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w600,
                    color: selected ? Colors.white : Colors.black87,
                  ),
                ),
                selected: selected,
                selectedColor: AppColors.primary,
                checkmarkColor: Colors.white,
                backgroundColor: Colors.grey.shade100,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(20),
                  side: BorderSide(
                    color: selected ? AppColors.primary : Colors.grey.shade300,
                  ),
                ),
                onSelected: (val) {
                  setState(() {
                    if (val) {
                      _selectedFields.add(field);
                    } else {
                      _selectedFields.remove(field);
                    }
                  });
                },
              );
            }).toList(),
          ),
        ],
        const SizedBox(height: 18),
        Text(
          "Requested Correct / New Value *",
          style: GoogleFonts.kumbhSans(
            fontSize: 14,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: 6),
        TextField(
          controller: newValueController,
          maxLines: 3,
          decoration: InputDecoration(
            hintText: "Enter the exact new value(s) you want updated...",
            hintStyle: GoogleFonts.kumbhSans(
              color: AppColors.textLight,
              fontSize: 13,
            ),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(color: AppColors.red),
            ),
          ),
        ),
        const SizedBox(height: 18),
        Text(
          "Reason / Additional Details (Optional)",
          style: GoogleFonts.kumbhSans(
            fontSize: 14,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: 6),
        TextField(
          controller: reasonController,
          maxLines: 3,
          decoration: InputDecoration(
            hintText: "Explain why this correction is needed...",
            hintStyle: GoogleFonts.kumbhSans(
              color: AppColors.textLight,
              fontSize: 13,
            ),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(color: AppColors.red),
            ),
          ),
        ),
      ],
    );
  }

  void _showSuccessAndRedirect(BuildContext context) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) {
        return PopScope(
          canPop: false,
          child: Dialog(
            insetPadding: const EdgeInsets.symmetric(horizontal: 20),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(20),
            ),
            child: Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TweenAnimationBuilder(
                    tween: Tween<double>(begin: 0, end: 1),
                    duration: const Duration(milliseconds: 500),
                    builder: (context, double value, child) {
                      return Transform.scale(
                        scale: value,
                        child: Container(
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            gradient: LinearGradient(
                              colors: [
                                Colors.green.shade400,
                                Colors.green.shade700,
                              ],
                            ),
                          ),
                          padding: const EdgeInsets.all(16),
                          child: const Icon(
                            Icons.check_rounded,
                            color: Colors.white,
                            size: 50,
                          ),
                        ),
                      );
                    },
                  ),
                  const SizedBox(height: 20),
                  Text(
                    "Success!",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                      color: Colors.green.shade700,
                    ),
                  ),
                  const SizedBox(height: 10),
                  Text(
                    "Support Request Submitted\nSuccessfully",
                    textAlign: TextAlign.center,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                      color: Colors.grey.shade700,
                    ),
                  ),
                  const SizedBox(height: 20),
                  Container(height: 1, color: Colors.grey.shade200),
                  const SizedBox(height: 20),
                  Column(
                    children: [
                      const SizedBox(
                        width: 30,
                        height: 30,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          valueColor:
                              AlwaysStoppedAnimation<Color>(Colors.green),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TweenAnimationBuilder(
                        tween: Tween<double>(begin: 0, end: 1),
                        duration: const Duration(seconds: 3),
                        builder: (context, double value, child) {
                          final int secondsLeft = (3 - (value * 3)).ceil();
                          return Text(
                            "Redirecting in $secondsLeft second${secondsLeft != 1 ? 's' : ''}...",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 13,
                              color: Colors.grey.shade500,
                            ),
                          );
                        },
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );

    Future.delayed(const Duration(seconds: 3), () {
      if (Get.context != null) {
        Navigator.of(Get.context!).pop();
        Get.offAll(() => BottomNavPage());
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    if (isLoading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    return Scaffold(
      backgroundColor: AppColors.white,
      appBar: const CustomAppBar(title: "Support", showBackButton: true),
      body: Stack(
        children: [
          SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  "Need Help?",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 18,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  "We’re here for you. Tell us what’s going on, and our team will be in touch",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 13,
                    color: AppColors.textLight,
                  ),
                ),
                const SizedBox(height: 25),

                Text(
                  "Issue Type",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 6),

                GestureDetector(
                  onTap: () => _showIssueTypePicker(context),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.grey.shade300),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          selectedIssue,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 14,
                            color: Colors.black87,
                          ),
                        ),
                        Icon(
                          Icons.keyboard_arrow_down_rounded,
                          color: Colors.grey.shade600,
                        ),
                      ],
                    ),
                  ),
                ),

                const SizedBox(height: 20),

                if (selectedIssue == _punchModificationType)
                  _buildPunchModificationSection()
                else ...[
                  Text(
                    "Message",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 6),
                  TextField(
                    controller: messageController,
                    maxLines: 4,
                    decoration: InputDecoration(
                      hintText: "Describe your issue here...",
                      hintStyle: GoogleFonts.kumbhSans(
                        color: AppColors.textLight,
                      ),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                      focusedBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: BorderSide(color: AppColors.red),
                      ),
                    ),
                  ),
                ],

                const SizedBox(height: 25),

                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: Colors.grey.shade100,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.email, color: AppColors.red),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          "For dedicated support, you can always reach us at\nsupport@blf.co.in",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 13,
                            color: Colors.black87,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 30),

                CustomButton(
                  text: "Submit Request",
                  onTap: () async {
                    if (userId == null) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text("User session unavailable. Please try again."),
                        ),
                      );
                      return;
                    }

                    if (selectedIssue == _punchModificationType) {
                      if (_selectedPunchTable == null ||
                          _selectedPunchTable!.isEmpty ||
                          _selectedPunchId == null ||
                          _selectedPunchId!.isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text("Please select a punch category and slip"),
                          ),
                        );
                        return;
                      }
                      if (_selectedFields.isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text("Please select at least one field to modify"),
                          ),
                        );
                        return;
                      }
                      if (newValueController.text.trim().isEmpty) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text("Please enter the requested new value"),
                          ),
                        );
                        return;
                      }
                    } else if (messageController.text.trim().isEmpty) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text("Please enter your message"),
                        ),
                      );
                      return;
                    }

                    setState(() => isSubmitting = true);

                    final isActive = await SessionGuard.verifyActiveAccount(
                      silentOnNetworkError: false,
                    );
                    if (!isActive) {
                      if (mounted) setState(() => isSubmitting = false);
                      return;
                    }

                    final success = await submitSupportRequest();

                    if (!mounted) return;
                    setState(() => isSubmitting = false);
                    if (!context.mounted) return;

                    if (success) {
                      _showSuccessAndRedirect(context);
                    } else {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text("Failed to submit request"),
                        ),
                      );
                    }
                  },
                ),
              ],
            ),
          ),
          if (isSubmitting)
            Container(
              color: Colors.black.withValues(alpha: 0.4),
              child: const Center(child: CircularProgressIndicator()),
            ),
        ],
      ),
    );
  }
}
