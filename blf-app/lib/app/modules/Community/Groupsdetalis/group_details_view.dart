import 'package:blf/utils/app_loader.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:blf/app/modules/Community/Connections/connection_profile_view.dart';
import 'package:blf/app/modules/search/search_model.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import '../../../../utils/app_colors.dart';
import '../../../../widgets/custom_appbar.dart';
import 'group_details_controller.dart';

class GroupDetailsView extends StatelessWidget {
  final Map<String, dynamic>? groupData;
  late final GroupDetailsController controller;
  final RxBool isCommentsLoading = false.obs;

  GroupDetailsView({super.key, this.groupData}) {
    if (Get.isRegistered<GroupDetailsController>()) {
      Get.delete<GroupDetailsController>();
    }
    controller = Get.put(GroupDetailsController(initialGroupData: groupData));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.grey.shade50,
      appBar: CustomAppBar(
        title: controller.group["name"] ?? "Group Details",
        showBackButton: true,
      ),
      body: NotificationListener<ScrollNotification>(
        onNotification: (scrollInfo) {
          if (scrollInfo.metrics.pixels >= scrollInfo.metrics.maxScrollExtent - 200) {
            controller.loadMoreParticipants();
          }
          return false;
        },
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(12),
          physics: const BouncingScrollPhysics(),
          child: Obx(
            () => Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _topGroupCard(),
                const SizedBox(height: 16),
                _membersList(),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ----------------------------------------------------------
  //                    MEMBERS LIST VIEW
  // ----------------------------------------------------------
  Widget _membersList() {
    if (controller.isParticipantsLoading.value) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 40),
        child: Center(child: CircularProgressIndicator()),
      );
    }

    if (controller.participants.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 40),
          child: Column(
            children: [
              Icon(Icons.group_outlined, size: 48, color: Colors.grey.shade400),
              const SizedBox(height: 10),
              Text(
                "No participants found",
                style: GoogleFonts.kumbhSans(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                  color: Colors.grey.shade600,
                ),
              ),
            ],
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(left: 4, bottom: 10),
          child: Text(
            "GROUP MEMBERS (${controller.participants.length})",
            style: GoogleFonts.kumbhSans(
              fontSize: 12,
              fontWeight: FontWeight.w800,
              letterSpacing: 0.5,
              color: Colors.grey.shade700,
            ),
          ),
        ),
        ListView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          itemCount: controller.participants.length,
          itemBuilder: (context, index) {
            final p = controller.participants[index];
            final String name = (p["name"] ?? "User").toString();
            final String image = (p["image"] ?? "").toString();
            final String company = (p["company"] ?? "").toString();
            final String email = (p["email"] ?? "").toString();
            final rawUser = Map<String, dynamic>.from(p["rawUser"] ?? {});

            return GestureDetector(
              onTap: () {
                final userMap = rawUser.isNotEmpty
                    ? rawUser
                    : {
                        "name": name,
                        "profile_image": image,
                        "email": email,
                        "company_name": company,
                        "business_category": company,
                      };
                final searchUser = SearchUser.fromJson(userMap);
                AppLoader.navigateWithLoader(
                  context: Get.context!,
                  message: "Loading member profile, please wait...",
                  page: ConnectionProfileView(user: searchUser),
                );
              },
              child: Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(14),
                  color: Colors.white,
                  border: Border.all(color: Colors.grey.shade200),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.04),
                      blurRadius: 6,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                    Container(
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        border: Border.all(color: AppColors.primary.withValues(alpha: 0.2), width: 1.5),
                      ),
                      child: image.isNotEmpty
                          ? ClipOval(
                              child: CachedNetworkImage(
                                imageUrl: image,
                                width: 48,
                                height: 48,
                                memCacheWidth: 150,
                                memCacheHeight: 150,
                                fit: BoxFit.cover,
                                errorWidget: (c, o, s) => CircleAvatar(
                                  radius: 24,
                                  backgroundColor: AppColors.primary.withValues(alpha: 0.1),
                                  child: const Icon(Icons.person_rounded, color: AppColors.primary, size: 24),
                                ),
                              ),
                            )
                          : CircleAvatar(
                              radius: 24,
                              backgroundColor: AppColors.primary.withValues(alpha: 0.1),
                              child: const Icon(Icons.person_rounded, color: AppColors.primary, size: 24),
                            ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            name,
                            style: GoogleFonts.kumbhSans(
                              fontWeight: FontWeight.w700,
                              fontSize: 14,
                              color: Colors.black87,
                            ),
                          ),
                          if (company.isNotEmpty) ...[
                            const SizedBox(height: 2),
                            Text(
                              company,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 12,
                                fontWeight: FontWeight.w500,
                                color: AppColors.primary,
                              ),
                            ),
                          ],
                          if (email.isNotEmpty) ...[
                            const SizedBox(height: 2),
                            Text(
                              email,
                              style: GoogleFonts.kumbhSans(
                                fontSize: 11,
                                color: Colors.grey.shade600,
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                    const SizedBox(width: 6),
                    const Icon(
                      Icons.chevron_right_rounded,
                      color: AppColors.primaryDark,
                      size: 24,
                    ),
                  ],
                ),
              ),
            );
          },
        ),
        if (controller.hasMoreParticipants.value) ...[
          const SizedBox(height: 10),
          Center(
            child: controller.isMoreParticipantsLoading.value
                ? const Padding(
                    padding: EdgeInsets.all(12),
                    child: CircularProgressIndicator(),
                  )
                : OutlinedButton.icon(
                    onPressed: () => controller.loadMoreParticipants(),
                    icon: const Icon(Icons.arrow_downward_rounded, size: 16),
                    label: Text(
                      "Load More Members",
                      style: GoogleFonts.kumbhSans(
                        fontWeight: FontWeight.w700,
                        fontSize: 13,
                      ),
                    ),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.primary,
                      side: const BorderSide(color: AppColors.primary),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                    ),
                  ),
          ),
          const SizedBox(height: 10),
        ],
      ],
    );
  }

  // ----------------------------------------------------------
  //                    TOP GROUP CARD
  // ----------------------------------------------------------
  Widget _topGroupCard() {
    var group = controller.group;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(14),
        color: Colors.white,
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 7,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(10),
                child: CachedNetworkImage(
                  imageUrl: (group["icon"] ?? "").toString(),
                  height: 65,
                  width: 65,
                  memCacheWidth: 200,
                  memCacheHeight: 200,
                  fit: BoxFit.cover,
                  errorWidget: (c, o, s) => Container(
                    height: 65,
                    width: 65,
                    color: AppColors.primary.withValues(alpha: 0.1),
                    child: const Icon(Icons.group_rounded, size: 36, color: AppColors.primary),
                  ),
                ),
              ),

              const SizedBox(width: 12),

              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      group["name"] ?? "Group",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 18,
                        fontWeight: FontWeight.w700,
                        color: AppColors.primary,
                      ),
                    ),

                    const SizedBox(height: 4),

                    Text(
                      "Since : ${group["since"] ?? "-"}",
                      style: GoogleFonts.kumbhSans(
                        color: Colors.black54,
                        fontSize: 12,
                      ),
                    ),
                  ],
                ),
              ),

            ],
          ),

          if ((group["description"] ?? "").toString().isNotEmpty) ...[
            const SizedBox(height: 12),
            Text(
              group["description"].toString(),
              style: GoogleFonts.kumbhSans(
                fontSize: 13,
                color: Colors.grey.shade800,
                height: 1.4,
              ),
            ),
          ],
        ],
      ),
    );
  }

}
