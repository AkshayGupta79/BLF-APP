import 'dart:io';

import 'package:blf/utils/app_loader.dart';
import 'package:blf/app/modules/more/UpdateUsernamePasswordPage.dart';
import 'package:blf/app/modules/more/Update_Bio_Page.dart';
import 'package:blf/app/modules/more/my_business_about_page.dart';
import 'package:blf/app/modules/more/update_address_page.dart';
import 'package:blf/app/modules/more/update_contact_page.dart';
import 'package:blf/app/modules/more/update_dates_page.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/widgets/custom_appbar.dart';
import '../../../../utils/app_colors.dart';
import 'profile_controller.dart';
import 'membership_history_page.dart';
import 'package:url_launcher/url_launcher.dart';

class ProfileView extends GetView<ProfileController> {
  const ProfileView({super.key});

  @override
  Widget build(BuildContext context) {
    final controller = Get.put(ProfileController());

    return Scaffold(
      backgroundColor: AppColors.white,
      appBar: CustomAppBar(title: "PROFILE"),

      body: Obx(
        () => SingleChildScrollView(
          physics: BouncingScrollPhysics(),
          padding: const EdgeInsets.all(15),
          child: Column(
            children: [
              /// ------------------------------------- -------------------
              /// PROFILE HEADER (UPDATED + VERIFIED + DUE DATE)
              /// --------------------------------------------------------
              // Replace the existing Center(...) with this Container + child
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(
                  vertical: 20,
                  horizontal: 16,
                ),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [
                      AppColors.primaryDark.withValues(alpha: 0.9), // Dark Gre// en
                      AppColors.green.withValues(alpha: 0.9), // Dark Green
                    ],
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                  ),
                  borderRadius: BorderRadius.circular(10),
                  boxShadow: [
                    BoxShadow(
                      color: AppColors.primary.withValues(alpha: 0.3),
                      blurRadius: 20,
                      offset: const Offset(0, 8),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    // IMAGE + VERIFIED BADGE
                    Stack(
                      clipBehavior: Clip.none,
                      children: [
                        Container(
                          width: 100,
                          height: 100,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: Colors.grey[200]!,
                              width: 3,
                            ),
                          ),
                          child: ClipOval(
                            child: controller.profileImage.value.isEmpty
                                ? const Icon(
                                    Icons.person,
                                    size: 40,
                                    color: Colors.grey,
                                  )
                                : controller.profileImage.value.startsWith(
                                    "http",
                                  )
                                ? CachedNetworkImage(
                                    imageUrl: controller.profileImage.value,
                                    fit: BoxFit.cover,
                                    progressIndicatorBuilder:
                                        (context, url, progress) => Center(
                                          child: SizedBox(
                                            height: 25,
                                            width: 25,
                                            child: CircularProgressIndicator(
                                              strokeWidth: 1,
                                              value: progress.progress,
                                              color: AppColors.primaryColor,
                                            ),
                                          ),
                                        ),
                                    errorWidget: (context, url, error) =>
                                        const Icon(
                                          Icons.person,
                                          size: 40,
                                          color: Colors.grey,
                                        ),
                                  )
                                : Image.file(
                                    File(controller.profileImage.value),
                                    fit: BoxFit.cover,
                                  ),
                          ),
                        ),
                        const SizedBox(height: 12),

                        /// VERIFIED BADGE
                        Positioned(
                          top: -2,
                          right: -2,
                          child: Container(
                            padding: const EdgeInsets.all(4),
                            decoration: const BoxDecoration(
                              color: Colors.white,
                              shape: BoxShape.circle,
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black12,
                                  blurRadius: 4,
                                  offset: Offset(0, 2),
                                ),
                              ],
                            ),
                            child: const Icon(
                              Icons.verified_rounded,
                              color: Colors.blue,
                              size: 20,
                            ),
                          ),
                        ),

                        /// EDIT BUTTON
                        Positioned(
                          bottom: 0,
                          right: 0,
                          child: GestureDetector(
                            onTap: () {
                              controller.pickProfileImage();
                            },
                            child: Container(
                              padding: const EdgeInsets.all(6),
                              decoration: BoxDecoration(
                                color: AppColors.primaryDark,
                                shape: BoxShape.circle,
                                boxShadow: [
                                  BoxShadow(
                                    color: Colors.black26,
                                    blurRadius: 4,
                                  ),
                                ],
                              ),
                              child: const Icon(
                                Icons.edit,
                                size: 16,
                                color: Colors.white,
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),

                    const SizedBox(height: 12),

                    // NAME
                    Text(
                      controller.name.value,
                      style: GoogleFonts.kumbhSans(
                        fontSize: 20,
                        fontWeight: FontWeight.w700,
                        color: AppColors.white, // white text on gradient
                      ),
                    ),

                    // BUSINESS NAME
                    if (controller.businessName.value.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.business_center_rounded,
                            size: 15,
                            color: AppColors.white.withValues(alpha: 0.9),
                          ),
                          const SizedBox(width: 6),
                          Text(
                            controller.businessName.value,
                            style: GoogleFonts.kumbhSans(
                              fontSize: 14,
                              fontWeight: FontWeight.w600,
                              color: AppColors.white.withValues(alpha: 0.95),
                            ),
                          ),
                        ],
                      ),
                    ],

                    // CATEGORY
                    if (controller.category.value.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          controller.category.value,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 12,
                            color: AppColors.white,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                    ],

                    const SizedBox(height: 12),

                    /// DELETE ACCOUNT BUTTON
                    GestureDetector(
                      onTap: () {
                        // open URL
                        launchUrl(
                          Uri.parse(
                            "https://blf.co.in/appsinfo/dataremoveurl.php",
                          ),
                          mode: LaunchMode.externalApplication,
                        );
                      },
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 10,
                        ),
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            colors: [Colors.red.shade400, Colors.red.shade700],
                          ),
                          borderRadius: BorderRadius.circular(30),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.red.withValues(alpha: 0.3),
                              blurRadius: 10,
                              offset: const Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: const [
                            Icon(
                              Icons.delete_outline,
                              color: Colors.white,
                              size: 18,
                            ),
                            SizedBox(width: 8),
                            Text(
                              "Delete Account",
                              style: TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),


                  ],
                ),
              ),

              const SizedBox(height: 20),

              /// --------------------------------------------------------
              /// MEMBERSHIP CARD (JOINING + EXPIRY DATE)
              /// --------------------------------------------------------
              if (controller.joinDate.value.isNotEmpty ||
                  controller.expiryDate.value.isNotEmpty)
                GestureDetector(
                  onTap: () {
                    AppLoader.navigateWithLoader(
                      context: Get.context!,
                      message: "Opening Membership history...",
                      page: const MembershipHistoryPage(),
                    );
                  },
                  child: _membershipCard(controller),
                ),

              const SizedBox(height: 5),

              /// --------------------------------------------------------
              /// ALL PROFILE ACTION BUTTONS
              /// --------------------------------------------------------

              _primaryButton("My Business", Icons.store, () async {
                await AppLoader.navigateWithLoader(
                  context: Get.context!,
                  message: "Opening My Business, please wait...",
                  page: const MyBusinessAboutPage(),
                );
                controller.fetchUserProfile();
              }),
              _primaryButton("Address", Icons.location_on, () {
                AppLoader.navigateWithLoader(
                  context: Get.context!,
                  message: "Opening Address settings...",
                  page: UpdateAddressPage(),
                );
              }),
              _primaryButton("Contact", Icons.phone, () {
                AppLoader.navigateWithLoader(
                  context: Get.context!,
                  message: "Opening Contact settings...",
                  page: UpdateContactPage(),
                );
              }),
              _primaryButton("My Bio", Icons.description, () {
                AppLoader.navigateWithLoader(
                  context: Get.context!,
                  message: "Opening Bio settings...",
                  page: UpdateBioPage(),
                );
              }),
              _primaryButton("Birthday & Anniversary", Icons.cake_outlined, () {
                AppLoader.navigateWithLoader(
                  context: Get.context!,
                  message: "Opening Birthday & Anniversary...",
                  page: const UpdateDatesPage(),
                );
              }),

              _primaryButton("Update Username / Password", Icons.lock, () {
                AppLoader.navigateWithLoader(
                  context: Get.context!,
                  message: "Opening Security settings...",
                  page: UpdateUsernamePasswordPage(),
                );
              }),
            ],
          ),
        ),
      ),
    );
  }

  // MEMBERSHIP CARD
  // --------------------------------------------------------------------
  Widget _membershipCard(ProfileController controller) {
    final bool expired = controller.isExpired.value;
    final int days = controller.daysLeft.value;
    final bool hasExpiry = controller.expiryDate.value.isNotEmpty;

    Color badgeColor;
    String badgeText;
    if (!hasExpiry) {
      badgeColor = Colors.grey;
      badgeText = "NOT SET";
    } else if (expired && controller.graceUntil.value.isNotEmpty) {
      badgeColor = Colors.orange.shade700;
      badgeText = "GRACE ACCESS";
    } else if (expired) {
      badgeColor = Colors.red.shade600;
      badgeText = "EXPIRED";
    } else if (days <= 30) {
      badgeColor = Colors.orange.shade700;
      badgeText = days == 0 ? "EXPIRES TODAY" : "$days DAYS LEFT";
    } else {
      badgeColor = AppColors.green;
      badgeText = "ACTIVE";
    }

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: badgeColor.withValues(alpha: 0.35)),
        boxShadow: [
          BoxShadow(
            color: AppColors.lightGrey.withValues(alpha: 0.25),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(Icons.card_membership, color: AppColors.primaryDark, size: 20),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  "Membership",
                  style: GoogleFonts.kumbhSans(
                    color: AppColors.black,
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                decoration: BoxDecoration(
                  color: badgeColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  badgeText,
                  style: GoogleFonts.kumbhSans(
                    color: badgeColor,
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _membershipDate(
                  "Joining Date",
                  controller.joinDate.value,
                  AppColors.black,
                ),
              ),
              Expanded(
                child: _membershipDate(
                  "Valid Till",
                  controller.expiryDate.value,
                  expired ? Colors.red.shade600 : AppColors.black,
                ),
              ),
            ],
          ),
          if (expired) ...[
            const SizedBox(height: 10),
            Text(
              controller.graceUntil.value.isNotEmpty
                  ? "Your membership has expired. App access allowed till ${controller.graceUntil.value}. Please contact admin to renew."
                  : "Your membership has expired. Please contact admin to renew.",
              style: GoogleFonts.kumbhSans(
                color: Colors.red.shade600,
                fontSize: 12,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
          const SizedBox(height: 10),
          Divider(height: 1, color: Colors.grey.shade200),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: Text(
                  "View membership history",
                  style: GoogleFonts.kumbhSans(
                    color: AppColors.primaryDark,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              const Icon(
                Icons.chevron_right_rounded,
                color: AppColors.primaryDark,
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _membershipDate(String label, String value, Color valueColor) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: GoogleFonts.kumbhSans(
            color: Colors.grey[600],
            fontSize: 12,
            fontWeight: FontWeight.w500,
          ),
        ),
        const SizedBox(height: 3),
        Text(
          value.isEmpty ? "-" : value,
          style: GoogleFonts.kumbhSans(
            color: valueColor,
            fontSize: 15,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }

  // PRIMARY BUTTON
  // --------------------------------------------------------------------
  Widget _primaryButton(String text, IconData icon, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: double.infinity,
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 12),
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(10),
          boxShadow: [
            BoxShadow(
              color: AppColors.lightGrey.withValues(alpha: 0.25),
              blurRadius: 8,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: Row(
          children: [
            Icon(icon, color: AppColors.primaryDark, size: 20),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                text,
                style: GoogleFonts.kumbhSans(
                  color: AppColors.black,
                  fontSize: 15,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
            const Icon(
              Icons.chevron_right_rounded,
              color: AppColors.primaryDark,
            ),
          ],
        ),
      ),
    );
  }
}
