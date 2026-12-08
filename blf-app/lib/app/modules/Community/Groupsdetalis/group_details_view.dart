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
  //                    SEGMENTED TAB SELECTOR
  // ----------------------------------------------------------
  Widget _tabSelector() {
    final memberCount = controller.participants.length;
    final postCount = controller.posts.length;

    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: Colors.grey.shade200,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Row(
        children: [
          Expanded(
            child: _tabPill(
              index: 0,
              label: "Members ($memberCount)",
              icon: Icons.people_alt_rounded,
            ),
          ),
          const SizedBox(width: 4),
          Expanded(
            child: _tabPill(
              index: 1,
              label: "Posts ($postCount)",
              icon: Icons.dynamic_feed_rounded,
            ),
          ),
        ],
      ),
    );
  }

  Widget _tabPill({
    required int index,
    required String label,
    required IconData icon,
  }) {
    final isSelected = controller.selectedTab.value == index;
    return GestureDetector(
      onTap: () => controller.selectedTab.value = index,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.primary : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: AppColors.primary.withValues(alpha: 0.3),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  ),
                ]
              : [],
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 16,
              color: isSelected ? Colors.white : Colors.grey.shade700,
            ),
            const SizedBox(width: 6),
            Text(
              label,
              style: GoogleFonts.kumbhSans(
                fontSize: 13,
                fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                color: isSelected ? Colors.white : Colors.grey.shade700,
              ),
            ),
          ],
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

  // ----------------------------------------------------------
  //                    SEARCH + SORT
  // ----------------------------------------------------------
  Widget _searchAndSort() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          "Search and Sort By",
          style: GoogleFonts.kumbhSans(
            fontSize: 16,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 14),
        Row(
          children: [
            Expanded(
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                height: 46,
                decoration: BoxDecoration(
                  color: Colors.grey.shade200,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: TextField(
                  onChanged: (v) =>
                      controller.searchQuery.value = v.toLowerCase(),
                  decoration: InputDecoration(
                    hintText: "Search Title, Description or Topics",
                    border: InputBorder.none,
                    hintStyle: GoogleFonts.kumbhSans(
                      fontSize: 13,
                      color: Colors.grey,
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(width: 10),
            _iconBtn(Icons.search),
            const SizedBox(width: 10),
            _iconBtn(Icons.filter_list),
          ],
        ),
      ],
    );
  }

  Widget _iconBtn(IconData icon) {
    return Container(
      height: 46,
      width: 46,
      decoration: BoxDecoration(
        color: AppColors.primary,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Icon(icon, color: Colors.white),
    );
  }

  // ----------------------------------------------------------
  //                   POST CARD
  // ----------------------------------------------------------
  Widget _postCard(Map<String, dynamic> post) {
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(14),
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.06),
            blurRadius: 6,
            offset: Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              post["image"] == ""
                  ? const CircleAvatar(radius: 22, child: Icon(Icons.person))
                  : CircleAvatar(
                      radius: 22,
                      backgroundImage: NetworkImage(post["image"]),
                    ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  post["title"],
                  style: GoogleFonts.kumbhSans(
                    fontWeight: FontWeight.w700,
                    fontSize: 15,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          RichText(
            text: TextSpan(
              children: [
                TextSpan(
                  text: "Posted By ",
                  style: GoogleFonts.kumbhSans(
                    color: Colors.black,
                    fontSize: 13,
                  ),
                ),
                TextSpan(
                  text: post["postedBy"],
                  style: GoogleFonts.kumbhSans(
                    color: AppColors.primary,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 4),
          Text(
            post["date"],
            style: GoogleFonts.kumbhSans(color: Colors.grey, fontSize: 12),
          ),
          const SizedBox(height: 12),
          Text(
            post["content"],
            maxLines: 4,
            overflow: TextOverflow.ellipsis,
            style: GoogleFonts.kumbhSans(fontSize: 13),
          ),
          const SizedBox(height: 12),
          Text(
            "Read More",
            style: GoogleFonts.kumbhSans(
              fontSize: 13,
              color: AppColors.primary,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              GestureDetector(
                onTap: () async {
                  await controller.loadComments(post["sno"]);

                  final commentController = TextEditingController();

                  Get.dialog(
                    AlertDialog(
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14),
                      ),
                      title: Text(
                        "Comments",
                        style: GoogleFonts.kumbhSans(
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      content: SizedBox(
                        width: double.maxFinite,
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Obx(() {
                              if (controller.isCommentsLoading.value) {
                                return const Padding(
                                  padding: EdgeInsets.symmetric(vertical: 20),
                                  child: Center(
                                    child: CircularProgressIndicator(),
                                  ),
                                );
                              }

                              if (controller.comments.isEmpty) {
                                return const Padding(
                                  padding: EdgeInsets.only(bottom: 10),
                                  child: Text("No comments yet"),
                                );
                              }

                              return SizedBox(
                                height: 220,
                                child: ListView.builder(
                                  itemCount: controller.comments.length,
                                  itemBuilder: (context, i) {
                                    final c = controller.comments[i];

                                    return ListTile(
                                      leading: c["image"] == ""
                                          ? const CircleAvatar(
                                              child: Icon(Icons.person),
                                            )
                                          : CircleAvatar(
                                              backgroundImage: NetworkImage(
                                                c["image"],
                                              ),
                                            ),
                                      title: Text(c["name"]),
                                      subtitle: Text(c["comment"]),
                                    );
                                  },
                                ),
                              );
                            }),

                            const SizedBox(height: 10),

                            TextField(
                              controller: commentController,
                              maxLines: 2,
                              decoration: const InputDecoration(
                                hintText: "Write a comment...",
                                border: OutlineInputBorder(),
                              ),
                            ),
                          ],
                        ),
                      ),
                      actions: [
                        TextButton(
                          onPressed: () {
                            Navigator.of(Get.context!).pop();
                          },
                          child: const Text("Close"),
                        ),

                        ElevatedButton(
                          onPressed: () {
                            controller.addComment(
                              post["sno"],
                              commentController.text,
                            );
                          },
                          child: const Text("Post"),
                        ),
                      ],
                    ),
                  );
                },
                child: Row(
                  children: [
                    const Icon(Icons.comment, size: 17, color: Colors.grey),
                    const SizedBox(width: 5),
                    Text(
                      "${post["comments"]} Comments",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 12,
                        color: Colors.grey.shade700,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
