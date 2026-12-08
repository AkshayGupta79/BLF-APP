import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/app/services/app_session.dart';
import 'package:blf/utils/api_config.dart';

class MembershipApi {
  /// Logged-in user's membership timeline (joined -> renewals -> expiry)
  static Future<Map<String, dynamic>> fetchHistory() async {
    final token = AppSession.token;
    if (token == null) {
      throw Exception("Token not found");
    }

    final response = await http.post(
      Uri.parse(ApiConfig.apiUrl),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "subscription_history",
        "token": token,
      }),
    );

    final data = jsonDecode(response.body);
    if (response.statusCode == 200 && data["status"] == true) {
      return Map<String, dynamic>.from(data);
    }
    throw Exception(data["message"] ?? "Could not load membership history");
  }
}
