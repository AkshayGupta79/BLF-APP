import 'package:get/get.dart';
import 'package:blf/app/services/app_cache_manager.dart';
import 'search_model.dart';
import 'search_api.dart';

class search_controller extends GetxController {
  var query = "".obs;
  var selectedGroupSno = "ALL".obs;
  var selectedCategory = "ALL".obs;

  var users = <SearchUser>[].obs;
  var groupsList = <Map<String, dynamic>>[].obs;
  var userGroupNamesMap = <String, List<String>>{}.obs;
  var userGroupSnosMap = <String, Set<String>>{}.obs;

  var isLoading = false.obs;

  @override
  void onInit() {
    fetchUsers();
    fetchGroupsAndJoins();
    super.onInit();
  }

  /// Dynamically computes distinct business categories and member counts
  List<Map<String, dynamic>> get categoriesList {
    Map<String, int> counts = {};
    for (var u in users) {
      String cat = u.category.trim();
      if (cat.isNotEmpty) {
        counts[cat] = (counts[cat] ?? 0) + 1;
      }
    }
    List<Map<String, dynamic>> res = counts.entries.map((e) {
      return {"name": e.key, "count": e.value};
    }).toList();

    res.sort((a, b) => (a["name"] as String)
        .toLowerCase()
        .compareTo((b["name"] as String).toLowerCase()));

    return res;
  }

  void clearFilters() {
    selectedCategory.value = "ALL";
    selectedGroupSno.value = "ALL";
    query.value = "";
  }

  bool get hasActiveFilters =>
      selectedCategory.value != "ALL" ||
      selectedGroupSno.value != "ALL" ||
      query.value.isNotEmpty;

  Future<void> fetchUsers() async {
    // ⚡ Read cached users list first for 0ms instant display
    final cached = AppCacheManager.readList("cached_search_users");
    if (cached != null && cached.isNotEmpty) {
      users.assignAll(cached.map((e) => SearchUser.fromJson(e)).toList());
      isLoading.value = false;
    } else {
      isLoading.value = true;
    }

    try {
      final data = await SearchApi.fetchUsers();
      if (data.isNotEmpty) {
        users.assignAll(data);
        // Save fresh user directory to cache
        await AppCacheManager.write(
          "cached_search_users",
          data.map((e) => e.toJson()).toList(),
        );
      }
    } catch (_) {}

    isLoading.value = false;
  }

  void fetchGroupsAndJoins() async {
    try {
      final groups = await SearchApi.fetchGroups();
      final joins = await SearchApi.fetchGroupJoins();

      groupsList.assignAll(groups);

      Map<String, String> groupNameBySno = {};
      for (var g in groups) {
        String gSno = (g["sno"] ?? "").toString();
        String gName = (g["name"] ?? "").toString();
        if (gSno.isNotEmpty) {
          groupNameBySno[gSno] = gName;
        }
      }

      Map<String, List<String>> namesMap = {};
      Map<String, Set<String>> snosMap = {};

      for (var j in joins) {
        String uId = (j["user_id"] ?? "").toString();
        String gId = (j["group_id"] ?? "").toString();

        if (uId.isNotEmpty && gId.isNotEmpty) {
          snosMap.putIfAbsent(uId, () => <String>{}).add(gId);
          if (groupNameBySno.containsKey(gId)) {
            namesMap.putIfAbsent(uId, () => <String>[]).add(groupNameBySno[gId]!);
          }
        }
      }

      userGroupNamesMap.assignAll(namesMap);
      userGroupSnosMap.assignAll(snosMap);
    } catch (_) {}
  }

  List<SearchUser> searchFilteredList() {
    return users.where((user) {
      // 1. Category Filter
      if (selectedCategory.value != "ALL") {
        if (user.category.trim().toLowerCase() != selectedCategory.value.trim().toLowerCase()) {
          return false;
        }
      }

      // 2. Group Chip Filter
      if (selectedGroupSno.value != "ALL") {
        final userGroups = userGroupSnosMap[user.sno];
        if (userGroups == null || !userGroups.contains(selectedGroupSno.value)) {
          return false;
        }
      }

      // 3. Search Query Text Filter
      if (query.value.isEmpty) {
        return true;
      }

      final q = query.value.toLowerCase();

      bool matchesName = user.name.toLowerCase().contains(q);
      bool matchesCity = user.city.toLowerCase().contains(q);
      bool matchesBusiness = user.businessName.toLowerCase().contains(q);
      bool matchesCategory = user.category.toLowerCase().contains(q);

      final gNames = userGroupNamesMap[user.sno] ?? [];
      bool matchesGroup = gNames.any((gn) => gn.toLowerCase().contains(q));

      return matchesName || matchesCity || matchesBusiness || matchesCategory || matchesGroup;
    }).toList();
  }
}