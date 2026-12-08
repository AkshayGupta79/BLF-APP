import 'package:blf/app/services/app_session.dart';
import 'package:get/get.dart';
import '../../services/home_api.dart';
import '../../services/app_cache_manager.dart';
import '../../services/member_directory_service.dart';
import 'p2p_api.dart';

class P2PController extends GetxController {
  var isLoading = false.obs;
  var visibleCount = 10.obs;
  var selectedTab = 0.obs; // 0 = Received, 1 = Given

  var givenMeetings = <Map<String, dynamic>>[].obs;
  var receivedMeetings = <Map<String, dynamic>>[].obs;
  var meetings = <Map<String, dynamic>>[].obs; // active tab list for backward compatibility

  bool _isFetching = false;
  String userSno = "";

  List<Map<String, dynamic>> get currentMeetings =>
      selectedTab.value == 0 ? receivedMeetings : givenMeetings;

  String _cacheKeyGiven() {
    final uid = userSno.isNotEmpty ? userSno : (AppSession.userSno ?? "");
    return uid.isNotEmpty ? "cached_p2p_given_$uid" : "cached_p2p_given";
  }

  String _cacheKeyReceived() {
    final uid = userSno.isNotEmpty ? userSno : (AppSession.userSno ?? "");
    return uid.isNotEmpty ? "cached_p2p_received_$uid" : "cached_p2p_received";
  }

  void loadMore() {
    visibleCount.value += 10;
  }

  void resetVisibleCount() {
    visibleCount.value = 10;
  }

  void changeTab(int index) {
    if (selectedTab.value != index) {
      selectedTab.value = index;
      _syncActiveList();
      resetVisibleCount();
    }
  }

  void _syncActiveList() {
    meetings.assignAll(currentMeetings);
  }

  @override
  void onInit() {
    super.onInit();
    final sessionSno = AppSession.userSno ?? "";
    if (sessionSno.isNotEmpty) {
      userSno = sessionSno;
    }
    _loadFromCache();
    loadMeetings();
  }

  void _loadFromCache() {
    try {
      final givenCached = AppCacheManager.readList(_cacheKeyGiven());
      if (givenCached != null && givenCached.isNotEmpty) {
        _enrichGivenMeetings(givenCached);
        givenMeetings.assignAll(givenCached);
      }

      final recCached = AppCacheManager.readList(_cacheKeyReceived());
      if (recCached != null && recCached.isNotEmpty) {
        _enrichReceivedMeetings(recCached);
        receivedMeetings.assignAll(recCached);
      }

      _syncActiveList();
    } catch (_) {}
  }

  void _enrichGivenMeetings(List<dynamic> list) {
    for (var item in list) {
      if (item is Map) {
        item["type"] = "given";
        final uid = (item["with_user_id"] ?? "").toString().trim();
        final name = MemberDirectoryService.getName(uid, fallback: "BLF Member");
        item["with_user_name"] = name;
        item["display_name"] = name;
        final img = MemberDirectoryService.getImage(uid);
        if (img.isNotEmpty) {
          item["with_user_image"] = img;
        }
      }
    }
  }

  void _enrichReceivedMeetings(List<dynamic> list) {
    for (var item in list) {
      if (item is Map) {
        item["type"] = "received";
        // For received meetings, the other member is user_id (the one who initiated/logged it)
        final uid = (item["user_id"] ?? "").toString().trim();
        final name = MemberDirectoryService.getName(uid, fallback: "BLF Member");
        item["with_user_name"] = name;
        item["display_name"] = name;
        final img = MemberDirectoryService.getImage(uid);
        if (img.isNotEmpty) {
          item["with_user_image"] = img;
        }
      }
    }
  }

  void _saveToCache() {
    try {
      AppCacheManager.write(_cacheKeyGiven(), givenMeetings.toList());
      AppCacheManager.write(_cacheKeyReceived(), receivedMeetings.toList());
    } catch (_) {}
  }

  Future<void> loadMeetings() async {
    if (_isFetching) return;
    _isFetching = true;

    try {
      if (givenMeetings.isEmpty && receivedMeetings.isEmpty) {
        isLoading.value = true;
      }

      String sno = userSno.isNotEmpty ? userSno : (AppSession.userSno ?? "");
      if (sno.isEmpty) {
        final user = await HomeApi.fetchUser();
        sno = user["sno"].toString();
        userSno = sno;
      }

      final results = await Future.wait([
        P2PApi.fetchMeetings(userId: sno),
        P2PApi.fetchReceivedMeetings(userId: sno),
      ]);

      final rawGiven = results[0];
      final rawReceived = results[1];

      // Enrich Given
      final enrichedGiven = rawGiven.map((item) {
        final itemMap = Map<String, dynamic>.from(item);
        itemMap["type"] = "given";
        final withUserId = (itemMap["with_user_id"] ?? "").toString().trim();
        String name = MemberDirectoryService.getName(withUserId, fallback: "BLF Member");
        String image = MemberDirectoryService.getImage(withUserId);

        itemMap["with_user_name"] = name;
        itemMap["display_name"] = name;
        if (image.isNotEmpty) {
          itemMap["with_user_image"] = image;
        }
        return itemMap;
      }).toList();

      // Enrich Received
      final enrichedReceived = rawReceived.map((item) {
        final itemMap = Map<String, dynamic>.from(item);
        itemMap["type"] = "received";
        final initiatorId = (itemMap["user_id"] ?? "").toString().trim();
        String name = MemberDirectoryService.getName(initiatorId, fallback: "BLF Member");
        String image = MemberDirectoryService.getImage(initiatorId);

        itemMap["with_user_name"] = name;
        itemMap["display_name"] = name;
        if (image.isNotEmpty) {
          itemMap["with_user_image"] = image;
        }
        return itemMap;
      }).toList();

      givenMeetings.assignAll(enrichedGiven);
      receivedMeetings.assignAll(enrichedReceived);
      _syncActiveList();
      _saveToCache();
    } catch (_) {
      // Keep displaying cached data silently on offline/transient errors
    } finally {
      isLoading.value = false;
      _isFetching = false;
    }
  }
}
