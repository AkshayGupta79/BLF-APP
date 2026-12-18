import 'package:flutter/foundation.dart';
import 'package:blf/app/services/app_cache_manager.dart';
import 'package:blf/app/services/home_api.dart';
import 'package:blf/app/modules/Referral/referral_api.dart';
import 'package:blf/app/modules/P2P/p2p_api.dart';
import 'package:blf/app/modules/Community/Testimonials/testimonials_api.dart';
import 'package:blf/app/modules/Testimonials_Quick/testi_api.dart';
import 'package:get/get.dart';
import 'notification_api.dart';

class NotificationController extends GetxController {
  var isLoading = true.obs;
  var adminNotifications = <Map<String, dynamic>>[].obs;
  var personalNotifications = <Map<String, dynamic>>[].obs;

  var selectedTabIndex = 0.obs; // 0 for Admin Events, 1 for Personal Events
  var personalSubTabIndex = 0.obs; // 0 for Received Punch Data, 1 for Self Created Events
  var adminStatusFilter = "All".obs; // All, Present, Absent, Substitute, Medical Emergency
  var notificationCount = 0.obs;
  var visibleCount = 10.obs;

  static const List<String> adminFilterOptions = [
    "All",
    "Present",
    "Absent",
    "Substitute",
    "Medical Emergency",
  ];

  var receivedPunchNotifications = <Map<String, dynamic>>[].obs;
  var selfCreatedNotifications = <Map<String, dynamic>>[].obs;

  void changeTab(int index) {
    selectedTabIndex.value = index;
    resetVisibleCount();
  }

  void changePersonalSubTab(int index) {
    personalSubTabIndex.value = index;
    resetVisibleCount();
  }

  void setAdminFilter(String filter) {
    adminStatusFilter.value = filter;
    resetVisibleCount();
  }

  static String resolveAdminStatusCategory(Map<String, dynamic> item) {
    final rawActual = (item["actual_status"] ?? "").toString().trim();
    final lowerActual = rawActual.toLowerCase();
    final bool hasActual =
        rawActual.isNotEmpty && rawActual != "0" && lowerActual != "pending";
    final rawAttend = hasActual
        ? rawActual
        : (item["attend_status"] ?? "").toString().trim();
    final lower = rawAttend.toLowerCase();

    if (lower == "present" || lower == "attended") {
      return "Present";
    }
    if (lower == "absent" ||
        lower == "no-show" ||
        lower == "no show" ||
        lower == "uninformed absent") {
      return "Absent";
    }
    if (lower == "substitute" || lower == "substitute attended") {
      return "Substitute";
    }
    if (lower == "medical emergency" || lower == "excused absent") {
      return "Medical Emergency";
    }
    return "";
  }

  List<Map<String, dynamic>> get filteredAdminNotifications {
    final filter = adminStatusFilter.value;
    if (filter == "All" || filter.isEmpty) {
      return adminNotifications;
    }
    return adminNotifications
        .where((item) => resolveAdminStatusCategory(item) == filter)
        .toList();
  }

  int countAdminByFilter(String filter) {
    if (filter == "All") return adminNotifications.length;
    return adminNotifications
        .where((item) => resolveAdminStatusCategory(item) == filter)
        .length;
  }

  void loadMore() {
    visibleCount.value += 10;
  }

  void resetVisibleCount() {
    visibleCount.value = 10;
  }

  static const _cacheKeyAdmin = "cached_notif_admin_list";
  static const _cacheKeyPersonal = "cached_notif_personal_list";

  @override
  void onInit() {
    super.onInit();
    _loadFromCache();
    loadNotifications();
  }

  // ─── Load cached data instantly before network fetch ───────────────────────
  void _loadFromCache() {
    try {
      final cachedAdmin = AppCacheManager.readList(_cacheKeyAdmin);
      final cachedPersonal = AppCacheManager.readList(_cacheKeyPersonal);

      if (cachedAdmin != null && cachedAdmin.isNotEmpty) {
        adminNotifications.assignAll(cachedAdmin);
      }
      if (cachedPersonal != null && cachedPersonal.isNotEmpty) {
        personalNotifications.assignAll(cachedPersonal);
        _splitPersonalNotifications(cachedPersonal);
      }
    } catch (_) {}
  }

