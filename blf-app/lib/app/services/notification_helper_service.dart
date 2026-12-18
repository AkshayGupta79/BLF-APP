import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:http/http.dart' as http;
import 'package:intl/intl.dart';
import 'home_api.dart';
import 'package:blf/app/services/app_session.dart';
import 'package:blf/utils/api_config.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_api.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_controller.dart';
import 'package:blf/app/modules/Notification_Quick_Action/notification_detail_screen.dart';
import 'package:blf/app/modules/Referral/referral_screen.dart';
import 'package:blf/app/modules/Referral/referral_detail_screen.dart';
import 'package:blf/app/modules/Referral/referral_api.dart';
import 'package:blf/app/modules/P2P/p2p_screen.dart';
import 'package:blf/app/modules/P2P/p2p_detail_screen.dart';
import 'package:blf/app/modules/P2P/p2p_api.dart';
import 'package:blf/app/modules/Community/Testimonials/TestimonialsPage.dart';
import 'package:blf/app/modules/Community/Testimonials/TestimonialDetailsPage.dart';
import 'package:blf/app/modules/Community/Testimonials/testimonials_api.dart';
import 'package:blf/app/modules/Testimonials_Quick/testi_ui.dart';
import 'package:blf/app/modules/Testimonials_Quick/testi_api.dart';
import 'package:blf/app/services/member_directory_service.dart';

class NotificationHelperService {
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  /// Send a notification entry in the database `notification` table for a recipient user
  static Future<void> sendNotificationToUser({
    required int recipientUserId,
    required String title,
    required String detail,
  }) async {
    try {
      final String currentDate = DateFormat('yyyy-MM-dd').format(DateTime.now());

      final payload = {
        "action": "insert",
        "table": "notification",
        "data": {
          "user_id": recipientUserId,
          "notification_title": title,
          "notification_detail": detail,
          "notification_type": "personal",
          "date": currentDate,
          "notification_push_date": currentDate,
          "user_seen": "0"
        }
      };

      await http
          .post(
            Uri.parse(_url),
            headers: {"Content-Type": "application/json"},
            body: jsonEncode(payload),
          )
          .timeout(const Duration(seconds: 10));

    } catch (e) {
      debugPrint("sendNotificationToUser error: $e");
    }
  }

  /// Delete recipient's notification when a punch (referral/P2P/BAC) is deleted
  static Future<void> deletePunchNotification({
    required int recipientUserId,
    required String punchType, // 'referral', 'p2p', 'bac', 'appreciation'
    String? keyword,
  }) async {
    try {
      final notifications = await NotificationApi.fetchNotifications(userId: recipientUserId.toString());
      for (var n in notifications) {
        final title = (n["notification_title"] ?? "").toString().toLowerCase();
        final detail = (n["notification_detail"] ?? "").toString().toLowerCase();
        final nId = n["sno"];

        bool matches = false;
        if (punchType == 'referral' && (title.contains("referral") || detail.contains("referral"))) {
          if (keyword != null && keyword.trim().isNotEmpty) {
            matches = detail.contains(keyword.toLowerCase().trim()) || title.contains(keyword.toLowerCase().trim());
          } else {
            matches = true;
          }
        } else if (punchType == 'p2p' && (title.contains("1-to-1") || title.contains("meeting") || title.contains("p2p") || detail.contains("1-to-1") || detail.contains("meeting"))) {
          matches = true;
        } else if (punchType == 'bac' && (title.contains("business punch") || title.contains("bac") || detail.contains("punched business"))) {
          matches = true;
        } else if (punchType == 'appreciation' && (title.contains("appreciation") || detail.contains("product appreciation"))) {
          matches = true;
        }

        if (matches && nId != null) {
          await NotificationApi.deleteNotification(notificationId: nId);
        }
      }
    } catch (e) {
      debugPrint("deletePunchNotification error: $e");
    }
  }

