import 'dart:convert';
import 'package:blf/app/modules/SupportQueries/support_query_detail_screen.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/utils/api_config.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:http/http.dart' as http;

class SupportQueriesScreen extends StatefulWidget {
  const SupportQueriesScreen({super.key});

  @override
  State<SupportQueriesScreen> createState() => _SupportQueriesScreenState();
}

class _SupportQueriesScreenState extends State<SupportQueriesScreen> {
  static const List<String> _defaultTypes = [
    "All Types",
    "Punch Data Modification",
    "General Query",
    "Technical Issue",
    "Payment Issue",
    "Account Problem",
    "Feedback",
    "Other",
  ];

  bool _isLoading = true;
  String? _errorMessage;
  List<Map<String, dynamic>> _allQueries = [];

  String _selectedStatus = "All"; // All | Open | Resolved
  String _selectedType = "All Types";

  @override
  void initState() {
    super.initState();
    _loadQueries();
  }

  Future<void> _loadQueries() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      String userId = (AppSession.userSno ?? "").trim();
      if (userId.isEmpty) {
        final user = await HomeApi.fetchUser();
        userId = (user["sno"] ?? "").toString().trim();
      }

      if (userId.isEmpty) {
        if (!mounted) return;
        setState(() {
          _errorMessage = "User session unavailable. Please try again.";
          _isLoading = false;
        });
        return;
      }

