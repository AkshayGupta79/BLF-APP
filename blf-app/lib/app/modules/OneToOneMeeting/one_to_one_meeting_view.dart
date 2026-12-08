import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../../utils/app_colors.dart';
import '../../../widgets/custom_textfield.dart';
import 'controller/one_to_one_meeting_controller.dart';
import 'package:intl/intl.dart';

class OneToOneMeetingView extends StatelessWidget {
  OneToOneMeetingView({super.key});

  final OneToOneMeetingController controller = Get.put(
    OneToOneMeetingController(),
  );

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.of(context).padding.bottom;
    return Scaffold(
      backgroundColor: AppColors.white,
      appBar: CustomAppBar(title: "One-to-One Meeting", showBackButton: true),
      body: SafeArea(
        bottom: true,
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(16, 16, 16, bottomInset + 28),
          physics: const BouncingScrollPhysics(),
          child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            /// MET WITH
            _buildMetWithHeader(context),
            const SizedBox(height: 20),

            /// INITIATED BY
            _buildLabel("Initiated By"),
            Obx(
              () => Wrap(
                spacing: 12,
                runSpacing: 10,
                children: controller.initiatedByList.map((option) {
                  bool selected =
                      controller.selectedInitiatedBy.value == option;
                  return _buildOptionButton(
                    label: option,
                    isSelected: selected,
                    onTap: () => controller.selectedInitiatedBy.value = option,
                  );
                }).toList(),
              ),
            ),

            const SizedBox(height: 20),

            /// LOCATION
            _buildLabel("Meeting Location"),
            CustomTextField(
              hint: "Enter location",
              controller: controller.locationController,
              icon: Icons.location_on,
            ),

            const SizedBox(height: 20),

            /// DATE
            _buildLabel("Meeting Date"),
            Obx(
              () => GestureDetector(
                onTap: () async {
                  DateTime? picked = await showDatePicker(
                    context: context,
                    initialDate: controller.meetingDate.value,
                    firstDate: DateTime(2000),
                    lastDate: DateTime(2100),
                  );
                  if (picked != null) controller.meetingDate.value = picked;
                },
                child: _buildDateBox(),
              ),
            ),

            const SizedBox(height: 20),

            /// AGENDA
            _buildLabel("Agenda *"),
            _buildTextField(
              hint: "Enter meeting agenda",
              maxLines: 3,
              onChanged: (v) => controller.agenda.value = v,
            ),

            const SizedBox(height: 20),

            /// SUMMARY
            _buildLabel("Meeting Summary *"),
            _buildTextField(
              hint: "Enter meeting summary",
              maxLines: 3,
              onChanged: (v) => controller.summary.value = v,
            ),

            const SizedBox(height: 20),

            /// MEETING IMAGE
            _buildLabel("Meeting Image"),
            Obx(() {
              return GestureDetector(
                onTap: controller.pickImage,
                child: Container(
                  height: 140,
                  width: double.infinity,
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: AppColors.primaryDark,
                      width: 1.5,
                    ),
                  ),
                  child: controller.meetingImage.value == null
                      ? Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: const [
                            Icon(Icons.upload_file, size: 40),
                            SizedBox(height: 6),
                            Text("Upload Image"),
                          ],
                        )
                      : ClipRRect(
                          borderRadius: BorderRadius.circular(14),
                          child: Image.file(
                            controller.meetingImage.value!,
                            fit: BoxFit.cover,
                          ),
                        ),
                ),
              );
            }),

            const SizedBox(height: 15),

            /// 🔴 ON-SCREEN ERROR BANNER
            Obx(() {
              final error = controller.errorMessage.value;
              if (error.isEmpty) return const SizedBox.shrink();

              IconData errorIcon = Icons.error_outline_rounded;
              if (error.toLowerCase().contains("person") ||
                  error.toLowerCase().contains("member")) {
                errorIcon = Icons.person_outline_rounded;
              } else if (error.toLowerCase().contains("location")) {
                errorIcon = Icons.location_on_outlined;
              } else if (error.toLowerCase().contains("agenda")) {
                errorIcon = Icons.event_note_outlined;
              } else if (error.toLowerCase().contains("summary") ||
                  error.toLowerCase().contains("notes")) {
                errorIcon = Icons.summarize_outlined;
              }

              return Container(
                width: double.infinity,
                margin: const EdgeInsets.only(bottom: 16),
                padding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 12,
                ),
                decoration: BoxDecoration(
                  color: const Color(0xFFFEF2F2),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: const Color(0xFFFCA5A5),
                    width: 1,
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Icon(
                        errorIcon,
                        color: const Color(0xFFDC2626),
                        size: 18,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        error,
                        style: GoogleFonts.kumbhSans(
                          color: const Color(0xFF991B1B),
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          height: 1.3,
                        ),
                      ),
                    ),
                  ],
                ),
              );
            }),

            /// SUBMIT
            Obx(() {
              final isLoading = controller.isLoading.value;
              return GestureDetector(
                behavior: HitTestBehavior.opaque,
                onTap: isLoading ? null : () => controller.submitMeeting(context),
                child: Container(
                  width: double.infinity,
                  height: 52,
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [
                        AppColors.primaryDark,
                        AppColors.green,
                      ],
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                    ),
                    borderRadius: BorderRadius.circular(12),
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.primary.withValues(alpha: 0.3),
                        blurRadius: 14,
                        offset: const Offset(0, 6),
                      ),
                    ],
                  ),
                  child: Center(
                    child: isLoading
                        ? const SizedBox(
                            height: 24,
                            width: 24,
                            child: CircularProgressIndicator(
                              strokeWidth: 2.5,
                              color: Colors.white,
                            ),
                          )
                        : Text(
                            "Submit",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 18,
                              fontWeight: FontWeight.w700,
                              color: Colors.white,
                            ),
                          ),
                  ),
                ),
              );
            }),
          ],
        ),
      ),
    ),
    );
  }

  // ================= UI HELPERS =================

  Widget _buildDateBox() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.darkgreen, width: 1.5),
      ),
      child: Text(
        DateFormat('EEEE, dd MMM yyyy').format(controller.meetingDate.value),
        style: GoogleFonts.kumbhSans(fontSize: 16),
      ),
    );
  }

  Widget _buildMetWithHeader(BuildContext context) {
    return GestureDetector(
      onTap: () async {
        if (controller.isOpeningSheet.value) return;
        if (Get.isBottomSheetOpen == true) return;

        controller.isOpeningSheet.value = true;
        try {
          await controller.fetchUsers();
          if (Get.isBottomSheetOpen == true) return;
          _openMetWithBottomSheet(context);
        } finally {
          controller.isOpeningSheet.value = false;
        }
      },
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(
          color: AppColors.primary.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppColors.primary, width: 0.5),
        ),
        child: Obx(
          () => Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(
                    "Met With:",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: Colors.grey[600],
                    ),
                  ),
                  const Spacer(),
                  const Icon(Icons.search),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                controller.selectedPerson.value.isEmpty
                    ? "Select Person"
                    : controller.selectedPerson.value,
                style: GoogleFonts.kumbhSans(
                  fontSize: 20,
                  fontWeight: FontWeight.w700,
                  color: AppColors.primaryDark,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildLabel(String text) => Padding(
    padding: const EdgeInsets.only(bottom: 6),
    child: Text(
      text,
      style: GoogleFonts.kumbhSans(
        fontSize: 15,
        fontWeight: FontWeight.w600,
        color: Colors.grey[700],
      ),
    ),
  );

  Widget _buildTextField({
    required String hint,
    int maxLines = 1,
    required Function(String) onChanged,
  }) {
    return TextField(
      maxLines: maxLines,
      style: GoogleFonts.kumbhSans(fontSize: 16),
      decoration: InputDecoration(
        hintText: hint,
        hintStyle: GoogleFonts.kumbhSans(color: Colors.grey[400]),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide(color: AppColors.primaryColor, width: 1.8),
        ),
      ),
      onChanged: onChanged,
    );
  }

  Widget _buildOptionButton({
    required String label,
    required bool isSelected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.primaryDark : Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: AppColors.green),
        ),
        child: Text(
          label,
          style: GoogleFonts.kumbhSans(
            fontSize: 14,
            fontWeight: FontWeight.w600,
            color: isSelected ? Colors.white : AppColors.black,
          ),
        ),
      ),
    );
  }

  void _openMetWithBottomSheet(BuildContext context) {
    final RxList<Map<String, dynamic>> tempFiltered =
        List<Map<String, dynamic>>.from(controller.users).obs;

    final TextEditingController searchCtrl = TextEditingController();

    searchCtrl.clear();
    tempFiltered.assignAll(controller.users);

    Get.bottomSheet(
      Container(
        height: MediaQuery.of(context).size.height * 0.9,
        padding: const EdgeInsets.all(16),
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
        child: Column(
          children: [
            Container(
              width: 40,
              height: 5,
              decoration: BoxDecoration(
                color: Colors.grey[300],
                borderRadius: BorderRadius.circular(10),
              ),
            ),

            const SizedBox(height: 12),

            Text(
              "Select Person",
              style: GoogleFonts.kumbhSans(
                fontSize: 18,
                fontWeight: FontWeight.w700,
              ),
            ),

            const SizedBox(height: 12),

            TextField(
              controller: searchCtrl,
              decoration: InputDecoration(
                prefixIcon: const Icon(Icons.search),
                hintText: "Search person",
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              onChanged: (val) {
                tempFiltered.assignAll(
                  controller.users.where(
                    (u) => u['name'].toString().toLowerCase().contains(
                      val.toLowerCase(),
                    ),
                  ),
                );
              },
            ),

            const SizedBox(height: 12),

            Expanded(
              child: Obx(() {
                if (tempFiltered.isEmpty) {
                  return const Center(child: Text("No users found"));
                }

                return ListView.builder(
                  itemCount: tempFiltered.length,
                  itemBuilder: (_, index) {
                    final user = tempFiltered[index];
                    final name = user['name'].toString();

                    return Obx(() {
                      final isSelected =
                          controller.selectedPerson.value == name;

                      return GestureDetector(
                        behavior: HitTestBehavior.opaque,
                        onTap: () {
                          if (isSelected) {
                            controller.selectedPerson.value = "";
                          } else {
                            controller.selectedPerson.value = name;
                          }
                          FocusScope.of(context).unfocus();
                          Navigator.of(context).pop(); // Close bottom sheet natively!
                        },
                        child: Container(
                          margin: const EdgeInsets.symmetric(vertical: 6),
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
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
                              // Selection circle indicator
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
                              
                              // Nice Initial Avatar
                              CircleAvatar(
                                radius: 18,
                                backgroundColor: isSelected 
                                    ? AppColors.primaryDark 
                                    : AppColors.primary.withValues(alpha: 0.1),
                                child: Text(
                                  name.isNotEmpty ? name[0].toUpperCase() : "?",
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 14,
                                    fontWeight: FontWeight.bold,
                                    color: isSelected ? Colors.white : AppColors.primaryDark,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 15),
                              
                              // Name
                              Expanded(
                                child: Text(
                                  name,
                                  style: GoogleFonts.kumbhSans(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w600,
                                    color: Colors.black87,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    });
                  },
                );
              }),
            ),
          ],
        ),
      ),
      isScrollControlled: true,
    );
  }
}
