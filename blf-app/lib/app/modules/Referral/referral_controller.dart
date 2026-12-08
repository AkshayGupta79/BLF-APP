import 'package:get/get.dart';
import '../../services/home_api.dart';
import '../../services/app_cache_manager.dart';
import '../../services/member_directory_service.dart';
import 'referral_api.dart';

class ReferralController extends GetxController {
  var isLoading = false.obs;
  var visibleCount = 10.obs;
  var givenReferrals = <Map<String, dynamic>>[].obs;
  var receivedReferrals = <Map<String, dynamic>>[].obs;
  var referrals = <Map<String, dynamic>>[].obs;
  var selectedTab = 0.obs; // 0 for Received, 1 for Given
  var selectedFilter = 'ALL'.obs; // 'ALL', 'CONVERTED', 'PIPELINE'

  void changeTab(int index) {
    selectedTab.value = index;
    resetVisibleCount();
  }

  void changeFilter(String filter) {
    selectedFilter.value = filter;
    resetVisibleCount();
  }

  List<Map<String, dynamic>> get currentReferralList {
    final list = selectedTab.value == 0 ? receivedReferrals : givenReferrals;
    if (selectedFilter.value == 'CONVERTED') {
      return list.where((item) => (item["referral_status"] ?? "").toString().toLowerCase().contains("got the business")).toList();
    } else if (selectedFilter.value == 'PIPELINE') {
      return list.where((item) => !(item["referral_status"] ?? "").toString().toLowerCase().contains("got the business")).toList();
    }
    return list;
  }

  int get convertedCount {
    final list = selectedTab.value == 0 ? receivedReferrals : givenReferrals;
    return list.where((item) => (item["referral_status"] ?? "").toString().toLowerCase().contains("got the business")).length;
  }

  int get pipelineCount {
    final list = selectedTab.value == 0 ? receivedReferrals : givenReferrals;
    return list.where((item) => !(item["referral_status"] ?? "").toString().toLowerCase().contains("got the business")).length;
  }

  int get totalCount {
    return selectedTab.value == 0 ? receivedReferrals.length : givenReferrals.length;
  }

  void loadMore() {
    visibleCount.value += 10;
  }

  void resetVisibleCount() {
    visibleCount.value = 10;
  }

  @override
  void onInit() {
    super.onInit();
    _loadFromCache();
    loadReferrals();
  }

  void _loadFromCache() {
    try {
      final cachedGiven = AppCacheManager.readList("cached_given_referrals");
      final cachedReceived = AppCacheManager.readList("cached_received_referrals");

      if (cachedGiven != null && cachedGiven.isNotEmpty) {
        for (var item in cachedGiven) {
          final current = (item["referral_user_name"] ?? "").toString().trim();
          if (current.isEmpty || current.toLowerCase() == "member" || current.toLowerCase() == "blf member") {
            final uid = (item["referral_user_id"] ?? "").toString().trim();
            final name = MemberDirectoryService.getName(uid, fallback: "");
            if (name.isNotEmpty) item["referral_user_name"] = name;
            if (item["referral_user_image"] == null || item["referral_user_image"].toString().isEmpty) {
              final img = MemberDirectoryService.getImage(uid);
              if (img.isNotEmpty) item["referral_user_image"] = img;
            }
          }
        }
        givenReferrals.assignAll(cachedGiven);
      }
      if (cachedReceived != null && cachedReceived.isNotEmpty) {
        for (var item in cachedReceived) {
          final current = (item["referral_user_name"] ?? "").toString().trim();
          if (current.isEmpty || current.toLowerCase() == "member" || current.toLowerCase() == "blf member") {
            final uid = (item["user_id"] ?? "").toString().trim();
            final name = MemberDirectoryService.getName(uid, fallback: "");
            if (name.isNotEmpty) item["referral_user_name"] = name;
            if (item["referral_user_image"] == null || item["referral_user_image"].toString().isEmpty) {
              final img = MemberDirectoryService.getImage(uid);
              if (img.isNotEmpty) item["referral_user_image"] = img;
            }
          }
        }
        receivedReferrals.assignAll(cachedReceived);
      }
    } catch (e) {
    }
  }

  void _saveToCache() {
    try {
      AppCacheManager.write("cached_given_referrals", givenReferrals.toList());
      AppCacheManager.write("cached_received_referrals", receivedReferrals.toList());
    } catch (e) {
    }
  }

  Future<void> loadReferrals() async {
    try {
      // Only show blocking loader if cache is empty
      if (givenReferrals.isEmpty && receivedReferrals.isEmpty) {
        isLoading.value = true;
      }

      final user = await HomeApi.fetchUser();
      final String userSno = user["sno"].toString();

      final given = await ReferralApi.fetchReferralsByField(
        field: "user_id",
        value: userSno,
      );

      final received = await ReferralApi.fetchReferralsByField(
        field: "referral_user_id",
        value: userSno,
      );

      // Given referrals -> lookup recipient member name ("referral_user_id")
      // Received referrals -> lookup sender member name ("user_id")
      final enrichedGiven = await _enrich(given, targetKey: "referral_user_id");
      final enrichedReceived = await _enrich(received, targetKey: "user_id");

      givenReferrals.assignAll(enrichedGiven);
      receivedReferrals.assignAll(enrichedReceived);
      
      _saveToCache();
    } catch (e) {
      Get.snackbar("Error", e.toString());
    } finally {
      isLoading.value = false;
    }
  }

  Future<List<Map<String, dynamic>>> _enrich(
      List<Map<String, dynamic>> data, {required String targetKey}) async {
    List<Map<String, dynamic>> enriched = [];

    for (var item in data) {
      final lookupId = (item[targetKey] ?? "").toString().trim();

      String name = MemberDirectoryService.getName(lookupId, fallback: "");
      String image = MemberDirectoryService.getImage(lookupId);

      if (name.isEmpty) {
        try {
          if (lookupId.isNotEmpty) {
            name = await ReferralApi.fetchUserNameBySno(lookupId);
          }
        } catch (_) {}
      }

      item["referral_user_name"] =
          (name.isNotEmpty && name.toLowerCase() != "null") ? name : "Member";
      if (image.isNotEmpty) {
        item["referral_user_image"] = image;
      }

      enriched.add(item);
    }

    return enriched;
  }
}