      final response = await http
          .post(
            Uri.parse("${ApiConfig.baseUrl}api/index.php"),
            headers: {"Content-Type": "application/json"},
            body: jsonEncode({
              "action": "fetch",
              "table": "support",
              "where": {"user_id": userId},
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
        _allQueries = rows;
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _errorMessage = "Unable to load support queries. Pull down to retry.";
        _isLoading = false;
      });
    }
  }

  bool _isQueryResolved(Map<String, dynamic> row) {
    final status = (row["status"] ?? "Open").toString().trim().toLowerCase();
    return status == "resolved";
  }

  List<String> get _availableTypes {
    final List<String> types = List<String>.from(_defaultTypes);
    for (final q in _allQueries) {
      final t = (q["type"] ?? "").toString().trim();
      if (t.isNotEmpty && !types.contains(t)) {
        types.add(t);
      }
    }
    return types;
  }

  List<Map<String, dynamic>> get _filteredQueries {
    return _allQueries.where((q) {
      final resolved = _isQueryResolved(q);
      if (_selectedStatus == "Open" && resolved) return false;
      if (_selectedStatus == "Resolved" && !resolved) return false;

      if (_selectedType != "All Types") {
        final qType = (q["type"] ?? "").toString().trim();
        if (qType != _selectedType) return false;
      }
      return true;
    }).toList();
  }

  void _openDetail(Map<String, dynamic> item) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => SupportQueryDetailScreen(data: item),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final int openCount = _allQueries.where((q) => !_isQueryResolved(q)).length;
    final int resolvedCount =
        _allQueries.where((q) => _isQueryResolved(q)).length;
    final filtered = _filteredQueries;

    return Scaffold(
      backgroundColor: Colors.white,
      appBar: const CustomAppBar(
        title: "Support Query Slips",
        showBackButton: true,
      ),
      body: Column(
        children: [
          // Status Filter Row
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 6),
            child: Row(
              children: [
                _buildStatusChip("All", _allQueries.length),
                const SizedBox(width: 8),
                _buildStatusChip("Open", openCount),
                const SizedBox(width: 8),
                _buildStatusChip("Resolved", resolvedCount),
              ],
            ),
          ),

          // Support Type Filter Row
          SizedBox(
            height: 44,
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
              scrollDirection: Axis.horizontal,
              itemCount: _availableTypes.length,
              separatorBuilder: (_, __) => const SizedBox(width: 8),
              itemBuilder: (context, index) {
                final type = _availableTypes[index];
                final isSelected = type == _selectedType;
                return ChoiceChip(
                  label: Text(
                    type,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: isSelected ? Colors.white : Colors.grey.shade700,
                    ),
                  ),
                  selected: isSelected,
                  selectedColor: AppColors.primary,
                  backgroundColor: Colors.grey.shade100,
                  showCheckmark: false,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(20),
                    side: BorderSide(
                      color: isSelected
                          ? AppColors.primary
                          : Colors.grey.shade300,
                    ),
                  ),
                  onSelected: (_) {
                    setState(() {
                      _selectedType = type;
                    });
                  },
                );
              },
            ),
          ),

          const Divider(height: 12),

          // Queries List
          Expanded(
            child: RefreshIndicator(
              onRefresh: _loadQueries,
              color: AppColors.primary,
              child: _isLoading
                  ? const Center(child: CircularProgressIndicator())
                  : _errorMessage != null
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: [
                            const SizedBox(height: 80),
                            Center(
                              child: Padding(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 24,
                                ),
                                child: Text(
                                  _errorMessage!,
                                  textAlign: TextAlign.center,
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 14,
                                    color: Colors.grey.shade600,
                                  ),
                                ),
                              ),
                            ),
                          ],
                        )
                      : filtered.isEmpty
                          ? ListView(
                              physics: const AlwaysScrollableScrollPhysics(),
                              children: [
                                const SizedBox(height: 80),
                                Icon(
                                  Icons.support_agent_rounded,
                                  size: 54,
                                  color: Colors.grey.shade300,
                                ),
                                const SizedBox(height: 12),
                                Center(
                                  child: Text(
                                    _allQueries.isEmpty
                                        ? "No support queries raised yet."
                                        : "No queries match the selected filters.",
                                    style: GoogleFonts.kumbhSans(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w600,
                                      color: Colors.grey.shade600,
                                    ),
                                  ),
                                ),
                                if (_allQueries.isNotEmpty &&
                                    (_selectedStatus != "All" ||
                                        _selectedType != "All Types")) ...[
                                  const SizedBox(height: 12),
                                  Center(
                                    child: TextButton(
                                      onPressed: () {
                                        setState(() {
                                          _selectedStatus = "All";
                                          _selectedType = "All Types";
                                        });
                                      },
                                      child: Text(
                                        "Clear Filters",
                                        style: GoogleFonts.kumbhSans(
                                          fontWeight: FontWeight.w700,
                                          color: AppColors.primary,
                                        ),
                                      ),
                                    ),
                                  ),
                                ],
                              ],
                            )
                          : ListView.separated(
                              padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                              physics: const AlwaysScrollableScrollPhysics(
                                parent: BouncingScrollPhysics(),
                              ),
                              itemCount: filtered.length,
                              separatorBuilder: (_, __) =>
                                  const SizedBox(height: 12),
                              itemBuilder: (context, index) {
                                return _buildQueryCard(filtered[index]);
                              },
                            ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatusChip(String label, int count) {
    final bool isSelected = _selectedStatus == label;
    Color activeColor = AppColors.primary;
    if (label == "Open") activeColor = const Color(0xFFB45309);
    if (label == "Resolved") activeColor = const Color(0xFF2E7D32);

    return Expanded(
      child: GestureDetector(
        onTap: () {
          setState(() {
            _selectedStatus = label;
          });
        },
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 9),
          decoration: BoxDecoration(
            color: isSelected ? activeColor : Colors.grey.shade100,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(
              color: isSelected ? activeColor : Colors.grey.shade300,
            ),
          ),
          child: Center(
            child: Text(
              "$label ($count)",
              style: GoogleFonts.kumbhSans(
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                color: isSelected ? Colors.white : Colors.grey.shade800,
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildQueryCard(Map<String, dynamic> item) {
    final bool isResolved = _isQueryResolved(item);
    final String type = (item["type"] ?? "General Query").toString().trim();
    final String date = (item["date"] ?? "").toString().trim();
    final String message = SupportQueryDetailScreen.sanitizeUserMessage(
      (item["message"] ?? "").toString(),
    );
    final String punchTable = (item["punch_table"] ?? "").toString().trim();
    final String punchSummary = (item["punch_summary"] ?? "").toString().trim();
    final String adminNote = (item["admin_note"] ?? "").toString().trim();
    final String slipCategory =
        SupportQueryDetailScreen.categoryLabelForTable(punchTable);

    return InkWell(
      onTap: () => _openDetail(item),
      borderRadius: BorderRadius.circular(14),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: Colors.grey.shade200, width: 1.2),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.025),
              blurRadius: 8,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Top Row: Type Badge + Status Tag
            Row(
              children: [
                Expanded(
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 9,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.primary.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      type.isNotEmpty ? type : "General Query",
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.kumbhSans(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.primary,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: isResolved
                        ? const Color(0xFFE8F5E9)
                        : const Color(0xFFFFF8E1),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: isResolved
                          ? const Color(0xFFA5D6A7)
                          : const Color(0xFFFFE082),
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        isResolved
                            ? Icons.check_circle_rounded
                            : Icons.schedule_rounded,
                        size: 13,
                        color: isResolved
                            ? const Color(0xFF2E7D32)
                            : const Color(0xFFB45309),
                      ),
                      const SizedBox(width: 4),
                      Text(
                        isResolved ? "Resolved" : "Open",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: isResolved
                              ? const Color(0xFF2E7D32)
                              : const Color(0xFFB45309),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),

            if (slipCategory.isNotEmpty || punchSummary.isNotEmpty) ...[
              const SizedBox(height: 10),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 8,
                ),
                decoration: BoxDecoration(
                  color: Colors.grey.shade50,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: Colors.grey.shade200),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (slipCategory.isNotEmpty)
                      Text(
                        slipCategory,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: Colors.grey.shade700,
                        ),
                      ),
                    if (punchSummary.isNotEmpty) ...[
                      if (slipCategory.isNotEmpty) const SizedBox(height: 2),
                      Text(
                        punchSummary,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: Colors.black87,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],

            if (message.isNotEmpty) ...[
              const SizedBox(height: 10),
              Text(
                message,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.kumbhSans(
                  fontSize: 13,
                  color: Colors.grey.shade800,
                  height: 1.4,
                ),
              ),
            ],

            if (adminNote.isNotEmpty) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(
                    Icons.admin_panel_settings_outlined,
                    size: 14,
                    color: Color(0xFF0369A1),
                  ),
                  const SizedBox(width: 5),
                  Expanded(
                    child: Text(
                      "Admin Note: $adminNote",
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: GoogleFonts.kumbhSans(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w600,
                        color: const Color(0xFF0369A1),
                      ),
                    ),
                  ),
                ],
              ),
            ],

            const SizedBox(height: 12),

            // Bottom Row: Date + View Button (No Edit / Delete)
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    Icon(
                      Icons.calendar_today_outlined,
                      size: 13,
                      color: Colors.grey.shade500,
                    ),
                    const SizedBox(width: 5),
                    Text(
                      date.isNotEmpty ? date : "-",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                        color: Colors.grey.shade600,
                      ),
                    ),
                  ],
                ),
                SizedBox(
                  height: 32,
                  child: ElevatedButton.icon(
                    onPressed: () => _openDetail(item),
                    icon: const Icon(
                      Icons.visibility_outlined,
                      size: 15,
                      color: Colors.white,
                    ),
                    label: Text(
                      "View",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Colors.white,
                      ),
                    ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.primary,
                      elevation: 0,
                      padding: const EdgeInsets.symmetric(horizontal: 14),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8),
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
}
