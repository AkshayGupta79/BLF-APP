import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../../utils/app_colors.dart';
import '../../../widgets/custom_textfield.dart';
import 'outside_referral_controller.dart';

class OutsideReferralView extends StatelessWidget {
  final String? initialType;

  OutsideReferralView({super.key, this.initialType});

  final OutsideReferralController controller = Get.put(
    OutsideReferralController(),
  );

  @override
  Widget build(BuildContext context) {
    if (initialType != null && controller.referralType.value != initialType) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        controller.referralType.value = initialType!;
      });
    }

    final bottomInset = MediaQuery.of(context).padding.bottom;
    return Scaffold(
      backgroundColor: AppColors.white,
      appBar: CustomAppBar(title: "Referral", showBackButton: true),
      body: SafeArea(
        bottom: true,
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(16, 16, 16, bottomInset + 28),
          physics: const BouncingScrollPhysics(),
          child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            /// HEADER
            _buildHeader(context),

            const SizedBox(height: 25),

            /// REFERRAL TYPE (Inside / Outside)
            _buildLabel("Referral Type *"),
            Obx(
              () => Row(
                children: [
                  Expanded(
                    child: _buildReferralTypeButton(
                      label: "Inside Referral",
                      isSelected: controller.referralType.value == "Inside",
                      onTap: () => controller.referralType.value = "Inside",
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: _buildReferralTypeButton(
                      label: "Outside Referral",
                      isSelected: controller.referralType.value == "Outside",
                      onTap: () => controller.referralType.value = "Outside",
                    ),
                  ),
                ],
              ),
            ),

            /// Inside Referral Auto-Fill Info Banner
            Obx(() {
              if (controller.referralType.value == "Inside") {
                return Container(
                  margin: const EdgeInsets.only(top: 10),
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: AppColors.primary.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: AppColors.primary.withValues(alpha: 0.3)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.check_circle_rounded, size: 16, color: AppColors.primaryDark),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          "Self Referral selected: Your Name & Number are auto-filled.",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: AppColors.primaryDark,
                          ),
                        ),
                      ),
                    ],
                  ),
                );
              }
              return const SizedBox();
            }),

            const SizedBox(height: 20),

            /// REFERRAL STATUS
            _buildLabel("Referral Status *"),
            Obx(
              () => Wrap(
                spacing: 12,
                runSpacing: 10,
                children: controller.statusList.map((status) {
                  bool selected = controller.selectedStatus.value == status;

                  return _buildOptionButton(
                    label: status,
                    isSelected: selected,
                    onTap: () => controller.selectedStatus.value = status,
                  );
                }).toList(),
              ),
            ),

            const SizedBox(height: 20),

            /// NAME
            _buildLabel("Name *"),
            CustomTextField(
              hint: "Enter Name",
              controller: controller.address,
              icon: Icons.person,
              suffixIcon: IconButton(
                icon: const Icon(Icons.contact_phone, color: AppColors.primary),
                onPressed: () => controller.pickContact(),
              ),
            ),
            const SizedBox(height: 20),

            /// PHONE
            _buildLabel("Telephone *"),
            CustomTextField(
              hint: "Enter Telephone Number",
              controller: controller.phone,
              icon: Icons.call,
              keyboard: TextInputType.phone,
            ),
            const SizedBox(height: 20),

            /// EMAIL
            _buildLabel("Email (Optional)"),
            CustomTextField(
              hint: "Enter Email",
              controller: controller.email,
              icon: Icons.email,
            ),
            const SizedBox(height: 20),

            /// COMMENTS
            _buildLabel("Comments *"),
            _buildTextField(
              hint: "Enter Comments",
              maxLines: 3,
              onChanged: (v) => controller.comment.value = v,
            ),

            const SizedBox(height: 25),

            /// HOT REFERRAL SLIDER
            _buildLabel("How hot is this referral?"),
            Obx(
              () => Slider(
                value: controller.hotLevel.value,
                min: 1,
                max: 10,
                activeColor: AppColors.primaryDark,
                divisions: 9,
                label: controller.hotLevel.value.toString(),
                onChanged: (v) => controller.hotLevel.value = v,
              ),
            ),

            const SizedBox(height: 15),

            /// 🔴 ON-SCREEN ERROR BANNER
            Obx(() {
              final error = controller.errorMessage.value;
              if (error.isEmpty) return const SizedBox.shrink();

              IconData errorIcon = Icons.error_outline_rounded;
              if (error.toLowerCase().contains("person") ||
                  error.toLowerCase().contains("member")) {
                errorIcon = Icons.person_outline_rounded;
              } else if (error.toLowerCase().contains("status")) {
                errorIcon = Icons.flag_outlined;
              } else if (error.toLowerCase().contains("name")) {
                errorIcon = Icons.badge_outlined;
              } else if (error.toLowerCase().contains("phone") ||
                  error.toLowerCase().contains("telephone")) {
                errorIcon = Icons.phone_outlined;
              } else if (error.toLowerCase().contains("email")) {
                errorIcon = Icons.email_outlined;
              } else if (error.toLowerCase().contains("comment") ||
                  error.toLowerCase().contains("details")) {
                errorIcon = Icons.comment_outlined;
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

            /// CONFIRM BUTTON
            Obx(() {
              final isLoading = controller.isLoading.value;
              return GestureDetector(
                behavior: HitTestBehavior.opaque,
                onTap: isLoading
                    ? null
                    : () => controller.submitOutsideReferral(context),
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
                            "Confirm",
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

  // ========================== HEADER =============================
  Widget _buildHeader(BuildContext context) {
    return GestureDetector(
      onTap: () {
        if (Get.isBottomSheetOpen == true) return;
        _openPeopleBottomSheet(context);
        if (controller.users.isEmpty) {
          controller.fetchUsers();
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
                    "Referral Person:",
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
                  fontSize: 15,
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

  // ======================= LABEL =======================
  Widget _buildLabel(String text) {
    bool isMandatory = text.endsWith(" *");
    bool isOptional = text.endsWith(" (Optional)");
    String cleanText = text;
    if (isMandatory) {
      cleanText = text.substring(0, text.length - 2);
    } else if (isOptional) {
      cleanText = text.substring(0, text.length - 11);
    }

    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: RichText(
        text: TextSpan(
          style: GoogleFonts.kumbhSans(
            fontSize: 15,
            fontWeight: FontWeight.w600,
            color: Colors.grey[700],
          ),
          children: [
            TextSpan(text: cleanText),
            if (isMandatory)
              const TextSpan(
                text: " *",
                style: TextStyle(color: Colors.red),
              ),
            if (isOptional)
              TextSpan(
                text: " (Optional)",
                style: GoogleFonts.kumbhSans(
                  fontSize: 13,
                  fontWeight: FontWeight.normal,
                  color: Colors.grey[500],
                ),
              ),
          ],
        ),
      ),
    );
  }

  // ======================= TEXT FIELD =======================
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

  // ======================= OPTION BUTTON =======================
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

  void _openPeopleBottomSheet(BuildContext context) {
    final RxList<Map<String, dynamic>> tempFiltered =
        List<Map<String, dynamic>>.from(controller.users).obs;

    final TextEditingController searchCtrl = TextEditingController();

    searchCtrl.clear();
    tempFiltered.assignAll(controller.users);

    // Watch for updates in case the users fetch call returns after the sheet is opened!
    final worker = ever(controller.users, (List<Map<String, dynamic>> newUsers) {
      tempFiltered.assignAll(newUsers);
    });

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
                  if (controller.isOpeningSheet.value) {
                    return const Center(child: CircularProgressIndicator());
                  }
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
    ).then((_) => worker.dispose());
  }
}

Widget _buildReferralTypeButton({
  required String label,
  required bool isSelected,
  required VoidCallback onTap,
}) {
  return GestureDetector(
    onTap: onTap,
    child: Container(
      padding: const EdgeInsets.symmetric(vertical: 14),
      decoration: BoxDecoration(
        color: isSelected ? AppColors.primaryDark : Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isSelected ? AppColors.primaryDark : Colors.grey.shade400,
        ),
        boxShadow: isSelected
            ? [
                BoxShadow(
                  color: AppColors.primaryDark.withValues(alpha: 0.25),
                  blurRadius: 8,
                  offset: const Offset(0, 4),
                ),
              ]
            : [],
      ),
      child: Center(
        child: Text(
          label,
          style: GoogleFonts.kumbhSans(
            fontSize: 15,
            fontWeight: FontWeight.w700,
            color: isSelected ? Colors.white : AppColors.black,
          ),
        ),
      ),
    ),
  );
}