  /// Smart navigation on notification tap:
  /// - Automatically marks notification as read (`user_seen = 1`)
  /// - Opens actual Punch Slip (Referral, P2P, BAC, Appreciation) or Event Detail
  static Future<void> routeNotificationTap(BuildContext context, Map<String, dynamic> item) async {
    // 1. Mark as read in background without blocking navigation
    final notificationId = item["sno"];
    final bool alreadySeen = item["user_seen"]?.toString() == "1";
    if (!alreadySeen && notificationId != null) {
      item["user_seen"] = "1";
      Future(() async {
        try {
          String? userId = AppSession.userSno;
          if (userId == null || userId.isEmpty) {
            final user = await HomeApi.fetchUser();
            userId = user["sno"]?.toString();
          }
          if (userId != null && userId.isNotEmpty) {
            await NotificationApi.processNotification(
              userId: userId,
              notificationId: notificationId,
            );
          }
        } catch (_) {}
      });
    }

    final bool isAdmin = NotificationController.isAdminEvent(item);
    final bool isPunch = NotificationController.isReceivedPunchData(item);

    if (isAdmin || !isPunch) {
      // Admin Event or Personal Calendar Reminder -> Open Event Detail
      await NotificationDetailScreen.show(context, item);
      return;
    }

    // 2. Punch Notification -> Route directly to the corresponding Received Slip/Page
    final title = (item["notification_title"] ?? item["title"] ?? "").toString().toLowerCase();
    final detail = (item["notification_detail"] ?? item["detail"] ?? "").toString().toLowerCase();
    final pushDate = (item["notification_push_date"] ?? item["date"] ?? "").toString().split(' ').first.split('T').first.trim();

    // 2A. Referral -> Open ReferralDetailScreen directly
    if (title.contains("referral") || detail.contains("referral")) {
      try {
        final user = await HomeApi.fetchUser();
        final userId = user["sno"]?.toString() ?? "";
        final referrals = await ReferralApi.fetchReferralsByField(field: "referral_user_id", value: userId);
        Map<String, dynamic>? match;
        if (referrals.isNotEmpty) {
          match = referrals.firstWhere(
            (r) {
              final rDate = (r["date"] ?? r["created_at"] ?? "").toString().split(' ').first.trim();
              return pushDate.isNotEmpty && rDate == pushDate;
            },
            orElse: () => referrals.first,
          );
        }
        if (match != null) {
          final sId = (match["user_id"] ?? "").toString();
          if (sId.isNotEmpty) {
            final sName = MemberDirectoryService.getName(sId, fallback: "");
            if (sName.isNotEmpty) match["referral_user_name"] = sName;
          }
          await ReferralDetailScreen.show(context, match);
          return;
        }
      } catch (e) {
        debugPrint("Error routing to referral detail: $e");
      }
      await Get.to(() => const ReferralScreen(initialTabIndex: 0));
      return;
    }

    // 2B. P2P Meeting -> Open P2PDetailScreen directly
    if (title.contains("1-to-1") ||
        title.contains("meeting") ||
        title.contains("p2p") ||
        detail.contains("1-to-1") ||
        detail.contains("meeting")) {
      try {
        final user = await HomeApi.fetchUser();
        final userId = user["sno"]?.toString() ?? "";
        final meetings = await P2PApi.fetchReceivedMeetings(userId: userId);
        Map<String, dynamic>? match;
        if (meetings.isNotEmpty) {
          match = meetings.firstWhere(
            (m) {
              final mDate = (m["meeting_date"] ?? m["date"] ?? "").toString().split(' ').first.trim();
              return pushDate.isNotEmpty && mDate == pushDate;
            },
            orElse: () => meetings.first,
          );
        }
        if (match != null) {
          final initId = (match["user_id"] ?? "").toString();
          if (initId.isNotEmpty) {
            final initName = MemberDirectoryService.getName(initId, fallback: "");
            final initImg = MemberDirectoryService.getImage(initId);
            if (initName.isNotEmpty) match["name"] = initName;
            if (initImg.isNotEmpty) match["image"] = initImg;
          }
          await P2PDetailScreen.show(context, match);
          return;
        }
      } catch (e) {
        debugPrint("Error routing to P2P detail: $e");
      }
      await Get.to(() => const P2PScreen());
      return;
    }

    // 2C. Business Punch (BAC / TYFCB) -> Open TestimonialDetailsPage directly
    if (title.contains("business punch") || title.contains("bac") || detail.contains("punched business")) {
      try {
        final user = await HomeApi.fetchUser();
        final userId = user["sno"]?.toString() ?? "";
        final bacList = await TestimonialsApi.fetchReceived(userId);
        final reqList = await TestimonialsApi.fetchRequests(userId);
        final allBac = [...bacList, ...reqList];
        Map<String, dynamic>? match;
        if (allBac.isNotEmpty) {
          final matchDyn = allBac.firstWhere(
            (b) {
              final bDate = (b["date"] ?? "").toString().split(' ').first.trim();
              return pushDate.isNotEmpty && bDate == pushDate;
            },
            orElse: () => allBac.first,
          );
          match = Map<String, dynamic>.from(matchDyn);
        }
        if (match != null) {
          final giverId = (match["user_id"] ?? "").toString();
          if (giverId.isNotEmpty) {
            final gName = MemberDirectoryService.getName(giverId, fallback: "");
            final gImg = MemberDirectoryService.getImage(giverId);
            if (gName.isNotEmpty) match["name"] = gName;
            if (gImg.isNotEmpty) match["image"] = gImg;
          }
          await TestimonialDetailsPage.show(
            context,
            data: match,
            type: "received",
            isProductAppreciation: false,
          );
          return;
        }
      } catch (e) {
        debugPrint("Error routing to BAC detail: $e");
      }
      await Get.to(() => const TestimonialsPage(initialTabIndex: 0));
      return;
    }

    // 2D. Product Appreciation -> Open TestimonialDetailsPage directly
    if (title.contains("appreciation") || detail.contains("product appreciation")) {
      try {
        final user = await HomeApi.fetchUser();
        final userId = user["sno"]?.toString() ?? "";
        final appList = await TestimonialApi.fetchReceived(userId);
        Map<String, dynamic>? match;
        if (appList.isNotEmpty) {
          match = appList.firstWhere(
            (a) {
              final aDate = (a["date"] ?? "").toString().split(' ').first.trim();
              return pushDate.isNotEmpty && aDate == pushDate;
            },
            orElse: () => appList.first,
          );
        }
        if (match != null) {
          final giverId = (match["user_id"] ?? "").toString();
          if (giverId.isNotEmpty) {
            final gName = MemberDirectoryService.getName(giverId, fallback: "");
            final gImg = MemberDirectoryService.getImage(giverId);
            if (gName.isNotEmpty) match["name"] = gName;
            if (gImg.isNotEmpty) match["image"] = gImg;
          }
          await TestimonialDetailsPage.show(
            context,
            data: match,
            type: "received",
            isProductAppreciation: true,
          );
          return;
        }
      } catch (e) {
        debugPrint("Error routing to appreciation detail: $e");
      }
      await Get.to(() => const TestimonialScreen(initialTabIndex: 1));
      return;
    }

    // Fallback for custom personal reminders
    await NotificationDetailScreen.show(context, item);
  }

  /// Helper to get current user's name for sender context
  static Future<String> getSenderName() async {
    try {
      final user = await HomeApi.fetchUser();
      if (user["name"] != null && user["name"].toString().isNotEmpty) {
        return user["name"].toString();
      }
    } catch (_) {}
    return "A BLF Member";
  }
}
