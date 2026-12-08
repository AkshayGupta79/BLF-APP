import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:blf/utils/api_config.dart';

class UpdateBioApi {
  static const String _url =
      "${ApiConfig.baseUrl}api/index.php";

  static Future<bool> updateUserBio({
    required int sno,
    required Map<String, dynamic> data,
  }) async {
    final response = await http.post(
      Uri.parse(_url),
      headers: {"Content-Type": "application/json"},
      body: jsonEncode({
        "action": "update",
        "table": "user",
        "data": data,
        "where": {"sno": sno},
      }),
    );

    final res = jsonDecode(response.body);
    return response.statusCode == 200 && res["status"] == true;
  }
}
