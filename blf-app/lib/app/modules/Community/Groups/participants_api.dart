import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class ParticipantsApi {

  static const String apiUrl =
      "${ApiConfig.baseUrl}api/index.php";

  static const String imageBaseUrl =
      "${ApiConfig.baseUrl}img/";

  static Future<List<Map<String, dynamic>>> fetchParticipants(
    int groupId, {
    int limit = 10,
    int offset = 0,
  }) async {
    final response = await http.post(
      Uri.parse(apiUrl),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "fetchWithFilters",
        "table": "group_join",
        "where": {"group_id": groupId},
        "pagination": {"limit": limit, "offset": offset},
      }),
    );

    if (response.statusCode != 200) return [];

    final groupJoinData = jsonDecode(response.body);

    if (groupJoinData["status"] != true) return [];

    List joinList = groupJoinData["data"] ?? [];

    List<Map<String, dynamic>> participants = [];

    for (var join in joinList) {

      int userId = join["user_id"];

      final userRes = await http.post(
        Uri.parse(apiUrl),
        headers: {"Content-Type": "application/json"},
        body: jsonEncode({
          "action": "fetch",
          "table": "user",
          "where": {"sno": userId}
        }),
      );

      if (userRes.statusCode == 200) {

        final userData = jsonDecode(userRes.body);

        if (userData["status"] == true && userData["data"].isNotEmpty) {

          var user = userData["data"][0];

          participants.add({
            "name": user["name"] ?? "User",
            "image": ApiConfig.resolveImageUrl(user["profile_image"]),
            "email": user["email"] ?? "",
            "phone": user["phone"] ?? user["mobile"] ?? "",
            "company": user["company_name"] ?? user["business_name"] ?? user["category"] ?? "",
            "rawUser": user,
          });
        }
      }
    }

    return participants;
  }
}