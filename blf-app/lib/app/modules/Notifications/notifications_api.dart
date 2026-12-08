import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class NotificationsApi {

  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<List<Map<String, dynamic>>> fetchNotifications({
    required String userId,
  }) async {

    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "fetch",
        "table": "notification",
        "where": {
          "user_id": userId,
          "user_seen": "0"
        }
      }),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return List<Map<String, dynamic>>.from(data["data"]);
    }

    return [];
  }

  static Future<bool> processNotification({
    required int userId,
    required int notificationId,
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

      // Fallback process_notification call
      await http.post(
        Uri.parse(_url),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "process_notification",
          "user_id": userId,
          "notification_id": notificationId
        }),
      );

      final data = jsonDecode(response.body);
      return response.statusCode == 200 && (data["status"] == true || data["status"] == "true");
    } catch (_) {
      return false;
    }
  }

  static Future<int> fetchNotificationCount({
    required String userId,
  }) async {

    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "count_table_row",
        "table": "notification",
        "where": {
          "user_id": userId,
          "user_seen": "0"
        }
      }),
    );

    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {
      return data["count"] ?? 0;
    }

    return 0;
  }
}