import 'package:blf/utils/app_loader.dart';
import 'package:blf/app/modules/Community/Testimonials/testimonials_api.dart';
import 'package:blf/widgets/custom_appbar.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/utils/slip_png_exporter.dart';
import 'package:blf/app/services/notification_helper_service.dart';
import 'package:blf/app/services/member_directory_service.dart';
import 'package:blf/app/modules/Referral/referral_api.dart';
import '../../../../utils/app_colors.dart';

class TestimonialDetailsPage extends StatefulWidget {
  final bool isModal;
  final Map<String, dynamic>? dataParam;
  final String? typeParam;
  final bool isProductAppreciation;

  const TestimonialDetailsPage({
    super.key,
    this.isModal = false,
    this.dataParam,
    this.typeParam,
    this.isProductAppreciation = false,
  });

  /// Dedicated Full-Screen Page Navigation with 1.2s Loader
  static Future<void> show(
    BuildContext context, {
    required Map<String, dynamic> data,
    required String type,
    bool isProductAppreciation = false,
  }) async {
    await AppLoader.navigateWithLoader(
      context: context,
      message: "Retrieving appreciation details...",
      page: TestimonialDetailsPage(
        isModal: false,
        dataParam: data,
        typeParam: type,
        isProductAppreciation: isProductAppreciation,
      ),
    );
  }

  @override
  State<TestimonialDetailsPage> createState() => _TestimonialDetailsPageState();
}

class _TestimonialDetailsPageState extends State<TestimonialDetailsPage> {
  final GlobalKey _slipKey = GlobalKey();
  bool _isEditing = false;

  late Map<String, dynamic> data;
  late String type;
  late bool isTestimonialMode;

  late TextEditingController amountController;
  late TextEditingController categoryController;
  late TextEditingController refTypeController;
  late TextEditingController descriptionController;
  late TextEditingController messageController;

  @override
  void initState() {
    super.initState();
    final args = Get.arguments ?? {};
    data = Map<String, dynamic>.from(widget.dataParam ?? args["data"] ?? {});
    type = widget.typeParam ?? args["type"] ?? "received";

    final amountStr = data["amount"]?.toString() ?? "0";
    final String bizCatCheck = (data["business_category"] ?? data["category"] ?? "").toString().trim();
    isTestimonialMode = widget.isProductAppreciation ||
        (amountStr == "0" && bizCatCheck.isEmpty && (data["member_id"] != null || data["message"] != null));

    _initControllers();
    _resolveNameAndImage();
  }

  void _resolveNameAndImage() async {
    final currentName = (data["name"] ?? "").toString().trim();
    if (currentName.isNotEmpty && currentName != "BLF Member" && currentName != "Member") {
      return;
    }

    String targetUid = "";
    if (isTestimonialMode) {
      targetUid = type == "received"
          ? (data["user_id"] ?? "").toString()
          : (data["member_id"] ?? "").toString();
    } else {
      targetUid = type == "received"
          ? (data["user_id"] ?? "").toString()
          : (data["given_user_id"] ?? "").toString();
    }

    if (targetUid.isEmpty || targetUid == "0") return;

    // 1. Instant 0ms cache check from MemberDirectoryService
    String resolvedName = MemberDirectoryService.getName(targetUid, fallback: "");
    String resolvedImg = MemberDirectoryService.getImage(targetUid);

    // 2. Network fallback if not in local cache
    if (resolvedName.isEmpty) {
      try {
        final fetched = await ReferralApi.fetchUserNameBySno(targetUid);
        if (fetched.isNotEmpty) resolvedName = fetched;
      } catch (_) {}
    }

    if (mounted && resolvedName.isNotEmpty) {
      setState(() {
        data["name"] = resolvedName;
        if (resolvedImg.isNotEmpty) {
          data["image"] = resolvedImg;
        }
      });
    }
  }

  void _initControllers() {
    amountController = TextEditingController(text: (data["amount"] ?? "").toString());
    categoryController = TextEditingController(text: (data["business_category"] ?? data["category"] ?? "").toString());
    refTypeController = TextEditingController(text: (data["referral_type"] ?? data["type"] ?? "").toString());
    descriptionController = TextEditingController(text: (data["description"] ?? data["message"] ?? data["comment"] ?? "").toString());
    messageController = TextEditingController(text: (data["message"] ?? data["testimonial"] ?? data["feedback"] ?? data["comment"] ?? "").toString());
  }

