import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class NotificationApi {
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<List<Map<String, dynamic>>> fetchNotifications({
    required String userId,
  }) async {
    try {
      final response = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "fetch",
          "table": "notification",
          "where": {
            "user_id": userId,
          }
        }),
      );

      final data = jsonDecode(response.body);

      if (response.statusCode == 200 && data["status"] == true && data["data"] is List) {
        List<Map<String, dynamic>> list = List<Map<String, dynamic>>.from(data["data"]);
        
        // Sort notifications: recent push date first
        list.sort((a, b) {
          final dateA = a["notification_push_date"]?.toString() ?? "";
          final dateB = b["notification_push_date"]?.toString() ?? "";
          return dateB.compareTo(dateA);
        });

        return list;
      }
    } catch (e) {
      debugPrint("NotificationApi fetchNotifications error: $e");
    }

    return [];
  }

  static Future<bool> processNotification({
    required dynamic userId,
    required dynamic notificationId,
  }) async {
    try {
      final response = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "update",
          "table": "notification",
          "id": notificationId,
          "data": {
            "user_seen": "1"
          },
          "where": {
            "sno": notificationId
          }
        }),
      );

      final data = jsonDecode(response.body);
      final success = response.statusCode == 200 && (data["status"] == true || data["status"] == "true");

      // Only fire fallback if the primary update call failed
      if (!success) {
        await http.post(
          Uri.parse(_url),
          headers: {"Content-Type": "application/json"},
          body: jsonEncode({
            "action": "process_notification",
            "user_id": userId,
            "notification_id": notificationId
          }),
        );
      }

      return success;
    } catch (e) {
      debugPrint("NotificationApi processNotification error: $e");
      return false;
    }
  }

  static Future<int> fetchNotificationCount({
    required String userId,
  }) async {
    try {
      final notifications = await fetchNotifications(userId: userId);
      final now = DateTime.now();

      // Count unseen notifications whose push/event date condition is met (date <= now)
      final unseen = notifications.where((item) {
        final seen = item["user_seen"]?.toString() ?? "0";
        final isUnseen = (seen == "0" || seen.isEmpty);

        if (!isUnseen) return false;

        final rawDate = (item["notification_push_date"] ?? item["date"] ?? "").toString();
        if (rawDate.isEmpty) return true; // If no date specified, count as active

        try {
          final cleanDateStr = rawDate.split(' ').first.split('T').first;
          final pushDate = DateTime.parse(cleanDateStr);
          // Only count if notification push date has arrived (today or past)
          return pushDate.isBefore(now) || isSameDay(pushDate, now);
        } catch (_) {
          return true;
        }
      }).length;

      return unseen;
    } catch (e) {
      debugPrint("NotificationApi fetchNotificationCount error: $e");
      return 0;
    }
  }

  static Future<bool> deleteNotification({required dynamic notificationId}) async {
    try {
      final response = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "delete",
          "table": "notification",
          "id": notificationId,
          "where": {"sno": notificationId}
        }),
      );
      final data = jsonDecode(response.body);
      debugPrint("deleteNotification response: ${response.body}");
      return response.statusCode == 200 && data["status"] == true;
    } catch (e) {
      debugPrint("NotificationApi deleteNotification error: $e");
      return false;
    }
  }

  static Future<bool> updateNotification({
    required dynamic notificationId,
    required String title,
    required String detail,
    required String pushDate,
    required String type,
  }) async {
    try {
      final response = await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "update",
          "table": "notification",
          "id": notificationId,
          "data": {
            "notification_title": title,
            "notification_detail": detail,
            "notification_push_date": pushDate,
            "notification_type": type,
          },
          "where": {"sno": notificationId}
        }),
      );
      final data = jsonDecode(response.body);
      debugPrint("updateNotification response: ${response.body}");
      return response.statusCode == 200 && data["status"] == true;
    } catch (e) {
      debugPrint("NotificationApi updateNotification error: $e");
      return false;
    }
  }

  static bool isSameDay(DateTime a, DateTime b) {
    return a.year == b.year && a.month == b.month && a.day == b.day;
  }
}