import 'package:blf/utils/app_loader.dart';
import 'package:blf/app/modules/Community/Connections/connection_profile_view.dart';
import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:blf/app/modules/search/search_model.dart';
import 'package:blf/widgets/custom_appbar.dart';
import '../../../utils/app_colors.dart';
import 'search_controller.dart';

class SearchPageView extends StatelessWidget {
  const SearchPageView({super.key});

  @override
  Widget build(BuildContext context) {
    final controller = Get.put(search_controller());

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: CustomAppBar(title: "SEARCH"),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(15, 15, 15, 10),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              decoration: BoxDecoration(
                color: AppColors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: Colors.black12),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.03),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: TextField(
                style: GoogleFonts.kumbhSans(
                  color: Colors.black87,
                  fontSize: 15,
                ),
                onChanged: (v) => controller.query.value = v,
                decoration: InputDecoration(
                  hintText: "Search by name, category, group or business",
                  border: InputBorder.none,
                  hintStyle: GoogleFonts.kumbhSans(
                    color: AppColors.textSecondary,
                    fontSize: 13,
                  ),
                  icon: Icon(Icons.search, color: AppColors.primaryDark),
                ),
              ),
            ),
          ),

          /// Horizontal Category Filter Chips Bar
          _buildCategoryFilterChips(context, controller),

          /// Horizontal Group Filter Chips Bar
          _buildGroupFilterChips(controller),

          /// Active Filters Indicator Bar (Reset All button)
          Obx(() {
            if (!controller.hasActiveFilters) return const SizedBox();

            return Container(
              margin: const EdgeInsets.only(left: 15, right: 15, bottom: 8),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              decoration: BoxDecoration(
                color: AppColors.primary.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: AppColors.primary.withValues(alpha: 0.2)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.filter_alt_rounded, size: 14, color: AppColors.primaryDark),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      "Active Filter: ${controller.selectedCategory.value != 'ALL' ? controller.selectedCategory.value : (controller.selectedGroupSno.value != 'ALL' ? 'Group Filter' : 'Search Text')}",
                      style: GoogleFonts.kumbhSans(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppColors.primaryDark,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  GestureDetector(
                    onTap: () => controller.clearFilters(),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(6),
                        border: Border.all(color: Colors.red.shade300),
                      ),
                      child: Text(
                        "Reset",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: Colors.red.shade700,
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            );
          }),

          Expanded(
            child: RefreshIndicator(
              onRefresh: () => controller.fetchUsers(),
              color: AppColors.primary,
              child: Obx(() {
                if (controller.isLoading.value) {
                  return const Center(child: CircularProgressIndicator());
                }

                var list = controller.searchFilteredList();

                if (list.isEmpty) {
                  return _buildEmptyState();
                }

                return ListView.separated(
                  padding: const EdgeInsets.fromLTRB(15, 5, 15, 15),
                  itemCount: list.length,
                  physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
                  separatorBuilder: (_, __) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    var user = list[index];
                    return _buildUserCard(user, controller);
                  },
                );
              }),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCategoryFilterChips(BuildContext context, search_controller controller) {
    return Obx(() {
      final categories = controller.categoriesList;
      if (categories.isEmpty) return const SizedBox();

      final list = [
        {"name": "ALL", "count": 0},
        ...categories.take(5), // Top category chips
      ];

      return Container(
        height: 36,
        margin: const EdgeInsets.only(bottom: 8),
        child: ListView.separated(
          padding: const EdgeInsets.symmetric(horizontal: 15),
          scrollDirection: Axis.horizontal,
          physics: const BouncingScrollPhysics(),
          itemCount: list.length + 1, // +1 for "More Categories" button
          separatorBuilder: (_, __) => const SizedBox(width: 8),
          itemBuilder: (context, index) {
            if (index == list.length) {
              return GestureDetector(
                onTap: () => _openCategoryBottomSheet(context, controller),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                  decoration: BoxDecoration(
                    color: AppColors.primary.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: AppColors.primary, width: 1),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.category_rounded, size: 14, color: AppColors.primaryDark),
                      const SizedBox(width: 5),
                      Text(
                        "More Categories...",
                        style: GoogleFonts.kumbhSans(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: AppColors.primaryDark,
                        ),
                      ),
                    ],
                  ),
                ),
              );
            }

            final cat = list[index];
            final catName = cat["name"].toString();
            final isAll = catName == "ALL";
            final displayLabel = isAll ? "All Categories" : catName;
            final isSelected = controller.selectedCategory.value == catName;

            return GestureDetector(
              onTap: () {
                controller.selectedCategory.value = catName;
              },
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
                decoration: BoxDecoration(
                  color: isSelected ? AppColors.primaryDark : Colors.white,
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color: isSelected ? AppColors.primaryDark : Colors.grey.shade300,
                    width: 1.2,
                  ),
                  boxShadow: isSelected
                      ? [
                          BoxShadow(
                            color: AppColors.primaryDark.withValues(alpha: 0.2),
                            blurRadius: 6,
                            offset: const Offset(0, 2),
                          ),
                        ]
                      : [],
                ),
                child: Text(
                  displayLabel,
                  style: GoogleFonts.kumbhSans(
                    fontSize: 12,
                    fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                    color: isSelected ? Colors.white : AppColors.textPrimary,
                  ),
                ),
              ),
            );
          },
        ),
      );
    });
  }

  void _openCategoryBottomSheet(BuildContext context, search_controller controller) {
    final RxList<Map<String, dynamic>> filteredCategories =
        List<Map<String, dynamic>>.from(controller.categoriesList).obs;

    final TextEditingController searchCtrl = TextEditingController();

    Get.bottomSheet(
      Container(
        height: MediaQuery.of(context).size.height * 0.85,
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
            const SizedBox(height: 14),

            Text(
              "Select Business Category",
              style: GoogleFonts.kumbhSans(
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: AppColors.textPrimary,
              ),
            ),

            const SizedBox(height: 14),

            /// Search Category Field
            TextField(
              controller: searchCtrl,
              style: GoogleFonts.kumbhSans(fontSize: 15),
              decoration: InputDecoration(
                prefixIcon: const Icon(Icons.search, color: AppColors.primaryDark),
                hintText: "Search category...",
                hintStyle: GoogleFonts.kumbhSans(fontSize: 13, color: Colors.grey),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide(color: Colors.grey.shade300),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: AppColors.primaryDark, width: 1.5),
                ),
              ),
              onChanged: (val) {
                final q = val.toLowerCase().trim();
                if (q.isEmpty) {
                  filteredCategories.assignAll(controller.categoriesList);
                } else {
                  filteredCategories.assignAll(
                    controller.categoriesList.where(
                      (c) => c['name'].toString().toLowerCase().contains(q),
                    ),
                  );
                }
              },
            ),

            const SizedBox(height: 14),

            /// Categories List with Member Count Badges
            Expanded(
              child: Obx(() {
                if (filteredCategories.isEmpty) {
                  return Center(
                    child: Text(
                      "No category found",
                      style: GoogleFonts.kumbhSans(color: Colors.grey),
                    ),
                  );
                }

                return ListView.builder(
                  physics: const BouncingScrollPhysics(),
                  itemCount: filteredCategories.length + 1, // +1 for "All Categories"
                  itemBuilder: (_, index) {
                    if (index == 0) {
                      final isSelected = controller.selectedCategory.value == "ALL";
                      return ListTile(
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        tileColor: isSelected ? AppColors.primary.withValues(alpha: 0.1) : null,
                        leading: Icon(
                          Icons.grid_view_rounded,
                          color: isSelected ? AppColors.primaryDark : Colors.grey,
                        ),
                        title: Text(
                          "All Categories",
                          style: GoogleFonts.kumbhSans(
                            fontWeight: isSelected ? FontWeight.bold : FontWeight.w600,
                            color: isSelected ? AppColors.primaryDark : AppColors.textPrimary,
                          ),
                        ),
                        trailing: isSelected ? const Icon(Icons.check_circle, color: AppColors.primaryDark) : null,
                        onTap: () {
                          controller.selectedCategory.value = "ALL";
                          Navigator.of(context).pop();
                        },
                      );
                    }

                    final item = filteredCategories[index - 1];
                    final name = item["name"].toString();
                    final count = item["count"];
                    final isSelected = controller.selectedCategory.value == name;

                    return Container(
                      margin: const EdgeInsets.symmetric(vertical: 3),
                      child: ListTile(
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        tileColor: isSelected ? AppColors.primary.withValues(alpha: 0.1) : Colors.grey.shade50,
                        leading: CircleAvatar(
                          radius: 16,
                          backgroundColor: isSelected ? AppColors.primaryDark : AppColors.primary.withValues(alpha: 0.1),
                          child: Text(
                            name.isNotEmpty ? name[0].toUpperCase() : "?",
                            style: GoogleFonts.kumbhSans(
                              fontSize: 13,
                              fontWeight: FontWeight.bold,
                              color: isSelected ? Colors.white : AppColors.primaryDark,
                            ),
                          ),
                        ),
                        title: Text(
                          name,
                          style: GoogleFonts.kumbhSans(
                            fontSize: 15,
                            fontWeight: isSelected ? FontWeight.bold : FontWeight.w600,
                            color: isSelected ? AppColors.primaryDark : AppColors.textPrimary,
                          ),
                        ),
                        trailing: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: isSelected ? AppColors.primaryDark : Colors.grey.shade200,
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: Text(
                                "$count member${count != 1 ? 's' : ''}",
                                style: GoogleFonts.kumbhSans(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: isSelected ? Colors.white : Colors.grey.shade700,
                                ),
                              ),
                            ),
                            if (isSelected) ...[
                              const SizedBox(width: 8),
                              const Icon(Icons.check_circle, color: AppColors.primaryDark, size: 20),
                            ],
                          ],
                        ),
                        onTap: () {
                          controller.selectedCategory.value = name;
                          Navigator.of(context).pop();
                        },
                      ),
                    );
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

  Widget _buildGroupFilterChips(search_controller controller) {
    return Obx(() {
      if (controller.groupsList.isEmpty) return const SizedBox();

      final groups = [
        {"sno": "ALL", "name": "All Groups"},
        ...controller.groupsList,
      ];

      return Container(
        height: 36,
        margin: const EdgeInsets.only(bottom: 8),
        child: ListView.separated(
          padding: const EdgeInsets.symmetric(horizontal: 15),
          scrollDirection: Axis.horizontal,
          physics: const BouncingScrollPhysics(),
          itemCount: groups.length,
          separatorBuilder: (_, __) => const SizedBox(width: 8),
          itemBuilder: (context, index) {
            final g = groups[index];
            final gSno = (g["sno"] ?? "").toString();
            final gName = (g["name"] ?? "").toString();
            final isSelected = controller.selectedGroupSno.value == gSno;

            return GestureDetector(
              onTap: () {
                controller.selectedGroupSno.value = gSno;
              },
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
                decoration: BoxDecoration(
                  color: isSelected ? AppColors.primaryDark : Colors.white,
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color: isSelected ? AppColors.primaryDark : Colors.grey.shade300,
                    width: 1.2,
                  ),
                  boxShadow: isSelected
                      ? [
                          BoxShadow(
                            color: AppColors.primaryDark.withValues(alpha: 0.2),
                            blurRadius: 6,
                            offset: const Offset(0, 2),
                          ),
                        ]
                      : [],
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    if (gSno != "ALL") ...[
                      Icon(
                        Icons.group_rounded,
                        size: 13,
                        color: isSelected ? Colors.white : AppColors.primaryDark,
                      ),
                      const SizedBox(width: 5),
                    ],
                    Text(
                      gName,
                      style: GoogleFonts.kumbhSans(
                        fontSize: 12,
                        fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                        color: isSelected ? Colors.white : AppColors.textPrimary,
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      );
    });
  }

  Widget _buildUserCard(SearchUser user, search_controller controller) {
    final gNames = controller.userGroupNamesMap[user.sno] ?? [];

    return GestureDetector(
      onTap: () {
        AppLoader.navigateWithLoader(
          context: Get.context!,
          message: "Loading member profile, please wait...",
          page: ConnectionProfileView(user: user),
        );
      },
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(15),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.05),
              blurRadius: 8,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Row(
          children: [
            Container(
              width: 50,
              height: 50,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                border: Border.all(color: AppColors.primaryDark, width: 3),
              ),
              child: ClipOval(
                child: CachedNetworkImage(
                  imageUrl: user.image.isEmpty
                      ? "https://via.placeholder.com/150"
                      : user.image,
                  memCacheWidth: 200,
                  memCacheHeight: 200,
                  fit: BoxFit.cover,
                  progressIndicatorBuilder: (context, url, progress) => Center(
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
                  errorWidget: (context, url, error) => const Icon(
                    Icons.person,
                    size: 40,
                    color: AppColors.primaryDark,
                  ),
                ),
              ),
            ),

            const SizedBox(width: 14),

            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    user.name,
                    style: GoogleFonts.kumbhSans(
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
                      color: AppColors.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    user.category.isNotEmpty ? user.category : (user.businessName.isNotEmpty ? user.businessName : user.city),
                    style: GoogleFonts.kumbhSans(
                      fontSize: 13,
                      color: AppColors.textSecondary,
                    ),
                  ),
                  if (gNames.isNotEmpty) ...[
                    const SizedBox(height: 5),
                    Wrap(
                      spacing: 4,
                      runSpacing: 4,
                      children: gNames.map((gn) {
                        return Container(
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                          decoration: BoxDecoration(
                            color: AppColors.primaryDark.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            gn,
                            style: GoogleFonts.kumbhSans(
                              fontSize: 10,
                              fontWeight: FontWeight.w700,
                              color: AppColors.primaryDark,
                            ),
                          ),
                        );
                      }).toList(),
                    ),
                  ],
                ],
              ),
            ),

            const Icon(
              Icons.chevron_right_rounded,
              size: 28,
              color: AppColors.primaryDark,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return LayoutBuilder(
      builder: (context, constraints) => SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: constraints.maxHeight),
          child: Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(
                  Icons.search_off_rounded,
                  size: 60,
                  color: AppColors.textSecondary.withValues(alpha: 0.3),
                ),
                const SizedBox(height: 15),
                Text(
                  "No Results Found",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 17,
                    fontWeight: FontWeight.w600,
                    color: AppColors.textSecondary,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  "Try searching by name",
                  style: GoogleFonts.kumbhSans(
                    fontSize: 14,
                    color: AppColors.textSecondary.withValues(alpha: 0.6),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