  void _resetControllers() {
    amountController.text = (data["amount"] ?? "").toString();
    categoryController.text = (data["business_category"] ?? data["category"] ?? "").toString();
    refTypeController.text = (data["referral_type"] ?? data["type"] ?? "").toString();
    descriptionController.text = (data["description"] ?? data["message"] ?? data["comment"] ?? "").toString();
    messageController.text = (data["message"] ?? data["testimonial"] ?? data["feedback"] ?? data["comment"] ?? "").toString();
  }

  @override
  void dispose() {
    amountController.dispose();
    categoryController.dispose();
    refTypeController.dispose();
    descriptionController.dispose();
    messageController.dispose();
    super.dispose();
  }

  Future<void> _saveChanges() async {
    final int? sno = int.tryParse(data["sno"]?.toString() ?? "");
    if (sno == null) return;

    try {
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (_) => const Center(child: CircularProgressIndicator()),
      );

      bool success = false;
      if (isTestimonialMode) {
        final msg = messageController.text.trim();
        if (msg.isEmpty) {
          Navigator.pop(context);
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text("Please enter feedback message")),
          );
          return;
        }
        success = await TestimonialsApi.updateProductAppreciation(
          sno: sno,
          message: msg,
        );
        if (success) {
          data["message"] = msg;
          data["testimonial"] = msg;
          data["feedback"] = msg;
        }
      } else {
        // BAC
        final parsedAmt = double.tryParse(amountController.text.trim()) ?? 0.0;
        final cat = categoryController.text.trim();
        final rType = refTypeController.text.trim();
        final desc = descriptionController.text.trim();

        if (parsedAmt <= 0) {
          Navigator.pop(context);
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text("Please enter a valid amount greater than 0")),
          );
          return;
        }

        success = await TestimonialsApi.updateBAC(
          sno: sno,
          amount: parsedAmt,
          businessCategory: cat,
          referralType: rType,
          description: desc,
        );
        if (success) {
          data["amount"] = parsedAmt.toStringAsFixed(2);
          data["business_category"] = cat;
          data["category"] = cat;
          data["referral_type"] = rType;
          data["description"] = desc;
        }
      }

      if (!mounted) return;
      Navigator.pop(context); // close loader

      if (success) {
        setState(() {
          _isEditing = false;
        });
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: const Color(0xFF1B5E20),
            content: Text(isTestimonialMode
                ? "Product Appreciation updated successfully"
                : "BAC updated successfully"),
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: Colors.red,
            content: Text(isTestimonialMode
                ? "Failed to update Product Appreciation"
                : "Failed to update BAC"),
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

  Future<void> _deletePunch() async {
    final int? sno = int.tryParse(data["sno"]?.toString() ?? "");
    if (sno == null) return;

    final confirm = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        title: Text(isTestimonialMode ? "Delete Appreciation" : "Delete BAC"),
        content: Text("Are you sure you want to delete this ${isTestimonialMode ? 'product appreciation' : 'business acknowledgement'}?"),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text("Cancel"),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red.shade600),
            child: const Text("Delete", style: TextStyle(color: Colors.white)),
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

      final recipientId = int.tryParse((data["given_user_id"] ?? data["member_id"] ?? "").toString());

      if (isTestimonialMode) {
        await TestimonialsApi.deleteTestimonial(sno, table: "feedback_testimonial");
        if (recipientId != null) {
          await NotificationHelperService.deletePunchNotification(
            recipientUserId: recipientId,
            punchType: "appreciation",
          );
        }
      } else {
        await TestimonialsApi.deleteTestimonial(sno, table: "thankyou_given");
        if (recipientId != null) {
          await NotificationHelperService.deletePunchNotification(
            recipientUserId: recipientId,
            punchType: "bac",
          );
        }
      }

      if (!mounted) return;
      Navigator.pop(context); // close loader
      Navigator.pop(context, true); // return back
    } catch (e) {
      if (mounted) {
        Navigator.pop(context);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: Colors.red, content: Text(e.toString())),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final date = data["date"]?.toString() ?? "";
    final amount = data["amount"]?.toString() ?? "0";

    final bottomInset = MediaQuery.of(context).padding.bottom;
    final contentBody = SafeArea(
      bottom: true,
      child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(16, 16, 16, bottomInset + 28),
        physics: const BouncingScrollPhysics(),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            RepaintBoundary(
              key: _slipKey,
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Column(
                  children: [
                    _topCard(data),
                    const SizedBox(height: 16),
                    if (_isEditing)
                      _buildEditForm()
                    else
                      _contentBlock(data),
                    const SizedBox(height: 12),
                    _buildWatermark(isTestimonialMode),
                  ],
                ),
              ),
            ),

            const SizedBox(height: 20),

            _displayToggle(),

            if (type == "given") ...[
              const SizedBox(height: 24),
              if (!_isEditing) ...[
                Row(
                  children: [
                    Expanded(
                      flex: 2,
                      child: SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: () async {
                            final String rawDesc = (data["description"] ?? data["message"] ?? data["comment"] ?? "").toString().trim();
                            final String bizCat = (data["business_category"] ?? data["category"] ?? "").toString().trim();
                            final String refType = (data["referral_type"] ?? data["type"] ?? "Inside").toString().trim();

                            String slipText;
                            String prefix;

                            if (isTestimonialMode) {
                              final String memberName = (data["name"] ?? "Member").toString().trim();
                              slipText = 
                                  "==================================\n"
                                  "⭐ *PRODUCT APPRECIATION SLIP* ⭐\n"
                                  "==================================\n\n"
                                  "👤 *Member Name:* $memberName\n"
                                  "📅 *Date:* $date\n"
                                  "💬 *Testimonial:* $rawDesc\n\n"
                                  "🏢 _Shared via Business Leaders Forum (BLF) Application_";
                              prefix = "BLF_Appreciation_Slip";
                            } else {
                              // BAC Slip
                              String giver = (data["giver_name"] ?? "").toString().trim();
                              String recipient = (data["recipient_name"] ?? "").toString().trim();

                              if (giver.isEmpty || recipient.isEmpty) {
                                final currentName = await NotificationHelperService.getSenderName();
                                if (type == "given") {
                                  giver = currentName.isNotEmpty ? currentName : "Member";
                                  recipient = (data["name"] ?? "Member").toString().trim();
                                } else {
                                  giver = (data["name"] ?? "Member").toString().trim();
                                  recipient = currentName.isNotEmpty ? currentName : "Member";
                                }
                              }

                              slipText = 
                                  "==================================\n"
                                  "🌟 *BUSINESS ACKNOWLEDGEMENT SLIP* 🌟\n"
                                  "==================================\n\n"
                                  "👤 *Given By:* $giver\n"
                                  "👤 *Given To:* $recipient\n"
                                  "💰 *Business Amount:* ₹$amount\n"
                                  "📂 *Business Category:* $bizCat\n"
                                  "📈 *Referral Type:* $refType\n"
                                  "📅 *Date:* $date\n"
                                  "📝 *Description:* $rawDesc\n\n"
                                  "🏢 _Shared via Business Leaders Forum (BLF) Application_";
                              prefix = "BLF_BAC_Slip";
                            }

                            await SlipPngExporter.captureSaveAndSharePng(
                              key: _slipKey,
                              context: context,
                              fileNamePrefix: prefix,
                              slipText: slipText,
                            );
                          },
                          icon: const Icon(Icons.share_rounded, color: Colors.white, size: 18),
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
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      flex: 1,
                      child: SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: () {
                            setState(() {
                              _isEditing = true;
                            });
                          },
                          icon: const Icon(Icons.edit_rounded, color: Colors.white, size: 18),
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
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      flex: 1,
                      child: SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: _deletePunch,
                          icon: const Icon(Icons.delete_outline_rounded, color: Colors.white, size: 18),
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
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ] else ...[
                Row(
                  children: [
                    Expanded(
                      flex: 2,
                      child: SizedBox(
                        height: 50,
                        child: ElevatedButton.icon(
                          onPressed: _saveChanges,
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
                            elevation: 0,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      flex: 1,
                      child: SizedBox(
                        height: 50,
                        child: OutlinedButton.icon(
                          onPressed: () {
                            _resetControllers();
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
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ],
          ],
        ),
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
      appBar: CustomAppBar(
        title: type == "given" ? "Given" : "Received",
        showBackButton: true,
      ),
      body: contentBody,
    );
  }

  Widget _buildEditForm() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFF9FAFC),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: Colors.grey.shade200, width: 1.2),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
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
                    isTestimonialMode
                        ? "Editing Appreciation: Modify message below and tap 'Save Changes'"
                        : "Editing BAC: Modify fields below and tap 'Save Changes'",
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

          if (isTestimonialMode) ...[
            _buildInputField(
              "Feedback / Testimonial Message",
              messageController,
              Icons.chat_bubble_outline,
              maxLines: 4,
            ),
          ] else ...[
            _buildInputField(
              "Business Amount (₹)",
              amountController,
              Icons.currency_rupee,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
            ),
            _buildInputField(
              "Business Category",
              categoryController,
              Icons.category_outlined,
            ),
            _buildInputField(
              "Referral Type",
              refTypeController,
              Icons.trending_up_outlined,
            ),
            _buildInputField(
              "Description / Comments",
              descriptionController,
              Icons.description_outlined,
              maxLines: 3,
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildInputField(
    String label,
    TextEditingController controller,
    IconData icon, {
    int maxLines = 1,
    TextInputType keyboardType = TextInputType.text,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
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
            keyboardType: keyboardType,
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
            decoration: InputDecoration(
              prefixIcon: Icon(icon, color: Colors.grey.shade500, size: 20),
              filled: true,
              fillColor: Colors.white,
              contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade300, width: 1),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: Colors.grey.shade300, width: 1),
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

  Widget _buildWatermark(bool isTestimonialMode) {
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
          Flexible(
            child: Text(
              isTestimonialMode
                  ? "BUSINESS LEADERS FORUM (BLF) • APPRECIATION SLIP"
                  : "BUSINESS LEADERS FORUM (BLF) • BAC SLIP",
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.kumbhSans(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: AppColors.primary,
                letterSpacing: 0.5,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ------------------------------------------------------
  // TOP PROFILE CARD
  // ------------------------------------------------------
  Widget _topCard(Map<String, dynamic> data) {
    final String imagePath = data["image"] ?? "";
    final name = data["name"]?.toString() ?? "";
    final date = data["date"]?.toString() ?? "";
    final amount = data["amount"]?.toString() ?? "0";

    // Generate initials for avatar
    String initials = "";
    if (name.isNotEmpty) {
      final parts = name.split(' ');
      if (parts.length > 1) {
        initials = (parts[0][0] + parts[1][0]).toUpperCase();
      } else if (parts[0].isNotEmpty) {
        initials = parts[0][0].toUpperCase();
      }
    }
    if (initials.isEmpty) initials = "?";

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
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
      child: Row(
        children: [
          // Styled Profile Avatar
          Container(
            width: 64,
            height: 64,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              boxShadow: [
                BoxShadow(
                  color: AppColors.primary.withValues(alpha: 0.12),
                  blurRadius: 6,
                  offset: const Offset(0, 3),
                ),
              ],
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(32),
              child: imagePath.isNotEmpty
                  ? CachedNetworkImage(
                      imageUrl: imagePath,
                      fit: BoxFit.cover,
                      placeholder: (context, url) => _buildFallbackAvatar(initials),
                      errorWidget: (context, url, error) => _buildFallbackAvatar(initials),
                    )
                  : _buildFallbackAvatar(initials),
            ),
          ),
          const SizedBox(width: 16),

          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 16.5,
                    fontWeight: FontWeight.w700,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  date,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                    color: Colors.grey.shade500,
                  ),
                ),
                const SizedBox(height: 8),

                // Amount Badge
                if (amount != "0" && amount != "0.00" && amount != "0.0")
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: const Color(0xFFE8F5E9), // Soft Green
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: const Color(0xFFC8E6C9), width: 1),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              "Amount: ",
                              style: GoogleFonts.kumbhSans(
                                fontSize: 12,
                                fontWeight: FontWeight.w500,
                                color: const Color(0xFF2E7D32),
                              ),
                            ),
                            Text(
                              "₹$amount",
                              style: GoogleFonts.kumbhSans(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: const Color(0xFF2E7D32),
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
        ],
      ),
    );
  }

  Widget _buildFallbackAvatar(String initials) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [AppColors.primary, AppColors.primaryDark],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      child: Center(
        child: Text(
          initials,
          style: GoogleFonts.kumbhSans(
            fontSize: 20,
            fontWeight: FontWeight.w700,
            color: Colors.white,
            letterSpacing: 0.5,
          ),
        ),
      ),
    );
  }

  // ------------------------------------------------------
  // FULL TESTIMONIAL CONTENT
  // ------------------------------------------------------
  Widget _contentBlock(Map<String, dynamic> data) {
    final String rawDesc = (data["description"] ??
            data["message"] ??
            data["fullMessage"] ??
            data["comments"] ??
            data["comment"] ??
            data["detail"] ??
            "")
        .toString()
        .trim();

    final bool hasDesc = rawDesc.isNotEmpty;
    final String descText = hasDesc
        ? rawDesc
        : "No additional description or comments were entered for this Business Acknowledgement Slip.";

    final String bizCat = (data["business_category"] ?? data["category"] ?? "").toString().trim();
    final String refType = (data["referral_type"] ?? data["type"] ?? "").toString().trim();

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFF9FAFC),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: Colors.grey.shade200, width: 1.2),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Icon(
                    Icons.notes_rounded,
                    size: 18,
                    color: AppColors.primary,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    "DESCRIPTION / COMMENTS",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: AppColors.primary,
                      letterSpacing: 0.8,
                    ),
                  ),
                ],
              ),
              if (bizCat.isNotEmpty || refType.isNotEmpty)
                Row(
                  children: [
                    if (bizCat.isNotEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        margin: const EdgeInsets.only(right: 6),
                        decoration: BoxDecoration(
                          color: AppColors.primary.withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          bizCat.toUpperCase(),
                          style: GoogleFonts.kumbhSans(
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            color: AppColors.primary,
                          ),
                        ),
                      ),
                    if (refType.isNotEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: Colors.grey.shade200,
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          refType.toUpperCase(),
                          style: GoogleFonts.kumbhSans(
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            color: Colors.grey.shade700,
                          ),
                        ),
                      ),
                  ],
                ),
            ],
          ),
          const SizedBox(height: 10),

          // ORIGINATED FROM REFERRAL CARD (If deal came from referral)
          if (rawDesc.contains("[Linked Referral") || rawDesc.contains("[Ref ID") || bizCat.toUpperCase() == "REFERRAL") ...[
            Builder(
              builder: (context) {
                String linkedRefId = "";
                final match = RegExp(r'\[(?:Linked Referral|Ref ID)\s*#?([0-9]+)\]', caseSensitive: false).firstMatch(rawDesc);
                if (match != null && match.groupCount >= 1) {
                  linkedRefId = match.group(1) ?? "";
                }

                return Container(
                  margin: const EdgeInsets.only(bottom: 12),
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
                        child: const Icon(Icons.link_rounded, color: Color(0xFF2E7D32), size: 16),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Text(
                                  "ORIGINATED FROM REFERRAL",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w800,
                                    color: const Color(0xFF2E7D32),
                                    letterSpacing: 0.5,
                                  ),
                                ),
                                if (linkedRefId.isNotEmpty) ...[
                                  const SizedBox(width: 6),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1.5),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFF2E7D32),
                                      borderRadius: BorderRadius.circular(4),
                                    ),
                                    child: Text(
                                      "Ref #$linkedRefId",
                                      style: GoogleFonts.kumbhSans(
                                        fontSize: 9.5,
                                        fontWeight: FontWeight.w700,
                                        color: Colors.white,
                                      ),
                                    ),
                                  ),
                                ],
                              ],
                            ),
                            const SizedBox(height: 2),
                            Text(
                              linkedRefId.isNotEmpty
                                  ? "This business acknowledgement was generated directly from Referral #$linkedRefId."
                                  : "This business acknowledgement was generated from a closed referral deal.",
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
                );
              },
            ),
          ],

          Text(
            descText,
            style: GoogleFonts.kumbhSans(
              fontSize: 13.5,
              height: 1.5,
              color: hasDesc ? Colors.grey.shade800 : Colors.grey.shade500,
              fontWeight: hasDesc ? FontWeight.w600 : FontWeight.w400,
              fontStyle: hasDesc ? FontStyle.normal : FontStyle.italic,
            ),
          ),
        ],
      ),
    );
  }

  // ------------------------------------------------------
  // DISPLAY TOGGLE
  // ------------------------------------------------------
  Widget _displayToggle() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
      child: Row(
        children: [
          SizedBox(
            height: 24,
            width: 24,
            child: Checkbox(
              value: true,
              onChanged: (v) {},
              activeColor: AppColors.primary,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(6),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Text(
            "Display this Testimonial in my profile",
            style: GoogleFonts.kumbhSans(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade800,
            ),
          ),
        ],
      ),
    );
  }
}
