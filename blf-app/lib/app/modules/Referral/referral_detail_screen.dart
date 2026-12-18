import 'package:blf/app/modules/TYFCB/tyfcb_view.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/utils/app_loader.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/app_colors.dart';
import 'package:blf/utils/slip_png_exporter.dart';
import 'package:blf/widgets/punch_locked_notice.dart';
import 'referral_api.dart';

class ReferralDetailScreen extends StatefulWidget {
  final Map<String, dynamic> data;
  final bool isModal;

  const ReferralDetailScreen({
    super.key,
    required this.data,
    this.isModal = false,
  });

  /// Dedicated Full-Screen Page Navigation with 1.2s Loader
  static Future<void> show(BuildContext context, Map<String, dynamic> data) async {
    await AppLoader.navigateWithLoader(
      context: context,
      message: "Fetching referral details, please wait...",
      page: ReferralDetailScreen(data: data, isModal: false),
    );
  }

  @override
  State<ReferralDetailScreen> createState() => _ReferralDetailScreenState();
}

class _ReferralDetailScreenState extends State<ReferralDetailScreen> {
  bool isLoading = true;
  bool _isMobileRevealed = false;
  final GlobalKey _slipKey = GlobalKey();

  final referralTypeController = TextEditingController();
  final referralStatusController = TextEditingController();
  final emailController = TextEditingController();
  final mobileController = TextEditingController();
  final addressController = TextEditingController();
  final commentController = TextEditingController();
  final hotRatingController = TextEditingController();
  final dateController = TextEditingController();

  String givenByName = "";
  String givenToName = "";

  @override
  void initState() {
    super.initState();

    referralTypeController.text = widget.data["referral_type"] ?? "";
    referralStatusController.text = widget.data["referral_status"] ?? "";
    emailController.text = widget.data["email"] ?? "";
    mobileController.text = widget.data["mobile"] ?? "";
    addressController.text = widget.data["address"] ?? "";
    commentController.text = widget.data["comment"] ?? "";
    hotRatingController.text = widget.data["referral_hot_rating"] ?? "";
    dateController.text = widget.data["date"] ?? "";

    _loadMemberNames();
  }

  @override
  void dispose() {
    referralTypeController.dispose();
    referralStatusController.dispose();
    emailController.dispose();
    mobileController.dispose();
    addressController.dispose();
    commentController.dispose();
    hotRatingController.dispose();
    dateController.dispose();
    super.dispose();
  }

