import 'package:blf/app/modules/Community/Testimonials/testimonials_api.dart';
import 'package:get/get.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/services/app_cache_manager.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/utils/api_config.dart';
import 'package:blf/app/services/member_directory_service.dart';

class TestimonialsController extends GetxController {
  var selectedTab = 0.obs;
  var selectedSourceFilter = 'ALL'.obs; // 'ALL', 'REFERRAL', 'DIRECT'
  var visibleCount = 10.obs;

  var received = <Map<String, dynamic>>[].obs;
  var given = <Map<String, dynamic>>[].obs;
  var requests = <Map<String, dynamic>>[].obs;

  String userSno = "";
  String userName = "";

  final Map<String, Map<String, dynamic>> _userCacheMap = {};

  String _cacheKey(String prefix) {
    final uid = userSno.isNotEmpty ? userSno : (AppSession.userSno ?? "");
    return uid.isNotEmpty ? "${prefix}_$uid" : prefix;
  }

  void changeTab(int index) {
    selectedTab.value = index;
    resetVisibleCount();
  }

  void changeSourceFilter(String filter) {
    selectedSourceFilter.value = filter;
    resetVisibleCount();
  }

  bool isReferralOrigin(Map<String, dynamic> item) {
    final rawDesc = (item["description"] ?? item["message"] ?? item["comment"] ?? "").toString().toLowerCase();
    final bizCat = (item["business_category"] ?? item["category"] ?? "").toString().toUpperCase();
    return rawDesc.contains("[linked referral") || rawDesc.contains("[ref id") || bizCat == "REFERRAL";
  }

  List<Map<String, dynamic>> get currentFilteredList {
    final list = selectedTab.value == 0 ? given : received;
    if (selectedSourceFilter.value == 'REFERRAL') {
      return list.where((item) => isReferralOrigin(item)).toList();
    } else if (selectedSourceFilter.value == 'DIRECT') {
      return list.where((item) => !isReferralOrigin(item)).toList();
    }
    return list;
  }

  int get referralOriginCount {
    final list = selectedTab.value == 0 ? given : received;
    return list.where((item) => isReferralOrigin(item)).length;
  }

  int get directCount {
    final list = selectedTab.value == 0 ? given : received;
    return list.where((item) => !isReferralOrigin(item)).length;
  }

  int get totalTabCount {
    return selectedTab.value == 0 ? given.length : received.length;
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
    final sessionSno = AppSession.userSno ?? "";
    if (sessionSno.isNotEmpty) {
      userSno = sessionSno;
    }
    _loadFromCache();
    loadAllData();
  }

  void _loadFromCache() {
    try {
      final recKey = _cacheKey("cached_testi_rec_list");
      final givKey = _cacheKey("cached_testi_giv_list");
      final reqKey = _cacheKey("cached_testi_req_list");

      final cachedRec = AppCacheManager.readList(recKey) ?? AppCacheManager.readList("cached_testi_rec_list");
      final cachedGiv = AppCacheManager.readList(givKey) ?? AppCacheManager.readList("cached_testi_giv_list");
      final cachedReq = AppCacheManager.readList(reqKey) ?? AppCacheManager.readList("cached_testi_req_list");

      if (cachedRec != null && cachedRec.isNotEmpty) {
        for (var item in cachedRec) {
          final current = (item["member_name"] ?? "").toString().trim();
          if (current.isEmpty || current.toLowerCase() == "blf member" || current.toLowerCase() == "member") {
            final uid = (item["user_id"] ?? "").toString().trim();
            final name = MemberDirectoryService.getName(uid, fallback: "");
            if (name.isNotEmpty) item["member_name"] = name;
            if (item["member_image"] == null || item["member_image"].toString().isEmpty) {
              final img = MemberDirectoryService.getImage(uid);
              if (img.isNotEmpty) item["member_image"] = img;
            }
          }
        }
        received.assignAll(cachedRec);
      }
      if (cachedGiv != null && cachedGiv.isNotEmpty) {
        for (var item in cachedGiv) {
          final current = (item["member_name"] ?? "").toString().trim();
          if (current.isEmpty || current.toLowerCase() == "blf member" || current.toLowerCase() == "member") {
            final uid = (item["given_user_id"] ?? "").toString().trim();
            final name = MemberDirectoryService.getName(uid, fallback: "");
            if (name.isNotEmpty) item["member_name"] = name;
            if (item["member_image"] == null || item["member_image"].toString().isEmpty) {
              final img = MemberDirectoryService.getImage(uid);
              if (img.isNotEmpty) item["member_image"] = img;
            }
          }
        }
        given.assignAll(cachedGiv);
      }
      if (cachedReq != null && cachedReq.isNotEmpty) {
        requests.assignAll(cachedReq);
      }
    } catch (_) {}
  }

