import 'package:get/get.dart';
import 'package:blf/app/modules/Testimonials_Quick/testi_api.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/app_cache_manager.dart';
import 'package:blf/app/services/member_directory_service.dart';

class TestimonialQuickController extends GetxController {

  var selectedTab = 0.obs;
  var visibleCount = 10.obs;

  var received = <Map<String, dynamic>>[].obs;
  var given = <Map<String, dynamic>>[].obs;
  var userNames = <String, String>{}.obs;

  String userId = "";

  @override
  void onInit() {
    super.onInit();
    _loadFromCache();
    initializeUser();
  }

  void changeTab(int index) {
    selectedTab.value = index;
    resetVisibleCount();
  }

  void loadMore() {
    visibleCount.value += 10;
  }

  void resetVisibleCount() {
    visibleCount.value = 10;
  }

  void _loadFromCache() {
    try {
      final cachedReceived = AppCacheManager.readList("cached_testi_received");
      final cachedGiven = AppCacheManager.readList("cached_testi_given");
      final cachedNames = AppCacheManager.read("cached_testi_names");

      if (cachedReceived != null && cachedReceived.isNotEmpty) {
        received.assignAll(cachedReceived);
      }
      if (cachedGiven != null && cachedGiven.isNotEmpty) {
        given.assignAll(cachedGiven);
      }
      if (cachedNames is Map) {
        userNames.assignAll(Map<String, String>.from(cachedNames));
      }
      // Re-resolve names immediately using directory service
      resolveUserNames(received);
      resolveUserNames(given);
    } catch (e) {
    }
  }

  void _saveToCache() {
    try {
      AppCacheManager.write("cached_testi_received", received.toList());
      AppCacheManager.write("cached_testi_given", given.toList());
      AppCacheManager.write("cached_testi_names", userNames);
    } catch (e) {
    }
  }

  Future<void> resolveUserNames(List<Map<String, dynamic>> list) async {
    bool updated = false;
    for (var item in list) {
      String memberId = (item["member_id"] ?? "").toString().trim();
      String userId = (item["user_id"] ?? "").toString().trim();

      if (memberId.isNotEmpty && memberId != "null") {
        if (!userNames.containsKey(memberId) || userNames[memberId] == "BLF Member") {
          String name = MemberDirectoryService.getName(memberId, fallback: "");
          if (name.isEmpty) {
            try {
              name = await TestimonialApi.fetchUserName(memberId);
            } catch (_) {}
          }
          if (name.isNotEmpty) {
            userNames[memberId] = name;
            updated = true;
          }
        }
      }

      if (userId.isNotEmpty && userId != "null") {
        if (!userNames.containsKey(userId) || userNames[userId] == "BLF Member") {
          String name = MemberDirectoryService.getName(userId, fallback: "");
          if (name.isEmpty) {
            try {
              name = await TestimonialApi.fetchUserName(userId);
            } catch (_) {}
          }
          if (name.isNotEmpty) {
            userNames[userId] = name;
            updated = true;
          }
        }
      }
    }
    if (updated) {
      _saveToCache();
    }
  }

  Future<void> refreshTestimonials() async {
    await loadReceived();
    await loadGiven();
  }

  // STEP 1 — FETCH LOGGED USER
  Future<void> initializeUser() async {
    final user = await HomeApi.fetchUser();
    userId = user["sno"].toString();

    await loadReceived();
    await loadGiven();
  }

  // STEP 2 — RECEIVED TESTIMONIALS
  Future<void> loadReceived() async {
    final list = await TestimonialApi.fetchReceived(userId);
    received.value = list;
    _saveToCache();
    await resolveUserNames(received);
  }

  // STEP 3 — GIVEN TESTIMONIALS
  Future<void> loadGiven() async {
    final list = await TestimonialApi.fetchGiven(userId);
    given.value = list;
    _saveToCache();
    await resolveUserNames(given);
  }
}