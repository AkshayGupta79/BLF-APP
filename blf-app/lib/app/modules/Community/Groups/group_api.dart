import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class GroupsApi {
  static const String apiUrl =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<List<Map<String, dynamic>>> fetchGroups() async {
    final response = await http.post(
      Uri.parse(apiUrl),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({"action": "fetch", "table": "group"}),
    );

    if (response.statusCode == 200) {
      final jsonData = jsonDecode(response.body);

      if (jsonData["status"] == true) {
        List list = jsonData["data"];

        return list.map<Map<String, dynamic>>((g) {
          return {
            "sno": g["sno"],
            "icon": ApiConfig.resolveImageUrl(g["profile_image"]),
            "name": g["name"] ?? "",
            "since": g["since_year"] ?? "",
            "description": g["group_description"] ?? "",
            "members": g["invite_connection"] ?? "0",
            "creator": g["language"] ?? "",
            "lastPost": g["date"] ?? "",
          };
        }).toList();
      }
    }

    return [];
  }
}
