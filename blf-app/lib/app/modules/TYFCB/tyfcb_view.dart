import 'package:blf/widgets/custom_appbar.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../../utils/app_colors.dart';
import '../../../utils/app_snackbar.dart';
import '../../../widgets/custom_textfield.dart';
import 'TYFCBController.dart';

class TyfcbView extends StatelessWidget {
  final Map<String, dynamic>? referralData;

  TyfcbView({super.key, this.referralData});

  final TyfcbController controller = Get.put(TyfcbController());

  @override
  Widget build(BuildContext context) {
    // If opened from a referral, initialize controller with referral data
    final incomingData = referralData ?? (Get.arguments is Map<String, dynamic> ? Get.arguments as Map<String, dynamic> : null);
    if (incomingData != null && controller.linkedReferral.value == null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        controller.initFromReferral(incomingData);
      });
    }

    final bottomInset = MediaQuery.of(context).padding.bottom;
    return Scaffold(
      backgroundColor: AppColors.white,
      appBar: CustomAppBar(title: "Acknowledgement", showBackButton: true),
      body: SafeArea(
        bottom: true,
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(16, 16, 16, bottomInset + 28),
          physics: const BouncingScrollPhysics(),
          child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            /// LINKED REFERRAL BANNER (If opened from referral)
            Obx(() {
              if (controller.linkedReferral.value != null) {
                return _buildLinkedReferralBanner();
              }
              return const SizedBox.shrink();
            }),

            /// HEADER
            _buildHeader(context),

            const SizedBox(height: 25),

            /// AMOUNT
            _buildLabel("Amount Closed *"),
            CustomTextField(
              hint: "Enter Amount",
              icon: Icons.currency_rupee,
              controller: controller.amount,
              keyboard: TextInputType.number,
            ),

            const SizedBox(height: 20),

            /// BUSINESS CATEGORY
            _buildLabel("Business Category"),
            Obx(
              () => Wrap(
                spacing: 12,
                runSpacing: 10,
                children: controller.businessCategories.map((type) {
                  bool selected = controller.businessCategory.value == type;
                  return _buildOptionButton(
                    label: type,
                    isSelected: selected,
                    onTap: () => controller.businessCategory.value = type,
                  );
                }).toList(),
              ),
            ),

            const SizedBox(height: 20),

            /// REFERRAL TYPE
            _buildLabel("Referral Type"),
            Obx(
              () => Wrap(
                spacing: 12,
                children: controller.referralTypes.map((type) {
                  bool selected = controller.referralType.value == type;
                  return _buildOptionButton(
                    label: type,
                    isSelected: selected,
                    onTap: () => controller.referralType.value = type,
                  );
                }).toList(),
              ),
            ),

            const SizedBox(height: 20),

            /// COMMENTS / DESCRIPTION
            _buildLabel("Description *"),
            _buildTextField(
              hint: "Enter deal description",
              maxLines: 3,
              textController: controller.descriptionController,
              onChanged: (v) => controller.comment.value = v,
            ),

            const SizedBox(height: 25),

            /// INFO TEXT
            Text(
              "Note: TYFCB will be completed after receiver approval.",
              style: GoogleFonts.kumbhSans(
                fontSize: 12,
                color: Colors.grey[600],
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
              } else if (error.toLowerCase().contains("amount")) {
                errorIcon = Icons.currency_rupee_rounded;
              } else if (error.toLowerCase().contains("category")) {
                errorIcon = Icons.category_outlined;
              } else if (error.toLowerCase().contains("description") ||
                  error.toLowerCase().contains("deal") ||
                  error.toLowerCase().contains("details")) {
                errorIcon = Icons.description_outlined;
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

            /// SUBMIT BUTTON
            Obx(() {
              final isLoading = controller.isLoading.value;
              return GestureDetector(
                behavior: HitTestBehavior.opaque,
                onTap: isLoading ? null : () => controller.submitTYFCB(context),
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
                            "Submit BAC",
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

  // ===================== UI COMPONENTS ======================

  Widget _buildLinkedReferralBanner() {
    final ref = controller.linkedReferral.value;
    final clientName = (ref?["address"] ?? "").toString().trim();
    final giverName = controller.selectedPerson.value.isNotEmpty
        ? controller.selectedPerson.value
        : (ref?["referral_user_name"] ?? "Member").toString();
    final refType = controller.referralType.value;
    final refId = (ref?["sno"] ?? "").toString();

    return Container(
      margin: const EdgeInsets.only(bottom: 20),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFF1F8E9), // Soft Mint Green
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFAED581), width: 1.2),
        boxShadow: [
          BoxShadow(
            color: Colors.green.withValues(alpha: 0.06),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: const Color(0xFF33691E).withValues(alpha: 0.12),
              shape: BoxShape.circle,
            ),
            child: const Icon(Icons.link_rounded, color: Color(0xFF33691E), size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      "PUNCHING BAC FOR REFERRAL",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: const Color(0xFF33691E),
                        letterSpacing: 0.6,
                      ),
                    ),
                    if (refId.isNotEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: const Color(0xFF33691E).withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(4),
                        ),
                        child: Text(
                          "#$refId",
                          style: GoogleFonts.kumbhSans(
                            fontSize: 10,
                            fontWeight: FontWeight.w700,
                            color: const Color(0xFF33691E),
                          ),
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 4),
                Text(
                  "Crediting: $giverName ($refType Ref)",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: Colors.black87,
                  ),
                ),
                if (clientName.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    "Lead/Client: $clientName",
                    style: GoogleFonts.kumbhSans(
                      fontSize: 12,
                      color: Colors.grey.shade700,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHeader(context) {
    return GestureDetector(
      onTap: () async {
        // If pre-linked from a referral, recipient is locked to giver
        if (controller.linkedReferral.value != null) {
          AppSnackbar.warning("Recipient is locked to the referral giver (${controller.selectedPerson.value}).");
          return;
        }

        if (controller.isOpeningSheet.value) return;
        if (Get.isBottomSheetOpen == true) return;

        controller.isOpeningSheet.value = true;
        try {
          if (Get.isBottomSheetOpen == true) return;
          _openPeopleBottomSheet(context);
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
          () {
            final isLinked = controller.linkedReferral.value != null;
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(
                      isLinked ? "Thank You Given To (Referral Giver):" : "Thank You Given To:",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: Colors.grey[600],
                      ),
                    ),
                    const Spacer(),
                    Icon(isLinked ? Icons.lock_outline_rounded : Icons.search, size: 20, color: AppColors.primaryDark),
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
            );
          },
        ),
      ),
    );
  }

  Widget _buildLabel(String text) {
    return Padding(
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
  }

  Widget _buildTextField({
    required String hint,
    int maxLines = 1,
    TextEditingController? textController,
    required Function(String) onChanged,
  }) {
    return TextField(
      controller: textController,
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

  void _openPeopleBottomSheet(BuildContext context) {
    Get.bottomSheet(
      Obx(() {
        return Container(
          height: MediaQuery.of(context).size.height * 0.85,
          padding: const EdgeInsets.all(16),
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(25)),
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
              const SizedBox(height: 15),
              Text(
                "Select Person",
                style: GoogleFonts.kumbhSans(
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 15),
              TextField(
                controller: controller.searchController,
                decoration: InputDecoration(
                  prefixIcon: const Icon(Icons.search),
                  hintText: "Search person",
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
              const SizedBox(height: 15),

              Expanded(
                child: ListView.builder(
                  itemCount: controller.filteredUsers.length,
                  itemBuilder: (_, index) {
                    final user = controller.filteredUsers[index];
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
                ),
              ),
            ],
          ),
        );
      }),
      isScrollControlled: true,
    );
  }
}