  // ─── Save enriched lists to disk cache ─────────────────────────────────────
  void _saveToCache() {
    try {
      AppCacheManager.write(_cacheKeyAdmin, adminNotifications.toList());
      AppCacheManager.write(_cacheKeyPersonal, personalNotifications.toList());
    } catch (_) {}
  }

  static bool isAdminEvent(Map<String, dynamic> item) {
    final uploadBy = (item["upload_by"] ?? item["created_by"] ?? "").toString().toLowerCase().trim();
    return (uploadBy == "admin" || uploadBy == "system");
  }

  static bool isReceivedPunchData(Map<String, dynamic> item) {
    final title = (item["notification_title"] ?? item["title"] ?? "").toString().toLowerCase();
    final detail = (item["notification_detail"] ?? item["detail"] ?? item["description"] ?? "").toString().toLowerCase();
    final type = (item["notification_type"] ?? "").toString().toLowerCase();

    return title.contains("received") ||
        title.contains("appreciation") ||
        title.contains("business punch") ||
        title.contains("referral") ||
        title.contains("meeting") ||
        title.contains("1-to-1") ||
        title.contains("p2p") ||
        detail.contains("published a product appreciation") ||
        detail.contains("punched business worth") ||
        detail.contains("shared a inside referral") ||
        detail.contains("shared a referral") ||
        detail.contains("logged a 1-to-1 meeting") ||
        detail.contains("meeting") ||
        type.contains("received") ||
        type.contains("punch");
  }

  void _splitPersonalNotifications(List<Map<String, dynamic>> list) {
    final rxList = <Map<String, dynamic>>[];
    final selfList = <Map<String, dynamic>>[];

    for (var item in list) {
      if (isReceivedPunchData(item)) {
        rxList.add(item);
      } else {
        selfList.add(item);
      }
    }

    receivedPunchNotifications.assignAll(rxList);
    selfCreatedNotifications.assignAll(selfList);
  }

