import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:intl/intl.dart';
import '../../services/notification_helper_service.dart';
import 'package:blf/utils/api_config.dart';

class FeedbackApi {
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<bool> submitFeedback({
    required int userId,
    required int memberId,
    required String message,
  }) async {

    final date = DateFormat('yyyy-MM-dd').format(DateTime.now());


    final payload = {
      "action": "insert",
      "table": "feedback_testimonial",
      "data": {
        "user_id": userId,
        "member_id": memberId,
        "message": message,
        "date": date
      }
    };


    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode(payload),
    );


    final data = jsonDecode(response.body);

    if (response.statusCode == 200 && data["status"] == true) {

      // Trigger notification for recipient member
      try {
        final senderName = await NotificationHelperService.getSenderName();
        await NotificationHelperService.sendNotificationToUser(
          recipientUserId: memberId,
          title: "New Product Appreciation Received! ⭐",
          detail: "$senderName published a product appreciation for you.",
        );
      } catch (err) {
      }

      return true;
    } else {
      return false;
    }
  }
}