  void _saveToCache() {
    try {
      final recKey = _cacheKey("cached_testi_rec_list");
      final givKey = _cacheKey("cached_testi_giv_list");
      final reqKey = _cacheKey("cached_testi_req_list");

      AppCacheManager.write(recKey, received.toList());
      AppCacheManager.write(givKey, given.toList());
      AppCacheManager.write(reqKey, requests.toList());

      // Update fallback legacy keys
      AppCacheManager.write("cached_testi_rec_list", received.toList());
      AppCacheManager.write("cached_testi_giv_list", given.toList());
      AppCacheManager.write("cached_testi_req_list", requests.toList());
    } catch (_) {}
  }

  Future<void> loadAllData() async {
    try {
      if (userSno.isEmpty || userName.isEmpty) {
        final sessionSno = AppSession.userSno ?? "";
        if (sessionSno.isNotEmpty) {
          userSno = sessionSno;
        }
        final user = await HomeApi.fetchUser();
        userSno = user["sno"].toString();
        userName = user["name"] ?? "";
      }

      await Future.wait([loadReceived(), loadGiven(), loadRequests()]);
      _saveToCache();
    } catch (_) {}
  }

  Future<Map<String, dynamic>?> _getUserInfo(String sno) async {
    if (sno.isEmpty) return null;
    if (_userCacheMap.containsKey(sno)) {
      return _userCacheMap[sno];
    }

    try {
      final userData = await TestimonialsApi.fetchUserBySno(sno);
      if (userData != null) {
        _userCacheMap[sno] = userData;
      }
      return userData;
    } catch (_) {
      return null;
    }
  }

  String _resolveMemberName(Map<String, dynamic>? userData, Map<String, dynamic> item, {required bool isGivenTab}) {
    // 1. Direct 0ms lookup from MemberDirectoryService
    final targetId = isGivenTab
        ? (item["given_user_id"] ?? "").toString().trim()
        : (item["user_id"] ?? "").toString().trim();

    final dirName = MemberDirectoryService.getName(targetId, fallback: "");
    if (dirName.isNotEmpty && dirName.toLowerCase() != "blf member" && dirName.toLowerCase() != "member") {
      return dirName;
    }

    final nameFromUser = (userData?["name"] ?? userData?["full_name"] ?? userData?["username"] ?? "").toString().trim();
    if (nameFromUser.isNotEmpty && nameFromUser.toLowerCase() != "null" && nameFromUser.toLowerCase() != "unknown" && nameFromUser.toLowerCase() != "member" && nameFromUser.toLowerCase() != "blf member") {
      return nameFromUser;
    }

    if (isGivenTab) {
      // Given Tab -> Show Recipient Name (jise BAC diya gaya hai)
      final nameFromItem = (item["to_name"] ?? item["given_to_name"] ?? item["given_to"] ?? item["given_user_name"] ?? "").toString().trim();
      if (nameFromItem.isNotEmpty && nameFromItem.toLowerCase() != "null" && nameFromItem.toLowerCase() != "unknown" && nameFromItem.toLowerCase() != "member" && nameFromItem.toLowerCase() != "blf member") {
        return nameFromItem;
      }
    } else {
      // Received Tab -> Show Giver Name (jisse BAC receive hua hai)
      final nameFromItem = (item["from_name"] ?? item["given_by_name"] ?? item["given_by"] ?? item["user_name"] ?? item["name"] ?? "").toString().trim();
      if (nameFromItem.isNotEmpty && nameFromItem.toLowerCase() != "null" && nameFromItem.toLowerCase() != "unknown" && nameFromItem.toLowerCase() != "member" && nameFromItem.toLowerCase() != "blf member") {
        return nameFromItem;
      }
    }

    final fallback = (item["name"] ?? "").toString().trim();
    if (fallback.isNotEmpty && fallback.toLowerCase() != "null" && fallback.toLowerCase() != "unknown" && fallback.toLowerCase() != "member" && fallback.toLowerCase() != "blf member") {
      return fallback;
    }

    return MemberDirectoryService.getName(targetId, fallback: "BLF Member");
  }