  // ─── Primary load — silent=true skips spinner (used after detail pop) ───────
  Future<void> loadNotifications({bool silent = false}) async {
    // Only show spinner when list is empty (cold first load)
    final isEmpty = adminNotifications.isEmpty && personalNotifications.isEmpty;
    if (!silent && isEmpty) {
      isLoading(true);
    }

    try {
      final user = await HomeApi.fetchUser();
      final userId = user["sno"].toString();

      final data = await NotificationApi.fetchNotifications(userId: userId);

      // Fetch active admin events to filter out deleted ones
      final activeAdminEvents = await HomeApi.fetchActiveAdminEvents();

      // Fetch active received punch data in parallel to filter out deleted punches
      List<Map<String, dynamic>> activeReferrals = [];
      List<Map<String, dynamic>> activeP2P = [];
      List<dynamic> activeBAC = [];
      List<Map<String, dynamic>> activeAppreciation = [];

      try {
        final punchResults = await Future.wait([
          ReferralApi.fetchReferralsByField(field: "referral_user_id", value: userId)
              .catchError((_) => <Map<String, dynamic>>[]),
          P2PApi.fetchReceivedMeetings(userId: userId)
              .catchError((_) => <Map<String, dynamic>>[]),
          TestimonialsApi.fetchReceived(userId)
              .catchError((_) => <dynamic>[]),
          TestimonialApi.fetchReceived(userId)
              .catchError((_) => <Map<String, dynamic>>[]),
        ]);
        activeReferrals = punchResults[0] as List<Map<String, dynamic>>;
        activeP2P = punchResults[1] as List<Map<String, dynamic>>;
        activeBAC = punchResults[2];
        activeAppreciation = punchResults[3] as List<Map<String, dynamic>>;
      } catch (e) {
        debugPrint("Error fetching active punch data: $e");
      }

      int seenReferrals = 0;
      int seenP2P = 0;
      int seenBAC = 0;
      int seenAppreciation = 0;

      final orphanedNotificationIds = <dynamic>[];
      final filteredData = <Map<String, dynamic>>[];

      for (var item in data) {
        final uploadBy = (item["upload_by"] ?? item["created_by"] ?? "").toString().toLowerCase().trim();

        // 1. Admin Event Check: filter out deleted admin events
        if (uploadBy == "admin" || uploadBy == "system") {
          final itemEventId = (item["event_id"] ?? "").toString().trim();
          final title = (item["notification_title"] ?? "").toString().toLowerCase().trim();
          final rawDate = (item["notification_push_date"] ?? item["date"] ?? "").toString();
          final cleanDate = rawDate.split(' ').first.split('T').first.trim();

          Map<String, dynamic>? matchedEvent;
          for (final ae in activeAdminEvents) {
            final aeUsersRaw = (ae["user_id"] ?? "").toString().trim();
            if (aeUsersRaw.isEmpty) continue;
            if (aeUsersRaw != "all" && aeUsersRaw != "0") {
              final ids = aeUsersRaw
                  .split(',')
                  .map((e) => e.trim())
                  .where((e) => e.isNotEmpty)
                  .toList();
              if (!ids.contains(userId)) continue;
            }
            final aeSno = (ae["sno"] ?? "").toString().trim();
            if (itemEventId.isNotEmpty && itemEventId != "0" && aeSno == itemEventId) {
              matchedEvent = ae;
              break;
            }
            final aeName = (ae["name"] ?? "").toString().toLowerCase().trim();
            final aeStart = (ae["start_date_time"] ?? "").toString().split(' ').first.split('T').first.trim();
            final aeEnd = (ae["end_date_time"] ?? "").toString().split(' ').first.split('T').first.trim();
            if (aeName == title && (aeStart == cleanDate || aeEnd == cleanDate || cleanDate.isEmpty)) {
              matchedEvent = ae;
              break;
            }
          }

          if (matchedEvent != null || activeAdminEvents.isEmpty) {
            final enriched = Map<String, dynamic>.from(item);
            if (matchedEvent != null) {
              if ((enriched["location"] ?? "").toString().trim().isEmpty &&
                  (matchedEvent["location"] ?? "").toString().trim().isNotEmpty) {
                enriched["location"] = matchedEvent["location"];
              }
              if ((enriched["meeting_time"] ?? "").toString().trim().isEmpty) {
                final rawStart = (matchedEvent["start_date_time"] ?? "").toString().trim();
                final amPmMatch = RegExp(
                  r'[T ](\d{1,2}:\d{2}\s*(?:AM|PM))',
                  caseSensitive: false,
                ).firstMatch(rawStart);
                if (amPmMatch != null) {
                  enriched["meeting_time"] = amPmMatch.group(1)!.trim().toUpperCase();
                } else {
                  final timeMatch = RegExp(r'[T ](\d{2}:\d{2})').firstMatch(rawStart);
                  if (timeMatch != null) {
                    final parts = timeMatch.group(1)!.split(':');
                    final h = int.tryParse(parts[0]) ?? 0;
                    final m = parts[1];
                    final period = h >= 12 ? "PM" : "AM";
                    final h12 = h == 0 ? 12 : (h > 12 ? h - 12 : h);
                    enriched["meeting_time"] = "${h12.toString().padLeft(2, '0')}:$m $period";
                  }
                }
              }
            }
            filteredData.add(enriched);
          }
          continue;
        }

        // 2. Received Punch Data Check: filter out deleted punches
        if (isReceivedPunchData(item)) {
          final title = (item["notification_title"] ?? "").toString().toLowerCase();
          final detail = (item["notification_detail"] ?? "").toString().toLowerCase();

          bool keep = true;
          if (title.contains("referral") || detail.contains("referral")) {
            if (seenReferrals < activeReferrals.length) {
              seenReferrals++;
            } else {
              keep = false;
            }
          } else if (title.contains("1-to-1") ||
              title.contains("meeting") ||
              title.contains("p2p") ||
              detail.contains("1-to-1") ||
              detail.contains("meeting")) {
            if (seenP2P < activeP2P.length) {
              seenP2P++;
            } else {
              keep = false;
            }
          } else if (title.contains("business punch") ||
              title.contains("bac") ||
              detail.contains("punched business")) {
            if (seenBAC < activeBAC.length) {
              seenBAC++;
            } else {
              keep = false;
            }
          } else if (title.contains("appreciation") ||
              detail.contains("product appreciation")) {
            if (seenAppreciation < activeAppreciation.length) {
              seenAppreciation++;
            } else {
              keep = false;
            }
          }

          if (keep) {
            filteredData.add(item);
          } else {
            // Punch data was deleted! Auto-cleanup orphaned notification row from DB
            final nId = item["sno"];
            if (nId != null) {
              orphanedNotificationIds.add(nId);
            }
          }
          continue;
        }

        // 3. Self Created Personal Events
        filteredData.add(item);
      }

      // Background cleanup of orphaned notifications from DB
      if (orphanedNotificationIds.isNotEmpty) {
        _cleanupOrphanedNotifications(orphanedNotificationIds);
      }

      // Separate into Admin vs Personal
      final adminList = <Map<String, dynamic>>[];
      final personalList = <Map<String, dynamic>>[];

      for (var item in filteredData) {
        if (isAdminEvent(item)) {
          adminList.add(item);
        } else {
          personalList.add(item);
        }
      }

      adminNotifications.assignAll(adminList);
      personalNotifications.assignAll(personalList);
      _splitPersonalNotifications(personalList);

      // Count unseen inline — no extra HTTP call needed
      final now = DateTime.now();
      final unseen = filteredData.where((item) {
        final seen = item["user_seen"]?.toString() ?? "0";
        final isUnseen = (seen == "0" || seen.isEmpty);
        if (!isUnseen) return false;

        final rawDate = (item["notification_push_date"] ?? item["date"] ?? "").toString();
        if (rawDate.isEmpty) return true;

        try {
          final cleanDateStr = rawDate.split(' ').first.split('T').first;
          final pushDate = DateTime.parse(cleanDateStr);
          return pushDate.isBefore(now) || NotificationApi.isSameDay(pushDate, now);
        } catch (_) {
          return true;
        }
      }).length;
      notificationCount.value = unseen;

      _saveToCache();
    } catch (e) {
      if (!silent) {
        adminNotifications.clear();
        personalNotifications.clear();
      }
    } finally {
      isLoading(false);
    }
  }

