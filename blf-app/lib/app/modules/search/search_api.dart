import 'dart:convert';
import 'package:http/http.dart' as http;
import 'search_model.dart';
import 'package:blf/utils/api_config.dart';

class SearchApi {
  static const String url =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<List<SearchUser>> fetchUsers() async {
    final payload = {
      "action": "fetch",
      "table": "user",
    };

    final response = await http.post(
      Uri.parse(url),
      body: jsonEncode(payload),
      headers: {"Content-Type": "application/json"},
    );

    if (response.statusCode == 200) {
      final decoded = jsonDecode(response.body);

      if (decoded["status"] == true) {
        List data = decoded["data"];

        return data.map((e) => SearchUser.fromJson(e)).toList();
      }
    }

    return [];
  }

  static Future<List<Map<String, dynamic>>> fetchGroups() async {
    try {
      final response = await http.post(
        Uri.parse(url),
        body: jsonEncode({"action": "fetch", "table": "group"}),
        headers: {"Content-Type": "application/json"},
      );
      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded["status"] == true) {
          return List<Map<String, dynamic>>.from(decoded["data"]);
        }
      }
    } catch (_) {}
    return [];
  }

  static Future<List<Map<String, dynamic>>> fetchGroupJoins() async {
    try {
      final response = await http.post(
        Uri.parse(url),
        body: jsonEncode({"action": "fetch", "table": "group_join"}),
        headers: {"Content-Type": "application/json"},
      );
      if (response.statusCode == 200) {
        final decoded = jsonDecode(response.body);
        if (decoded["status"] == true) {
          return List<Map<String, dynamic>>.from(decoded["data"]);
        }
      }
    } catch (_) {}
    return [];
  }
}