  Future<void> loadReceived() async {
    try {
      final data = await TestimonialsApi.fetchReceived(userSno);

      final tempList = await Future.wait(data.map((item) async {
        final itemMap = Map<String, dynamic>.from(item);
        final giverSno = (itemMap["user_id"] ?? "").toString().trim();

        // Instant name and image from MemberDirectoryService
        String resolvedName = MemberDirectoryService.getName(giverSno, fallback: "");
        String imageUrl = MemberDirectoryService.getImage(giverSno);

        if (resolvedName.isEmpty) {
          final userData = await _getUserInfo(giverSno);
          if (imageUrl.isEmpty) {
            imageUrl = ApiConfig.resolveImageUrl(userData?["profile_image"]);
          }
          resolvedName = _resolveMemberName(userData, itemMap, isGivenTab: false);
        }

        return {
          "sno": itemMap["sno"],
          "name": resolvedName,
          "giver_name": resolvedName,
          "recipient_name": userName.isNotEmpty ? userName : "Member",
          "user_id": itemMap["user_id"],
          "given_user_id": itemMap["given_user_id"],
          "date": itemMap["date"] ?? "",
          "message": itemMap["description"] ?? "",
          "description": itemMap["description"] ?? "",
          "business_category": itemMap["business_category"] ?? "",
          "referral_type": itemMap["referral_type"] ?? "",
          "amount": itemMap["amount"] ?? 0,
          "image": imageUrl,
        };
      }));

      received.assignAll(tempList);
    } catch (_) {
      if (received.isEmpty) {
        received.clear();
      }
    }
  }

  Future<void> loadGiven() async {
    try {
      final data = await TestimonialsApi.fetchGiven(userSno);

      final tempList = await Future.wait(data.map((item) async {
        final itemMap = Map<String, dynamic>.from(item);
        final recipientSno = (itemMap["given_user_id"] ?? "").toString().trim();

        // Instant name and image from MemberDirectoryService
        String resolvedName = MemberDirectoryService.getName(recipientSno, fallback: "");
        String imageUrl = MemberDirectoryService.getImage(recipientSno);

        if (resolvedName.isEmpty) {
          final userData = await _getUserInfo(recipientSno);
          if (imageUrl.isEmpty) {
            imageUrl = ApiConfig.resolveImageUrl(userData?["profile_image"]);
          }
          resolvedName = _resolveMemberName(userData, itemMap, isGivenTab: true);
        }

        return {
          "sno": itemMap["sno"],
          "name": resolvedName,
          "giver_name": userName.isNotEmpty ? userName : "Member",
          "recipient_name": resolvedName,
          "user_id": itemMap["user_id"],
          "given_user_id": itemMap["given_user_id"],
          "date": itemMap["date"] ?? "",
          "message": itemMap["description"] ?? "",
          "description": itemMap["description"] ?? "",
          "business_category": itemMap["business_category"] ?? "",
          "referral_type": itemMap["referral_type"] ?? "",
          "amount": itemMap["amount"] ?? 0,
          "image": imageUrl,
        };
      }));

      given.assignAll(tempList);
    } catch (_) {
      if (given.isEmpty) {
        given.clear();
      }
    }
  }

  Future<void> loadRequests() async {
    try {
      final data = await TestimonialsApi.fetchRequests(userSno);

      // ⚡ PARALLEL Execution for fast loading
      final tempList = await Future.wait(data.map((item) async {
        final itemMap = Map<String, dynamic>.from(item);
        final senderSno = (itemMap["user_id"] ?? "").toString();
        final userData = await _getUserInfo(senderSno);
        final resolvedName = _resolveMemberName(userData, itemMap, isGivenTab: false);

        return {
          "sno": itemMap["sno"],
          "name": resolvedName,
          "date": itemMap["date"] ?? "",
          "amount": itemMap["amount"] ?? 0,
          "message": itemMap["description"] ?? "",
          "description": itemMap["description"] ?? "",
          "business_category": itemMap["business_category"] ?? "",
          "referral_type": itemMap["referral_type"] ?? "",
          "image": (() {
            final resolved = ApiConfig.resolveImageUrl(userData?["profile_image"]);
            return resolved.isNotEmpty
                ? resolved
                : "https://cdn-icons-png.flaticon.com/512/219/219983.png";
          })(),
        };
      }));

      requests.assignAll(tempList);
    } catch (_) {
      if (requests.isEmpty) {
        requests.clear();
      }
    }
  }
}