  Future<void> markAsRead(int index) async {
    try {
      final user = await HomeApi.fetchUser();
      final userId = user["sno"];

      final listToUse = selectedTabIndex.value == 0 ? adminNotifications : personalNotifications;
      if (index < 0 || index >= listToUse.length) return;

      final notificationId = listToUse[index]["sno"];

      final success = await NotificationApi.processNotification(
        userId: userId,
        notificationId: notificationId,
      );

      if (success) {
        await loadNotifications(silent: true);
      }
    } catch (e) {}
  }

  void _cleanupOrphanedNotifications(List<dynamic> ids) {
    Future.microtask(() async {
      for (var id in ids) {
        try {
          await NotificationApi.deleteNotification(notificationId: id);
        } catch (_) {}
      }
    });
  }

  Future<bool> clearAllReceivedPunchNotifications() async {
    try {
      final toDelete = List<Map<String, dynamic>>.from(receivedPunchNotifications);
      for (var item in toDelete) {
        final id = item["sno"];
        if (id != null) {
          await NotificationApi.deleteNotification(notificationId: id);
        }
      }
      receivedPunchNotifications.clear();
      personalNotifications.removeWhere((item) => isReceivedPunchData(item));
      _saveToCache();
      return true;
    } catch (e) {
      debugPrint("clearAllReceivedPunchNotifications error: $e");
      return false;
    }
  }

  Future<bool> deletePersonalEvent(dynamic notificationId) async {
    final success = await NotificationApi.deleteNotification(notificationId: notificationId);
    if (success) {
      personalNotifications.removeWhere((item) => item["sno"].toString() == notificationId.toString());
      await loadNotifications(silent: true);
    }
    return success;
  }

  Future<bool> updatePersonalEvent({
    required dynamic notificationId,
    required String title,
    required String detail,
    required String pushDate,
    required String type,
  }) async {
    final success = await NotificationApi.updateNotification(
      notificationId: notificationId,
      title: title,
      detail: detail,
      pushDate: pushDate,
      type: type,
    );
    if (success) {
      await loadNotifications(silent: true);
    }
    return success;
  }
}