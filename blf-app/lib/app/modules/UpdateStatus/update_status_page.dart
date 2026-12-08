import 'package:blf/utils/app_loader.dart';
import 'package:blf/widgets/custom_button.dart';
import 'package:blf/widgets/custom_textfield.dart';
import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../../utils/app_colors.dart';
import '../../../widgets/custom_appbar.dart';
import '../ReferralSlip/referral_slip_view.dart';
import '../TYFCB/tyfcb_view.dart';
import 'UpdateStatusController.dart';

class UpdateStatusPage extends StatelessWidget {
  final bool isModal;
  UpdateStatusPage({super.key, this.isModal = false});

  final UpdateStatusController controller = Get.isRegistered<UpdateStatusController>()
      ? Get.find<UpdateStatusController>()
      : Get.put(UpdateStatusController());

  /// Dedicated Full-Screen Page Navigation with 1.2s Loader
  static Future<void> show(BuildContext context) async {
    await AppLoader.navigateWithLoader(
      context: context,
      message: "Preparing status update...",
      page: UpdateStatusPage(isModal: false),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.white,
      appBar: isModal ? null : const CustomAppBar(title: "Update Status", showBackButton: true),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Obx(() {
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildDate(context, controller),
                const SizedBox(height: 20),
                _buildName(controller),
                const SizedBox(height: 20),
                _buildStatus(controller),
                const SizedBox(height: 20),
                _buildComments(controller),
                const SizedBox(height: 30),
                CustomButton(text: "UPDATE", onTap: () => controller.updateStatus()),
              ],
            );
          }),
        ),
      ),
    );
  }

  // -------------------- DATE BOX --------------------
  Widget _buildDate(BuildContext context, UpdateStatusController c) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.darkgreen,
        borderRadius: BorderRadius.circular(8),
      ),
      child: GestureDetector(
        onTap: () async {
          final pick = await showDatePicker(
            context: context,
            initialDate: c.selectedDate.value,
            firstDate: DateTime(2000),
            lastDate: DateTime(2100),
          );
          if (pick != null) c.selectedDate.value = pick;
        },
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Icon(
              Icons.offline_share,
              color: Colors.white,
            ),
            const SizedBox(width: 10),

            // MAIN TEXT SECTION
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      // DATE TEXT
                      Expanded(
                        child: Text(
                          "Date: ${c.selectedDate.value.day}-"
                              "${c.selectedDate.value.month}-"
                              "${c.selectedDate.value.year}",
                          style: GoogleFonts.kumbhSans(
                            color: AppColors.white,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),

                      // ICON RIGHT SIDE
                      GestureDetector(
                        onTap: () {
                          ReferralSlipPage.show(context);
                        },
                        child: Icon(
                          CupertinoIcons.eye_fill,
                          color: AppColors.white,
                        ),
                      ),
                    ],
                  ),

                  const SizedBox(height: 4),

                  // NAME
                  Text(
                    "Abhi Josi",
                    style: GoogleFonts.kumbhSans(
                      color: Colors.white70,
                      fontWeight: FontWeight.w500,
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

  // -------------------- NAME FIELD --------------------
  Widget _buildName(UpdateStatusController c) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          "Name",
          style: GoogleFonts.kumbhSans(
            fontSize: 14,
            color: AppColors.textLight,
            fontWeight: FontWeight.w500,
          ),
        ),
        const SizedBox(height: 6),
        CustomTextField(
          hint: "Enter Name",
          icon: Icons.person,
          controller: controller.nametextfiled,
        ),

              ],
    );
  }

  // -------------------- STATUS DROPDOWN --------------------
  Widget _buildStatus(UpdateStatusController c) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          "Select Status",
          style: GoogleFonts.kumbhSans(
            fontSize: 14,
            color: AppColors.textLight,
            fontWeight: FontWeight.w500,
          ),
        ),

        const SizedBox(height: 6),

        // ----------------- LIST STYLE LIKE SCREENSHOT -----------------
        ListView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          itemCount: c.statusList.length,
          itemBuilder: (context, index) {
            String status = c.statusList[index];
            bool isSelected = c.selectedStatus.value == status;

            return GestureDetector(
              onTap: () => c.selectedStatus.value = status,
              child: Container(
                padding: const EdgeInsets.symmetric(vertical: 5, horizontal: 5),
                decoration: const BoxDecoration(
                  border: Border(
                    bottom: BorderSide(color: Colors.grey, width: 0.5),
                  ),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        status,
                        style: GoogleFonts.kumbhSans(
                          fontSize: 16,
                          color: Colors.red.shade700,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),

                    // RIGHT COLOR BAR
                    Container(
                      width: 40,
                      height: 35,
                      decoration: BoxDecoration(
                        color: _getStatusColor(status),
                      ),
                      child: isSelected
                          ? const Icon(Icons.check, color: Colors.white)
                          : null,
                    ),
                  ],
                ),
              ),
            );
          },
        ),

        // Prompt to punch BAC when "Got the business" is selected
        if (c.selectedStatus.value == "Got the business") ...[
          Container(
            margin: const EdgeInsets.only(top: 14),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFE8F5E9),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: const Color(0xFFA5D6A7)),
            ),
            child: Row(
              children: [
                const Icon(Icons.stars_rounded, color: Color(0xFF2E7D32), size: 24),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        "Deal Won! Punch BAC Slip",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: const Color(0xFF2E7D32),
                        ),
                      ),
                      Text(
                        "Acknowledge and credit the member with a BAC slip.",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 11,
                          color: Colors.grey.shade700,
                        ),
                      ),
                    ],
                  ),
                ),
                ElevatedButton(
                  onPressed: () {
                    Get.to(() => TyfcbView());
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF1B5E20),
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                    minimumSize: Size.zero,
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(6)),
                    elevation: 0,
                  ),
                  child: const Text("PUNCH BAC", style: TextStyle(fontWeight: FontWeight.w700, color: Colors.white, fontSize: 11)),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }

  // -------------------- COMMENTS --------------------
  Widget _buildComments(UpdateStatusController c) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          "Comments",
          style: GoogleFonts.kumbhSans(
            fontSize: 14,
            color: AppColors.textLight,
            fontWeight: FontWeight.w500,
          ),
        ),
        const SizedBox(height: 6),

        TextFormField(
          controller:c.commentstextfiled,   // ← Use GetX controller directly
          maxLines: 4,
          style: GoogleFonts.kumbhSans(
            fontSize: 16,
            color: Colors.black,
          ),
          decoration: InputDecoration(
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(14),
              borderSide: BorderSide(color: AppColors.primaryColor, width: 1.8),
            ),
            contentPadding: const EdgeInsets.all(12),
            hintText: "Add comments",
            hintStyle: GoogleFonts.kumbhSans(
              color: Colors.grey.shade500,
            ),
            filled: true,
            fillColor: Colors.white,
          ),
        ),
      ],
    );
  }

  // Helper method to get color for status tags
  final Map<String, Color> _assignedColors = {};
  final List<Color> _uniqueColors = [
    Colors.grey,
    Colors.yellow,
    Colors.blue,
    Colors.green,
    Colors.red,
    Colors.orange,
    Colors.purple,
    Colors.teal,
    Colors.brown,
    Colors.black,
  ];

  Color _getStatusColor(String status) {
    if (_assignedColors.containsKey(status)) {
      return _assignedColors[status]!;
    }

    // Assign next unused color
    if (_assignedColors.length < _uniqueColors.length) {
      _assignedColors[status] = _uniqueColors[_assignedColors.length];
    } else {
      // Fallback (in case statuses exceed colors)
      _assignedColors[status] = Colors.grey;
    }

    return _assignedColors[status]!;
  }
}