  Future<void> _loadMemberNames() async {
    try {
      final senderSno = (widget.data["user_id"] ?? "").toString();
      final recipientSno = (widget.data["referral_user_id"] ?? "").toString();

      // Check pre-populated name first
      final preloadedName = (widget.data["referral_user_name"] ?? "").toString().trim();

      String gBy = "";
      String gTo = "";

      if (senderSno.isNotEmpty) {
        gBy = await ReferralApi.fetchUserNameBySno(senderSno);
      }
      if (recipientSno.isNotEmpty) {
        gTo = await ReferralApi.fetchUserNameBySno(recipientSno);
      }

      if (mounted) {
        setState(() {
          givenByName = gBy.isNotEmpty ? gBy : "Member";
          givenToName = gTo.isNotEmpty ? gTo : (preloadedName.isNotEmpty ? preloadedName : "Member");
          isLoading = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          givenByName = "Member";
          givenToName = (widget.data["referral_user_name"] ?? "Member").toString();
          isLoading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final currentSno = AppSession.userSno ?? "";
    final bool isReceived = (widget.data["type"] ?? "").toString().toLowerCase() == "received" ||
        (widget.data["referral_type"] ?? "").toString().toLowerCase() == "received" ||
        (currentSno.isNotEmpty && widget.data["referral_user_id"]?.toString() == currentSno);

    final bool isDealWon = referralStatusController.text.trim().toLowerCase() == "got the business";
    const bool readOnlyFields = true;
    final String targetMemberName = isReceived
        ? (givenByName.isNotEmpty ? givenByName : "Member")
        : (givenToName.isNotEmpty ? givenToName : "Member");
    final String memberFieldLabel = isReceived ? "Referral Given By" : "Referral Given To";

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
                            _buildDisplayValueField(
                              memberFieldLabel,
                              targetMemberName,
                              Icons.person_outline,
                            ),

                            _buildInputField(
                              "Referral Type",
                              referralTypeController,
                              Icons.category_outlined,
                              readOnly: readOnlyFields,
                            ),

                            _buildInputField(
                              "Referral Status",
                              referralStatusController,
                              Icons.info_outline,
                              readOnly: readOnlyFields,
                            ),

                            _buildInputField(
                              "Name",
                              addressController,
                              Icons.badge_outlined,
                              readOnly: readOnlyFields,
                            ),

                            _buildInputField(
                              "Email",
                              emailController,
                              Icons.email_outlined,
                              readOnly: readOnlyFields,
                            ),

                            _buildMobileField(
                              "Mobile",
                              mobileController.text,
                              Icons.phone_outlined,
                              isReceived: isReceived,
                            ),

                            _buildInputField(
                              "Hot Rating",
                              hotRatingController,
                              Icons.local_fire_department_outlined,
                              readOnly: readOnlyFields,
                            ),

                            _buildDateField(readOnly: readOnlyFields),

                            _buildInputField(
                              "Comment",
                              commentController,
                              Icons.chat_bubble_outline,
                              readOnly: readOnlyFields,
                            ),

                            if (isDealWon || referralStatusController.text.trim().toLowerCase() == "got the business") ...[
                              Container(
                                margin: const EdgeInsets.only(top: 8, bottom: 8),
                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFE8F5E9),
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(color: const Color(0xFFA5D6A7), width: 1),
                                ),
                                child: Row(
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.all(6),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFF2E7D32).withValues(alpha: 0.12),
                                        shape: BoxShape.circle,
                                      ),
                                      child: const Icon(Icons.check_circle_rounded, color: Color(0xFF2E7D32), size: 16),
                                    ),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            "DEAL WON • BUSINESS ACKNOWLEDGED",
                                            style: GoogleFonts.kumbhSans(
                                              fontSize: 10.5,
                                              fontWeight: FontWeight.w800,
                                              color: const Color(0xFF2E7D32),
                                              letterSpacing: 0.5,
                                            ),
                                          ),
                                          const SizedBox(height: 2),
                                          Text(
                                            "Business Acknowledgement (BAC) has been acknowledged for this referral.",
                                            style: GoogleFonts.kumbhSans(
                                              fontSize: 11.5,
                                              color: const Color(0xFF1B5E20),
                                              fontWeight: FontWeight.w500,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],

                            const SizedBox(height: 12),
                            _buildWatermark(),
                          ],
                        ),
                      ),
                    ),

                SafeArea(
                  top: false,
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      border: Border(top: BorderSide(color: Colors.grey.shade100, width: 1.2)),
                    ),
                    child: Column(
                    children: [
                      // If deal was won and BAC was punched
                      if (isReceived && isDealWon) ...[
                        Container(
                          width: double.infinity,
                          margin: const EdgeInsets.only(bottom: 10),
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          decoration: BoxDecoration(
                            color: const Color(0xFFE8F5E9),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFFA5D6A7), width: 1.2),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              const Icon(Icons.check_circle_rounded, color: Color(0xFF2E7D32), size: 18),
                              const SizedBox(width: 8),
                              Text(
                                "Deal Won • BAC Closed 🎉",
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w700,
                                  color: const Color(0xFF2E7D32),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],

                      // PUNCH BAC BUTTON (Only for Received Referrals)
                      if (isReceived) ...[
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            onPressed: () async {
                              final result = await Get.to(() => TyfcbView(referralData: widget.data));
                              if (result == true) {
                                setState(() {
                                  referralStatusController.text = "Got the business";
                                });
                              }
                            },
                            icon: const Icon(Icons.stars_rounded, color: Colors.white, size: 20),
                            label: Text(
                              isDealWon ? "Punch Additional BAC 💼" : "Closed Deal? Punch BAC 💼",
                              style: GoogleFonts.kumbhSans(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w700,
                                color: Colors.white,
                              ),
                            ),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF1B5E20), // Rich BNI Forest Green
                              padding: const EdgeInsets.symmetric(vertical: 14),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10),
                              ),
                              elevation: 0,
                            ),
                          ),
                        ),
                        const SizedBox(height: 10),
                      ],

                      if (!isReceived) ...[
                        PunchLockedNotice(
                          punchTable: "referral",
                          punchId: widget.data["sno"]?.toString(),
                          categoryLabel: "Referral Slip",
                          punchSummary: [
                            "Given To: $targetMemberName",
                            [
                              referralTypeController.text.trim(),
                              referralStatusController.text.trim(),
                            ].where((e) => e.isNotEmpty).join(" / "),
                            dateController.text.trim(),
                          ].where((e) => e.isNotEmpty).join(" • "),
                        ),
                        const SizedBox(height: 12),
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            onPressed: () async {
                              final String rType = referralTypeController.text.trim();
                              final String rStatus = referralStatusController.text.trim();
                              final String rDate = dateController.text.trim();
                              final String contactName = addressController.text.trim();
                              final String commentVal = commentController.text.trim();
                              final String maskedMobile = _maskMobile(mobileController.text);

                              final String slipText = 
                                  "==================================\n"
                                  "📢 *BLF REFERRAL SLIP* 🌟\n"
                                  "==================================\n\n"
                                  "👤 *Given By:* $givenByName\n"
                                  "👤 *Given To:* $givenToName\n"
                                  "📈 *Referral Type:* $rType\n"
                                  "📊 *Referral Status:* $rStatus\n"
                                  "📅 *Referral Date:* $rDate\n"
                                  "👤 *Name:* $contactName\n"
                                  "📞 *Mobile:* $maskedMobile\n"
                                  "💬 *Comment:* $commentVal\n\n"
                                  "🏢 _Shared via Business Leaders Forum (BLF) Application_";

                              final bool wasRevealed = _isMobileRevealed;
                              if (wasRevealed) {
                                setState(() => _isMobileRevealed = false);
                                await Future.delayed(const Duration(milliseconds: 60));
                              }

                              try {
                                await SlipPngExporter.captureSaveAndSharePng(
                                    key: _slipKey,
                                    context: context,
                                    fileNamePrefix: "BLF_Referral_Slip",
                                    slipText: slipText,
                                );
                              } finally {
                                if (wasRevealed && mounted) {
                                  setState(() => _isMobileRevealed = true);
                                }
                              }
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
                      ],
                    ],
                  ),
                ),
              ),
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
      appBar: const CustomAppBar(title: "Referral Details", showBackButton: true),
      body: contentBody,
    );
  }

  String _maskMobile(String raw) {
    final clean = raw.trim();
    if (clean.length <= 5) return clean;
    final visiblePart = clean.substring(0, clean.length - 5);
    return "$visiblePart*****";
  }

  Widget _buildMobileField(String label, String fullMobile, IconData icon, {required bool isReceived}) {
    final bool showFull = isReceived || _isMobileRevealed;
    final displayMobile = showFull ? fullMobile : _maskMobile(fullMobile);

    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: GoogleFonts.kumbhSans(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade700,
            ),
          ),
          const SizedBox(height: 6),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
            decoration: BoxDecoration(
              color: Colors.grey.shade50,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Colors.grey.shade200, width: 1),
            ),
            child: Row(
              children: [
                Icon(icon, color: Colors.grey.shade400, size: 20),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    displayMobile.isNotEmpty ? displayMobile : "-",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: Colors.black87,
                      letterSpacing: (!showFull) ? 1.0 : 0.2,
                    ),
                  ),
                ),
                IconButton(
                  icon: Icon(
                    _isMobileRevealed ? Icons.visibility_off_rounded : Icons.visibility_rounded,
                    color: _isMobileRevealed ? AppColors.primary : Colors.grey.shade500,
                    size: 20,
                  ),
                  tooltip: _isMobileRevealed ? "Hide number" : "Show full number",
                  onPressed: () {
                    setState(() {
                      _isMobileRevealed = !_isMobileRevealed;
                    });
                  },
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDisplayValueField(String label, String value, IconData icon) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: GoogleFonts.kumbhSans(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade700,
            ),
          ),
          const SizedBox(height: 6),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
            decoration: BoxDecoration(
              color: Colors.grey.shade50,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: Colors.grey.shade200, width: 1),
            ),
            child: Row(
              children: [
                Icon(icon, color: Colors.grey.shade400, size: 20),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    value.isNotEmpty ? value : "-",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: Colors.black87,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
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
            "BUSINESS LEADERS FORUM (BLF) • REFERRAL SLIP",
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

  Widget _buildInputField(String label, TextEditingController controller, IconData icon, {bool readOnly = false}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: GoogleFonts.kumbhSans(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade700,
            ),
          ),
          const SizedBox(height: 6),
          TextField(
            controller: controller,
            readOnly: readOnly,
            style: GoogleFonts.kumbhSans(
              fontSize: 15,
              fontWeight: FontWeight.w500,
              color: readOnly ? Colors.grey.shade800 : Colors.black87,
            ),
            decoration: InputDecoration(
              prefixIcon: Icon(icon, color: Colors.grey.shade400, size: 20),
              filled: true,
              fillColor: readOnly ? Colors.grey.shade100 : Colors.grey.shade50,
              contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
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
                borderSide: BorderSide(color: readOnly ? Colors.grey.shade200 : AppColors.primary, width: 1.5),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDateField({bool readOnly = false}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            "Date",
            style: GoogleFonts.kumbhSans(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade700,
            ),
          ),
          const SizedBox(height: 6),
          TextField(
            controller: dateController,
            readOnly: true,
            onTap: null,
            style: GoogleFonts.kumbhSans(
              fontSize: 15,
              fontWeight: FontWeight.w500,
              color: readOnly ? Colors.grey.shade800 : Colors.black87,
            ),
            decoration: InputDecoration(
              prefixIcon: Icon(Icons.calendar_today_outlined, color: Colors.grey.shade400, size: 20),
              filled: true,
              fillColor: readOnly ? Colors.grey.shade100 : Colors.grey.shade50,
              contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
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
                borderSide: BorderSide(color: readOnly ? Colors.grey.shade200 : AppColors.primary, width: 1.5),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
